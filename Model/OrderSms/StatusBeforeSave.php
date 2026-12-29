<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;

/**
 * The status the database had for an order just before it was saved.
 *
 * The order object does not know it for sure: its original data stay those of the moment it was loaded, however often
 * it is saved after that, and an order placed in the same request has none.
 */
class StatusBeforeSave
{
    /**
     * @var \WeakMap<Order, string>
     */
    private \WeakMap $statuses;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
        $this->statuses = new \WeakMap();
    }

    /**
     * Read and keep it. To be called before the save.
     *
     * @param Order $order
     * @return void
     */
    public function remember(Order $order): void
    {
        $orderId = (int) $order->getEntityId();
        $this->statuses[$order] = $orderId === 0 ? '' : $this->read($orderId);
    }

    /**
     * The status before the last save; empty for an order that was just created.
     *
     * @param Order $order
     * @return string
     */
    public function get(Order $order): string
    {
        return $this->statuses[$order] ?? '';
    }

    /**
     * The status in the database.
     *
     * @param int $orderId
     * @return string
     */
    private function read(int $orderId): string
    {
        $connection = $this->resource->getConnection('sales');

        return (string) $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName('sales_order', 'sales'), 'status')
                ->where('entity_id = ?', $orderId)
        );
    }
}
