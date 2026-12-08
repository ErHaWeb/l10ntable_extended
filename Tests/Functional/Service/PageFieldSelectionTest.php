<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Tests\Functional\Service;

use ErHaWeb\L10ntableExtended\Service\PageFieldSelection;
use ErHaWeb\L10ntableExtended\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class PageFieldSelectionTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function adminIsOfferedEditableFieldsWithoutTechnicalFields(): void
    {
        $this->setUpUser(1);

        $fields = $this->get(PageFieldSelection::class)->getOfferedFields();

        // Including fields of "enablecolumns", "type", "label", "descriptionColumn" and "editlock", and non-translatable fields
        foreach (['title', 'nav_title', 'hidden', 'starttime', 'doktype', 'rowDescription', 'editlock', 'l18n_cfg', 'abstract', 'slug', 'TSconfig'] as $expectedField) {
            self::assertArrayHasKey($expectedField, $fields);
        }
        foreach (['uid', 'pid', 'tstamp', 'crdate', 'sorting', 'deleted', 'sys_language_uid', 'l10n_parent', 'l10n_source', 'l10n_diffsource', 't3ver_oid', 't3ver_wsid', 't3ver_state', 't3ver_stage'] as $unexpectedField) {
            self::assertArrayNotHasKey($unexpectedField, $fields);
        }
    }

    #[Test]
    public function editorIsNotOfferedExcludeFieldsWithoutPermission(): void
    {
        $this->setUpUser(2);

        $fields = $this->get(PageFieldSelection::class)->getOfferedFields();

        foreach (['title', 'nav_title', 'hidden'] as $expectedField) {
            self::assertArrayHasKey($expectedField, $fields);
        }
        foreach (['abstract', 'l18n_cfg', 'tstamp', 'sys_language_uid'] as $unexpectedField) {
            self::assertArrayNotHasKey($unexpectedField, $fields);
        }
    }

    #[Test]
    public function customFieldsAreOfferedExceptNonEditableColumns(): void
    {
        $GLOBALS['TCA']['pages']['columns'] += [
            'tx_test_custom' => ['label' => 'Custom field', 'config' => ['type' => 'input']],
            'tx_test_none' => ['label' => 'None field', 'config' => ['type' => 'none']],
            'tx_test_passthrough' => ['label' => 'Passthrough field', 'config' => ['type' => 'passthrough']],
            'tx_test_readonly' => ['label' => 'Read only field', 'config' => ['type' => 'input', 'readOnly' => true]],
        ];
        $this->get(TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);
        $this->setUpUser(1);

        $fields = $this->get(PageFieldSelection::class)->getOfferedFields();

        // Offered although no page type shows it: the form of a record is up to FormEngine
        self::assertSame('Custom field', $fields['tx_test_custom'] ?? null);
        self::assertArrayNotHasKey('tx_test_none', $fields);
        self::assertArrayNotHasKey('tx_test_passthrough', $fields);
        self::assertArrayNotHasKey('tx_test_readonly', $fields);
    }

    #[Test]
    public function technicalFieldsAreResolvedFromTheTcaConfiguration(): void
    {
        $technicalFields = [];
        foreach (['tstamp', 'crdate', 'sortby', 'delete', 'origUid', 'translationSource'] as $ctrlKey) {
            $technicalFields[$ctrlKey] = 'tx_test_' . strtolower($ctrlKey);
            $GLOBALS['TCA']['pages']['ctrl'][$ctrlKey] = $technicalFields[$ctrlKey];
            $GLOBALS['TCA']['pages']['columns'][$technicalFields[$ctrlKey]] = ['label' => $ctrlKey, 'config' => ['type' => 'input']];
        }
        $GLOBALS['TCA']['pages']['columns']['tstamp'] = ['label' => 'Regular field', 'config' => ['type' => 'input']];
        $this->get(TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);
        $this->setUpUser(1);

        $fields = $this->get(PageFieldSelection::class)->getOfferedFields();

        self::assertSame([], array_intersect($technicalFields, array_keys($fields)));
        self::assertArrayHasKey('tstamp', $fields);
    }

    #[Test]
    public function filterFieldsKeepsOnlyOfferedFieldsInGivenOrder(): void
    {
        $this->setUpUser(2);
        $pageFieldSelection = $this->get(PageFieldSelection::class);

        self::assertSame(
            ['hidden', 'title', 'nav_title'],
            $pageFieldSelection->filterFields(['hidden', 'title', 'hidden', 'title,abstract', 'title;', '', 'unknown_field', 42, ['nav_title'], 'abstract', 'uid', 'nav_title'])
        );
        self::assertSame([], $pageFieldSelection->filterFields('title'));
        self::assertSame([], $pageFieldSelection->filterFields(null));
    }

    /**
     * Includes the user setting and the User TSconfig option of version 1.x.
     */
    #[Test]
    public function readingWithoutStoredSelectionReturnsNoFieldsAndStoresNothing(): void
    {
        $backendUser = $this->setUpUser(4);
        self::assertSame('title', $backendUser->getTSConfig()['tx_l10ntableextended.']['replaceColumnsList'] ?? null);
        $backendUser->uc['tx_l10ntableextended_replaceColumnsList'] = 'title';
        $backendUser->writeUC();
        $persistedUc = $this->getPersistedUc(4);

        self::assertSame([], $this->get(PageFieldSelection::class)->getSelectedFields());
        self::assertNull($backendUser->getModuleData(PageFieldSelection::STORAGE_KEY));
        self::assertSame($persistedUc, $this->getPersistedUc(4));
    }

    #[Test]
    public function selectionIsPersistedPerUserAndIndependentOfTheRecordsModule(): void
    {
        $this->setUpUser(1);
        $pageFieldSelection = $this->get(PageFieldSelection::class);

        $pageFieldSelection->storeSelectedFields(['abstract', 'title']);

        self::assertSame(['abstract', 'title'], $pageFieldSelection->getSelectedFields());
        $persistedUc = $this->getPersistedUc(1);
        // Selections of existing users are stored under this key
        self::assertSame(['abstract', 'title'], $persistedUc['moduleData']['l10ntable_extended/web_info_translations'] ?? null);
        self::assertArrayNotHasKey('list/displayFields', $persistedUc['moduleData'] ?? []);
        self::assertArrayNotHasKey(PageFieldSelection::STORAGE_KEY, $this->getPersistedUc(2)['moduleData'] ?? []);
    }

    #[Test]
    public function storedSelectionIsValidatedOnReadButNotChanged(): void
    {
        $backendUser = $this->setUpUser(2);
        $pageFieldSelection = $this->get(PageFieldSelection::class);

        $backendUser->pushModuleData(PageFieldSelection::STORAGE_KEY, ['abstract', 'title', 'bogus']);
        self::assertSame(['title'], $pageFieldSelection->getSelectedFields());

        // Completely invalid: the TYPO3 default applies until the fields are available again
        $backendUser->pushModuleData(PageFieldSelection::STORAGE_KEY, ['abstract']);
        self::assertSame([], $pageFieldSelection->getSelectedFields());
        self::assertSame(['abstract'], $this->getPersistedUc(2)['moduleData'][PageFieldSelection::STORAGE_KEY] ?? null);
    }

    #[Test]
    public function storingAnEmptyListRemovesTheSelection(): void
    {
        $this->setUpUser(1);
        $pageFieldSelection = $this->get(PageFieldSelection::class);
        $pageFieldSelection->storeSelectedFields(['abstract']);

        $pageFieldSelection->storeSelectedFields([]);

        self::assertSame([], $pageFieldSelection->getSelectedFields());
        self::assertSame([], $this->getPersistedUc(1)['moduleData'][PageFieldSelection::STORAGE_KEY] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private function getPersistedUc(int $uid): array
    {
        $uc = $this->get(ConnectionPool::class)->getConnectionForTable('be_users')
            ->select(['uc'], 'be_users', ['uid' => $uid])
            ->fetchOne();
        $uc = is_string($uc) ? unserialize($uc, ['allowed_classes' => false]) : [];
        return is_array($uc) ? $uc : [];
    }
}
