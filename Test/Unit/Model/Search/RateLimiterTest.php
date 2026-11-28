<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\RateLimiter;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;

class RateLimiterTest extends TestCase
{
    public function testAttemptWithinLimitIsAllowedAndCounted(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn('2');
        $cache->expects($this->once())->method('save')->with('3', $this->isString(), [], 60);

        $this->assertTrue($this->createRateLimiter($cache)->attempt('203.0.113.10', 1));
    }

    public function testAttemptOverLimitIsRejected(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn('3');
        $cache->expects($this->never())->method('save');

        $this->assertFalse($this->createRateLimiter($cache)->attempt('203.0.113.10', 1));
    }

    private function createRateLimiter(CacheInterface $cache): RateLimiter
    {
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1_800_000_000);
        $config = $this->createStub(Config::class);
        $config->method('getRateLimit')->willReturn(3);

        return new RateLimiter($cache, $dateTime, $config);
    }
}
