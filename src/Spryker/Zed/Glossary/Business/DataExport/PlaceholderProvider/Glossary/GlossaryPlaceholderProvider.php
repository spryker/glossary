<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataExport\PlaceholderProvider\Glossary;

use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\Glossary\Dependency\Facade\GlossaryToLocaleInterface;

class GlossaryPlaceholderProvider implements ColumnPlaceholderProviderInterface
{
    protected const string PLACEHOLDER_LOCALE = 'locale';

    public function __construct(
        protected GlossaryToLocaleInterface $localeFacade,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, array<string>>
     */
    public function getPlaceholderValues(): array
    {
        $locales = [];

        foreach ($this->localeFacade->getAvailableLocales() as $localeName) {
            $locales[] = strtoupper(str_replace('_', '-', $localeName));
        }

        return [static::PLACEHOLDER_LOCALE => $locales];
    }
}
