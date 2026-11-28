<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Search;

use AngelVilaplana\VisualSearch\Model\Index\ClientProvider;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use AngelVilaplana\VisualSearch\Model\Search\VectorSearch;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class VectorSearchTest extends TestCase
{
    private const STORE_ID = 1;
    private const JACKETS = 14;
    private const BAGS = 4;

    /**
     * @var VectorSearch
     */
    private VectorSearch $vectorSearch;

    /**
     * @var IndexManager
     */
    private IndexManager $indexManager;

    /**
     * @var ClientProvider
     */
    private ClientProvider $clientProvider;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->vectorSearch = $objectManager->get(VectorSearch::class);
        $this->indexManager = $objectManager->get(IndexManager::class);
        $this->clientProvider = $objectManager->get(ClientProvider::class);
        $this->deleteTestIndices();

        $index = $this->indexManager->createIndex(self::STORE_ID, 2);
        $this->indexManager->addDocuments($index, [
            $this->document(10, [1.0, 0.0], self::JACKETS),
            $this->document(10, [0.8, 0.6], self::JACKETS),
            $this->document(20, [0.6, 0.8], self::BAGS),
            $this->document(30, [0.0, 1.0], self::JACKETS),
        ]);
        $this->indexManager->publish(self::STORE_ID, $index);
        $this->clientProvider->getClient()->getOpenSearchClient()->indices()->refresh(['index' => $index]);
    }

    protected function tearDown(): void
    {
        $this->deleteTestIndices();
    }

    public function testResultsAreOneEntryPerProductOrderedByCosineSimilarity(): void
    {
        $results = $this->vectorSearch->search([1.0, 0.0], self::STORE_ID, 10);

        $this->assertSame([10, 20, 30], array_keys($results));
        $this->assertEqualsWithDelta([10 => 1.0, 20 => 0.6, 30 => 0.0], $results, 0.0001);
    }

    public function testCategoryFilterKeepsOnlyProductsOfTheCategories(): void
    {
        $results = $this->vectorSearch->search([0.6, 0.8], self::STORE_ID, 10, [self::JACKETS]);

        $this->assertSame([10, 30], array_keys($results));
    }

    public function testNearestVectorsAreTheStoredEmbeddings(): void
    {
        $this->assertSame([[1.0, 0.0]], $this->vectorSearch->getNearestVectors([1.0, 0.0], self::STORE_ID, 1));
    }

    public function testStoreWithoutIndexReturnsNothing(): void
    {
        $this->assertSame([], $this->vectorSearch->search([1.0, 0.0], 999, 10));
    }

    /**
     * @param int $productId
     * @param float[] $vector
     * @param int $categoryId
     * @return array<string,mixed>
     */
    private function document(int $productId, array $vector, int $categoryId): array
    {
        return [
            IndexManager::FIELD_PRODUCT_ID => $productId,
            IndexManager::FIELD_IMAGE_HASH => sha1($productId . implode(',', $vector)),
            IndexManager::FIELD_EMBEDDING => $vector,
            IndexManager::FIELD_CATEGORY_IDS => [$categoryId],
        ];
    }

    private function deleteTestIndices(): void
    {
        $client = $this->clientProvider->getClient()->getOpenSearchClient();
        $pattern = $this->indexManager->getAlias(self::STORE_ID) . '*';
        foreach (array_keys($client->indices()->get(['index' => $pattern, 'expand_wildcards' => 'open'])) as $index) {
            $client->indices()->delete(['index' => $index]);
        }
    }
}
