<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Generated\Shared\Transfer\ImportStepErrorTransfer;
use Orm\Zed\Glossary\Persistence\Map\SpyGlossaryKeyTableMap;
use Orm\Zed\Glossary\Persistence\SpyGlossaryKeyQuery;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use Spryker\Zed\Glossary\Dependency\Facade\GlossaryToLocaleInterface;

abstract class AbstractGlossaryImportStep implements ImportStepInterface, CacheResettableImportStepInterface
{
    protected const string COLUMN_CODE = 'code';

    protected const string TRANSLATION_COLUMN_PATTERN = '/^translation\.(.+)$/';

    protected const string STORED_KEY_ID = 'id';

    protected const string STORED_KEY_SPELLING = 'key';

    /**
     * @var array<string, array<string, int|string>|null>
     */
    protected static array $storedKeyCache = [];

    /**
     * @var array<int, string>|null
     */
    protected static ?array $localeCache = null;

    public function __construct(
        protected GlossaryToLocaleInterface $localeFacade,
    ) {
    }

    public function resetCache(): void
    {
        static::$storedKeyCache = [];
        static::$localeCache = null;
    }

    protected function createImportStepError(int $csvRowNumber, string $errorMessage): ImportStepErrorTransfer
    {
        return (new ImportStepErrorTransfer())
            ->setCsvRowNumber($csvRowNumber)
            ->setErrorMessage($errorMessage);
    }

    /**
     * @param array<string, string> $row
     */
    protected function resolveKey(array $row): string
    {
        return trim($row[static::COLUMN_CODE] ?? '');
    }

    protected function normalizeKey(string $key): string
    {
        return mb_strtolower($key);
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    protected function collectKeys(array $rows): array
    {
        $keys = [];

        foreach ($rows as $row) {
            $key = $this->resolveKey($row);

            if ($key !== '') {
                $keys[$key] = $key;
            }
        }

        return array_values($keys);
    }

    /**
     * @param array<string> $keys
     *
     * @return array<string, array<string, int|string>>
     */
    protected function findStoredKeysByNormalizedKey(array $keys): array
    {
        $normalizedKeys = $this->normalizeKeys($keys);
        $uncachedKeys = $this->filterUncachedKeys($normalizedKeys);

        if ($uncachedKeys !== []) {
            $this->loadStoredKeys($uncachedKeys);
        }

        $cachedKeysOfBatch = array_intersect_key(static::$storedKeyCache, array_flip($normalizedKeys));

        return array_filter($cachedKeysOfBatch);
    }

    /**
     * @param array<string> $keys
     *
     * @return array<string>
     */
    protected function normalizeKeys(array $keys): array
    {
        $normalizedKeys = [];

        foreach ($keys as $key) {
            $normalizedKey = $this->normalizeKey($key);
            $normalizedKeys[$normalizedKey] = $normalizedKey;
        }

        return array_values($normalizedKeys);
    }

    /**
     * @param array<string> $normalizedKeys
     *
     * @return array<string>
     */
    protected function filterUncachedKeys(array $normalizedKeys): array
    {
        $uncachedKeys = [];

        foreach ($normalizedKeys as $normalizedKey) {
            if (!array_key_exists($normalizedKey, static::$storedKeyCache)) {
                $uncachedKeys[] = $normalizedKey;
            }
        }

        return $uncachedKeys;
    }

    /**
     * @param array<string> $normalizedKeys
     */
    protected function loadStoredKeys(array $normalizedKeys): void
    {
        foreach ($normalizedKeys as $normalizedKey) {
            static::$storedKeyCache[$normalizedKey] = null;
        }

        $storedKeyRows = SpyGlossaryKeyQuery::create()
            ->where('LOWER(SpyGlossaryKey.Key) IN ?', $normalizedKeys)
            ->select([SpyGlossaryKeyTableMap::COL_ID_GLOSSARY_KEY, SpyGlossaryKeyTableMap::COL_KEY])
            ->find();

        foreach ($storedKeyRows as $storedKeyRow) {
            static::$storedKeyCache[$this->normalizeKey((string)$storedKeyRow[SpyGlossaryKeyTableMap::COL_KEY])] = [
                static::STORED_KEY_ID => (int)$storedKeyRow[SpyGlossaryKeyTableMap::COL_ID_GLOSSARY_KEY],
                static::STORED_KEY_SPELLING => (string)$storedKeyRow[SpyGlossaryKeyTableMap::COL_KEY],
            ];
        }
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    protected function extractTranslations(array $row): array
    {
        $translations = [];

        foreach ($row as $column => $value) {
            if (preg_match(static::TRANSLATION_COLUMN_PATTERN, $column, $matches)) {
                $translations[$matches[1]] = $value;
            }
        }

        return $translations;
    }

    /**
     * @return array<int, string>
     */
    protected function getLocales(): array
    {
        if (static::$localeCache === null) {
            static::$localeCache = $this->localeFacade->getAvailableLocales();
        }

        return static::$localeCache;
    }

    /**
     * @return array<string, int>
     */
    protected function getLocaleIdsByLocaleCode(): array
    {
        $localeIds = [];

        foreach ($this->getLocales() as $idLocale => $localeName) {
            $localeIds[strtolower($localeName)] = $idLocale;
        }

        return $localeIds;
    }
}
