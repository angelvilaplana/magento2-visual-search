<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\EnabledStores;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class EnabledStoresTest extends TestCase
{
    public function testOnlyActiveStoresWithVisualSearchEnabledAreReturned(): void
    {
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn([
            $this->store(1, true),
            $this->store(2, false),
            $this->store(3, true),
        ]);
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturnCallback(static fn (?int $storeId): bool => $storeId !== 3);

        $this->assertSame([1], (new EnabledStores($storeManager, $config))->getIds());
    }

    private function store(int $id, bool $active): StoreInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn($id);
        $store->method('getIsActive')->willReturn($active);

        return $store;
    }
}
