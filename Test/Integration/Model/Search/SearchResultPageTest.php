<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Search;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogSearch\Model\Indexer\Fulltext;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Guards the contract with the catalog search page: when Magento changes how it searches, this test fails.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(false),
    DataFixture(ProductFixture::class, ['name' => 'Visual Search First', 'price' => 10], 'first'),
    DataFixture(ProductFixture::class, ['name' => 'Visual Search Second', 'price' => 20], 'second'),
    DataFixture(ProductFixture::class, ['name' => 'Visual Search Third', 'price' => 30], 'third'),
]
class SearchResultPageTest extends TestCase
{
    public function testSearchLayerShowsOnlyVisualResultsInSimilarityOrder(): void
    {
        $fixtures = DataFixtureStorageManager::getStorage();
        $third = (int) $fixtures->get('third')->getId();
        $first = (int) $fixtures->get('first')->getId();
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(IndexerRegistry::class)->get(Fulltext::INDEXER_ID)->reindexAll();

        $objectManager->get(VisualSearchContext::class)->activate([$third, $first]);
        $layerResolver = $objectManager->get(Resolver::class);
        $layerResolver->create(Resolver::CATALOG_LAYER_SEARCH);
        $collection = $layerResolver->get()->getProductCollection();
        $collection->setOrder('relevance', 'DESC');

        $this->assertSame(2, $collection->getSize());
        $this->assertSame([$third, $first], array_map('intval', $collection->getColumnValues('entity_id')));
        $this->assertNotEmpty($collection->getFacetedData('price'));
    }
}
