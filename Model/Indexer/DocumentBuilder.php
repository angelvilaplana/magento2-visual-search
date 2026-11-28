<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Indexer;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Image\ImageEncoder;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductCategory;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductImage;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Builds the vector documents of a batch of products for every requested store.
 */
class DocumentBuilder
{
    /**
     * @param EligibleProducts $eligibleProducts
     * @param ProductImage $productImage
     * @param ProductCategory $productCategory
     * @param ImageEncoder $imageEncoder
     * @param EmbeddingProviderInterface $embeddingProvider
     * @param MediaConfig $mediaConfig
     * @param Filesystem $filesystem
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly EligibleProducts $eligibleProducts,
        private readonly ProductImage $productImage,
        private readonly ProductCategory $productCategory,
        private readonly ImageEncoder $imageEncoder,
        private readonly EmbeddingProviderInterface $embeddingProvider,
        private readonly MediaConfig $mediaConfig,
        private readonly Filesystem $filesystem,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Return the documents of the products, grouped by store ID.
     *
     * @param int[] $productIds
     * @param int[] $storeIds
     * @return array<int,array<array<string,mixed>>>
     * @throws LocalizedException
     */
    public function build(array $productIds, array $storeIds): array
    {
        $eligibleByStore = [];
        foreach ($storeIds as $storeId) {
            $eligibleByStore[$storeId] = $this->eligibleProducts->filter($productIds, $storeId);
        }

        $eligibleIds = array_unique(array_merge([], ...array_values($eligibleByStore)));
        $imagesByProduct = $this->loadImages($eligibleIds);
        $categoryIds = $this->productCategory->getCategoryIds($eligibleIds);
        $vectors = $this->embed($imagesByProduct);

        $documents = [];
        foreach ($eligibleByStore as $storeId => $eligibleIds) {
            $documents[$storeId] = [];
            foreach ($eligibleIds as $productId) {
                foreach (array_keys($imagesByProduct[$productId] ?? []) as $hash) {
                    if (isset($vectors[$hash])) {
                        $documents[$storeId][] = [
                            IndexManager::FIELD_PRODUCT_ID => $productId,
                            IndexManager::FIELD_IMAGE_HASH => $hash,
                            IndexManager::FIELD_EMBEDDING => $vectors[$hash],
                            IndexManager::FIELD_CATEGORY_IDS => $categoryIds[$productId] ?? [],
                        ];
                    }
                }
            }
        }

        return $documents;
    }

    /**
     * Resolve each product image to its absolute path, keyed by content hash to skip duplicate files.
     *
     * @param int[] $productIds
     * @return array<int,array<string,string>>
     */
    private function loadImages(array $productIds): array
    {
        $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $images = [];
        foreach ($this->productImage->getImageFiles($productIds) as $productId => $files) {
            foreach ($files as $file) {
                $relativePath = $this->mediaConfig->getMediaPath($file);
                try {
                    if ($mediaDirectory->isFile($relativePath)) {
                        $images[$productId][sha1($mediaDirectory->readFile($relativePath))] =
                            $mediaDirectory->getAbsolutePath($relativePath);
                    }
                } catch (FileSystemException | ValidatorException $exception) {
                    $this->logger->warning(
                        'Visual search skipped an unreadable image.',
                        ['file' => $file, 'exception' => $exception]
                    );
                }
            }
        }

        return $images;
    }

    /**
     * Embed every distinct image once and return the vectors keyed by content hash.
     *
     * @param array<int,array<string,string>> $imagesByProduct
     * @return array<string, float[]>
     * @throws LocalizedException
     */
    private function embed(array $imagesByProduct): array
    {
        $encoded = [];
        foreach (array_replace([], ...array_values($imagesByProduct)) as $hash => $path) {
            try {
                $encoded[$hash] = $this->imageEncoder->encode($path);
            } catch (LocalizedException $exception) {
                $this->logger->warning(
                    'Visual search skipped an unreadable image.',
                    ['path' => $path, 'exception' => $exception]
                );
            }
        }

        if ($encoded === []) {
            return [];
        }

        return array_combine(array_keys($encoded), $this->embeddingProvider->embedImages(array_values($encoded)));
    }
}
