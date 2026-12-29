<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\Phrase;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use Magento\Sales\Model\Order\Status\HistoryFactory;
use Psr\Log\LoggerInterface;

/**
 * Tells the shop, in the comments of the order, what was sent to the customer or why it was not.
 *
 * The comment is saved on its own: saving the whole order again could overwrite what somebody else just changed.
 */
class HistoryNote
{
    /**
     * @param HistoryFactory $historyFactory
     * @param OrderStatusHistoryRepositoryInterface $historyRepository
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly HistoryFactory $historyFactory,
        private readonly OrderStatusHistoryRepositoryInterface $historyRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * SMSAPI took the message.
     *
     * @param Order $order
     * @param string $text
     * @param bool $testMode
     * @return void
     */
    public function sent(Order $order, string $text, bool $testMode): void
    {
        $comment = $testMode
            ? __('Test Mode: this SMS was not delivered. "%1"', $text)
            : __('SMS sent to the customer: "%1"', $text);
        $this->add($order, $comment, !$testMode);
    }

    /**
     * The message could not be sent, and it is not tried again.
     *
     * @param Order $order
     * @param string $reason
     * @return void
     */
    public function failed(Order $order, string $reason): void
    {
        $this->add($order, __('No SMS was sent to the customer. %1', $reason), false);
    }

    /**
     * Save a comment. One that cannot be saved is no reason to fail.
     *
     * @param Order $order
     * @param Phrase $comment
     * @param bool $isNotified
     * @return void
     */
    private function add(Order $order, Phrase $comment, bool $isNotified): void
    {
        try {
            $history = $this->historyFactory->create();
            $history->setParentId((int) $order->getEntityId())
                ->setEntityName(Order::ENTITY)
                ->setStatus($order->getStatus())
                ->setComment((string) $comment)
                ->setIsVisibleOnFront(0)
                ->setIsCustomerNotified($isNotified ? 1 : History::CUSTOMER_NOTIFICATION_NOT_APPLICABLE);
            $this->historyRepository->save($history);
        } catch (\Throwable $e) {
            $this->logger->warning('The SMS comment of an order was not saved', ['message' => $e->getMessage()]);
        }
    }
}
