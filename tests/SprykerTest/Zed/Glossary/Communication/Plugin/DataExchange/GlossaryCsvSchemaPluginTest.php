<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Glossary\Communication\Plugin\DataExchange;

use Codeception\Test\Unit;
use Spryker\Zed\Glossary\Business\DataExport\DataProvider\Glossary\GlossaryExportDataProvider;
use Spryker\Zed\Glossary\Business\DataExport\ExportStep\Glossary\GlossaryTranslationExportStep;
use Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary\GlossaryKeyStep;
use Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary\GlossaryTranslationStep;
use Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary\GlossaryValidationStep;
use Spryker\Zed\Glossary\Communication\Plugin\DataExchange\GlossaryCsvSchemaPlugin;
use SprykerTest\Zed\Glossary\GlossaryCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Glossary
 * @group Communication
 * @group Plugin
 * @group DataExchange
 * @group GlossaryCsvSchemaPluginTest
 * Add your own group annotations below this line
 */
class GlossaryCsvSchemaPluginTest extends Unit
{
    protected const string TYPE = 'glossary-csv-import';

    protected const string PLACEHOLDER_LOCALE = 'locale';

    protected GlossaryCommunicationTester $tester;

    public function testHasTheGlossaryCsvImportType(): void
    {
        // Arrange
        $plugin = new GlossaryCsvSchemaPlugin();

        // Act
        $type = $plugin->getType();

        // Assert
        $this->assertSame(static::TYPE, $type);
    }

    public function testSchemaIsTheKeyColumnFollowedByOneTranslationColumnPerLocale(): void
    {
        // Arrange
        $plugin = new GlossaryCsvSchemaPlugin();

        // Act
        $schema = $plugin->getSchema();

        // Assert
        $this->assertSame(
            [
                ['property_name_in_file' => 'Code', 'system_property_name' => 'code', 'is_required' => true],
                ['property_name_in_file' => 'Translation ({locale})', 'system_property_name' => 'translation.{locale}'],
            ],
            $schema,
        );
    }

    public function testImportStepsAreValidationThenKeysThenTranslations(): void
    {
        // Act
        $steps = (new GlossaryCsvSchemaPlugin())->getImportSteps();

        // Assert
        $this->assertSame(
            [GlossaryValidationStep::class, GlossaryKeyStep::class, GlossaryTranslationStep::class],
            array_map(static fn (object $step): string => $step::class, $steps),
        );
    }

    public function testExportIsSeededByKeyAndFilledByTheTranslationStep(): void
    {
        // Arrange
        $plugin = new GlossaryCsvSchemaPlugin();

        // Act
        $exportSteps = $plugin->getExportSteps();

        // Assert
        $this->assertInstanceOf(GlossaryExportDataProvider::class, $plugin->getExportDataProvider());
        $this->assertSame([GlossaryTranslationExportStep::class], array_map(static fn (object $step): string => $step::class, $exportSteps));
    }

    public function testPlaceholderProviderListsTheLocalesOfTheShopAsColumnValues(): void
    {
        // Act
        $placeholderValues = (new GlossaryCsvSchemaPlugin())->getPlaceholderProvider()->getPlaceholderValues();

        // Assert
        $this->assertSame([static::PLACEHOLDER_LOCALE], array_keys($placeholderValues));
        $this->assertContains('EN-US', $placeholderValues[static::PLACEHOLDER_LOCALE]);
        $this->assertContains('DE-DE', $placeholderValues[static::PLACEHOLDER_LOCALE]);
    }
}
