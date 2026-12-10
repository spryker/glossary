<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Glossary\Persistence\SpyGlossaryKey;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class GlossaryKeyStep extends AbstractGlossaryImportStep
{
    use ActiveRecordBatchProcessorTrait;

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $storedKeysByNormalizedKey = $this->findStoredKeysByNormalizedKey($this->collectKeys($rows));
        $newKeysByNormalizedKey = [];

        foreach ($rows as $rowNumber => $row) {
            $key = $this->resolveKey($row);
            $normalizedKey = $this->normalizeKey($key);
            $spelling = (string)($storedKeysByNormalizedKey[$normalizedKey][static::STORED_KEY_SPELLING] ?? $newKeysByNormalizedKey[$normalizedKey] ?? $key);

            if ($spelling !== $key) {
                $response->setIsSuccessful(false)->addError($this->createImportStepError($rowNumber, $this->buildSpellingError($key, $spelling, $propertyNamesInFile)));
                unset($rows[$rowNumber]);

                continue;
            }

            if ($key !== '' && !isset($storedKeysByNormalizedKey[$normalizedKey])) {
                $newKeysByNormalizedKey[$normalizedKey] = $key;
            }
        }

        $this->createKeys($newKeysByNormalizedKey);
        $this->resetCache();
        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function buildSpellingError(string $key, string $spelling, array $propertyNamesInFile): string
    {
        return sprintf(
            'The value \'%s\' in field \'%s\' is not valid because the key is already written as \'%s\' in the shop or earlier in this file, and keys match regardless of case. Expected: the spelling \'%s\'. Please update the value.',
            $key,
            $propertyNamesInFile[static::COLUMN_CODE] ?? static::COLUMN_CODE,
            $spelling,
            $spelling,
        );
    }

    /**
     * @param array<string, string> $keys
     */
    protected function createKeys(array $keys): void
    {
        if ($keys === []) {
            return;
        }

        foreach ($keys as $key) {
            $this->persist((new SpyGlossaryKey())->setKey($key)->setIsActive(true));
        }

        $this->commit();
    }
}
