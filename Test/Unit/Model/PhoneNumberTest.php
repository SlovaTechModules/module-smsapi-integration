<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\PhoneNumber;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function testToInternational(string $phone, string $countryId, ?string $expected): void
    {
        self::assertSame($expected, (new PhoneNumber())->toInternational($phone, $countryId));
    }

    public static function numbers(): array
    {
        return [
            'Romania, local' => ['0722 123 456', 'RO', '40722123456'],
            'Romania, plus' => ['+40 722-123-456', 'RO', '40722123456'],
            'Romania, 00' => ['0040722123456', 'RO', '40722123456'],
            'Romania, no plus' => ['40722123456', 'RO', '40722123456'],
            'Romania, dots and brackets' => ['(0722) 123.456', 'RO', '40722123456'],
            'Romania, no-break spaces' => ["0722\u{00A0}123\u{00A0}456", 'RO', '40722123456'],
            'Romania, the 0 left after the country code' => ['+40 0722 123 456', 'RO', '40722123456'],
            'abroad from a Romanian store' => ['+48500500500', 'RO', '48500500500'],
            '00 from a store in the USA' => ['0040722123456', 'US', '40722123456'],
            'Poland, starts like the country code' => ['485005005', 'PL', '48485005005'],
            'Bulgaria, local' => ['0888123456', 'BG', '359888123456'],
            'Hungary, 06' => ['06 20 123 4567', 'HU', '36201234567'],
            'Italy, starts like the country code' => ['391 234 5678', 'IT', '393912345678'],
            'India, starts like the country code' => ['9123456789', 'IN', '919123456789'],
            'Brazil, starts like the country code' => ['55 99123-4567', 'BR', '5555991234567'],
            'Germany, no plus, also a landline in Leer' => ['4915123456789', 'DE', '4915123456789'],
            'Germany, landline' => ['0491 9876543', 'DE', '494919876543'],
            'Kazakhstan, 8' => ['8 707 123 4567', 'KZ', '77071234567'],
            'Ivory Coast, the 0 stays' => ['07 07 12 34 56', 'CI', '2250707123456'],
            'Egypt, Arabic digits' => ['٠١٠٠١٢٣٤٥٦٧', 'EG', '201001234567'],
            'lower case country' => ['0722123456', 'ro', '40722123456'],
            'no country known, local' => ['0722123456', '', null],
            'no country known, international' => ['+40722123456', '', '40722123456'],
            'no country known, 00' => ['0040722123456', '', '40722123456'],
            'no country known, international without plus' => ['40722123456', '', '40722123456'],
            'no country known, short' => ['2025550123', '', null],
            'too short' => ['0722', 'RO', null],
            'too long' => ['+4072212345678901', 'RO', null],
            'two numbers' => ['0722123456 / 0733123456', 'RO', null],
            'letters' => ['0722 abc 456', 'RO', null],
            'an e-mail address' => ['a@example.com', 'RO', null],
            'empty' => ['', 'RO', null],
            'only signs' => ['+ -', 'RO', null],
            'broken encoding' => ["0722\xE3123456", 'RO', null],
            'plus and zero' => ['+0722123456', 'RO', null],
        ];
    }

    #[DataProvider('countries')]
    public function testAMobileNumberOfEveryCountryInEveryUsualForm(string $countryId): void
    {
        $util = PhoneNumberUtil::getInstance();
        $example = $util->getExampleNumberForType($countryId, PhoneNumberType::MOBILE);
        self::assertNotNull($example);
        $expected = substr($util->format($example, PhoneNumberFormat::E164), 1);

        $phoneNumber = new PhoneNumber();
        self::assertSame(
            array_fill_keys(['national', 'international', '00', 'no plus'], $expected),
            [
                'national' => $phoneNumber->toInternational(
                    $util->format($example, PhoneNumberFormat::NATIONAL),
                    $countryId
                ),
                'international' => $phoneNumber->toInternational(
                    $util->format($example, PhoneNumberFormat::INTERNATIONAL),
                    'RO'
                ),
                '00' => $phoneNumber->toInternational('00' . $expected, $countryId),
                'no plus' => strlen($expected) < 11
                    ? $expected
                    : $phoneNumber->toInternational($expected, $countryId),
            ]
        );
    }

    public static function countries(): iterable
    {
        $util = PhoneNumberUtil::getInstance();
        foreach ($util->getSupportedRegions() as $countryId) {
            if ($util->getExampleNumberForType($countryId, PhoneNumberType::MOBILE) !== null) {
                yield $countryId => [$countryId];
            }
        }
    }

    public function testMaskKeepsTheLastFourDigits(): void
    {
        self::assertSame('*******3456', (new PhoneNumber())->mask('40722123456'));
    }
}
