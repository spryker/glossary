<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Codeception\Test\Unit;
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
 * @group GlossaryImportFlowTest
 * Add your own group annotations below this line
 */
class GlossaryImportFlowTest extends Unit
{
    protected const string FIXTURE_EXAMPLE = 'glossary-example.csv';

    protected const string FIXTURE_NEGATIVE_EXAMPLE = 'glossary-negative-example.csv';

    protected const string KEY_GREETING = 'glossary-csv-example.greeting';

    protected const string KEY_FAREWELL = 'glossary-csv-example.farewell';

    protected const string KEY_CART_EMPTY = 'glossary-csv-example.cart.empty';

    protected const string KEY_CART_TOTAL = 'glossary-csv-example.cart.total';

    protected GlossaryBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->resetGlossaryImportStepCaches();
    }

    public function testImportsTheExampleFile(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadGlossaryFixture(static::FIXTURE_EXAMPLE);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame('Hi', $this->tester->findGlossaryTranslation(static::KEY_GREETING, GlossaryBusinessTester::LOCALE_EN_US), 'row 4 repeats the key of row 2, the last row wins');
        $this->assertNull($this->tester->findGlossaryTranslation(static::KEY_GREETING, GlossaryBusinessTester::LOCALE_DE_DE), 'the empty cell of row 4 clears the translation of row 2, the last row wins');
        $this->assertSame('Goodbye', $this->tester->findGlossaryTranslation(static::KEY_FAREWELL, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertNull($this->tester->findGlossaryTranslation(static::KEY_FAREWELL, GlossaryBusinessTester::LOCALE_DE_DE), 'an empty cell creates no translation');
        $this->assertSame('Your cart is empty, add a product to continue', $this->tester->findGlossaryTranslation(static::KEY_CART_EMPTY, GlossaryBusinessTester::LOCALE_EN_US), 'a quoted translation with a comma is kept as one value');
        $this->assertSame('Dein Warenkorb ist leer, füge ein Produkt hinzu', $this->tester->findGlossaryTranslation(static::KEY_CART_EMPTY, GlossaryBusinessTester::LOCALE_DE_DE));
        $this->assertSame('Total amount including VAT', $this->tester->findGlossaryTranslation(static::KEY_CART_TOTAL, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertSame('Gesamtbetrag inkl. MwSt.', $this->tester->findGlossaryTranslation(static::KEY_CART_TOTAL, GlossaryBusinessTester::LOCALE_DE_DE));
    }

    public function testASecondImportUpdatesTheTranslationsAndCreatesNoSecondKey(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadGlossaryFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);

        // Act
        $errorsByRow = $this->runImport([2 => $this->tester->buildGlossaryRow(static::KEY_FAREWELL, 'Bye', 'Tschüss')], $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame(1, $this->tester->countGlossaryKeys(static::KEY_FAREWELL));
        $this->assertSame('Bye', $this->tester->findGlossaryTranslation(static::KEY_FAREWELL, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertSame('Tschüss', $this->tester->findGlossaryTranslation(static::KEY_FAREWELL, GlossaryBusinessTester::LOCALE_DE_DE));
    }

    /**
     * @dataProvider negativeRowDataProvider
     */
    public function testRejectsEveryRowOfTheNegativeExampleFile(int $rowNumber, string $expectedErrorFragment): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadGlossaryFixture(static::FIXTURE_NEGATIVE_EXAMPLE);
        $idHighestKey = $this->tester->findHighestIdGlossaryKey();

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame(array_keys($rows), array_keys($errorsByRow), 'every row of the negative example is rejected');
        $this->assertStringContainsString($expectedErrorFragment, implode("\n", $errorsByRow[$rowNumber]));
        $this->assertSame($idHighestKey, $this->tester->findHighestIdGlossaryKey(), 'nothing is written for a rejected row');
    }

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function negativeRowDataProvider(): array
    {
        return [
            'row 2: empty key' => [2, "Column 'Code' has no value for this row. This column cannot be empty, provide a value and try again."],
            'row 3: key longer than 255 characters' => [3, 'is not valid because it is longer than 255 characters'],
            'row 4: no translation' => [4, 'The row has no translation because every translation column is empty'],
            'row 5: translations of spaces only' => [5, 'The row has no translation because every translation column is empty'],
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<int, array<string>> Row number => error messages
     */
    protected function runImport(array $rows, array $propertyNamesInFile): array
    {
        $importStepRequestTransfer = $this->tester->createImportStepRequest($rows, $propertyNamesInFile);
        $errorsByRow = [];

        foreach ($this->tester->getGlossaryBusinessFactory()->createGlossaryImportSteps() as $step) {
            foreach ($step->executeBatch($importStepRequestTransfer)->getErrors() as $importStepErrorTransfer) {
                $errorsByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
            }
        }

        ksort($errorsByRow);

        return $errorsByRow;
    }
}
