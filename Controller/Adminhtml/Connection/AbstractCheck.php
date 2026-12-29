<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Controller\Adminhtml\Connection;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What both checks of the settings page share: the permission, the store whose settings count, the answer.
 */
abstract class AbstractCheck extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Slova_Smsapi::config';

    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Context $context, protected readonly StoreManagerInterface $storeManager)
    {
        parent::__construct($context);
    }

    /**
     * A store of the website open in the settings page; 0 = the default settings.
     *
     * @return int
     */
    protected function getStoreId(): int
    {
        $websiteId = $this->getRequest()->getParam('website');
        if (!$websiteId) {
            return 0;
        }

        return (int) $this->storeManager->getWebsite($websiteId)->getDefaultStore()?->getId();
    }

    /**
     * The answer for the page.
     *
     * @param bool $success
     * @param string $message
     * @return Json
     */
    protected function answer(bool $success, string $message): Json
    {
        /** @var Json $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        return $result->setData(['success' => $success, 'message' => $message]);
    }
}
