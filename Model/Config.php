<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The module's settings.
 */
class Config
{
    private const XML_PATH = 'slova_smsapi/general/';
    private const XML_PATH_WARN_BELOW = 'slova_smsapi/balance/warn_below';
    private const XML_PATH_STORE_COUNTRY = 'general/country/default';

    /**
     * The country of each SMSAPI site; smsapi.com serves many.
     */
    private const COUNTRIES = ['ro' => 'RO', 'pl' => 'PL', 'bg' => 'BG'];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Whether messages may leave the store.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('enabled', $storeId);
    }

    /**
     * The SMSAPI site of the account: ro, pl, bg or com.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getService(?int $storeId = null): string
    {
        return $this->value('service', $storeId);
    }

    /**
     * The API token, decrypted; empty when none is set.
     *
     * The stored value arrives encrypted: config.xml declares no backend model for it, or Magento would
     * decrypt it by itself in some scopes and this would decrypt it twice.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getToken(?int $storeId = null): string
    {
        $stored = $this->value('token', $storeId);

        return $stored === '' ? '' : trim($this->encryptor->decrypt($stored));
    }

    /**
     * The sender name; empty = the default one of the account.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getSender(?int $storeId = null): string
    {
        return $this->value('sender', $storeId);
    }

    /**
     * The country (ISO code) of phone numbers written without a country code.
     *
     * The one in the settings, else the country of the account, else (smsapi.com) the default one of the store.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getCountryId(?int $storeId = null): string
    {
        return $this->value('country', $storeId)
            ?: self::COUNTRIES[$this->getService($storeId)]
            ?? (string) $this->scopeConfig->getValue(
                self::XML_PATH_STORE_COUNTRY,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
    }

    /**
     * Whether letters outside the SMS alphabet are replaced.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isReplaceDiacritics(?int $storeId = null): bool
    {
        return $this->flag('remove_diacritics', $storeId);
    }

    /**
     * Whether SMSAPI only checks the messages, without delivery.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isTestMode(?int $storeId = null): bool
    {
        return $this->flag('test_mode', $storeId);
    }

    /**
     * The balance under which the merchant is warned; 0 = never.
     *
     * @return float
     */
    public function getWarnBelow(): float
    {
        return max(0.0, (float) $this->scopeConfig->getValue(self::XML_PATH_WARN_BELOW));
    }

    /**
     * One text setting of the account group.
     *
     * @param string $field
     * @param int|null $storeId
     * @return string
     */
    private function value(string $field, ?int $storeId): string
    {
        return trim(
            (string) $this->scopeConfig->getValue(self::XML_PATH . $field, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    /**
     * One yes/no setting of the account group.
     *
     * @param string $field
     * @param int|null $storeId
     * @return bool
     */
    private function flag(string $field, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH . $field, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
