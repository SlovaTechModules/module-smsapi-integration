<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Api;

use Slova\Smsapi\Api\Data\SmsResultInterface;

/**
 * Sends one SMS through the store's SMSAPI account.
 *
 * @api
 */
interface SmsSenderInterface
{
    /**
     * Send one SMS. Never throws: the result says whether SMSAPI took the message, and if not, why.
     *
     * @param string $phone International (+40..., 0040..., 40...) or local number
     * @param string $message
     * @param int|null $storeId Whose settings to use; the current store when null
     * @param string|null $countryId Country (ISO code, such as DE) of a number written without a country code, for
     *     example the one of the order address; the one in the settings when null
     * @param string|null $messageId Your own id of the message (letters and digits, at most 255), for a safe second try:
     *     SMSAPI does not send a message whose id it already got in the last 24 hours; the result says it was sent
     * @return \Slova\Smsapi\Api\Data\SmsResultInterface
     */
    public function send(
        string $phone,
        string $message,
        ?int $storeId = null,
        ?string $countryId = null,
        ?string $messageId = null
    ): SmsResultInterface;
}
