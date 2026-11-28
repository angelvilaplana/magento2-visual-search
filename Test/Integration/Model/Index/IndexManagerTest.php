<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Index;

use AngelVilaplana\VisualSearch\Model\Index\ClientProvider;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class IndexManagerTest extends TestCase
{
    private const STORE_ID = 1;
    private const DIMENSION = 3;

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
        $this->indexManager = $objectManager->get(IndexManager::class);
        $this->clientProvider = $objectManager->get(ClientProvider::class);
        $this->deleteTestIndices();
    }

    protected function tearDown(): void
    {
        $this->deleteTestIndices();
    }

    public function testPublishedIndexIsServedThroughTheStoreAlias(): void
    {
        $this->assertFalse($this->indexManager->isLive(self::STORE_ID));

        $index = $this->indexManager->createIndex(self::STORE_ID, self::DIMENSION);
        $this->indexManager->addDocuments($index, [$this->document(1, [1, 0, 0])]);
        $this->indexManager->publish(self::STORE_ID, $index);

        $this->assertTrue($this->indexManager->isLive(self::STORE_ID));
        $this->assertSame(1, $this->countDocuments($this->indexManager->getAlias(self::STORE_ID)));
    }

    public function testRebuildReplacesThePreviousIndexWithoutLeavingItBehind(): void
    {
        $first = $this->indexManager->createIndex(self::STORE_ID, self::DIMENSION);
        $this->indexManager->publish(self::STORE_ID, $first);
        $second = $this->indexManager->createIndex(self::STORE_ID, self::DIMENSION);
        $this->indexManager->publish(self::STORE_ID, $second);

        $client = $this->clientProvider->getClient();
        $this->assertSame([$second], array_keys($client->getAlias($this->indexManager->getAlias(self::STORE_ID))));
        $this->assertFalse($client->indexExists($first));
    }

    public function testDeleteProductsRemovesOnlyTheirDocuments(): void
    {
        $index = $this->indexManager->createIndex(self::STORE_ID, self::DIMENSION);
        $this->indexManager->addDocuments($index, [
            $this->document(1, [1, 0, 0]),
            $this->document(1, [0, 1, 0]),
            $this->document(2, [0, 0, 1]),
        ]);
        $this->indexManager->publish(self::STORE_ID, $index);
        $this->refresh($index);

        $this->indexManager->deleteProducts(self::STORE_ID, [1]);

        $this->assertSame(1, $this->countDocuments($index));
    }

    public function testUnpublishedIndexCanBeDeleted(): void
    {
        $index = $this->indexManager->createIndex(self::STORE_ID, self::DIMENSION);

        $this->indexManager->deleteIndex($index);

        $this->assertFalse($this->clientProvider->getClient()->indexExists($index));
    }

    /**
     * @param int $productId
     * @param float[] $vector
     * @return array<string,mixed>
     */
    private function document(int $productId, array $vector): array
    {
        return [
            IndexManager::FIELD_PRODUCT_ID => $productId,
            IndexManager::FIELD_IMAGE_HASH => sha1($productId . implode(',', $vector)),
            IndexManager::FIELD_EMBEDDING => $vector,
            IndexManager::FIELD_CATEGORY_IDS => [],
        ];
    }

    private function countDocuments(string $index): int
    {
        $this->refresh($index);

        return (int) $this->clientProvider->getClient()->getOpenSearchClient()->count(['index' => $index])['count'];
    }

    private function refresh(string $index): void
    {
        $this->clientProvider->getClient()->getOpenSearchClient()->indices()->refresh(['index' => $index]);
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
