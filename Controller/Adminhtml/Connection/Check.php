<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Controller\Adminhtml\Connection;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Store\Model\StoreManagerInterface;
use Slova\Smsapi\Model\Account;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\ErrorMessage;

/**
 * "Check Connection": the balance and the sender names. Sends nothing.
 */
class Check extends AbstractCheck
{
    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param Account $account
     * @param ErrorMessage $errorMessage
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        private readonly Account $account,
        private readonly ErrorMessage $errorMessage
    ) {
        parent::__construct($context, $storeManager);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Json
    {
        $storeId = $this->getStoreId();
        try {
            $points = $this->account->getPoints($storeId);
        } catch (ApiException $e) {
            return $this->answer(false, (string) $this->errorMessage->get($e->getErrorCode(), $e->getMessage()));
        }

        $lines = [(string) __('Connected. Balance: %1 points.', round($points, 2))];
        try {
            $senders = $this->account->getActiveSenders($storeId);
            $lines[] = $senders
                ? (string) __('Active sender names: %1', implode(', ', $senders))
                : (string) __('No sender name of your own yet: messages leave with the default one of the account.');
        } catch (ApiException) {
            $lines[] = (string) __('The token may not read the sender names.');
        }

        return $this->answer(true, implode("\n", $lines));
    }
}
