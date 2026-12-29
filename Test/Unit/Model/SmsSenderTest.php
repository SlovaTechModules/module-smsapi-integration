<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\Config;
use Slova\Smsapi\Model\Connection;
use Slova\Smsapi\Model\ErrorMessage;
use Slova\Smsapi\Model\MessageText;
use Slova\Smsapi\Model\PhoneNumber;
use Slova\Smsapi\Model\SmsSender;

class SmsSenderTest extends TestCase
{
    /**
     * @var array What the last message was sent with
     */
    private array $params = [];

    /**
     * @var string Everything logged
     */
    private string $log = '';

    public function testSends(): void
    {
        $result = $this->sender(['id' => 'ABC', 'points' => 0.198])->send('0722123456', 'Codul tău: 123456');

        self::assertTrue($result->isSent());
        self::assertSame('ABC', $result->getMessageId());
        self::assertSame(0.198, $result->getPoints());
        self::assertSame(['to' => '40722123456', 'message' => 'Codul tau: 123456'], $this->params);
    }

    public function testTheLogHoldsNeitherTheTextNorTheNumber(): void
    {
        $this->sender(['id' => 'ABC'])->send('0722123456', 'Cod 987654');
        $this->sender(new ApiException('103'))->send('0722123456', 'Cod 987654');

        self::assertStringContainsString('ABC', $this->log);
        self::assertStringNotContainsString('987654', $this->log);
        self::assertStringNotContainsString('722123456', $this->log);
    }

    public function testTheCountryOfTheOrderGoesBeforeTheOneInTheSettings(): void
    {
        $this->sender([])->send('0151 23456789', 'x', null, 'DE');

        self::assertSame('4915123456789', $this->params['to']);
    }

    public function testSenderNameAndTestMode(): void
    {
        $this->sender([], ['getSender' => 'Slova', 'isTestMode' => true])->send('0722123456', 'x');

        self::assertSame('Slova', $this->params['from']);
        self::assertSame(1, $this->params['test']);
    }

    public function testAnIdOfTheCallerIsCheckedForRepeats(): void
    {
        $this->sender([])->send('0722123456', 'x', null, null, 'order-1');

        self::assertSame('order-1', $this->params['idx']);
        self::assertSame(1, $this->params['check_idx']);
    }

    public function testNothingLeavesWhileSwitchedOffWithoutATokenOrWithABadNumber(): void
    {
        self::assertSame('disabled', $this->sender([], ['isEnabled' => false])->send('0722123456', 'x')->getErrorCode());
        self::assertSame('no_token', $this->sender([], ['getToken' => ''])->send('0722123456', 'x')->getErrorCode());
        self::assertSame('invalid_phone', $this->sender([])->send('0722', 'x')->getErrorCode());
        self::assertSame([], $this->params);
    }

    public function testARefusalAndAnUnexpectedErrorAreResultsNotExceptions(): void
    {
        $refused = $this->sender(new ApiException('103'))->send('0722123456', 'x');
        $broken = $this->sender(new \TypeError('bug'))->send('0722123456', 'x');

        self::assertFalse($refused->isSent());
        self::assertSame('103', $refused->getErrorCode());
        self::assertSame('The SMSAPI account has no credit left.', $refused->getErrorMessage());
        self::assertSame('internal', $broken->getErrorCode());
    }

    private function sender(array|\Throwable $answer, array $settings = []): SmsSender
    {
        $config = $this->createStub(Config::class);
        $settings += [
            'isEnabled' => true,
            'getToken' => 'token',
            'getService' => 'ro',
            'getSender' => '',
            'getCountryId' => 'RO',
            'isReplaceDiacritics' => true,
            'isTestMode' => false,
        ];
        foreach ($settings as $method => $value) {
            $config->method($method)->willReturn($value);
        }
        $this->params = [];
        $connection = $this->createStub(Connection::class);
        $connection->method('sendSms')->willReturnCallback(
            function (string $service, string $token, array $params) use ($answer) {
                $this->params = $params;

                return $answer instanceof \Throwable ? throw $answer : $answer;
            }
        );
        $logger = new class (function (string $line) {
            $this->log .= $line;
        }) extends AbstractLogger {
            public function __construct(private readonly \Closure $write)
            {
            }

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                ($this->write)($message . json_encode($context));
            }
        };

        return new SmsSender(
            $config,
            $connection,
            new PhoneNumber(),
            new MessageText(),
            new ErrorMessage(),
            $logger
        );
    }
}
