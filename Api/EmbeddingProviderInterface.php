<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * Turns images and texts into unit-length embedding vectors that share the same vector space.
 *
 * @api
 */
interface EmbeddingProviderInterface
{
    /**
     * Embed binary image contents, returning one vector per image in the same order.
     *
     * @param string[] $images
     * @return float[][]
     * @throws LocalizedException
     */
    public function embedImages(array $images): array;

    /**
     * Embed texts, returning one vector per text in the same order.
     *
     * @param string[] $texts
     * @return float[][]
     * @throws LocalizedException
     */
    public function embedTexts(array $texts): array;
}
