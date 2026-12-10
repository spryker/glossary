<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Business\DataExport\ExportStep\Glossary;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use SprykerTest\Zed\Glossary\GlossaryBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Glossary
 * @group Business
 * @group DataExport
 * @group ExportStep
 * @group Glossary
 * @group GlossaryTranslationExportStepTest
 * Add your own group annotations below this line
 */
class GlossaryTranslationExportStepTest extends Unit
{
    protected const array COLUMNS = [GlossaryBusinessTester::HEADER_KEY, GlossaryBusinessTester::HEADER_TRANSLATION_EN_US];

    protected GlossaryBusinessTester $tester;

    public function testFillsTheRequestedTranslationColumnsOfEverySeededKey(): void
    {
        // Arrange
        $translatedKey = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryTranslation($translatedKey, GlossaryBusinessTester::LOCALE_EN_US, 'Hello');
        $this->tester->haveGlossaryTranslation($translatedKey, GlossaryBusinessTester::LOCALE_DE_DE, 'Hallo');
        $untranslatedKey = $this->tester->haveGlossaryKey();

        // Act
        $exportedRows = $this->executeStep([$this->buildSeedRow($translatedKey), $this->buildSeedRow($untranslatedKey)]);

        // Assert
        $this->assertSame('Hello', $exportedRows[0][GlossaryBusinessTester::HEADER_TRANSLATION_EN_US]);
        $this->assertArrayNotHasKey(GlossaryBusinessTester::HEADER_TRANSLATION_DE_DE, $exportedRows[0], 'a column the job does not request is left out');
        $this->assertSame('', $exportedRows[1][GlossaryBusinessTester::HEADER_TRANSLATION_EN_US], 'a key without translation keeps the empty cell');
        $this->assertSame($untranslatedKey, $exportedRows[1][GlossaryBusinessTester::HEADER_KEY]);
    }

    public function testLeavesABatchWithoutKeyRowsUntouched(): void
    {
        // Arrange
        $rows = [];

        // Act
        $exportedRows = $this->executeStep($rows);

        // Assert
        $this->assertSame([], $exportedRows);
    }

    /**
     * @return array<string, string>
     */
    protected function buildSeedRow(string $key): array
    {
        $row = array_fill_keys(static::COLUMNS, '');
        $row[GlossaryBusinessTester::HEADER_KEY] = $key;

        return $row;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<int, array<string, string>>
     */
    protected function executeStep(array $rows): array
    {
        return $this->tester->getGlossaryBusinessFactory()->createGlossaryTranslationExportStep()->exportRows(
            (new ExportStepRequestTransfer())->setRows($rows)->setColumns(static::COLUMNS),
        );
    }
}
