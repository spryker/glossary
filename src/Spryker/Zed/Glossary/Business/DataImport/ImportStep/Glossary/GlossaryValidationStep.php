<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;

class GlossaryValidationStep extends AbstractGlossaryImportStep
{
    protected const int KEY_MAX_LENGTH = 255;

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $storedKeysByNormalizedKey = $this->findStoredKeysByNormalizedKey($this->collectKeys($rows));

        foreach ($rows as $rowNumber => $row) {
            $errorMessages = $this->findRowErrors($row, $propertyNamesInFile, $storedKeysByNormalizedKey);

            if ($errorMessages === []) {
                continue;
            }

            $response->setIsSuccessful(false);

            foreach ($errorMessages as $errorMessage) {
                $response->addError($this->createImportStepError($rowNumber, $errorMessage));
            }

            unset($rows[$rowNumber]);
        }

        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     * @param array<string, array<string, int|string>> $storedKeysByNormalizedKey
     *
     * @return array<string>
     */
    protected function findRowErrors(array $row, array $propertyNamesInFile, array $storedKeysByNormalizedKey): array
    {
        $errorMessages = [];
        $keyErrorMessage = $this->findKeyError($row, $propertyNamesInFile);

        if ($keyErrorMessage !== null) {
            $errorMessages[] = $keyErrorMessage;
        }

        $translationErrorMessage = $this->findMissingTranslationError($row, $storedKeysByNormalizedKey);

        if ($translationErrorMessage !== null) {
            $errorMessages[] = $translationErrorMessage;
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findKeyError(array $row, array $propertyNamesInFile): ?string
    {
        $key = $this->resolveKey($row);
        $fieldName = $propertyNamesInFile[static::COLUMN_CODE] ?? static::COLUMN_CODE;

        if ($key === '') {
            return sprintf('Column \'%s\' has no value for this row. This column cannot be empty, provide a value and try again.', $fieldName);
        }

        if (mb_strlen($key) > static::KEY_MAX_LENGTH) {
            return sprintf(
                'The value \'%s\' in field \'%s\' is not valid because it is longer than %d characters. Expected: a glossary key of at most %d characters. Please update the value.',
                $key,
                $fieldName,
                static::KEY_MAX_LENGTH,
                static::KEY_MAX_LENGTH,
            );
        }

        return null;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, array<string, int|string>> $storedKeysByNormalizedKey
     */
    protected function findMissingTranslationError(array $row, array $storedKeysByNormalizedKey): ?string
    {
        if (isset($storedKeysByNormalizedKey[$this->normalizeKey($this->resolveKey($row))])) {
            return null;
        }

        foreach ($this->extractTranslations($row) as $translation) {
            if (trim($translation) !== '') {
                return null;
            }
        }

        return 'The row has no translation because every translation column is empty. Expected: at least one non-empty translation for a new key. Please update the row.';
    }
}
