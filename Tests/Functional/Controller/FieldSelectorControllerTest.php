<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Tests\Functional\Controller;

use ErHaWeb\L10ntableExtended\Controller\FieldSelectorController;
use ErHaWeb\L10ntableExtended\Service\PageFieldSelection;
use ErHaWeb\L10ntableExtended\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Middleware\BackendModuleValidator;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class FieldSelectorControllerTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function updateStoresValidFields(): void
    {
        $backendUser = $this->setUpUser(2);

        $result = $this->decode($this->update(['reset' => '', 'selectedColumns' => ['hidden', 'abstract', 'title', 'title']]));

        self::assertSame(['success' => true], $result);
        self::assertSame(['hidden', 'title'], $backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
    }

    #[Test]
    public function updateStoresDefaultFieldsAsIndividualSelectionWithoutReset(): void
    {
        $backendUser = $this->setUpUser(1);

        $this->update(['reset' => '', 'selectedColumns' => PageFieldSelection::DEFAULT_FIELDS]);

        self::assertSame(PageFieldSelection::DEFAULT_FIELDS, $backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
    }

    #[Test]
    public function updateRejectsSelectionWithoutValidField(): void
    {
        $backendUser = $this->setUpUser(2);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['title']);

        foreach ([[], ['selectedColumns' => []], ['selectedColumns' => 'title'], ['selectedColumns' => ['abstract', 'x;y', 'uid']], ['reset' => '0']] as $body) {
            self::assertSame(['success' => false], $this->decode($this->update($body)));
        }
        self::assertSame(['title'], $backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
    }

    #[Test]
    public function updateRemovesSelectionOnReset(): void
    {
        $backendUser = $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['abstract']);

        self::assertSame(['success' => true], $this->decode($this->update(['reset' => '1', 'selectedColumns' => ['title']])));
        self::assertSame([], $backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
    }

    #[Test]
    public function actionsAreDeniedWithoutModifyPermissionForPages(): void
    {
        $backendUser = $this->setUpUser(3);

        self::assertSame(403, $this->update(['selectedColumns' => ['title']])->getStatusCode());
        self::assertSame(403, $this->update(['reset' => '1'])->getStatusCode());
        $response = $this->get(FieldSelectorController::class)->renderAction($this->createBackendRequest());
        self::assertSame(403, $response->getStatusCode());
        self::assertSame('', (string)$response->getBody());
        self::assertNull($backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
    }

    #[Test]
    public function routesRequireAccessToTheLocalizationOverview(): void
    {
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        };
        foreach (['ajax_l10ntable_extended_field_selector' => ['GET'], 'ajax_l10ntable_extended_field_selector_update' => ['POST']] as $routeName => $methods) {
            $route = $this->get(Router::class)->getRoute($routeName);
            self::assertNotNull($route);
            self::assertSame($methods, $route->getMethods());
            self::assertNotSame('public', $route->getOption('access'), 'The route token is required');
            $request = $this->createBackendRequest()->withAttribute('route', $route);
            // User 5 may modify pages, but has no access to the Info modules
            foreach ([2 => 200, 5 => 403] as $userId => $expectedStatusCode) {
                $this->setUpUser($userId);
                self::assertSame($expectedStatusCode, $this->get(BackendModuleValidator::class)->process($request, $handler)->getStatusCode());
            }
        }
    }

    #[Test]
    public function renderChecksDefaultFieldsWithoutUsableSelection(): void
    {
        $backendUser = $this->setUpUser(2);
        foreach ([[], ['abstract']] as $moduleData) {
            $backendUser->pushModuleData(PageFieldSelection::STORAGE_KEY, $moduleData);

            $html = $this->render();

            self::assertSame(['title', 'nav_title', 'hidden'], $this->getCheckedFields($html));
            self::assertStringContainsString('name="reset" form="columnSelectorForm" value="1" data-default-fields="title,nav_title,l18n_cfg,hidden"', $html);
        }
    }

    #[Test]
    public function renderChecksIndividualSelection(): void
    {
        $this->setUpUser(2);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['nav_title']);

        $html = $this->render();

        self::assertSame(['nav_title'], $this->getCheckedFields($html));
        self::assertStringContainsString('name="reset" form="columnSelectorForm" value=""', $html);
        self::assertStringContainsString('value="title"', $html);
        self::assertStringNotContainsString('value="abstract"', $html);
        self::assertStringNotContainsString('value="sys_language_uid"', $html);
    }

    #[Test]
    public function renderDoesNotDependOnPageTsConfig(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('pages')
            ->update('pages', ['TSconfig' => 'TCEFORM.pages.abstract.disabled = 1'], ['uid' => 1]);
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['abstract', 'title']);

        self::assertEqualsCanonicalizing(['title', 'abstract'], $this->getCheckedFields($this->render(['id' => 1])));
    }

    /**
     * The script of the extension relies on this markup of the internal Core template.
     */
    #[Test]
    public function renderUsesTheFormOfTheCoreColumnSelector(): void
    {
        $this->setUpUser(1);

        $html = $this->render();

        self::assertStringContainsString('<form id="columnSelectorForm">', $html);
        self::assertStringContainsString('name="columns-filter"', $html);
        foreach (['select-all', 'select-none', 'select-toggle'] as $action) {
            self::assertStringContainsString('data-action="' . $action . '"', $html);
        }
        self::assertStringContainsString('t3js-column-selector-container', $html);
        self::assertMatchesRegularExpression('/name="selectedColumns\[\]"\s+class="form-check-input t3js-column-selector"\s+value="nav_title"/', $html);
        self::assertStringContainsString('[nav_title]', $html);
    }

    #[Test]
    public function renderEscapesFieldLabels(): void
    {
        $GLOBALS['TCA']['pages']['columns']['title']['label'] = '<img src=x onerror=alert(1)>';
        $this->get(TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);
        $this->setUpUser(1);

        $html = $this->render();

        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function render(array $queryParams = []): string
    {
        $response = $this->get(FieldSelectorController::class)->renderAction($this->createBackendRequest('GET', $queryParams));
        self::assertSame(200, $response->getStatusCode());
        return (string)$response->getBody();
    }

    /**
     * @return list<string>
     */
    private function getCheckedFields(string $html): array
    {
        preg_match_all('/value="([^"]+)"\s+checked/', $html, $matches);
        return $matches[1];
    }

    /**
     * @param array<string, mixed> $body
     */
    private function update(array $body): ResponseInterface
    {
        return $this->get(FieldSelectorController::class)->updateAction(
            $this->createBackendRequest('POST')->withParsedBody($body)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(ResponseInterface $response): array
    {
        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        return is_array($data) ? $data : [];
    }
}
