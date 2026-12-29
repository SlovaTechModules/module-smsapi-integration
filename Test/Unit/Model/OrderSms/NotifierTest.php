<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model\OrderSms;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;
use Magento\Store\Model\App\Emulation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Slova\Smsapi\Api\SmsSenderInterface;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\Config;
use Slova\Smsapi\Model\OrderSms\HistoryNote;
use Slova\Smsapi\Model\OrderSms\Notifier;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Settings;
use Slova\Smsapi\Model\OrderSms\Text;
use Slova\Smsapi\Model\SmsResult;

class NotifierTest extends TestCase
{
    /**
     * @var array[] What was sent: phone, text, store, country, id
     */
    private array $sent = [];

    /**
     * @var string[] What was written down, in order
     */
    private array $written = [];

    public function testSendsAndWritesItDown(): void
    {
        $this->sendDue([$this->row()]);

        self::assertSame([['0722', 'Text new_order', 3, 'RO', 'id1']], $this->sent);
        self::assertSame(['finish 1 sent', 'comment sent Text new_order'], $this->written);
    }

    public function testWhatAnotherProcessTookIsLeftAlone(): void
    {
        $this->sendDue([$this->row()], claim: false);

        self::assertSame([[], []], [$this->sent, $this->written]);
    }

    #[DataProvider('failures')]
    public function testAFailure(string $code, int $attempts, array $written): void
    {
        $this->sendDue([$this->row(['attempts' => (string) $attempts])], new SmsResult(null, null, $code, 'Why'));

        self::assertSame($written, $this->written);
    }

    public static function failures(): array
    {
        $gaveUp = ['finish 1 failed Why', 'comment failed Why'];

        return [
            'no credit, the first time' => ['103', 0, ['retry 1 300 Why new id']],
            'no credit, the last time' => ['103', 5, ['retry 1 43200 Why new id']],
            'no credit, enough' => ['103', 6, $gaveUp],
            'no answer: the id is kept' => [ApiException::CONNECTION, 1, ['retry 1 900 Why same id']],
            'a bad number' => ['invalid_phone', 0, $gaveUp],
            'a number SMSAPI refuses' => ['13', 0, $gaveUp],
        ];
    }

    public function testNoAnswerStopsTheRunButARefusalDoesNot(): void
    {
        $rows = [$this->row(), $this->row(['entity_id' => '2'])];

        $this->sendDue($rows, new SmsResult(null, null, ApiException::CONNECTION, ''));
        self::assertCount(1, $this->sent);

        $this->sendDue($rows, new SmsResult(null, null, '103', ''));
        self::assertCount(2, $this->sent);
    }

    public function testAShipmentWaitsForItsTrackingNumberAtMostAnHour(): void
    {
        $shipment = ['event' => Outbox::SHIPMENT, 'reference' => '7'];

        $this->sendDue([$this->row($shipment)]);
        self::assertSame([[], ['postpone 1 300']], [$this->sent, $this->written]);

        $this->sendDue([$this->row($shipment)], tracks: [['carrier' => 'DPD', 'number' => '1']]);
        self::assertCount(1, $this->sent);

        $this->sendDue([$this->row($shipment + ['created_at' => gmdate('Y-m-d H:i:s', time() - 3601)])]);
        self::assertCount(1, $this->sent);
    }

    #[DataProvider('outdated')]
    public function testWhatIsNoNewsAnyMoreIsLeftOut(array $row, array $order, bool $allowed, string $reason): void
    {
        $this->sendDue([$this->row($row)], order: $order, allowed: $allowed);

        self::assertSame([[], ['finish 1 skipped ' . $reason]], [$this->sent, $this->written]);
    }

    public static function outdated(): array
    {
        $status = ['event' => Outbox::STATUS, 'reference' => 'holded'];

        return [
            'deleted' => [[], ['getEntityId' => null], true, 'The order no longer exists.'],
            'switched off' => [[], [], false, 'This SMS is switched off.'],
            'canceled' => [[], ['isCanceled' => true], true, 'The order was canceled.'],
            'another status' => [$status, [], true, 'The order has another status by now.'],
        ];
    }

