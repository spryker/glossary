<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataExport\ExportStep\Glossary;

use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Orm\Zed\Glossary\Persistence\Map\SpyGlossaryKeyTableMap;
use Orm\Zed\Glossary\Persistence\Map\SpyGlossaryTranslationTableMap;
use Orm\Zed\Glossary\Persistence\SpyGlossaryTranslationQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;

class GlossaryTranslationExportStep implements ExportStepInterface
{
    protected const string COLUMN_CODE = 'Code';

    protected const string COLUMN_TRANSLATION_PATTERN = '/^Translation \((.+)\)$/';

    protected const string COLUMN_TRANSLATION_FORMAT = 'Translation (%s)';

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();
        $keys = $this->collectKeys($rows);
        $translationByKeyAndColumn = $this->mapTranslationsByKeyAndColumn($keys, $columns);

        foreach ($rows as $index => $row) {
            $key = $row[static::COLUMN_CODE] ?? '';
            $translationByColumn = $translationByKeyAndColumn[$key] ?? [];

            foreach ($translationByColumn as $column => $translation) {
                $rows[$index][$column] = $translation;
            }
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    protected function collectKeys(array $rows): array
    {
        $keys = array_column($rows, static::COLUMN_CODE);

        return array_values(array_unique(array_filter($keys)));
    }

    /**
     * @param array<string> $keys
     * @param array<string> $columns
     *
     * @return array<string, array<string, string>>
     */
    protected function mapTranslationsByKeyAndColumn(array $keys, array $columns): array
    {
        $localeCodes = $this->extractLocaleCodes($columns);

        if ($keys === [] || $localeCodes === []) {
            return [];
        }

        $translationRows = SpyGlossaryTranslationQuery::create()
            ->joinLocale()
            ->useGlossaryKeyQuery()
                ->filterByKey_In($keys)
            ->endUse()
            ->where('LOWER(Locale.LocaleName) IN ?', $localeCodes)
            ->select([SpyGlossaryKeyTableMap::COL_KEY, SpyLocaleTableMap::COL_LOCALE_NAME, SpyGlossaryTranslationTableMap::COL_VALUE])
            ->find();
        $translationByKeyAndColumn = [];

        foreach ($translationRows as $translationRow) {
            $key = (string)$translationRow[SpyGlossaryKeyTableMap::COL_KEY];
            $column = $this->formatTranslationColumn((string)$translationRow[SpyLocaleTableMap::COL_LOCALE_NAME]);
            $translationByKeyAndColumn[$key][$column] = (string)$translationRow[SpyGlossaryTranslationTableMap::COL_VALUE];
        }

        return $translationByKeyAndColumn;
    }

    protected function formatTranslationColumn(string $localeName): string
    {
        $localeCode = strtoupper(str_replace('_', '-', $localeName));

        return sprintf(static::COLUMN_TRANSLATION_FORMAT, $localeCode);
    }

    /**
     * @param array<string> $columns
     *
     * @return array<string>
     */
    protected function extractLocaleCodes(array $columns): array
    {
        $localeCodes = [];

        foreach ($columns as $column) {
            if (preg_match(static::COLUMN_TRANSLATION_PATTERN, $column, $matches)) {
                $localeCodes[] = strtolower(str_replace('-', '_', $matches[1]));
            }
        }

        return $localeCodes;
    }
}
