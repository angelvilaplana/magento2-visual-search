<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\LabelScorer;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class LabelScorerTest extends TestCase
{
    private const PROMPTS = 5;

    public function testCachedVectorsAreReusedWithinTheRequest(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->once())->method('embedTexts')->willReturnCallback($this->embed(2));
        $scorer = $this->createScorer($provider, false);

        $scorer->getProbabilities([1.0, 0.0], ['bags', 'jackets']);
        $probabilities = $scorer->getProbabilities([1.0, 0.0], ['bags', 'jackets']);

        $this->assertCount(2, $probabilities);
        $this->assertEqualsWithDelta(1.0, array_sum($probabilities), 0.0001);
    }

    public function testVectorsOfAnotherModelDimensionAreRecomputed(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->once())->method('embedTexts')->willReturnCallback($this->embed(3));
        $scorer = $this->createScorer($provider, (new Json())->serialize([[1.0, 0.0], [0.0, 1.0]]));

        $probabilities = $scorer->getProbabilities([1.0, 0.0, 0.0], ['bags', 'jackets']);

        $this->assertGreaterThan(0.99, $probabilities[0]);
    }

    public function testWarmUpEmbedsEveryLabelWithEveryPrompt(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->once())
            ->method('embedTexts')
            ->with($this->countOf(2 * self::PROMPTS))
            ->willReturnCallback($this->embed(2));

        $this->createScorer($provider, false)->warmUp(['bags', 'jackets']);
    }

    /**
     * Return fake text embeddings of the given dimension, the first label pointing to the first axis.
     *
     * @param int $dimension
     * @return \Closure
     */
    private function embed(int $dimension): \Closure
    {
        return static function (array $texts) use ($dimension): array {
            return array_map(
                static function (int $index) use ($dimension): array {
                    $vector = array_fill(0, $dimension, 0.0);
                    $vector[intdiv($index, self::PROMPTS)] = 1.0;

                    return $vector;
                },
                array_keys($texts)
            );
        };
    }

    private function createScorer(EmbeddingProviderInterface $provider, string|false $cached): LabelScorer
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn($cached);
        $config = $this->createStub(Config::class);
        $config->method('getEmbedderEndpoint')->willReturn('http://embedder:8080');

        return new LabelScorer($provider, $cache, new Json(), $config);
    }
}
