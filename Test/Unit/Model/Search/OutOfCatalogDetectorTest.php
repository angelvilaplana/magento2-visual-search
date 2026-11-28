<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\CategoryLabels;
use AngelVilaplana\VisualSearch\Model\Search\LabelScorer;
use AngelVilaplana\VisualSearch\Model\Search\OutOfCatalogDetector;
use AngelVilaplana\VisualSearch\Model\Search\VectorSearch;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class OutOfCatalogDetectorTest extends TestCase
{
    private const BAG = [1.0, 0.0, 0.0, 0.0, 0.0];
    private const JACKET = [0.0, 1.0, 0.0, 0.0, 0.0];
    private const PANTS = [0.0, 0.0, 1.0, 0.0, 0.0];
    private const TEE = [0.0, 0.0, 0.0, 1.0, 0.0];
    private const SHOE = [0.0, 0.0, 0.0, 0.0, 1.0];
    private const BAG_NEIGHBOR = [0.9, 0.3, 0.3, 0.0, 0.0];
    private const JACKET_NEIGHBOR = [0.3, 0.9, 0.3, 0.0, 0.0];

    public function testShoePhotoWithoutShoeNeighborsIsOutOfCatalog(): void
    {
        $detector = $this->createDetector([self::BAG_NEIGHBOR, self::JACKET_NEIGHBOR]);

        $this->assertTrue($detector->isOutOfCatalog(self::SHOE, 1));
    }

    public function testShoePhotoWithShoeNeighborsIsInCatalog(): void
    {
        $this->assertFalse($this->createDetector([self::BAG_NEIGHBOR, self::SHOE])->isOutOfCatalog(self::SHOE, 1));
    }

    public function testPhotoOfStoreCategoryIsInCatalog(): void
    {
        $this->assertFalse($this->createDetector([self::BAG_NEIGHBOR])->isOutOfCatalog(self::JACKET, 1));
    }

    public function testDetectionCanBeDisabled(): void
    {
        $this->assertFalse($this->createDetector([self::BAG_NEIGHBOR], false)->isOutOfCatalog(self::SHOE, 1));
    }

    /**
     * @param string[] $texts
     * @return float[][]
     */
    private function embedTexts(array $texts): array
    {
        $vectors = ['bags' => self::BAG, 'jackets' => self::JACKET, 'pants' => self::PANTS, 'tees' => self::TEE,
            'shoes' => self::SHOE];

        return array_map(
            static fn (string $text): array => $vectors[array_key_last(array_filter(
                $vectors,
                static fn (string $label): bool => str_contains($text, $label),
                ARRAY_FILTER_USE_KEY
            ))],
            $texts
        );
    }

    /**
     * @param float[][] $neighbors
     * @param bool $enabled
     * @return OutOfCatalogDetector
     */
    private function createDetector(array $neighbors, bool $enabled = true): OutOfCatalogDetector
    {
        $labels = $this->createStub(CategoryLabels::class);
        $labels->method('getNames')->willReturn(['Bags', 'Jackets', 'Pants', 'Tees']);
        $provider = $this->createStub(EmbeddingProviderInterface::class);
        $provider->method('embedTexts')->willReturnCallback($this->embedTexts(...));
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $vectorSearch = $this->createStub(VectorSearch::class);
        $vectorSearch->method('getNearestVectors')->willReturn($neighbors);
        $config = $this->createStub(Config::class);
        $config->method('isOutOfCatalogDetectionEnabled')->willReturn($enabled);

        return new OutOfCatalogDetector(
            $labels,
            new LabelScorer($provider, $cache, new Json(), $config),
            $vectorSearch,
            $config,
            ['shoes', 'bags']
        );
    }
}
