<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Business\DataExport\DataProvider\Glossary;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use SprykerTest\Zed\Glossary\GlossaryBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Glossary
 * @group Business
 * @group DataExport
 * @group DataProvider
 * @group Glossary
 * @group GlossaryExportDataProviderTest
 * Add your own group annotations below this line
 */
class GlossaryExportDataProviderTest extends Unit
{
    protected const array COLUMNS = [GlossaryBusinessTester::HEADER_KEY, GlossaryBusinessTester::HEADER_TRANSLATION_EN_US];

    protected GlossaryBusinessTester $tester;

    public function testSeedsOneRowPerKeyAfterTheCursorInIdOrderUpToTheLimit(): void
    {
        // Arrange
        $lastId = $this->tester->findHighestIdGlossaryKey();
        $firstKey = $this->tester->haveGlossaryKey();
        $secondKey = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryKey();

        // Act
        $rows = $this->tester->getGlossaryBusinessFactory()->createGlossaryExportDataProvider()->getBatch($this->createExportDataProviderRequest(2, $lastId));

        // Assert
        $this->assertSame([$firstKey, $secondKey], array_column($rows, GlossaryBusinessTester::HEADER_KEY));
        $this->assertSame('', $rows[0][GlossaryBusinessTester::HEADER_TRANSLATION_EN_US], 'the translation columns are seeded empty');
        $this->assertSame([GlossaryBusinessTester::HEADER_KEY, GlossaryBusinessTester::HEADER_TRANSLATION_EN_US, ExportDataProviderInterface::INTERNAL_COLUMN_CURSOR_ID], array_keys($rows[0]), 'the row carries the key and the cursor, no database id');
        $this->assertGreaterThan($lastId, (int)$rows[0][ExportDataProviderInterface::INTERNAL_COLUMN_CURSOR_ID]);
    }

    public function testReturnsAnEmptyBatchAfterTheLastKey(): void
    {
        // Act
        $rows = $this->tester->getGlossaryBusinessFactory()->createGlossaryExportDataProvider()->getBatch($this->createExportDataProviderRequest(10, $this->tester->findHighestIdGlossaryKey()));

        // Assert
        $this->assertSame([], $rows);
    }

    protected function createExportDataProviderRequest(int $limit, int $cursor): ExportDataProviderRequestTransfer
    {
        return (new ExportDataProviderRequestTransfer())
            ->setColumns(static::COLUMNS)
            ->setLimit($limit)
            ->setCursor($cursor);
    }
}
