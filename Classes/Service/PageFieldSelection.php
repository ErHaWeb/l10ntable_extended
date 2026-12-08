<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Service;

use TYPO3\CMS\Core\DataHandling\TableColumnType;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Page fields for the edit actions of the Localization Overview. The offered fields are also the
 * allowlist for submitted and stored selections. Which of them an editing form shows is up to FormEngine.
 */
final readonly class PageFieldSelection
{
    /**
     * Module data of the backend user. An empty list is the same as no entry: the TYPO3 default applies.
     */
    public const STORAGE_KEY = 'l10ntable_extended/web_info_translations';

    /**
     * Fields of the default language edit action in TYPO3 Core.
     */
    public const DEFAULT_FIELDS = ['title', 'nav_title', 'l18n_cfg', 'hidden'];

    public function __construct(
        private TcaSchemaFactory $tcaSchemaFactory,
    ) {}

    /**
     * @return array<string, string> Field names with their untranslated labels
     */
    public function getOfferedFields(): array
    {
        $schema = $this->tcaSchemaFactory->get('pages');
        $language = $schema->getCapability(TcaSchemaCapability::Language);
        // Maintained by TYPO3
        $technicalFields = [
            $language->getLanguageField()->getName(),
            $language->getTranslationOriginPointerField()->getName(),
            $language->getTranslationSourceField()?->getName(),
            $language->getDiffSourceField()?->getName(),
            $schema->getCapability(TcaSchemaCapability::AncestorReferenceField)->getFieldName(),
            $schema->getCapability(TcaSchemaCapability::CreatedAt)->getFieldName(),
            $schema->getCapability(TcaSchemaCapability::UpdatedAt)->getFieldName(),
            $schema->getCapability(TcaSchemaCapability::SoftDelete)->getFieldName(),
            $schema->getCapability(TcaSchemaCapability::SortByField)->getFieldName(),
        ];
        $fields = [];
        foreach ($schema->getFields() as $fieldName => $field) {
            $isEditable = !in_array($fieldName, $technicalFields, true)
                && !$field->isType(TableColumnType::NONE, TableColumnType::PASSTHROUGH)
                && !($field->getConfiguration()['readOnly'] ?? false);
            $isAllowed = !$field->supportsAccessControl()
                || $GLOBALS['BE_USER']->check('non_exclude_fields', 'pages:' . $fieldName);
            if ($isEditable && $isAllowed) {
                $fields[$fieldName] = $field->getLabel();
            }
        }
        return $fields;
    }

    /**
     * @return list<string> Valid fields of the individual selection, empty if the TYPO3 default applies
     */
    public function getSelectedFields(): array
    {
        return $this->filterFields($GLOBALS['BE_USER']->getModuleData(self::STORAGE_KEY));
    }

    /**
     * @param list<string> $fieldNames Empty to restore the TYPO3 default
     */
    public function storeSelectedFields(array $fieldNames): void
    {
        $GLOBALS['BE_USER']->pushModuleData(self::STORAGE_KEY, $fieldNames);
    }

    /**
     * @param mixed $fieldNames Submitted or stored value of any type
     * @return list<string> Offered fields in the given order, without duplicates
     */
    public function filterFields(mixed $fieldNames): array
    {
        if (!is_array($fieldNames)) {
            return [];
        }
        $fieldNames = array_unique(array_filter($fieldNames, is_string(...)));
        $offeredFieldNames = array_keys($this->getOfferedFields());
        return array_values(array_intersect($fieldNames, $offeredFieldNames));
    }
}
