<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use SprykerTest\Zed\Glossary\GlossaryBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Glossary
 * @group Business
 * @group DataImport
 * @group ImportStep
 * @group Glossary
 * @group GlossaryValidationStepTest
 * Add your own group annotations below this line
 */
class GlossaryValidationStepTest extends Unit
{
    protected GlossaryBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->resetGlossaryImportStepCaches();
    }

    public function testKeepsTheRowsWithAKeyAndATranslation(): void
    {
        // Arrange
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow('glossary-csv-test.both', 'Hello', 'Hallo'),
            3 => $this->tester->buildGlossaryRow('glossary-csv-test.one', '', 'Hallo'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getErrors());
        $this->assertSame([2, 3], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testRejectsTheRowWithAnEmptyKey(): void
    {
        // Arrange
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow('   ', 'Hello', 'Hallo'),
            3 => $this->tester->buildGlossaryRow('glossary-csv-test.kept', 'Hello', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(2, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertSame(
            "Column 'Code' has no value for this row. This column cannot be empty, provide a value and try again.",
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([3], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testRejectsTheRowWhoseKeyIsLongerThanTheKeyColumn(): void
    {
        // Arrange
        $tooLongKey = str_repeat('k', 256);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow($tooLongKey, 'Hello', ''),
            3 => $this->tester->buildGlossaryRow(str_repeat('k', 255), 'Hello', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            sprintf("The value '%s' in field 'Code' is not valid because it is longer than 255 characters. Expected: a glossary key of at most 255 characters. Please update the value.", $tooLongKey),
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([3], array_keys($importStepRequestTransfer->getRows()), 'a key of exactly 255 characters is kept');
    }

    public function testRejectsANewKeyWithoutATranslationAndKeepsAStoredOne(): void
    {
        // Arrange
        $storedKey = $this->tester->haveGlossaryKey();
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow('glossary-csv-test.empty', '', ''),
            3 => $this->tester->buildGlossaryRow('glossary-csv-test.blank', '   ', ''),
            4 => $this->tester->buildGlossaryRow('glossary-csv-test.kept', '', 'Hallo'),
            5 => $this->tester->buildGlossaryRow(strtoupper($storedKey), '', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame([2, 3], $this->getErrorRowNumbers($response), 'a translation of spaces only counts as empty');
        $this->assertSame(
            'The row has no translation because every translation column is empty. Expected: at least one non-empty translation for a new key. Please update the row.',
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([4, 5], array_keys($importStepRequestTransfer->getRows()), 'a stored key keeps its translations with empty cells, whatever the case of the key');
    }

    public function testReportsEveryErrorOfARowAndRejectsTheRowOnce(): void
    {
        // Arrange
        $tooLongKey = str_repeat('k', 256);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow('', '', ''),
            3 => $this->tester->buildGlossaryRow($tooLongKey, '   ', ''),
            4 => $this->tester->buildGlossaryRow('glossary-csv-test.kept', 'Hello', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame([2, 2, 3, 3], $this->getErrorRowNumbers($response), 'a row with an invalid key and no translation gets both errors');
        $this->assertStringStartsWith("Column 'Code' has no value for this row.", (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringStartsWith('The row has no translation', (string)$response->getErrors()->offsetGet(1)->getErrorMessage());
        $this->assertStringContainsString('is longer than 255 characters', (string)$response->getErrors()->offsetGet(2)->getErrorMessage());
        $this->assertStringStartsWith('The row has no translation', (string)$response->getErrors()->offsetGet(3)->getErrorMessage());
        $this->assertSame([4], array_keys($importStepRequestTransfer->getRows()), 'a row is removed once, whatever the number of its errors');
    }

    protected function executeStep(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        return $this->tester->getGlossaryBusinessFactory()->createGlossaryValidationStep()->executeBatch($importStepRequestTransfer);
    }

    /**
     * @return array<int>
     */
    protected function getErrorRowNumbers(ImportStepResponseTransfer $response): array
    {
        $rowNumbers = [];

        foreach ($response->getErrors() as $importStepErrorTransfer) {
            $rowNumbers[] = $importStepErrorTransfer->getCsvRowNumberOrFail();
        }

        return $rowNumbers;
    }
}
