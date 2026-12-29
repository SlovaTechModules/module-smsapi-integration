<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Magento\Framework\FlagManager;
use Magento\Framework\Notification\NotifierInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Puts a notice in the admin when an SMSAPI account runs low.
 */
class BalanceAlert
{
    private const FLAG = 'slova_smsapi_low_balance';

    /**
     * @param Config $config
     * @param Account $account
     * @param StoreManagerInterface $storeManager
     * @param NotifierInterface $notifier
     * @param FlagManager $flagManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly Account $account,
        private readonly StoreManagerInterface $storeManager,
        private readonly NotifierInterface $notifier,
        private readonly FlagManager $flagManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Check each account in use; warn once per account until its balance is back above the limit.
     *
     * @return void
     */
    public function check(): void
    {
        $limit = $this->config->getWarnBelow();
        if ($limit <= 0) {
            return;
        }

        $warned = (array) ($this->flagManager->getFlagData(self::FLAG) ?? []);
        $low = [];
        foreach ($this->getAccounts() as $key => $storeId) {
            try {
                $points = $this->account->getPoints($storeId);
            } catch (ApiException $e) {
                $this->logger->warning('Balance not read', ['error' => $e->getErrorCode()]);
                if (in_array($key, $warned, true)) {
                    $low[] = $key;
                }
                continue;
            }
            if ($points >= $limit) {
                continue;
            }
            $low[] = $key;
            if (!in_array($key, $warned, true)) {
                $this->notifier->addMajor(
                    (string) __('Your SMSAPI balance is low: %1 points', round($points, 2)),
                    (string) __('When it runs out, the store can no longer send SMS. Add credit in the SMSAPI customer portal.')
                );
            }
        }

        if ($low !== $warned) {
            $this->flagManager->saveFlag(self::FLAG, $low);
        }
    }

    /**
     * The accounts in use, each with one store that uses it.
     *
     * @return array<string, int>
     */
    private function getAccounts(): array
    {
        $accounts = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            $token = $this->config->getToken($storeId);
            if ($token !== '' && $this->config->isEnabled($storeId)) {
                $accounts[hash('sha256', $this->config->getService($storeId) . $token)] ??= $storeId;
            }
        }

        return $accounts;
    }
}
