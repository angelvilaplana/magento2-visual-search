<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Scores how well an image matches each text label (zero-shot classification).
 */
class LabelScorer
{
    private const CACHE_KEY_PREFIX = 'visual_search_label_vectors_';
    private const PROMPTS = [
        'a photo of %s',
        'a product photo of %s',
        'a photo of a %s product',
        'an image of %s',
        '%s',
    ];

    /**
     * @var array<string,float[][]>
     */
    private array $labelVectors = [];

    /**
     * Temperature CLIP models are trained with; it turns cosine similarities into calibrated probabilities.
     */
    private const LOGIT_SCALE = 100;

    /**
     * @param EmbeddingProviderInterface $embeddingProvider
     * @param CacheInterface $cache
     * @param Json $json
     * @param Config $config
     */
    public function __construct(
        private readonly EmbeddingProviderInterface $embeddingProvider,
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly Config $config
    ) {
    }

    /**
     * Get the probability of each label for the image, in the order of the labels.
     *
     * @param float[] $imageVector
     * @param string[] $labels
     * @return float[]
     * @throws LocalizedException
     */
    public function getProbabilities(array $imageVector, array $labels): array
    {
        $labelVectors = $this->getLabelVectors(array_values($labels));
        if (count($labelVectors[0] ?? []) !== count($imageVector)) {
            $labelVectors = $this->getLabelVectors(array_values($labels), true);
        }

        return $this->softmax(array_map(
            fn (array $labelVector): float => self::LOGIT_SCALE * $this->dot($imageVector, $labelVector),
            $labelVectors
        ));
    }

    /**
     * Compute and cache the embeddings of the labels ahead of the first search.
     *
     * @param string[] $labels
     * @return void
     * @throws LocalizedException
     */
    public function warmUp(array $labels): void
    {
        $this->getLabelVectors(array_values($labels));
    }

    /**
     * Get the embedding of each label, computed once, cached and kept for the request.
     *
     * Each label is embedded with several prompts and the results are averaged, which makes the recognition
     * less sensitive to the wording and to small changes in the image. The cache key includes the labels, so renamed
     * categories get new vectors without invalidating anything. Vectors whose dimension does not match the
     * images (after switching the embedding model) are refreshed by the caller.
     *
     * @param string[] $labels
     * @param bool $refresh
     * @return float[][]
     * @throws LocalizedException
     */
    private function getLabelVectors(array $labels, bool $refresh = false): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . hash('sha256', $this->json->serialize([
            $labels,
            self::PROMPTS,
            $this->config->getEmbedderEndpoint(),
        ]));

        if (!$refresh && isset($this->labelVectors[$cacheKey])) {
            return $this->labelVectors[$cacheKey];
        }

        $cached = $refresh ? false : $this->cache->load($cacheKey);
        if ($cached) {
            return $this->labelVectors[$cacheKey] = $this->json->unserialize($cached);
        }

        $texts = [];
        foreach ($labels as $label) {
            foreach (self::PROMPTS as $prompt) {
                $texts[] = sprintf($prompt, mb_strtolower($label));
            }
        }
        $vectors = array_map(
            $this->average(...),
            array_chunk($this->embeddingProvider->embedTexts($texts), count(self::PROMPTS))
        );
        $this->cache->save($this->json->serialize($vectors), $cacheKey);

        return $this->labelVectors[$cacheKey] = $vectors;
    }

    /**
     * Average unit vectors and scale the result back to unit length.
     *
     * @param float[][] $vectors
     * @return float[]
     */
    private function average(array $vectors): array
    {
        $sum = array_map(static fn (float ...$values): float => array_sum($values), ...$vectors);
        $length = sqrt(array_sum(array_map(static fn (float $value): float => $value * $value, $sum)));

        return $length == 0.0 ? $sum : array_map(static fn (float $value): float => $value / $length, $sum);
    }

    /**
     * Convert logits into probabilities.
     *
     * @param float[] $logits
     * @return float[]
     */
    private function softmax(array $logits): array
    {
        $max = max($logits);
        $exponentials = array_map(static fn (float $logit): float => exp($logit - $max), $logits);
        $sum = array_sum($exponentials);

        return array_map(static fn (float $value): float => $value / $sum, $exponentials);
    }

    /**
     * Compute the dot product of two vectors of the same dimension.
     *
     * @param float[] $first
     * @param float[] $second
     * @return float
     */
    private function dot(array $first, array $second): float
    {
        $sum = 0.0;
        foreach ($first as $index => $value) {
            $sum += $value * ($second[$index] ?? 0.0);
        }

        return $sum;
    }
}
