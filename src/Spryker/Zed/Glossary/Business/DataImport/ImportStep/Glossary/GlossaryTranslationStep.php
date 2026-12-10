<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Glossary\Business\DataImport\ImportStep\Glossary;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Glossary\Persistence\SpyGlossaryTranslation;
use Orm\Zed\Glossary\Persistence\SpyGlossaryTranslationQuery;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class GlossaryTranslationStep extends AbstractGlossaryImportStep
{
    use ActiveRecordBatchProcessorTrait;

    /**
     * @uses \Spryker\Shared\GlossaryStorage\GlossaryStorageConfig::GLOSSARY_KEY_PUBLISH_WRITE
     */
    protected const string GLOSSARY_KEY_PUBLISH_WRITE = 'Glossary.key.publish';

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $storedKeysByNormalizedKey = $this->findStoredKeysByNormalizedKey($this->collectKeys($rows));
        $translationByKeyAndLocale = $this->foldTranslations($rows, $storedKeysByNormalizedKey, $this->getLocaleIdsByLocaleCode());
        $translationEntities = $this->findTranslationEntitiesByKeyAndLocale(array_keys($translationByKeyAndLocale));
        $changedGlossaryKeyIds = [];

        foreach ($translationByKeyAndLocale as $idGlossaryKey => $translationByLocale) {
            foreach ($translationByLocale as $idLocale => $translation) {
                $translationEntity = $translationEntities[$idGlossaryKey][$idLocale] ?? null;

                if ($translation === '' && $translationEntity === null) {
                    continue;
                }

                $translationEntity ??= (new SpyGlossaryTranslation())->setFkGlossaryKey($idGlossaryKey)->setFkLocale($idLocale);
                $translationEntity->setValue($translation)->setIsActive($translation !== '');

                if (!$translationEntity->isModified()) {
                    continue;
                }

                $this->persist($translationEntity);
                $changedGlossaryKeyIds[$idGlossaryKey] = $idGlossaryKey;
            }
        }

        if ($changedGlossaryKeyIds === []) {
            return $response;
        }

        $this->commit();

        foreach ($changedGlossaryKeyIds as $idGlossaryKey) {
            $response->addPublishEvent((new ImportPublishEventTransfer())->setEventName(static::GLOSSARY_KEY_PUBLISH_WRITE)->setEntityId($idGlossaryKey));
        }

        return $response;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, array<string, int|string>> $storedKeysByNormalizedKey
     * @param array<string, int> $idLocaleByLocaleCode
     *
     * @return array<int, array<int, string>> Key id => locale id => translation
     */
    protected function foldTranslations(array $rows, array $storedKeysByNormalizedKey, array $idLocaleByLocaleCode): array
    {
        $translationByKeyAndLocale = [];

        foreach ($rows as $row) {
            $idGlossaryKey = $storedKeysByNormalizedKey[$this->normalizeKey($this->resolveKey($row))][static::STORED_KEY_ID] ?? null;

            if ($idGlossaryKey === null) {
                continue;
            }

            foreach ($this->extractTranslations($row) as $localeCode => $translation) {
                if (!isset($idLocaleByLocaleCode[$localeCode])) {
                    continue;
                }

                $translationByKeyAndLocale[(int)$idGlossaryKey][$idLocaleByLocaleCode[$localeCode]] = trim($translation) === '' ? '' : $translation;
            }
        }

        return $translationByKeyAndLocale;
    }

    /**
     * @param array<int> $glossaryKeyIds
     *
     * @return array<int, array<int, \Orm\Zed\Glossary\Persistence\SpyGlossaryTranslation>> Key id => locale id => entity
     */
    protected function findTranslationEntitiesByKeyAndLocale(array $glossaryKeyIds): array
    {
        if ($glossaryKeyIds === []) {
            return [];
        }

        $translationEntitiesByKeyAndLocale = [];

        foreach (SpyGlossaryTranslationQuery::create()->filterByFkGlossaryKey_In($glossaryKeyIds)->find() as $translationEntity) {
            $translationEntitiesByKeyAndLocale[$translationEntity->getFkGlossaryKey()][$translationEntity->getFkLocale()] = $translationEntity;
        }

        return $translationEntitiesByKeyAndLocale;
    }
}
