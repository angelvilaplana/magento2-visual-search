<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Model\Search\ResultStorage;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class ResultStorageTest extends TestCase
{
    private const TOKEN = 'abcdefghijklmnopqrstuvwxyz012345';

    public function testSaveStoresProductIdsUnderToken(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->once())
            ->method('save')
            ->with('[3,1,2]', 'visual_search_result_' . self::TOKEN, [], 3600);

        $this->assertSame(self::TOKEN, $this->createStorage($cache)->save([3, 1, 2]));
    }

    public function testLoadReturnsStoredProductIds(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnMap([['visual_search_result_' . self::TOKEN, '[3,1,2]']]);

        $this->assertSame([3, 1, 2], $this->createStorage($cache)->load(self::TOKEN));
    }

    public function testLoadReturnsNullForExpiredToken(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn(false);

        $this->assertNull($this->createStorage($cache)->load(self::TOKEN));
    }

    public function testLoadRejectsMalformedTokenWithoutReadingCache(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->never())->method('load');

        $this->assertNull($this->createStorage($cache)->load('../../etc/passwd'));
    }

    private function createStorage(CacheInterface $cache): ResultStorage
    {
        $random = $this->createStub(Random::class);
        $random->method('getRandomString')->willReturn(self::TOKEN);

        return new ResultStorage($cache, new Json(), $random);
    }
}
