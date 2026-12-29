<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Slova\Smsapi\Api\Data\SmsResultInterface;

/**
 * @inheritdoc
 */
class SmsResult implements SmsResultInterface
{
    /**
     * @param string|null $messageId
     * @param float|null $points
     * @param string|null $errorCode Null = sent
     * @param string|null $errorMessage
     */
    public function __construct(
        private readonly ?string $messageId = null,
        private readonly ?float $points = null,
        private readonly ?string $errorCode = null,
        private readonly ?string $errorMessage = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function isSent(): bool
    {
        return $this->errorCode === null;
    }

    /**
     * @inheritdoc
     */
    public function getMessageId(): ?string
    {
        return $this->messageId;
    }

    /**
     * @inheritdoc
     */
    public function getPoints(): ?float
    {
        return $this->points;
    }

    /**
     * @inheritdoc
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @inheritdoc
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
