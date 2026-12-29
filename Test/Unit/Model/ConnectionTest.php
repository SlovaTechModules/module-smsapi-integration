<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\Connection;

class ConnectionTest extends TestCase
{
    private const SENT = '{"count":1,"list":[{"id":"ABC","points":0.198,"status":"QUEUE","error":null,"parts":1}]}';

    /**
     * @var array[] Address and fields of each call made
     */
    private array $calls = [];

    public function testAMessageIsSentOnce(): void
    {
        $sent = $this->connection([[200, self::SENT]])->sendSms('com', 'token', ['to' => '40722123456']);

        self::assertSame('ABC', $sent['id']);
        self::assertCount(1, $this->calls);
        self::assertSame('https://main/sms.do', $this->calls[0][0]);
        self::assertSame('json', $this->calls[0][1]['format']);
        self::assertArrayNotHasKey('check_idx', $this->calls[0][1]);
    }

    public function testNoAnswerGoesToTheBackupWithTheSameIdAndTheDuplicateCheck(): void
    {
        $sent = $this->connection([null, [200, self::SENT]])->sendSms('com', 'token', ['to' => '40722123456']);

        self::assertSame('ABC', $sent['id']);
        self::assertSame('https://backup/sms.do', $this->calls[1][0]);
        self::assertSame($this->calls[0][1]['idx'], $this->calls[1][1]['idx']);
        self::assertSame(1, $this->calls[1][1]['check_idx']);
    }

    public function testWithoutABackupTheSameAddressIsTriedAgain(): void
    {
        $this->connection([[502, 'Bad Gateway'], [200, self::SENT]])->sendSms('ro', 'token', []);

        self::assertSame(['https://ro/sms.do', 'https://ro/sms.do'], array_column($this->calls, 0));
    }

    public function testADuplicateOnTheSecondTryMeansTheFirstOneArrived(): void
    {
        $answers = [null, [200, '{"error":53,"message":"Not unique idx"}']];

        self::assertSame([], $this->connection($answers)->sendSms('com', 'token', []));
    }

    public function testADuplicateOfAnIdThatWasSentBeforeCountsAsSent(): void
    {
        $answers = [[200, '{"error":53,"message":"Not unique idx"}']];

        self::assertSame([], $this->connection($answers)->sendSms('com', 'token', ['idx' => 'mine', 'check_idx' => 1]));
        self::assertCount(1, $this->calls);
        self::assertSame('mine', $this->calls[0][1]['idx']);
    }

    public function testARefusalIsNotTriedAgain(): void
    {
        try {
            $this->connection([[200, '{"error":103,"message":"No credit"}']])->sendSms('com', 'token', []);
            self::fail('No exception');
        } catch (ApiException $e) {
            self::assertSame('103', $e->getErrorCode());
        }
        self::assertCount(1, $this->calls);
    }

    public function testTwoFailedTriesEndInAConnectionError(): void
    {
        $this->expectExceptionObject(new ApiException(ApiException::CONNECTION, 'timed out'));

        $this->connection([null, null])->sendSms('com', 'token', []);
    }

    #[DataProvider('refusedReads')]
    public function testReadErrors(int $status, string $body, string $code): void
    {
        try {
            $this->connection([[$status, $body]])->get('com', 'token', '/profile');
            self::fail('No exception');
        } catch (ApiException $e) {
            self::assertSame($code, $e->getErrorCode());
        }
    }

    public static function refusedReads(): array
    {
        return [
            'wrong token' => [401, '{"message":"Authorization failed","error":"authorization_failed"}', '101'],
            'token without the permission' => [403, '{"message":"Forbidden","error":"forbidden"}', '401'],
            'not JSON' => [200, '<html></html>', ApiException::CONNECTION],
        ];
    }

    public function testAnUnknownSiteIsAnError(): void
    {
        $this->expectException(ApiException::class);

        $this->connection([])->get('xx', 'token', '/profile');
    }

    /**
     * A connection whose calls get these answers, in this order; null = no answer.
     */
    private function connection(array $answers): Connection
    {
        $this->calls = [];
        $factory = $this->createStub(CurlFactory::class);
        $factory->method('create')->willReturnCallback(function () use (&$answers) {
            $answer = array_shift($answers);
            $curl = $this->createStub(Curl::class);
            $call = function (string $url, $params = null) use ($answer) {
                $this->calls[] = [$url, $params];
                if ($answer === null) {
                    throw new \Exception('timed out');
                }
            };
            $curl->method('post')->willReturnCallback($call);
            $curl->method('get')->willReturnCallback($call);
            $curl->method('getStatus')->willReturn($answer[0] ?? 0);
            $curl->method('getBody')->willReturn($answer[1] ?? '');

            return $curl;
        });

        return new Connection($factory, [
            'com' => ['main' => 'https://main', 'backup' => 'https://backup'],
            'ro' => ['main' => 'https://ro'],
        ]);
    }
}
