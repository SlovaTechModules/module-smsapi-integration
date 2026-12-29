<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Magento\Framework\Phrase;

/**
 * Tells the merchant what to do about an error, instead of a number.
 */
class ErrorMessage
{
    /**
     * The text for one error code.
     *
     * @param string $code
     * @param string $original SMSAPI's own text, for codes not explained here
     * @return Phrase
     */
    public function get(string $code, string $original = ''): Phrase
    {
        return match ($code) {
            'disabled' => __('SMS sending is switched off in the SMSAPI settings.'),
            'no_token' => __('No API token is set in the SMSAPI settings.'),
            'invalid_phone' => __('This is not a valid phone number. If it has no country code, check that Country of Local Numbers is the right one.'),
            '13' => __('This is not a valid mobile phone number, or it is on the blacklist of the SMSAPI account.'),
            ApiException::CONNECTION => __('SMSAPI could not be reached: %1', $original),
            '11', '12' => __('The message is empty or too long.'),
            '14' => __('The sender name is not active in the SMSAPI account.'),
            '52' => __('Too many messages to the same number in one minute.'),
            '57', '59' => __('The number is on the blacklist or the opt-out list of the SMSAPI account.'),
            '94' => __('The SMSAPI account may not send messages with links. Ask SMSAPI to allow them.'),
            '98' => __('The SMSAPI account is still limited: it can send only to the phone number it was opened with. Ask SMSAPI to activate it.'),
            '101', '102' => __('SMSAPI does not accept the token. Check the token and the site of the account.'),
            '103' => __('The SMSAPI account has no credit left.'),
            '105' => __('SMSAPI refuses the address of this server. Add it to the IP filter of the account, or switch the filter off.'),
            '110', '401' => __('The token has no permission for this. Create one with access to SMS, sender names and profile.'),
            '112' => __('The SMSAPI account may not send to this country.'),
            default => __('SMSAPI error %1: %2', $code, $original),
        };
    }
}
