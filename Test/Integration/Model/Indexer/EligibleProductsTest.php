<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Indexer;

use AngelVilaplana\VisualSearch\Model\Indexer\EligibleProducts;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    DbIsolation(true),
    DataFixture(ProductFixture::class, as: 'visible'),
    DataFixture(ProductFixture::class, ['status' => Status::STATUS_DISABLED], 'disabled'),
    DataFixture(ProductFixture::class, ['visibility' => Visibility::VISIBILITY_NOT_VISIBLE], 'hidden'),
    DataFixture(ProductFixture::class, ['visibility' => Visibility::VISIBILITY_IN_CATALOG], 'catalog_only'),
]
class EligibleProductsTest extends TestCase
{
    public function testOnlyEnabledProductsVisibleInSearchAreEligible(): void
    {
        $fixtures = DataFixtureStorageManager::getStorage();
        $ids = array_map(
            static fn (string $name): int => (int) $fixtures->get($name)->getId(),
            ['visible', 'disabled', 'hidden', 'catalog_only']
        );

        $eligible = Bootstrap::getObjectManager()->get(EligibleProducts::class)->filter($ids, 1);

        $this->assertSame([(int) $fixtures->get('visible')->getId()], $eligible);
    }
}
