<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Glossary;

use Codeception\Actor;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Glossary\Persistence\Map\SpyGlossaryKeyTableMap;
use Orm\Zed\Glossary\Persistence\SpyGlossaryKey;
use Orm\Zed\Glossary\Persistence\SpyGlossaryKeyQuery;
use Orm\Zed\Glossary\Persistence\SpyGlossaryTranslation;
use Orm\Zed\Glossary\Persistence\SpyGlossaryTranslationQuery;
use Spryker\Zed\Glossary\Business\GlossaryBusinessFactory;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = null)
 *
 * @SuppressWarnings(\SprykerTest\Zed\Glossary\PHPMD)
 */
class GlossaryBusinessTester extends Actor
{
    use _generated\GlossaryBusinessTesterActions;

    /**
     * @uses \Spryker\Zed\Glossary\Communication\Plugin\DataExchange\GlossaryCsvSchemaPlugin::TYPE
     */
    public const string IMPORT_TYPE_GLOSSARY_CSV = 'glossary-csv-import';

    public const string COLUMN_KEY = 'code';

    public const string COLUMN_TRANSLATION_EN_US = 'translation.en_us';

    public const string COLUMN_TRANSLATION_DE_DE = 'translation.de_de';

    public const string HEADER_KEY = 'Code';

    public const string HEADER_TRANSLATION_EN_US = 'Translation (EN-US)';

    public const string HEADER_TRANSLATION_DE_DE = 'Translation (DE-DE)';

    public const string LOCALE_EN_US = 'en_US';

    public const string LOCALE_DE_DE = 'de_DE';

    public const array PROPERTY_NAMES_IN_FILE = [
        self::COLUMN_KEY => self::HEADER_KEY,
        self::COLUMN_TRANSLATION_EN_US => self::HEADER_TRANSLATION_EN_US,
        self::COLUMN_TRANSLATION_DE_DE => self::HEADER_TRANSLATION_DE_DE,
    ];

    protected const string KEY_PREFIX = 'glossary-csv-test.';

    protected const string HEADER_TRANSLATION_PATTERN = '/^Translation \((.+)\)$/';

    protected const string COLUMN_TRANSLATION_PATTERN = 'translation.%s';

    public function getGlossaryBusinessFactory(): GlossaryBusinessFactory
    {
        /** @var \Spryker\Zed\Glossary\Business\GlossaryBusinessFactory $factory */
        $factory = $this->getFactory();

        return $factory;
    }

    /**
     * The import steps keep their lookups in static batch caches; a test starts with empty ones, as a batch does.
     */
    public function resetGlossaryImportStepCaches(): void
    {
        $this->getGlossaryBusinessFactory()->createGlossaryKeyStep()->resetCache();
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     */
    public function createImportStepRequest(
        array $rows,
        array $propertyNamesInFile = self::PROPERTY_NAMES_IN_FILE,
        string $importType = self::IMPORT_TYPE_GLOSSARY_CSV,
    ): ImportStepRequestTransfer {
        return (new ImportStepRequestTransfer())
            ->setImportType($importType)
            ->setRows($rows)
            ->setPropertyNamesInFile($propertyNamesInFile);
    }

    /**
     * @return array<string, string>
     */
    public function buildGlossaryRow(string $key, string $translationEnUs, string $translationDeDe): array
    {
        return [
            static::COLUMN_KEY => $key,
            static::COLUMN_TRANSLATION_EN_US => $translationEnUs,
            static::COLUMN_TRANSLATION_DE_DE => $translationDeDe,
        ];
    }

    public function haveGlossaryKey(?string $key = null): string
    {
        $key ??= uniqid(static::KEY_PREFIX, true);
        (new SpyGlossaryKey())->setKey($key)->save();

        return $key;
    }

    public function haveGlossaryTranslation(string $key, string $localeName, string $value, bool $isActive = true): void
    {
        (new SpyGlossaryTranslation())
            ->setFkGlossaryKey($this->findIdGlossaryKey($key))
            ->setFkLocale($this->getIdLocale($localeName))
            ->setValue($value)
            ->setIsActive($isActive)
            ->save();
    }

    public function findIdGlossaryKey(string $key): int
    {
        return $this->getLocator()->glossary()->facade()->getKeyIdentifier($key);
    }

    public function findHighestIdGlossaryKey(): int
    {
        return (int)SpyGlossaryKeyQuery::create()->orderByIdGlossaryKey('DESC')->select([SpyGlossaryKeyTableMap::COL_ID_GLOSSARY_KEY])->findOne();
    }

    public function countGlossaryKeys(string $key): int
    {
        return SpyGlossaryKeyQuery::create()->filterByKey($key)->count();
    }

    public function countGlossaryTranslations(string $key): int
    {
        return SpyGlossaryTranslationQuery::create()->useGlossaryKeyQuery()->filterByKey($key)->endUse()->count();
    }

    public function findGlossaryTranslation(string $key, string $localeName): ?string
    {
        return SpyGlossaryTranslationQuery::create()
            ->useGlossaryKeyQuery()
                ->filterByKey($key)
            ->endUse()
            ->filterByFkLocale($this->getIdLocale($localeName))
            ->findOne()
            ?->getValue();
    }

    public function isGlossaryTranslationActive(string $key, string $localeName): ?bool
    {
        return SpyGlossaryTranslationQuery::create()
            ->useGlossaryKeyQuery()
                ->filterByKey($key)
            ->endUse()
            ->filterByFkLocale($this->getIdLocale($localeName))
            ->findOne()
            ?->getIsActive();
    }

    public function getIdLocale(string $localeName): int
    {
        return $this->getLocator()->locale()->facade()->getLocale($localeName)->getIdLocaleOrFail();
    }

    /**
     * Reads a fixture the way `CsvHeaderMapper` does: `Key` maps to `key`, `Translation (EN-US)` to `translation.en_us`,
     * the rows are keyed by their line number in the file.
     *
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>}
     */
    public function loadGlossaryFixture(string $fileName): array
    {
        $handle = fopen(codecept_data_dir($fileName), 'r');
        $this->assertNotFalse($handle);
        $headers = fgetcsv($handle);
        $this->assertIsArray($headers);
        $forwardMap = [];

        foreach ($headers as $header) {
            $forwardMap[$header] = $this->mapGlossaryHeader((string)$header);
        }

        $rows = [];
        $rowNumber = 1;

        while (($rawRow = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $row = [];

            foreach (array_combine($headers, $rawRow) as $header => $value) {
                $row[$forwardMap[$header]] = (string)$value;
            }

            $rows[$rowNumber] = $row;
        }

        fclose($handle);

        return [$rows, array_flip($forwardMap)];
    }

    protected function mapGlossaryHeader(string $header): string
    {
        if ($header === static::HEADER_KEY) {
            return static::COLUMN_KEY;
        }

        $this->assertMatchesRegularExpression(static::HEADER_TRANSLATION_PATTERN, $header, sprintf('Header "%s" of the fixture is not part of the glossary schema', $header));
        preg_match(static::HEADER_TRANSLATION_PATTERN, $header, $matches);

        return sprintf(static::COLUMN_TRANSLATION_PATTERN, strtolower(str_replace('-', '_', $matches[1])));
    }
}
