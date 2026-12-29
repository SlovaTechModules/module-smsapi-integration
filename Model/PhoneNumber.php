<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber as ParsedNumber;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Brings phone numbers to the form SMSAPI wants: country code and number, digits only.
 *
 * Every country has its own rules for the digits written only inside it (0 in Romania, 06 in Hungary, 8 in
 * Kazakhstan, none in Poland, a 0 that stays in Ivory Coast), so they come from Google's libphonenumber.
 */
class PhoneNumber
{
    /**
     * Without a known country, shorter numbers are taken for local ones and refused.
     */
    private const MIN_INTERNATIONAL_DIGITS = 11;

    /**
     * The international number, or null when the text is not a phone number.
     *
     * @param string $phone
     * @param string $countryId ISO code, for numbers written without a country code; empty = refuse those
     * @return string|null
     */
    public function toInternational(string $phone, string $countryId): ?string
    {
        // Letters are valid in American numbers (1-800-FLOWERS), but in a customer's number they are a mistake.
        if (preg_match('/^[^\p{L}]+$/u', $phone) !== 1) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $best = null;
        $bestRank = 0;
        foreach ($this->read($util, $phone, strtoupper($countryId)) as $number) {
            $rank = $this->rank($util, $number);
            if ($rank > $bestRank) {
                $best = $number;
                $bestRank = $rank;
            }
        }

        return $best === null ? null : $best->getCountryCode() . $util->getNationalSignificantNumber($best);
    }

    /**
     * The number with only its last digits readable, for the log.
     *
     * @param string $phone
     * @return string
     */
    public function mask(string $phone): string
    {
        return str_repeat('*', max(0, strlen($phone) - 4)) . substr($phone, -4);
    }

    /**
     * What the text can mean, the likeliest first: 9123456789 is a mobile in India, not a number with India's 91.
     *
     * @param PhoneNumberUtil $util
     * @param string $phone
     * @param string $countryId
     * @return ParsedNumber[]
     */
    private function read(PhoneNumberUtil $util, string $phone, string $countryId): array
    {
        $digits = PhoneNumberUtil::normalizeDigitsOnly($phone);
        $texts = [$phone];
        if (str_starts_with($digits, '00')) {
            $texts[] = '+' . substr($digits, 2);
        } elseif (strlen($digits) >= self::MIN_INTERNATIONAL_DIGITS) {
            $texts[] = '+' . $digits;
        }

        $numbers = [];
        foreach ($texts as $text) {
            try {
                $numbers[] = $util->parse($text, $countryId ?: null);
            } catch (NumberParseException) {
                continue;
            }
        }

        return $numbers;
    }

    /**
     * How good a reading is for an SMS; 0 = not a phone number.
     *
     * A mobile goes before a landline: 4915123456789 is a German mobile, not a landline in Leer (0491).
     * The last ones have the right length in a range the library does not know yet: SMSAPI decides about them.
     *
     * @param PhoneNumberUtil $util
     * @param ParsedNumber $number
     * @return int
     */
    private function rank(PhoneNumberUtil $util, ParsedNumber $number): int
    {
        return match ($util->getNumberType($number)) {
            PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE => 3,
            PhoneNumberType::UNKNOWN => $util->isPossibleNumber($number) ? 1 : 0,
            default => 2,
        };
    }
}
