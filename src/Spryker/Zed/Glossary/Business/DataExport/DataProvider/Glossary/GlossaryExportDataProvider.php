<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataExport\DataProvider\Glossary;

use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Orm\Zed\Glossary\Persistence\Map\SpyGlossaryKeyTableMap;
use Orm\Zed\Glossary\Persistence\SpyGlossaryKeyQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;

class GlossaryExportDataProvider implements ExportDataProviderInterface
{
    protected const string COLUMN_CODE = 'Code';

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function getBatch(ExportDataProviderRequestTransfer $exportDataProviderRequestTransfer): array
    {
        $emptyRow = array_fill_keys($exportDataProviderRequestTransfer->getColumns(), '');
        $seedRows = [];
        $glossaryKeyRows = SpyGlossaryKeyQuery::create()
            ->filterByIdGlossaryKey($exportDataProviderRequestTransfer->getCursorOrFail(), Criteria::GREATER_THAN)
            ->orderByIdGlossaryKey()
            ->limit($exportDataProviderRequestTransfer->getLimitOrFail())
            ->select([SpyGlossaryKeyTableMap::COL_ID_GLOSSARY_KEY, SpyGlossaryKeyTableMap::COL_KEY])
            ->find();

        foreach ($glossaryKeyRows as $glossaryKeyRow) {
            $row = $emptyRow;
            $row[static::COLUMN_CODE] = (string)$glossaryKeyRow[SpyGlossaryKeyTableMap::COL_KEY];
            $row[static::INTERNAL_COLUMN_CURSOR_ID] = (string)$glossaryKeyRow[SpyGlossaryKeyTableMap::COL_ID_GLOSSARY_KEY];
            $seedRows[] = $row;
        }

        return $seedRows;
    }
}
