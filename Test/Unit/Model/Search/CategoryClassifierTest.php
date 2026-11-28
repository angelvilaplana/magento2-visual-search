<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\CategoryClassifier;
use AngelVilaplana\VisualSearch\Model\Search\CategoryLabels;
use AngelVilaplana\VisualSearch\Model\Search\LabelScorer;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class CategoryClassifierTest extends TestCase
{
    private const LABELS = ['Bags' => [4], 'Jackets' => [14, 23]];
    private const LABEL_VECTORS = ['bags' => [1.0, 0.0], 'jackets' => [0.0, 1.0]];

    public function testClassifyReturnsCategoriesAndProbabilityOfConfidentLabel(): void
    {
        $match = $this->createClassifier(true)->classify([0.6, 0.8], 1);

        $this->assertNotNull($match);
        $this->assertSame([14, 23], $match->getCategoryIds());
        $this->assertGreaterThan(0.99, $match->getProbability());
    }

    public function testClassifyReturnsNothingBelowThreshold(): void
    {
        $this->assertNull($this->createClassifier(true)->classify([0.707, 0.708], 1));
    }

    public function testClassifyReturnsNothingWhenDisabled(): void
    {
        $this->assertNull($this->createClassifier(false)->classify([0.6, 0.8], 1));
    }

    /**
     * @param string[] $texts
     * @return float[][]
     */
    private function embedTexts(array $texts): array
    {
        return array_map(
            static fn (string $text): array => self::LABEL_VECTORS[array_key_last(array_filter(
                self::LABEL_VECTORS,
                static fn (string $label): bool => str_contains($text, $label),
                ARRAY_FILTER_USE_KEY
            ))],
            $texts
        );
    }

    private function createClassifier(bool $enabled): CategoryClassifier
    {
        $labels = $this->createStub(CategoryLabels::class);
        $labels->method('getLabels')->willReturn(self::LABELS);
        $labels->method('getNames')->willReturn(array_keys(self::LABELS));
        $provider = $this->createStub(EmbeddingProviderInterface::class);
        $provider->method('embedTexts')->willReturnCallback($this->embedTexts(...));
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $config = $this->createStub(Config::class);
        $config->method('isCategoryRecognitionEnabled')->willReturn($enabled);
        $config->method('getRecognitionThreshold')->willReturn(0.85);

        return new CategoryClassifier($labels, new LabelScorer($provider, $cache, new Json(), $config), $config);
    }
}
