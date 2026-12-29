<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

/**
 * Reads the balance and the sender names of the SMSAPI account.
 */
class Account
{
    /**
     * @param Config $config
     * @param Connection $connection
     */
    public function __construct(
        private readonly Config $config,
        private readonly Connection $connection
    ) {
    }

    /**
     * The credit left, in points.
     *
     * @param int|null $storeId
     * @return float
     * @throws ApiException
     */
    public function getPoints(?int $storeId = null): float
    {
        return (float) ($this->read('/profile', $storeId)['points'] ?? 0);
    }

    /**
     * The sender names that can be used now.
     *
     * @param int|null $storeId
     * @return string[]
     * @throws ApiException
     */
    public function getActiveSenders(?int $storeId = null): array
    {
        $names = [];
        foreach ($this->read('/sms/sendernames', $storeId)['collection'] ?? [] as $sender) {
            if (($sender['status'] ?? '') === 'ACTIVE') {
                $names[] = (string) ($sender['sender'] ?? '');
            }
        }

        return array_values(array_filter($names));
    }

    /**
     * One read with the saved token.
     *
     * @param string $path
     * @param int|null $storeId
     * @return array
     * @throws ApiException
     */
    private function read(string $path, ?int $storeId): array
    {
        $token = $this->config->getToken($storeId);
        if ($token === '') {
            throw new ApiException('no_token');
        }

        return $this->connection->get($this->config->getService($storeId), $token, $path);
    }
}
