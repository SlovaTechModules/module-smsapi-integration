<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Psr\Log\LoggerInterface;
use Slova\Smsapi\Api\Data\SmsResultInterface;
use Slova\Smsapi\Api\SmsSenderInterface;

/**
 * @inheritdoc
 */
class SmsSender implements SmsSenderInterface
{
    /**
     * @param Config $config
     * @param Connection $connection
     * @param PhoneNumber $phoneNumber
     * @param MessageText $messageText
     * @param ErrorMessage $errorMessage
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly Connection $connection,
        private readonly PhoneNumber $phoneNumber,
        private readonly MessageText $messageText,
        private readonly ErrorMessage $errorMessage,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritdoc
     */
    public function send(
        string $phone,
        string $message,
        ?int $storeId = null,
        ?string $countryId = null,
        ?string $messageId = null
    ): SmsResultInterface {
        try {
            return $this->deliver($phone, $message, $storeId, $countryId, $messageId);
        } catch (ApiException $e) {
            return $this->failure($phone, $e->getErrorCode(), $e->getMessage());
        } catch (\Throwable $e) {
            return $this->failure($phone, 'internal', $e->getMessage());
        }
    }

    /**
     * Check the settings and the number, then hand the message to SMSAPI.
     *
     * @param string $phone
     * @param string $message
     * @param int|null $storeId
     * @param string|null $countryId
     * @param string|null $messageId
     * @return SmsResultInterface
     * @throws ApiException
     */
    private function deliver(
        string $phone,
        string $message,
        ?int $storeId,
        ?string $countryId,
        ?string $messageId
    ): SmsResultInterface {
        if (!$this->config->isEnabled($storeId)) {
            return $this->failure($phone, 'disabled');
        }
        $token = $this->config->getToken($storeId);
        if ($token === '') {
            return $this->failure($phone, 'no_token');
        }
        $number = $this->phoneNumber->toInternational($phone, $countryId ?: $this->config->getCountryId($storeId));
        if ($number === null) {
            return $this->failure($phone, 'invalid_phone');
        }

        $params = [
            'to' => $number,
            'message' => $this->config->isReplaceDiacritics($storeId)
                ? $this->messageText->simplify($message)
                : $message,
        ];
        if ($messageId !== null) {
            $params += ['idx' => $messageId, 'check_idx' => 1];
        }
        $sender = $this->config->getSender($storeId);
        if ($sender !== '') {
            $params['from'] = $sender;
        }
        $testMode = $this->config->isTestMode($storeId);
        if ($testMode) {
            $params['test'] = 1;
        }

        $sent = $this->connection->sendSms($this->config->getService($storeId), $token, $params);
        $result = new SmsResult(
            isset($sent['id']) ? (string) $sent['id'] : null,
            isset($sent['points']) ? (float) $sent['points'] : null
        );
        // The text is never logged: it may hold a login code.
        $this->logger->info($testMode ? 'SMS checked in test mode, not delivered' : 'SMS sent', [
            'to' => $this->phoneNumber->mask($number),
            'id' => $result->getMessageId(),
            'points' => $result->getPoints(),
            'parts' => $sent['parts'] ?? null,
        ]);

        return $result;
    }

    /**
     * Log the failure and describe it.
     *
     * @param string $phone
     * @param string $code
     * @param string $original
     * @return SmsResultInterface
     */
    private function failure(string $phone, string $code, string $original = ''): SmsResultInterface
    {
        $this->logger->warning('SMS not sent', [
            'to' => $this->phoneNumber->mask($phone),
            'error' => $code,
            'message' => $original,
        ]);

        return new SmsResult(null, null, $code, (string) $this->errorMessage->get($code, $original));
    }
}
