<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Image;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\File\Mime;
use Magento\Framework\File\UploaderFactory;
use Magento\Framework\Filesystem\Driver\File;

class UploadValidator
{
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * Images are decoded in memory before resizing; this bounds the memory a single upload can claim.
     */
    private const MAX_PIXELS = 25_000_000;

    /**
     * @param UploaderFactory $uploaderFactory
     * @param File $fileDriver
     * @param Mime $mime
     * @param Config $config
     */
    public function __construct(
        private readonly UploaderFactory $uploaderFactory,
        private readonly File $fileDriver,
        private readonly Mime $mime,
        private readonly Config $config
    ) {
    }

    /**
     * Validate an uploaded file entry and return its temporary path.
     *
     * @param array<string,mixed>|null $file
     * @param int $storeId
     * @return string
     * @throws InputException
     */
    public function validate(?array $file, int $storeId): string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InputException(__('Please upload an image.'));
        }

        try {
            $this->uploaderFactory->create(['fileId' => $file]);
        } catch (\InvalidArgumentException | \DomainException) {
            throw new InputException(__('Please upload an image.'));
        }
        $path = (string) $file['tmp_name'];

        if ((int) ($file['size'] ?? 0) > $this->config->getMaxUploadSize($storeId)) {
            throw new InputException(__('The image is too large.'));
        }

        if (!in_array($this->mime->getMimeType($path), self::ALLOWED_MIME_TYPES, true)) {
            throw new InputException(__('Only JPEG, PNG, WebP and GIF images are supported.'));
        }

        if ($this->countPixels($path) > self::MAX_PIXELS) {
            throw new InputException(__('The image is too large.'));
        }

        return $path;
    }

    /**
     * Read the image dimensions from its header, without decoding the pixels.
     *
     * @param string $path
     * @return int
     * @throws InputException
     */
    private function countPixels(string $path): int
    {
        try {
            $dimensions = getimagesizefromstring($this->fileDriver->fileGetContents($path));
        } catch (FileSystemException) {
            $dimensions = false;
        }

        if (!$dimensions) {
            throw new InputException(__('The file is not a valid image.'));
        }

        return $dimensions[0] * $dimensions[1];
    }
}
