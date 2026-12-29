<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Api\Data;

/**
 * What SMSAPI answered to one message.
 *
 * @api
 */
interface SmsResultInterface
{
    /**
     * Whether SMSAPI took the message for delivery.
     *
     * @return bool
     */
    public function isSent(): bool;

    /**
     * The id of the message at SMSAPI.
     *
     * @return string|null
     */
    public function getMessageId(): ?string;

    /**
     * What the message cost, in SMSAPI points.
     *
     * @return float|null
     */
    public function getPoints(): ?float;

    /**
     * SMSAPI's error code, or one of the module's own: disabled, no_token, invalid_phone, connection.
     *
     * @return string|null
     */
    public function getErrorCode(): ?string;

    /**
     * Why the message was not sent, for the merchant, in the language of the store.
     *
     * @return string|null
     */
    public function getErrorMessage(): ?string;
}
