<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model\OrderSms;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;
use Magento\Sales\Model\ResourceModel\Order\Shipment\Track\CollectionFactory;
use Magento\Store\Model\Store;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Text;
use Slova\Smsapi\Model\OrderSms\TextCheck;

class TextTest extends TestCase
{
    private const TRACKS = [['carrier' => 'DPD', 'number' => '801'], ['carrier' => 'DPD', 'number' => '802']];

    #[DataProvider('texts')]
    public function testPlaceholdersAreFilledIn(string $text, array $tracks, string $sms): void
    {
        self::assertSame($sms, $this->text()->render($text, $this->order(), $tracks));
    }

    public static function texts(): array
    {
        return [
            'order' => ['{order_number} {total} {status} {store}', [], '000000012 $10.00 Processing Main Shop'],
            'customer' => ['Hi {first_name} {last_name}!', [], 'Hi Ana-Maria O’Neil!'],
            'one parcel' => ['{carrier}: {tracking_number}', [self::TRACKS[0]], 'DPD: 801'],
            'two' => ['{tracking}. {carrier}: {tracking_number}', self::TRACKS, 'DPD 801, DPD 802. DPD: 801, 802'],
            'a carrier without a name' => ['No. {tracking}', [['carrier' => '', 'number' => '801']], 'No. 801'],
            'no tracking number leaves no gap' => ['Order {tracking} sent. {tracking}', [], 'Order sent.'],
            'nothing to fill in' => ['Thank you', [], 'Thank you'],
        ];
    }

    public function testAWebAddressTypedAsANameDoesNotSurvive(): void
    {
        $order = $this->order('Win www.evil.com/x?a=1 http://b.ro', str_repeat('a', 60));

        self::assertSame(
            'Win wwwevilcomxa httpbro ' . str_repeat('a', 30),
            $this->text()->render('{first_name} {last_name}', $order, [])
        );
    }

    #[DataProvider('mistakes')]
    public function testMistakesAreRefused(string $text, string $mistake): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('There is no ' . $mistake . ' for an SMS text. You can use: {order_number}, ');

        (new TextCheck($this->text()))->validate($text);
    }

    public static function mistakes(): array
    {
        return [
            'unknown' => ['Order {order}', '{order}'],
            'a space too many' => ['Order { order_number }', '{ order_number }'],
            'capitals' => ['{Total} and {total}', '{Total}'],
            'braces of an email template' => ['Hi {{first_name}}', '{{first_name}}'],
            'variable of an email template' => ['No. {{var order.increment_id}}', '{{var order.increment_id}}'],
            'two of them' => ['{a} {b} {a}', '{a}, {b}'],
        ];
    }

    public function testTheStandardTextsPassTheCheck(): void
    {
        $text = $this->text();
        foreach ([Outbox::NEW_ORDER, Outbox::SHIPMENT] as $event) {
            self::assertSame([], $text->getUnknownPlaceholders($text->getStandard($event)));
        }
        self::assertSame('', $text->getStandard(Outbox::STATUS));
        self::assertTrue($text->needsTracking($text->getStandard(Outbox::SHIPMENT)));
        self::assertFalse($text->needsTracking($text->getStandard(Outbox::NEW_ORDER)));
    }

    private function text(): Text
    {
        return new Text($this->createStub(CollectionFactory::class));
    }

    private function order(string $firstName = 'Ana-Maria', string $lastName = 'O’Neil'): Order
    {
        $store = $this->createStub(Store::class);
        $store->method('getFrontendName')->willReturn('Main Shop');
        $address = $this->createStub(Address::class);
        $address->method('getFirstname')->willReturn($firstName);
        $address->method('getLastname')->willReturn($lastName);
        $order = $this->createStub(Order::class);
        $order->method('getIncrementId')->willReturn('000000012');
        $order->method('getGrandTotal')->willReturn(10.0);
        $order->method('formatPriceTxt')->willReturn('$10.00');
        $order->method('getFrontendStatusLabel')->willReturn('Processing');
        $order->method('getStore')->willReturn($store);
        $order->method('getShippingAddress')->willReturn(null);
        $order->method('getBillingAddress')->willReturn($address);

        return $order;
    }
}