    public function testStorePickupUsesTheBillingAddress(): void
    {
        $this->sendDue([$this->row()], pickup: true);
        self::assertSame('0733', $this->sent[0][0]);

        $this->sendDue([$this->row()], shippingPhone: ' ');
        self::assertSame('0733', $this->sent[0][0]);
    }

    private function row(array $values = []): array
    {
        return $values + [
            'entity_id' => '1',
            'order_id' => '5',
            'event' => Outbox::NEW_ORDER,
            'reference' => '',
            'message_id' => 'id1',
            'attempts' => '0',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /**
     * One run of the cron job over these rows.
     */
    private function sendDue(
        array $rows,
        ?SmsResult $result = null,
        bool $claim = true,
        array $order = [],
        bool $allowed = true,
        array $tracks = [],
        bool $pickup = false,
        string $shippingPhone = '0722'
    ): void {
        $this->sent = $this->written = [];
        $write = function (string ...$words): void {
            $this->written[] = rtrim(implode(' ', $words));
        };

        $outbox = $this->createStub(Outbox::class);
        $outbox->method('takeDue')->willReturn($rows);
        $outbox->method('claim')->willReturn($claim);
        $outbox->method('postpone')->willReturnCallback(
            static fn (int $id, int $seconds) => $write('postpone', (string) $id, (string) $seconds)
        );
        $outbox->method('retry')->willReturnCallback(
            static fn (int $id, int $seconds, string $why, bool $refused)
                => $write('retry', (string) $id, (string) $seconds, $why, $refused ? 'new id' : 'same id')
        );
        $outbox->method('finish')->willReturnCallback(
            static fn (int $id, string $state, string $why = '') => $write('finish', (string) $id, $state, $why)
        );

        $settings = $this->createStub(Settings::class);
        $settings->method('allows')->willReturn($allowed);
        $settings->method('getText')->willReturn('');
        $settings->method('isStorePickup')->willReturn($pickup);

        $text = $this->createStub(Text::class);
        $text->method('getStandard')->willReturnCallback(static fn (string $event): string => 'Text ' . $event);
        $text->method('needsTracking')->willReturn(true);
        $text->method('getTracks')->willReturn($tracks);
        $text->method('render')->willReturnArgument(0);

        $note = $this->createStub(HistoryNote::class);
        $note->method('sent')->willReturnCallback(
            static fn (Order $order, string $sms) => $write('comment sent', $sms)
        );
        $note->method('failed')->willReturnCallback(
            static fn (Order $order, string $why) => $write('comment failed', $why)
        );

        $sender = $this->createStub(SmsSenderInterface::class);
        $sender->method('send')->willReturnCallback(function (...$arguments) use ($result): SmsResult {
            $this->sent[] = $arguments;

            return $result ?? new SmsResult('ABC', 0.2);
        });

        $orderFactory = $this->createStub(OrderFactory::class);
        $orderFactory->method('create')->willReturn($this->order($order, $shippingPhone));

        (new Notifier(
            $outbox,
            $settings,
            $text,
            $note,
            $sender,
            $this->createStub(Config::class),
            $orderFactory,
            $this->createStub(OrderResource::class),
            $this->createStub(Emulation::class),
            new NullLogger()
        ))->sendDue();
    }

    private function order(array $values, string $shippingPhone): Order
    {
        $order = $this->createStub(Order::class);
        $values += [
            'getEntityId' => 5,
            'getStoreId' => 3,
            'getStatus' => 'processing',
            'isCanceled' => false,
            'getShippingAddress' => $this->address($shippingPhone),
            'getBillingAddress' => $this->address('0733'),
        ];
        foreach ($values as $method => $value) {
            $order->method($method)->willReturn($value);
        }

        return $order;
    }

    private function address(string $phone): Address
    {
        $address = $this->createStub(Address::class);
        $address->method('getTelephone')->willReturn($phone);
        $address->method('getCountryId')->willReturn('RO');

        return $address;
    }
}
