<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Communication\Plugin\DataExchange;

use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportSchemaPluginInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * {@inheritDoc}
 *
 * @api
 *
 * @method \Spryker\Zed\Glossary\Business\GlossaryBusinessFactory getBusinessFactory()
 * @method \Spryker\Zed\Glossary\Communication\GlossaryCommunicationFactory getFactory()
 * @method \Spryker\Zed\Glossary\GlossaryConfig getConfig()
 */
class GlossaryCsvSchemaPlugin extends AbstractPlugin implements ImportSchemaPluginInterface, ExportSchemaPluginInterface
{
    /**
     * Type of the glossary CSV import job of the DataExchange engine: one row per glossary key with one translation
     * column per locale.
     */
    protected const string TYPE = 'glossary-csv-import';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getType(): string
    {
        return static::TYPE;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function getImportSteps(): array
    {
        return $this->getBusinessFactory()->createGlossaryImportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function getExportSteps(): array
    {
        return $this->getBusinessFactory()->createGlossaryExportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<int, array<string, string|bool>>
     */
    public function getSchema(): array
    {
        return [
            ['property_name_in_file' => 'Code', 'system_property_name' => 'code', 'is_required' => true],
            ['property_name_in_file' => 'Translation ({locale})', 'system_property_name' => 'translation.{locale}'],
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getExportDataProvider(): ExportDataProviderInterface
    {
        return $this->getBusinessFactory()->createGlossaryExportDataProvider();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return $this->getBusinessFactory()->createGlossaryPlaceholderProvider();
    }
}
