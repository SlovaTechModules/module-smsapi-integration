<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Magento\Framework\HTTP\Client\CurlFactory;

/**
 * The HTTP calls to SMSAPI.
 */
class Connection
{
    /**
     * A customer may be waiting for the code in the SMS: two tries must end in a few seconds.
     */
    private const CONNECT_TIMEOUT = 4;
    private const TIMEOUT = 7;

    /**
     * SMSAPI's answer to an idx it has already seen.
     */
    private const ERROR_DUPLICATE = '53';

    /**
     * @param CurlFactory $curlFactory
     * @param array $hosts Service => addresses, the first one tried first
     */
    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly array $hosts = []
    ) {
    }

    /**
     * Send one message; when SMSAPI does not answer, try once more, on the backup address if there is one.
     *
     * The message carries its own id (idx) and the second try asks SMSAPI to refuse an id it already has. So
     * a message that did get through the first time, with the answer lost, does not reach the customer twice.
     *
     * @param string $service
     * @param string $token
     * @param array $params
     * @return array The message as SMSAPI lists it: id, points, status, parts
     * @throws ApiException
     */
    public function sendSms(string $service, string $token, array $params): array
    {
        $params += ['format' => 'json', 'encoding' => 'utf-8', 'idx' => bin2hex(random_bytes(12))];
        $hosts = $this->getHosts($service);

        try {
            $answer = $this->request($hosts[0] . '/sms.do', $token, $params);
        } catch (ApiException $e) {
            if ($e->getErrorCode() === self::ERROR_DUPLICATE) {
                return [];
            }
            if ($e->getErrorCode() !== ApiException::CONNECTION) {
                throw $e;
            }
            try {
                $answer = $this->request(end($hosts) . '/sms.do', $token, $params + ['check_idx' => 1]);
            } catch (ApiException $second) {
                if ($second->getErrorCode() !== self::ERROR_DUPLICATE) {
                    throw $second;
                }
                return [];
            }
        }

        $message = $answer['list'][0] ?? null;
        if (!is_array($message)) {
            throw new ApiException(ApiException::CONNECTION, 'The answer has no message in it.');
        }
        if (!empty($message['error'])) {
            throw new ApiException((string) $message['error'], (string) ($message['message'] ?? ''));
        }

        return $message;
    }

    /**
     * Read something from the account.
     *
     * @param string $service
     * @param string $token
     * @param string $path
     * @return array
     * @throws ApiException
     */
    public function get(string $service, string $token, string $path): array
    {
        return $this->request($this->getHosts($service)[0] . $path, $token);
    }

    /**
     * One call; the decoded answer, or an exception with SMSAPI's code.
     *
     * @param string $url
     * @param string $token
     * @param array|null $params Null = GET
     * @return array
     * @throws ApiException
     */
    private function request(string $url, string $token, ?array $params = null): array
    {
        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT);
        $curl->setOption(CURLOPT_TIMEOUT, self::TIMEOUT);
        $curl->addHeader('Authorization', 'Bearer ' . $token);
        try {
            $params === null ? $curl->get($url) : $curl->post($url, $params);
        } catch (\Exception $e) {
            throw new ApiException(ApiException::CONNECTION, $e->getMessage());
        }

        $status = (int) $curl->getStatus();
        $answer = json_decode((string) $curl->getBody(), true);
        if ($status >= 500 || !is_array($answer)) {
            throw new ApiException(ApiException::CONNECTION, 'HTTP ' . $status);
        }
        if ($status >= 400 || !empty($answer['error'])) {
            // sms.do answers 200 with a number; the newer calls answer 401 or 403 with a word.
            $code = match ($status) {
                401 => '101',
                403 => '401',
                default => (string) ($answer['error'] ?? $status),
            };
            throw new ApiException($code, (string) ($answer['message'] ?? ''));
        }

        return $answer;
    }

    /**
     * The addresses of one SMSAPI site.
     *
     * @param string $service
     * @return string[]
     * @throws ApiException
     */
    private function getHosts(string $service): array
    {
        $hosts = array_values($this->hosts[$service] ?? []);
        if (!$hosts) {
            throw new ApiException(ApiException::CONNECTION, 'No address for the SMSAPI site "' . $service . '".');
        }

        return $hosts;
    }
}
