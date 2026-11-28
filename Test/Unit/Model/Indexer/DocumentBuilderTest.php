<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Indexer;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Image\ImageEncoder;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use AngelVilaplana\VisualSearch\Model\Indexer\DocumentBuilder;
use AngelVilaplana\VisualSearch\Model\Indexer\EligibleProducts;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductCategory;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductImage;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class DocumentBuilderTest extends TestCase
{
    /**
     * Files on disk by path; identical contents simulate duplicated image copies.
     */
    private const FILES = [
        '/a/front.jpg' => 'front',
        '/a/front_copy.jpg' => 'front',
        '/a/back.jpg' => 'back',
        '/b/side.jpg' => 'side',
    ];

    public function testDuplicatedImagesAreEmbeddedOnceAndDocumentsFollowStoreEligibility(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->once())
            ->method('embedImages')
            ->with(['encoded:front', 'encoded:back', 'encoded:side'])
            ->willReturn([[1.0], [2.0], [3.0]]);

        $documents = $this->createBuilder($provider)->build([10, 20], [1, 2]);

        $this->assertSame([[1.0], [2.0], [3.0]], $this->vectors($documents[1]));
        $this->assertSame([[3.0]], $this->vectors($documents[2]));
        $this->assertSame([5, 6], $documents[1][0][IndexManager::FIELD_CATEGORY_IDS]);
    }

    public function testUnreadableAndInvalidImagesAreSkippedAndLogged(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->once())
            ->method('embedImages')
            ->with(['encoded:front', 'encoded:side'])
            ->willReturn([[1.0], [3.0]]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method('warning');

        $documents = $this->createBuilder($provider, $logger, unreadable: '/a/front.jpg', invalid: 'back')
            ->build([10, 20], [1]);

        $this->assertSame([[1.0], [3.0]], $this->vectors($documents[1]));
    }

    public function testProductsWithoutImagesProduceNoDocumentsAndNoEmbeddingRequest(): void
    {
        $provider = $this->createMock(EmbeddingProviderInterface::class);
        $provider->expects($this->never())->method('embedImages');

        $this->assertSame([1 => []], $this->createBuilder($provider)->build([30], [1]));
    }

    /**
     * @param array<array<string,mixed>> $documents
     * @return array<int,mixed>
     */
    private function vectors(array $documents): array
    {
        return array_column($documents, IndexManager::FIELD_EMBEDDING);
    }

    private function createBuilder(
        EmbeddingProviderInterface $provider,
        ?LoggerInterface $logger = null,
        ?string $unreadable = null,
        ?string $invalid = null
    ): DocumentBuilder {
        $eligible = $this->createStub(EligibleProducts::class);
        $eligible->method('filter')->willReturnCallback(
            static fn (array $ids, int $storeId): array => $storeId === 1 ? $ids : array_values(array_diff($ids, [10]))
        );
        $productImage = $this->createStub(ProductImage::class);
        $productImage->method('getImageFiles')->willReturnCallback(static fn (array $ids): array => array_intersect_key(
            [10 => ['/a/front.jpg', '/a/front_copy.jpg', '/a/back.jpg'], 20 => ['/b/side.jpg']],
            array_flip($ids)
        ));
        $productCategory = $this->createStub(ProductCategory::class);
        $productCategory->method('getCategoryIds')->willReturn([10 => [5, 6]]);
        $encoder = $this->createStub(ImageEncoder::class);
        $encoder->method('encode')->willReturnCallback(static function (string $path) use ($invalid): string {
            if ($path === $invalid) {
                throw new InputException(__('The file is not a valid image.'));
            }

            return 'encoded:' . $path;
        });
        $mediaConfig = $this->createStub(MediaConfig::class);
        $mediaConfig->method('getMediaPath')->willReturnArgument(0);
        $directory = $this->createStub(ReadInterface::class);
        $directory->method('isFile')->willReturn(true);
        $directory->method('readFile')->willReturnCallback(static function (string $path) use ($unreadable): string {
            if ($path === $unreadable) {
                throw new FileSystemException(__('Cannot read the file.'));
            }

            return self::FILES[$path];
        });
        $directory->method('getAbsolutePath')->willReturnCallback(
            static fn (string $path): string => self::FILES[$path]
        );
        $filesystem = $this->createStub(Filesystem::class);
        $filesystem->method('getDirectoryRead')->willReturn($directory);

        return new DocumentBuilder(
            $eligible,
            $productImage,
            $productCategory,
            $encoder,
            $provider,
            $mediaConfig,
            $filesystem,
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
