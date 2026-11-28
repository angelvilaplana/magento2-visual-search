<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * Finds catalog products that look similar to an image.
 *
 * @api
 */
interface VisualSearchInterface
{
    /**
     * Return product IDs ordered by visual similarity to the image stored at the given path.
     *
     * @param string $imagePath
     * @param int $storeId
     * @return int[]
     * @throws LocalizedException
     */
    public function search(string $imagePath, int $storeId): array;
}
