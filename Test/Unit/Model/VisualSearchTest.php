<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Image\ImageEncoder;
use AngelVilaplana\VisualSearch\Model\Search\CategoryClassifier;
use AngelVilaplana\VisualSearch\Model\Search\CategoryMatch;
use AngelVilaplana\VisualSearch\Model\Search\OutOfCatalogDetector;
use AngelVilaplana\VisualSearch\Model\Search\ResultSelector;
use AngelVilaplana\VisualSearch\Model\Search\VectorSearch;
use AngelVilaplana\VisualSearch\Model\VisualSearch;
use PHPUnit\Framework\TestCase;

class VisualSearchTest extends TestCase
{
    private const JACKETS = [14];
    private const IN_CATEGORY = [10 => 0.80, 11 => 0.75];
    private const ANY_CATEGORY = [20 => 0.95, 10 => 0.80, 30 => 0.79];

    public function testRecognizedCategoryKeepsOnlyCategoryAndNearIdenticalProducts(): void
    {
        $search = $this->createVisualSearch(new CategoryMatch(self::JACKETS, 0.9), false);

        $this->assertSame([20, 10, 11], $search->search('/tmp/photo.jpg', 1));
    }

    public function testUnrecognizedCategorySearchesAllProducts(): void
    {
        $search = $this->createVisualSearch(null, false);

        $this->assertSame([20, 10, 30], $search->search('/tmp/photo.jpg', 1));
    }

    public function testOutOfCatalogPhotoReturnsNothing(): void
    {
        $search = $this->createVisualSearch(new CategoryMatch(self::JACKETS, 0.9), true);

        $this->assertSame([], $search->search('/tmp/photo.jpg', 1));
    }

    private function createVisualSearch(?CategoryMatch $match, bool $outOfCatalog): VisualSearch
    {
        $encoder = $this->createStub(ImageEncoder::class);
        $encoder->method('encode')->willReturn('jpeg');
        $provider = $this->createStub(EmbeddingProviderInterface::class);
        $provider->method('embedImages')->willReturn([[1.0, 0.0]]);
        $detector = $this->createStub(OutOfCatalogDetector::class);
        $detector->method('isOutOfCatalog')->willReturn($outOfCatalog);
        $classifier = $this->createStub(CategoryClassifier::class);
        $classifier->method('classify')->willReturn($match);
        $vectorSearch = $this->createStub(VectorSearch::class);
        $vectorSearch->method('search')->willReturnCallback(
            static fn (array $vector, int $storeId, int $limit, array $categoryIds = []): array =>
                $categoryIds === self::JACKETS ? self::IN_CATEGORY : self::ANY_CATEGORY
        );
        $config = $this->createStub(Config::class);
        $config->method('getResultLimit')->willReturn(24);
        $config->method('getNearIdenticalSimilarity')->willReturn(0.88);
        $config->method('getRelevanceMargin')->willReturn(0.2);

        return new VisualSearch(
            $encoder,
            $provider,
            $detector,
            $classifier,
            $vectorSearch,
            new ResultSelector(),
            $config
        );
    }
}
