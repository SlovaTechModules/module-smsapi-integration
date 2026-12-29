<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model\OrderSms;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\Config;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Settings;

class SettingsTest extends TestCase
{
    private const ON = [
        'enabled' => '1',
        'new_order_enabled' => '1',
        'shipment_enabled' => '1',
        'status_texts' => '{"_1":{"status":"complete","text":" Done "},"_2":{"status":"holded","text":""}}',
    ];

    #[DataProvider('cases')]
    public function testWhoGetsAnSms(bool $expected, string $event, string $status = '', array $change = []): void
    {
        $order = $this->order($change['shipping'] ?? 'flatrate_flatrate');
        $settings = $this->settings($change, $change['account'] ?? true);

        self::assertSame($expected, $settings->allows($order, $event, $status));
    }

    public static function cases(): array
    {
        return [
            'new order' => [true, Outbox::NEW_ORDER],
            'shipment' => [true, Outbox::SHIPMENT],
            'status with a text' => [true, Outbox::STATUS, 'complete'],
            'status without a text' => [false, Outbox::STATUS, 'processing'],
            'status with an empty text' => [false, Outbox::STATUS, 'holded'],
            'broken status texts' => [false, Outbox::STATUS, 'complete', ['status_texts' => '{']],
            'status texts never saved' => [false, Outbox::STATUS, 'complete', ['status_texts' => null]],
            'something else' => [false, 'other'],
            'SMSAPI off' => [false, Outbox::NEW_ORDER, '', ['account' => false]],
            'order SMS off' => [false, Outbox::STATUS, 'complete', ['enabled' => '0']],
            'new order off' => [false, Outbox::NEW_ORDER, '', ['new_order_enabled' => '0']],
            'new order off, shipment on' => [true, Outbox::SHIPMENT, '', ['new_order_enabled' => '0']],
            'shipment off' => [false, Outbox::SHIPMENT, '', ['shipment_enabled' => '0']],
            'payment method left out' => [false, Outbox::NEW_ORDER, '', ['silent_payment_methods' => 'a,checkmo']],
            'another one left out' => [true, Outbox::NEW_ORDER, '', ['silent_payment_methods' => 'a,b']],
            'store pickup, new order' => [true, Outbox::NEW_ORDER, '', ['shipping' => 'instore_pickup']],
            'store pickup, shipment' => [false, Outbox::SHIPMENT, '', ['shipping' => 'instore_pickup']],
        ];
    }

    public function testTexts(): void
    {
        $settings = $this->settings(['new_order_text' => " Hello \n"]);

        self::assertSame('Hello', $settings->getText(Outbox::NEW_ORDER, '', 1));
        self::assertSame('', $settings->getText(Outbox::SHIPMENT, '7', 1));
        self::assertSame('Done', $settings->getText(Outbox::STATUS, 'complete', 1));
    }

    private function settings(array $change, bool $account = true): Settings
    {
        $values = $change + self::ON;
        $read = static fn (string $path): ?string => $values[str_replace('slova_smsapi/orders/', '', $path)] ?? null;
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback($read);
        $scopeConfig->method('isSetFlag')->willReturnCallback(static fn (string $path): bool => (bool) $read($path));
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($account);

        return new Settings($scopeConfig, $config, new Json());
    }

    private function order(string $shipping): Order
    {
        $payment = $this->createStub(Payment::class);
        $payment->method('getMethod')->willReturn('checkmo');
        $order = $this->createStub(Order::class);
        $order->method('getStoreId')->willReturn(1);
        $order->method('getPayment')->willReturn($payment);
        $order->method('getShippingMethod')->willReturn($shipping);

        return $order;
    }
}
