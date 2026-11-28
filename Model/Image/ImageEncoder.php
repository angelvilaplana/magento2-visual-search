<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Image;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Image\Adapter\AbstractAdapter;
use Magento\Framework\Image\AdapterFactory;

/**
 * Re-encodes an image as a JPEG at embedding resolution, discarding metadata and any non-image payload.
 */
class ImageEncoder
{
    private const MAX_SIDE = 512;

    /**
     * @param AdapterFactory $adapterFactory
     * @param TransparencyFlattener $transparencyFlattener
     */
    public function __construct(
        private readonly AdapterFactory $adapterFactory,
        private readonly TransparencyFlattener $transparencyFlattener
    ) {
    }

    /**
     * Return the JPEG contents of the resized image file.
     *
     * @param string $path
     * @return string
     * @throws InputException
     * @throws LocalizedException
     */
    public function encode(string $path): string
    {
        try {
            $image = $this->adapterFactory->create();
            if (!$image instanceof AbstractAdapter) {
                throw new \UnexpectedValueException('Unsupported image adapter.');
            }
            $image->open($path);
            $image->keepAspectRatio(true);
            $image->constrainOnly(true);
            $image->resize(self::MAX_SIDE, self::MAX_SIDE);

            return $this->transparencyFlattener->flatten((string) $image->getImage());
        } catch (LocalizedException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            throw new InputException(__('The file is not a valid image.'), $exception);
        }
    }
}
