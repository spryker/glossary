<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Codeception\Test\Unit;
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
 * @group GlossaryKeyStepTest
 * Add your own group annotations below this line
 */
class GlossaryKeyStepTest extends Unit
{
    protected GlossaryBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->resetGlossaryImportStepCaches();
    }

    public function testCreatesTheKeysOfTheBatchThatDoNotExistAndLeavesTheExistingOnes(): void
    {
        // Arrange
        $existingKey = $this->tester->haveGlossaryKey();
        $idExistingKey = $this->tester->findIdGlossaryKey($existingKey);
        $newKey = uniqid('glossary-csv-test.new-', true);

        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($existingKey, 'Existing', ''),
            3 => $this->tester->buildGlossaryRow(sprintf(' %s ', $newKey), 'New', ''),
            4 => $this->tester->buildGlossaryRow($newKey, 'New again', ''),
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getPublishEvents(), 'the translation step publishes the keys');
        $this->assertSame(1, $this->tester->countGlossaryKeys($newKey), 'a repeated and padded key is created once');
        $this->assertSame($idExistingKey, $this->tester->findIdGlossaryKey($existingKey));
    }

    public function testRejectsAKeyThatDiffersFromTheStoredKeyOnlyInCaseAndNamesTheStoredSpelling(): void
    {
        // Arrange
        $storedKey = $this->tester->haveGlossaryKey(uniqid('Glossary-CSV-Test.Mixed-', true));
        $idStoredKey = $this->tester->findIdGlossaryKey($storedKey);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow(strtolower($storedKey), 'Lower', ''),
            3 => $this->tester->buildGlossaryRow($storedKey, 'Exact', ''),
        ]);

        // Act
        $response = $this->tester->getGlossaryBusinessFactory()->createGlossaryKeyStep()->executeBatch($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(2, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertStringContainsString(sprintf("is already written as '%s'", $storedKey), (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([3], array_keys($importStepRequestTransfer->getRows()), 'the rejected row is kept from the translation step');
        $this->assertSame(1, $this->tester->countGlossaryKeys($storedKey), 'no second key is created');
        $this->assertSame($idStoredKey, $this->tester->findIdGlossaryKey($storedKey));
    }

    public function testRejectsASecondSpellingOfANewKeyInTheBatchAndCreatesTheFirstOne(): void
    {
        // Arrange
        $newKey = uniqid('Glossary-CSV-Test.New-', true);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->tester->buildGlossaryRow($newKey, 'First', ''),
            3 => $this->tester->buildGlossaryRow(strtoupper($newKey), 'Upper', ''),
            4 => $this->tester->buildGlossaryRow($newKey, 'Again', ''),
        ]);

        // Act
        $response = $this->tester->getGlossaryBusinessFactory()->createGlossaryKeyStep()->executeBatch($importStepRequestTransfer);

        // Assert
        $this->assertSame([3], array_map(static fn ($error) => $error->getCsvRowNumber(), $response->getErrors()->getArrayCopy()));
        $this->assertStringContainsString(sprintf("is already written as '%s'", $newKey), (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([2, 4], array_keys($importStepRequestTransfer->getRows()));
        $this->assertSame(1, $this->tester->countGlossaryKeys($newKey));
    }

    public function testCreatesNothingForABatchWithoutKeys(): void
    {
        // Arrange
        $idHighestKey = $this->tester->findHighestIdGlossaryKey();

        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow('', 'No key', ''),
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame($idHighestKey, $this->tester->findHighestIdGlossaryKey());
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function executeStep(array $rows): ImportStepResponseTransfer
    {
        return $this->tester->getGlossaryBusinessFactory()->createGlossaryKeyStep()->executeBatch($this->tester->createImportStepRequest($rows));
    }
}
