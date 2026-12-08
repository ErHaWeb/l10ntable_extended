<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Tests\Functional\Controller;

use ErHaWeb\L10ntableExtended\Service\PageFieldSelection;
use ErHaWeb\L10ntableExtended\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Controller\EditDocumentController;
use TYPO3\CMS\Backend\Module\ModuleData;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Info\Controller\PageInformationController;
use TYPO3\CMS\Info\Controller\TranslationStatusController;

/**
 * Renders the Core controllers of the Info submodules with the extension installed.
 */
final class InfoModuleIntegrationTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->get(SiteWriter::class)->write('main', [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'navigationTitle' => 'English', 'base' => '/', 'locale' => 'en_US.UTF-8', 'flag' => 'us'],
                ['languageId' => 1, 'title' => 'German', 'navigationTitle' => 'Deutsch', 'base' => '/de/', 'locale' => 'de_DE.UTF-8', 'flag' => 'de', 'fallbackType' => 'strict'],
                ['languageId' => 2, 'title' => 'Austrian', 'navigationTitle' => 'Austrian', 'base' => '/at/', 'locale' => 'de_AT.UTF-8', 'flag' => 'at', 'fallbackType' => 'strict'],
            ],
        ]);
    }

    #[Test]
    public function localizationOverviewKeepsCoreFieldsWithoutUsableSelection(): void
    {
        $backendUser = $this->setUpUser(2);
        // No entry, empty list, and a field the editor has no permission for
        foreach ([null, [], ['abstract']] as $moduleData) {
            if ($moduleData !== null) {
                $backendUser->pushModuleData(PageFieldSelection::STORAGE_KEY, $moduleData);
            }

            $html = $this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]);

            self::assertSame([PageFieldSelection::DEFAULT_FIELDS, ['title', 'nav_title', 'hidden']], array_values($this->getBulkEditLinks($html)));
        }
    }

    #[Test]
    public function localizationOverviewOffersFieldSelector(): void
    {
        $this->setUpUser(1);

        $html = $this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]);

        self::assertMatchesRegularExpression('#<button[^>]*data-l10ntable-extended-field-selector="true"[^>]*>.*?Select fields\s*</button>#s', $html);
        self::assertStringContainsString('data-identifier="actions-options"', $html);
        self::assertStringContainsString('data-title="Select fields to edit"', $html);
        self::assertStringContainsString('data-button-reset="Reset to default"', $html);
        self::assertStringContainsString('data-button-ok="Update"', $html);
        self::assertStringContainsString('data-error-message="The field selection could not be saved."', $html);
    }

    #[Test]
    public function localizationOverviewUsesSelectionForAllLanguageColumns(): void
    {
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['l18n_cfg', 'title']);

        $links = $this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]));

        self::assertSame([['l18n_cfg', 'title'], ['l18n_cfg', 'title']], array_values($links));
        [$defaultLanguageLink, $translationLink] = array_keys($links);
        self::assertSame([1 => ['l18n_cfg', 'title'], 2 => ['l18n_cfg', 'title'], 3 => ['l18n_cfg', 'title']], $this->getFormFields($defaultLanguageLink));
        self::assertSame([4 => ['title'], 5 => ['title']], $this->getFormFields($translationLink));
    }

    #[Test]
    public function translationsOpenWithoutFieldsIfOnlyNonTranslatableFieldsAreSelected(): void
    {
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['l18n_cfg']);

        [$defaultLanguageLink, $translationLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));

        self::assertSame([1 => ['l18n_cfg'], 2 => ['l18n_cfg'], 3 => ['l18n_cfg']], $this->getFormFields($defaultLanguageLink));
        // Neither the Core default fields nor the unrestricted form
        self::assertSame([], $this->getFormFields($translationLink));
    }

    #[Test]
    public function editingFormDecidesPerRecordWhichSelectedFieldsAreShown(): void
    {
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('pages');
        $connection->update('pages', ['TSconfig' => 'TCEFORM.pages.nav_title.disabled = 1'], ['uid' => 2]);
        // The folder type has no "nav_title" and "abstract" fields
        $connection->update('pages', ['doktype' => 254], ['uid' => 3]);
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['title', 'nav_title', 'abstract']);

        [$defaultLanguageLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));

        self::assertSame([1 => ['title', 'nav_title', 'abstract'], 2 => ['title', 'abstract'], 3 => ['title']], $this->getFormFields($defaultLanguageLink));
    }

    #[Test]
    public function editingFormHidesSelectedAdminFieldsFromEditors(): void
    {
        // "TSconfig" is no exclude field, only its display condition restricts it to administrators
        foreach ([1 => ['title', 'TSconfig'], 2 => ['title']] as $userId => $expectedFields) {
            $this->setUpUser($userId);
            $this->get(PageFieldSelection::class)->storeSelectedFields(['title', 'TSconfig']);

            [$defaultLanguageLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));

            self::assertSame([1 => $expectedFields, 2 => $expectedFields, 3 => $expectedFields], $this->getFormFields($defaultLanguageLink));
        }
    }

    #[Test]
    public function savingKeepsSynchronizationStatesAndFieldsThatAreNotSelected(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/SynchronizedPages.csv');
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['title', 'author']);
        [, $germanLink, $austrianLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));

        $germanData = $this->getFormData($this->openForm($germanLink));
        $austrianData = $this->getFormData($this->openForm($austrianLink));
        // Every translation shows its own state
        self::assertSame(['author' => 'custom'], $germanData['pages'][21]['l10n_state']);
        self::assertSame(['author' => 'parent'], $germanData['pages'][24]['l10n_state']);
        self::assertSame(['author' => 'source'], $austrianData['pages'][22]['l10n_state']);

        $germanData['pages'][21]['author'] = 'Changed German author';
        $germanData['pages'][24]['title'] = 'Changed title';
        $this->saveForm($germanLink, $germanData);

        // "custom" is changed, "source" follows it and "parent" keeps the value of the default language
        self::assertSame(
            [
                20 => ['Page C', 'Default author', 'default@example.com', 'Default abstract', 0, []],
                21 => ['Page C DE', 'Changed German author', 'german@example.com', 'German abstract', 0, ['author' => 'custom', 'author_email' => 'custom', 'media' => 'parent']],
                22 => ['Page C AT', 'Changed German author', 'austrian@example.com', 'Austrian abstract', 0, ['author' => 'source', 'author_email' => 'custom', 'media' => 'parent']],
                23 => ['Page D', 'Default author', 'default@example.com', 'Default abstract', 1, []],
                24 => ['Changed title', 'Default author', 'german@example.com', 'German abstract', 1, ['author' => 'parent', 'author_email' => 'custom', 'media' => 'parent']],
            ],
            $this->getSynchronizedPages()
        );
        self::assertSame([1 => 'Default title', 2 => 'German title'], $this->getFileReferenceTitles());
    }

    #[Test]
    public function propertiesOfSynchronizedFileReferencesAreEditable(): void
    {
        $GLOBALS['TCA']['pages']['columns']['media']['config']['appearance']['collapseAll'] = false;
        $this->get(TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/SynchronizedPages.csv');
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['media']);
        [, $germanLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));
        $pages = $this->getSynchronizedPages();

        $data = $this->getFormData($this->openForm($germanLink));
        self::assertSame('parent', $data['pages'][24]['l10n_state']['media']);
        self::assertSame('German title', $data['sys_file_reference'][2]['title']);
        $data['sys_file_reference'][2]['title'] = 'Changed German title';
        $this->saveForm($germanLink, $data);

        self::assertSame([1 => 'Default title', 2 => 'Changed German title'], $this->getFileReferenceTitles());
        // Including the relation and its synchronization state
        self::assertSame($pages, $this->getSynchronizedPages());
    }

    #[Test]
    public function editingFormShowsDefaultLanguageValueReadOnly(): void
    {
        $GLOBALS['TCA']['pages']['columns']['abstract']['l10n_mode'] = 'exclude';
        $GLOBALS['TCA']['pages']['columns']['abstract']['l10n_display'] = 'defaultAsReadonly';
        $this->get(TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/SynchronizedPages.csv');
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['abstract']);
        [, , $austrianLink] = array_keys($this->getBulkEditLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0])));

        $html = $this->openForm($austrianLink);

        self::assertStringContainsString('Default abstract</textarea>', $html);
        self::assertArrayNotHasKey('pages', $this->getFormData($html));
    }

    #[Test]
    public function localizationOverviewUsesSelectionInWorkspace(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/WorkspacePages.csv');
        $backendUser = $this->setUpUser(1);
        $backendUser->workspace = 1;
        $this->get(Context::class)->setAspect('workspace', new WorkspaceAspect(1));
        $coreRecords = $this->getLinkedRecords($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]));
        $this->get(PageFieldSelection::class)->storeSelectedFields(['l18n_cfg', 'title']);

        $html = $this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]);

        self::assertSame([['l18n_cfg', 'title'], ['l18n_cfg', 'title']], array_values($this->getBulkEditLinks($html)));
        // Including the page and the translation that only exist in the workspace
        self::assertSame($coreRecords, $this->getLinkedRecords($html));
        self::assertStringContainsString('12', $coreRecords[0] ?? '');
        self::assertStringContainsString('13', $coreRecords[1] ?? '');
    }

    #[Test]
    public function onlyTheFieldRestrictionOfBulkEditLinksIsChanged(): void
    {
        $this->setUpUser(1);
        $coreLinks = $this->getLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]));
        $this->get(PageFieldSelection::class)->storeSelectedFields(['abstract']);

        $links = $this->getLinks($this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]));

        // Single record actions, translation creation, records and return URLs
        $fieldRestriction = '/&columnsOnly[^&]*/';
        self::assertNotSame($coreLinks, $links);
        self::assertSame(preg_replace($fieldRestriction, '', $coreLinks), preg_replace($fieldRestriction, '', $links));
    }

    #[Test]
    public function otherModulesAreNotChanged(): void
    {
        // The service all other modules use
        self::assertSame(UriBuilder::class, get_class($this->get(UriBuilder::class)));
        $this->setUpUser(1);
        $this->get(PageFieldSelection::class)->storeSelectedFields(['abstract']);

        $html = $this->renderModule('web_info_overview', ['depth' => 1, 'lang' => 0, 'pages' => '0']);

        // Only the global import map and AJAX URL list of the backend name the extension
        self::assertStringNotContainsString('data-l10ntable-extended', $html);
        self::assertStringNotContainsString('l10ntable', var_export(BackendUtility::getPagesTSconfig(1), true));
        preg_match_all('/href="([^"]*)"/', $html, $links);
        self::assertNotSame([], $links[1]);
        self::assertStringNotContainsString('l10ntable', implode(' ', $links[1]));
    }

    #[Test]
    public function noActionsForUsersWithoutPagesModifyPermission(): void
    {
        $this->setUpUser(3);

        $html = $this->renderModule('web_info_translations', ['depth' => 1, 'lang' => 0]);

        self::assertStringNotContainsString('data-l10ntable-extended-field-selector', $html);
    }

    /**
     * @param array<string, mixed> $moduleData
     */
    private function renderModule(string $identifier, array $moduleData): string
    {
        $backendUser = $GLOBALS['BE_USER'];
        $module = $this->get(ModuleProvider::class)->getModule($identifier, $backendUser);
        self::assertNotNull($module);
        $request = $this->createBackendRequest('GET', ['id' => 1])
            ->withAttribute('route', $this->get(Router::class)->getRoute($identifier))
            ->withAttribute('module', $module)
            ->withAttribute('moduleData', ModuleData::createFromModule($module, $moduleData))
            ->withAttribute('site', $this->get(SiteFinder::class)->getSiteByPageId(1));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $controller = $identifier === 'web_info_translations'
            ? $this->get(TranslationStatusController::class)
            : $this->get(PageInformationController::class);

        return (string)$controller->handleRequest($request)->getBody();
    }

    /**
     * @return list<string> Links that edit or create records
     */
    private function getLinks(string $html): array
    {
        preg_match_all('#href="([^"]*/record/[^"]*)"#', $html, $matches);
        return array_map(html_entity_decode(...), $matches[1]);
    }

    /**
     * "Edit all page properties" links of the Localization Overview with their field lists.
     *
     * @return array<string, list<string>>
     */
    private function getBulkEditLinks(string $html): array
    {
        $bulkEditLinks = [];
        foreach ($this->getLinks($html) as $link) {
            parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
            if (isset($query['columnsOnly']['pages'])) {
                $bulkEditLinks[$link] = $query['columnsOnly']['pages'];
            }
        }
        return $bulkEditLinks;
    }

    /**
     * @return list<string> Comma-separated record IDs of each "edit all page properties" link
     */
    private function getLinkedRecords(string $html): array
    {
        $records = [];
        foreach (array_keys($this->getBulkEditLinks($html)) as $link) {
            parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
            $records[] = implode(',', array_keys($query['edit']['pages'] ?? []));
        }
        return $records;
    }

    /**
     * Opens an edit link in the native editing form.
     *
     * @return array<int, list<string>> Editable fields per record
     */
    private function getFormFields(string $link): array
    {
        return array_map(array_keys(...), $this->getFormData($this->openForm($link))['pages'] ?? []);
    }

    private function openForm(string $link): string
    {
        $response = $this->get(EditDocumentController::class)->mainAction($this->createEditRequest($link, 'GET'));
        self::assertSame(200, $response->getStatusCode());
        return (string)$response->getBody();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function saveForm(string $link, array $data): void
    {
        $request = $this->createEditRequest($link, 'POST')->withParsedBody(['data' => $data, 'doSave' => '1', '_savedok' => '1']);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        self::assertLessThan(400, $this->get(EditDocumentController::class)->mainAction($request)->getStatusCode());
    }

    private function createEditRequest(string $link, string $method): ServerRequest
    {
        parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
        // TYPO3 v14 triggers a deprecation in its own validation of local URLs
        unset($query['returnUrl']);
        $request = $this->createBackendRequest($method, $query)
            ->withAttribute('route', $this->get(Router::class)->getRoute('record_edit'));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        return $request;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>> The data a browser submits for the unchanged form
     */
    private function getFormData(string $html): array
    {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR);
        $values = [];
        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//*[starts-with(@name, "data[")][not(@disabled)]') ?: [] as $element) {
            if (!$element instanceof \DOMElement || (in_array($element->getAttribute('type'), ['radio', 'checkbox'], true) && !$element->hasAttribute('checked'))) {
                continue;
            }
            $value = match ($element->nodeName) {
                'textarea' => $element->textContent,
                'select' => $xpath->evaluate('string(.//option[@selected]/@value)', $element),
                default => $element->getAttribute('value'),
            };
            $values[] = $element->getAttribute('name') . '=' . urlencode($value);
        }
        parse_str(implode('&', $values), $result);
        /** @var array<string, array<int, array<string, mixed>>> $data */
        $data = $result['data'] ?? [];
        return $data;
    }

    /**
     * @return array<int, list<mixed>>
     */
    private function getSynchronizedPages(): array
    {
        $pages = [];
        $result = $this->get(ConnectionPool::class)->getConnectionForTable('pages')
            ->executeQuery('SELECT uid, title, author, author_email, abstract, media, l10n_state FROM pages WHERE uid >= 20 ORDER BY uid');
        foreach ($result->fetchAllNumeric() as [$uid, $title, $author, $authorEmail, $abstract, $media, $state]) {
            // TYPO3 adds the missing states of all other fields when a record is saved
            $states = $state ? json_decode($state, true, 512, JSON_THROW_ON_ERROR) : [];
            $states = array_intersect_key($states, ['author' => true, 'author_email' => true, 'media' => true]);
            $pages[(int)$uid] = [$title, $author, $authorEmail, $abstract, (int)$media, $states];
        }
        return $pages;
    }

    /**
     * @return array<int, string>
     */
    private function getFileReferenceTitles(): array
    {
        return $this->get(ConnectionPool::class)->getConnectionForTable('sys_file_reference')
            ->executeQuery('SELECT uid, title FROM sys_file_reference WHERE deleted = 0 ORDER BY uid')
            ->fetchAllKeyValue();
    }
}
