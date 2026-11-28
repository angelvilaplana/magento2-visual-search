<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Indexer;

use AngelVilaplana\VisualSearch\Model\EnabledStores;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use AngelVilaplana\VisualSearch\Model\Indexer\DocumentBuilder;
use AngelVilaplana\VisualSearch\Model\Indexer\IndexBuilder;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductImage;
use AngelVilaplana\VisualSearch\Model\Search\LabelCacheWarmer;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class IndexBuilderTest extends TestCase
{
    private const DOCUMENT = [
        IndexManager::FIELD_PRODUCT_ID => 10,
        IndexManager::FIELD_IMAGE_HASH => 'hash',
        IndexManager::FIELD_EMBEDDING => [1.0, 0.0, 0.0],
        IndexManager::FIELD_CATEGORY_IDS => [],
    ];

    public function testFullRebuildPublishesNewIndicesAndWarmsUpLabels(): void
    {
        $indexManager = $this->createMock(IndexManager::class);
        $indexManager->expects($this->exactly(2))->method('createIndex')
            ->willReturnCallback(static fn (int $storeId, int $dimension): string => "index_{$storeId}_{$dimension}");
        $indexManager->expects($this->once())->method('addDocuments')->with('index_1_3', [self::DOCUMENT]);
        $indexManager->expects($this->exactly(2))->method('publish');
        $indexManager->expects($this->never())->method('deleteIndex');
        $warmer = $this->createMock(LabelCacheWarmer::class);
        $warmer->expects($this->once())->method('execute');

        $this->createBuilder($indexManager, [1 => [self::DOCUMENT], 2 => []], $warmer)->rebuildAll();
    }

    public function testFailedFullRebuildRemovesPartialIndicesAndKeepsTheLiveOnes(): void
    {
        $indexManager = $this->createMock(IndexManager::class);
        $indexManager->method('createIndex')->willReturn('index_1_new');
        $indexManager->method('addDocuments')->willThrowException(new LocalizedException(__('Embedder down.')));
        $indexManager->expects($this->once())->method('deleteIndex')->with('index_1_new');
        $indexManager->expects($this->never())->method('publish');
        $warmer = $this->createMock(LabelCacheWarmer::class);
        $warmer->expects($this->never())->method('execute');

        $this->expectException(LocalizedException::class);

        $this->createBuilder($indexManager, [1 => [self::DOCUMENT], 2 => []], $warmer)->rebuildAll();
    }

    public function testCatalogWithoutImagesPublishesNothing(): void
    {
        $indexManager = $this->createMock(IndexManager::class);
        $indexManager->expects($this->never())->method('createIndex');
        $indexManager->expects($this->never())->method('publish');

        $this->createBuilder($indexManager, [1 => [], 2 => []])->rebuildAll();
    }

    public function testPartialRebuildReplacesDocumentsOfProductsAndParentsInLiveIndices(): void
    {
        $indexManager = $this->createMock(IndexManager::class);
        $indexManager->method('isLive')->willReturnCallback(static fn (int $storeId): bool => $storeId === 1);
        $indexManager->method('getAlias')->willReturn('alias_1');
        $indexManager->expects($this->once())->method('deleteProducts')->with(1, [10, 99]);
        $indexManager->expects($this->once())->method('addDocuments')->with('alias_1', [self::DOCUMENT]);

        $this->createBuilder($indexManager, [1 => [self::DOCUMENT]])->rebuildProducts([10]);
    }

    public function testPartialRebuildWithoutLiveIndicesDoesNothing(): void
    {
        $indexManager = $this->createMock(IndexManager::class);
        $indexManager->method('isLive')->willReturn(false);
        $indexManager->expects($this->never())->method('deleteProducts');
        $indexManager->expects($this->never())->method('addDocuments');

        $this->createBuilder($indexManager, [])->rebuildProducts([10]);
    }

    /**
     * @param IndexManager $indexManager
     * @param array<int,array<array<string,mixed>>> $documents
     * @param LabelCacheWarmer|null $warmer
     * @return IndexBuilder
     */
    private function createBuilder(
        IndexManager $indexManager,
        array $documents,
        ?LabelCacheWarmer $warmer = null
    ): IndexBuilder {
        $documentBuilder = $this->createStub(DocumentBuilder::class);
        $documentBuilder->method('build')->willReturn($documents);
        $productImage = $this->createStub(ProductImage::class);
        $productImage->method('getProductIdBatches')->willReturnCallback(static function (): \Generator {
            yield [10, 11];
        });
        $productImage->method('getParentIds')->willReturn([99]);
        $enabledStores = $this->createStub(EnabledStores::class);
        $enabledStores->method('getIds')->willReturn([1, 2]);

        return new IndexBuilder(
            $documentBuilder,
            $indexManager,
            $productImage,
            $enabledStores,
            $warmer ?? $this->createStub(LabelCacheWarmer::class)
        );
    }
}
