<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\Config;

class ConfigTest extends TestCase
{
    #[DataProvider('countries')]
    public function testCountryOfLocalNumbers(string $service, ?string $chosen, ?string $ofTheStore, string $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['slova_smsapi/general/service', 'store', 3, $service],
            ['slova_smsapi/general/country', 'store', 3, $chosen],
            ['general/country/default', 'store', 3, $ofTheStore],
        ]);

        self::assertSame(
            $expected,
            (new Config($scopeConfig, $this->createStub(EncryptorInterface::class)))->getCountryId(3)
        );
    }

    public static function countries(): array
    {
        return [
            'the country of the account' => ['pl', null, 'US', 'PL'],
            'smsapi.com: the country of the store' => ['com', null, 'GR', 'GR'],
            'the chosen one goes first' => ['ro', 'HU', 'RO', 'HU'],
            'the chosen one goes first on smsapi.com too' => ['com', 'DE', 'GR', 'DE'],
            'none known' => ['com', '', null, ''],
        ];
    }
}
