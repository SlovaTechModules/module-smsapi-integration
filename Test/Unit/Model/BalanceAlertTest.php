<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Test\Unit\Model;

use Magento\Framework\FlagManager;
use Magento\Framework\Notification\NotifierInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Slova\Smsapi\Model\Account;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\BalanceAlert;
use Slova\Smsapi\Model\Config;

class BalanceAlertTest extends TestCase
{
    /**
     * @var mixed The saved flag
     */
    private mixed $flag = null;

    /**
     * @var int Notices shown
     */
    private int $notices = 0;

    public function testWarnsOnceUntilTheCreditIsBack(): void
    {
        $this->morning(5);
        $this->morning(4);
        self::assertSame(1, $this->notices);

        $this->morning(500);
        $this->morning(3);
        self::assertSame(2, $this->notices);
    }

    public function testAFailedReadKeepsWhatWasSaid(): void
    {
        $this->morning(5);
        $this->morning(null);
        $this->morning(4);

        self::assertSame(1, $this->notices);
    }

    public function testZeroMeansNoNotice(): void
    {
        $this->morning(5, 0);

        self::assertSame(0, $this->notices);
    }

    private function morning(?float $points, float $limit = 10): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getWarnBelow')->willReturn($limit);
        $config->method('getToken')->willReturn('token');
        $config->method('getService')->willReturn('ro');
        $config->method('isEnabled')->willReturn(true);
        $account = $this->createStub(Account::class);
        $account->method('getPoints')->willReturnCallback(
            fn () => $points ?? throw new ApiException(ApiException::CONNECTION)
        );
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStores')->willReturn([$store, $store]);
        $notifier = $this->createStub(NotifierInterface::class);
        $notifier->method('addMajor')->willReturnCallback(function () use ($notifier) {
            $this->notices++;

            return $notifier;
        });
        $flags = $this->createStub(FlagManager::class);
        $flags->method('getFlagData')->willReturnCallback(fn () => $this->flag);
        $flags->method('saveFlag')->willReturnCallback(function ($code, $value) {
            $this->flag = $value;

            return true;
        });

        (new BalanceAlert($config, $account, $stores, $notifier, $flags, new NullLogger()))->check();
    }
}
