<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Image;

use GdImage;
use Magento\Framework\Exception\InputException;

/**
 * Draws an image on a white canvas and returns it as a JPEG.
 *
 * Embedding models read transparent pixels as black, so products with a transparent background would look different
 * from the same product photographed on white. Magento image adapters keep the alpha channel when resizing, which is
 * why GD is used directly here.
 */
class TransparencyFlattener
{
    private const QUALITY = 95;
    private const WHITE = 0xFFFFFF;

    /**
     * Return the image contents flattened onto white, encoded as JPEG.
     *
     * @param string $contents
     * @return string
     * @throws InputException
     */
    public function flatten(string $contents): string
    {
        $source = $contents !== '' && getimagesizefromstring($contents) ? imagecreatefromstring($contents) : false;
        if (!$source instanceof GdImage) {
            throw new InputException(__('The file is not a valid image.'));
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, self::WHITE);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        imagejpeg($canvas, null, self::QUALITY);

        return (string) ob_get_clean();
    }
}
