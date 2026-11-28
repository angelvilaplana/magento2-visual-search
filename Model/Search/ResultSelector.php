<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

/**
 * Keeps only the results that are close enough to the best one, so unrelated products are not shown.
 */
class ResultSelector
{
    /**
     * Get the IDs of the most similar products within the relevance margin of the best one.
     *
     * @param array<int,float> $similarities
     * @param int $limit
     * @param float $relevanceMargin
     * @return int[]
     */
    public function select(array $similarities, int $limit, float $relevanceMargin): array
    {
        if ($similarities === []) {
            return [];
        }

        arsort($similarities);
        $minimum = reset($similarities) - $relevanceMargin;

        return array_slice(
            array_keys(array_filter($similarities, static fn (float $similarity): bool => $similarity >= $minimum)),
            0,
            $limit
        );
    }
}
