<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The list of SMS about orders: what has to be sent and what was.
 *
 * An SMS is written down in the same transaction as the order change, so there is none for a change that was rolled
 * back. The table takes one row per order and event, and a row has to be claimed before it is sent: the same SMS
 * never leaves twice, whoever saves the order and however often.
 */
class Outbox
{
    public const TABLE = 'slova_smsapi_order_sms';

    public const NEW_ORDER = 'new_order';
    public const SHIPMENT = 'shipment';
    public const STATUS = 'status';

    public const PENDING = 'pending';
    public const SENDING = 'sending';
    public const SENT = 'sent';
    public const SKIPPED = 'skipped';
    public const FAILED = 'failed';

    /**
     * Seconds after which an SMS is not worth sending any more, e.g. when cron did not run for days.
     */
    private const TOO_OLD = 86400;

    /**
     * Seconds after which a claimed SMS is taken again: the process that claimed it died. Sending takes far less.
     *
     * SMSAPI may have got it already, but it keeps its id, and SMSAPI refuses an id it had in the last day.
     */
    private const CLAIM_TIME = 600;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Write down an SMS. Nothing happens when the order already had it.
     *
     * @param int $orderId
     * @param string $event
     * @param string $reference The shipment or the status it is about
     * @return void
     */
    public function add(int $orderId, string $event, string $reference = ''): void
    {
        $now = $this->time(0);
        $this->connection()->insertArray(
            $this->table(),
            ['order_id', 'event', 'reference', 'message_id', 'state', 'created_at', 'due_at'],
            [[$orderId, $event, $reference, $this->newMessageId(), self::PENDING, $now, $now]],
            AdapterInterface::INSERT_IGNORE
        );
    }

    /**
     * The SMS whose time has come, oldest first.
     *
     * @param int $limit
     * @return array<int, array<string, string>>
     */
    public function takeDue(int $limit): array
    {
        $connection = $this->connection();
        $connection->update(
            $this->table(),
            ['state' => self::SKIPPED, 'message' => 'Older than one day.'],
            ['state IN (?)' => [self::PENDING, self::SENDING], 'created_at < ?' => $this->time(-self::TOO_OLD)]
        );

        return $connection->fetchAll(
            $connection->select()
                ->from($this->table())
                ->where('state IN (?)', [self::PENDING, self::SENDING])
                ->where('due_at <= ?', $this->time(0))
                ->order(['due_at ASC', 'entity_id ASC'])
                ->limit($limit)
        );
    }

    /**
     * Take an SMS for sending. Only one process gets it.
     *
     * @param int $entityId
     * @return bool
     */
    public function claim(int $entityId): bool
    {
        return $this->connection()->update(
            $this->table(),
            ['state' => self::SENDING, 'due_at' => $this->time(self::CLAIM_TIME)],
            [
                'entity_id = ?' => $entityId,
                'state IN (?)' => [self::PENDING, self::SENDING],
                'due_at <= ?' => $this->time(0),
            ]
        ) === 1;
    }

    /**
     * Leave a claimed SMS for later.
     *
     * @param int $entityId
     * @param int $seconds
     * @param string $message Why it did not leave
     * @return void
     */
    public function postpone(int $entityId, int $seconds, string $message): void
    {
        $this->write($entityId, [
            'state' => self::PENDING,
            'due_at' => $this->time($seconds),
            'message' => mb_substr($message, 0, 255),
        ]);
    }

    /**
     * Leave a claimed SMS for the next try.
     *
     * It keeps its id when SMSAPI may have got it and only the answer was lost: SMSAPI then refuses the second one.
     * After a clear refusal it gets a new id, or the next try could be taken for a repeated message.
     *
     * @param int $entityId
     * @param int $seconds
     * @param string $message
     * @param bool $wasRefused
     * @return void
     */
    public function retry(int $entityId, int $seconds, string $message, bool $wasRefused): void
    {
        $this->postpone($entityId, $seconds, $message);
        $this->write(
            $entityId,
            ['attempts' => new \Zend_Db_Expr('attempts + 1')]
            + ($wasRefused ? ['message_id' => $this->newMessageId()] : [])
        );
    }

    /**
     * Write down how a claimed SMS ended.
     *
     * @param int $entityId
     * @param string $state
     * @param string $message
     * @return void
     */
    public function finish(int $entityId, string $state, string $message = ''): void
    {
        $this->write($entityId, [
            'state' => $state,
            'message' => $message === '' ? null : mb_substr($message, 0, 255),
        ]);
    }

    /**
     * An id for SMSAPI.
     *
     * @return string
     */
    private function newMessageId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Change one row.
     *
     * @param int $entityId
     * @param array $values
     * @return void
     */
    private function write(int $entityId, array $values): void
    {
        $this->connection()->update($this->table(), $values, ['entity_id = ?' => $entityId]);
    }

    /**
     * A moment as the database writes it (UTC).
     *
     * @param int $seconds From now
     * @return string
     */
    private function time(int $seconds): string
    {
        return gmdate('Y-m-d H:i:s', time() + $seconds);
    }

    /**
     * The connection of the order tables.
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection('sales');
    }

    /**
     * The table name with the store's prefix.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE, 'sales');
    }
}
