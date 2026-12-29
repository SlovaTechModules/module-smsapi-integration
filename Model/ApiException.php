<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

/**
 * SMSAPI refused a request, or could not be reached.
 */
class ApiException extends \RuntimeException
{
    public const CONNECTION = 'connection';

    /**
     * @param string $errorCode SMSAPI's code, or CONNECTION
     * @param string $message SMSAPI's own text
     */
    public function __construct(private readonly string $errorCode, string $message = '')
    {
        parent::__construct($message);
    }

    /**
     * SMSAPI's code, or CONNECTION when there was no usable answer.
     *
     * @return string
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
