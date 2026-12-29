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
use Slova\Smsapi\Api\SmsSenderInterface;
use Slova\Smsapi\Model\Config;

/**
 * "Send a Test SMS", to the number the merchant typed.
 */
class TestSms extends AbstractCheck
{
    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param SmsSenderInterface $smsSender
     * @param Config $config
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        private readonly SmsSenderInterface $smsSender,
        private readonly Config $config
    ) {
        parent::__construct($context, $storeManager);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Json
    {
        $storeId = $this->getStoreId();
        $result = $this->smsSender->send(
            (string) $this->getRequest()->getParam('phone'),
            (string) __('Test message from your Magento store. SMS sending works.'),
            $storeId
        );
        if (!$result->isSent()) {
            return $this->answer(false, (string) $result->getErrorMessage());
        }

        return $this->answer(
            true,
            $this->config->isTestMode($storeId)
                ? (string) __('SMSAPI accepted the message. Test Mode is on, so nothing was delivered.')
                : (string) __('Sent. Cost: %1 points.', (string) $result->getPoints())
        );
    }
}
