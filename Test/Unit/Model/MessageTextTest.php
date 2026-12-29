<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\MessageText;

class MessageTextTest extends TestCase
{
    #[DataProvider('latinTexts')]
    public function testLettersOutsideTheSmsAlphabetArePlain(string $text, string $expected): void
    {
        self::assertSame($expected, (new MessageText())->simplify($text));
    }

    public static function latinTexts(): array
    {
        return [
            'Romanian' => ['Comanda a fost expediată, mulțumim!', 'Comanda a fost expediata, multumim!'],
            'Polish, with quotes' => ['„Zażółć” gęślą jaźń', '"Zazolc" gesla jazn'],
            'Czech' => ['Vaše objednávka č. 100 byla odeslána', 'Vase objednavka c. 100 byla odeslana'],
            'Hungarian' => ['Köszönjük, őrizze meg űrlapját', 'Köszönjük, orizze meg urlapjat'],
            'Turkish' => ['Siparişiniz yolda, İyi günler ığ', 'Siparisiniz yolda, Iyi günler ig'],
            'Vietnamese' => ['Đơn hàng của bạn', 'Don hàng cua ban'],
            'accents written apart' => ["Coma\u{0302}nda\u{0306}", 'Comanda'],
            'no-break spaces of a price' => ["1\u{202F}234,50\u{00A0}€", '1 234,50 €'],
            'direction marks of a price' => ["\u{200F}12.50\u{200E} ILS", '12.50 ILS'],
            'typed in a word processor' => ["It’s “ready” – see…\tit`s", 'It\'s "ready" - see... it\'s'],
        ];
    }

    #[DataProvider('otherTexts')]
    public function testATextThatNeedsUnicodeAnywayStaysAsWritten(string $text): void
    {
        self::assertSame($text, (new MessageText())->simplify($text));
    }

    public static function otherTexts(): array
    {
        return [
            'Bulgarian' => ['Поръчка №100 „Книга“ е изпратена'],
            'Greek' => ['Η παραγγελία σας είναι «έτοιμη»'],
            'Arabic' => ["طلبك \u{200F}100\u{200E} في الطريق"],
            'Chinese' => ['您的订单已发货'],
            'an emoji' => ['Comandă expediată 🎁'],
            'broken encoding' => ["Comanda \xE3"],
        ];
    }

    public function testTheSmsAlphabetIsUntouched(): void
    {
        $text = "Café à Köln: 5 € [ok] {~} \\ @shop.ro #123456\nñ Ø ß";

        self::assertSame($text, (new MessageText())->simplify($text));
    }
}
