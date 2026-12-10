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
 * @group GlossaryTranslationStepTest
 * Add your own group annotations below this line
 */
class GlossaryTranslationStepTest extends Unit
{
    /**
     * @uses \Spryker\Shared\GlossaryStorage\GlossaryStorageConfig::GLOSSARY_KEY_PUBLISH_WRITE
     */
    protected const string GLOSSARY_KEY_PUBLISH_WRITE = 'Glossary.key.publish';

    protected GlossaryBusinessTester $tester;

    protected function _before(): void
    {
        $this->tester->resetGlossaryImportStepCaches();
    }

    public function testCreatesATranslationForEveryFilledCellAndAnEmptyCellDeactivatesTheTranslation(): void
    {
        // Arrange
        $key = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_DE_DE, 'Alt');

        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($key, 'New', ''),
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame('New', $this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertSame('', $this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_DE_DE));
        $this->assertFalse($this->tester->isGlossaryTranslationActive($key, GlossaryBusinessTester::LOCALE_DE_DE), 'an empty cell keeps the row inactive, as the Back Office does, so the storage writer unpublishes it');
        $this->assertCount(1, $response->getPublishEvents(), 'the key is published once for the created and the deactivated translation');
    }

    public function testAFilledCellActivatesAnInactiveTranslationAgain(): void
    {
        // Arrange
        $key = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_DE_DE, '', false);

        // Act
        $emptyAgainResponse = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($key, '', ''),
        ]);
        $filledResponse = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($key, '', 'Neu'),
        ]);

        // Assert
        $this->assertCount(0, $emptyAgainResponse->getPublishEvents(), 'a translation emptied in the Back Office is not changed again');
        $this->assertSame('Neu', $this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_DE_DE));
        $this->assertTrue($this->tester->isGlossaryTranslationActive($key, GlossaryBusinessTester::LOCALE_DE_DE));
        $this->assertCount(1, $filledResponse->getPublishEvents());
    }

    public function testUpdatesAnExistingTranslation(): void
    {
        // Arrange
        $key = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_EN_US, 'Old');

        // Act
        $this->executeStep([
            2 => $this->tester->buildGlossaryRow($key, 'Updated', ''),
        ]);

        // Assert
        $this->assertSame('Updated', $this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertSame(1, $this->tester->countGlossaryTranslations($key));
    }

    public function testTheLastRowOfARepeatedKeyWins(): void
    {
        // Arrange
        $key = $this->tester->haveGlossaryKey();

        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($key, 'First', 'Erste'),
            3 => $this->tester->buildGlossaryRow($key, 'Last', ''),
        ]);

        // Assert
        $this->assertSame('Last', $this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_EN_US));
        $this->assertNull($this->tester->findGlossaryTranslation($key, GlossaryBusinessTester::LOCALE_DE_DE), 'the empty cell of the last row wins over the value of the first row');
        $this->assertSame(1, $this->tester->countGlossaryTranslations($key), 'a repeated key inserts no second translation');
        $this->assertCount(1, $response->getPublishEvents(), 'a key is published once per batch');
    }

    public function testPublishesOnlyTheKeysWhoseTranslationChanged(): void
    {
        // Arrange
        $changedKey = $this->tester->haveGlossaryKey();
        $createdKey = $this->tester->haveGlossaryKey();
        $unchangedKey = $this->tester->haveGlossaryKey();
        $this->tester->haveGlossaryTranslation($changedKey, GlossaryBusinessTester::LOCALE_EN_US, 'Old');
        $this->tester->haveGlossaryTranslation($unchangedKey, GlossaryBusinessTester::LOCALE_EN_US, 'Same');

        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow($changedKey, 'New', ''),
            3 => $this->tester->buildGlossaryRow($createdKey, '', 'Zwei'),
            4 => $this->tester->buildGlossaryRow($unchangedKey, 'Same', ''),
        ]);

        // Assert
        $publishEvents = $response->getPublishEvents()->getArrayCopy();
        $this->assertCount(2, $publishEvents, 'a key whose translations did not change is not published');
        $this->assertSame(static::GLOSSARY_KEY_PUBLISH_WRITE, $publishEvents[0]->getEventName());
        $this->assertSame(
            [$this->tester->findIdGlossaryKey($changedKey), $this->tester->findIdGlossaryKey($createdKey)],
            [$publishEvents[0]->getEntityId(), $publishEvents[1]->getEntityId()],
        );
    }

    public function testIgnoresARowWhoseKeyDoesNotExist(): void
    {
        // Act
        $response = $this->executeStep([
            2 => $this->tester->buildGlossaryRow(uniqid('glossary-csv-test.missing-', true), 'Lost', ''),
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getPublishEvents());
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function executeStep(array $rows): ImportStepResponseTransfer
    {
        return $this->tester->getGlossaryBusinessFactory()->createGlossaryTranslationStep()->executeBatch($this->tester->createImportStepRequest($rows));
    }
}
