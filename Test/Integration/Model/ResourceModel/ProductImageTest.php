<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\ResourceModel;

use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductCategory;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductImage;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\ConfigurableProduct\Test\Fixture\Attribute as AttributeFixture;
use Magento\ConfigurableProduct\Test\Fixture\Product as ConfigurableProductFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class ProductImageTest extends TestCase
{
    /**
     * @var ProductImage
     */
    private ProductImage $productImage;

    /**
     * @var ProductCategory
     */
    private ProductCategory $productCategory;

    /**
     * @var DataFixtureStorage
     */
    private DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->productImage = $objectManager->get(ProductImage::class);
        $this->productCategory = $objectManager->get(ProductCategory::class);
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    #[DataFixture(ProductFixture::class, ['media_gallery_entries' => [[]]], 'product')]
    public function testMainImageOfSimpleProductIsReturned(): void
    {
        $product = $this->fixtures->get('product');

        $files = $this->productImage->getImageFiles([(int) $product->getId()]);

        $this->assertSame([(int) $product->getId() => [$product->getImage()]], $files);
    }

    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testProductWithoutImageIsSkipped(): void
    {
        $this->assertSame([], $this->productImage->getImageFiles([(int) $this->fixtures->get('product')->getId()]));
    }

    #[
        DataFixture(ProductFixture::class, [
            'visibility' => Visibility::VISIBILITY_NOT_VISIBLE,
            'media_gallery_entries' => [[]],
        ], 'child'),
        DataFixture(AttributeFixture::class, as: 'attribute'),
        DataFixture(
            ConfigurableProductFixture::class,
            ['_options' => ['$attribute$'], '_links' => ['$child$']],
            'parent'
        ),
    ]
    public function testChildImageIsAttributedToConfigurableParent(): void
    {
        $child = $this->fixtures->get('child');
        $parentId = (int) $this->fixtures->get('parent')->getId();

        $this->assertSame([$parentId], $this->productImage->getParentIds([(int) $child->getId()]));
        $this->assertContains($child->getImage(), $this->productImage->getImageFiles([$parentId])[$parentId] ?? []);
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], 'product'),
    ]
    public function testCategoryIdsOfProductAreReturned(): void
    {
        $productId = (int) $this->fixtures->get('product')->getId();
        $categoryId = (int) $this->fixtures->get('category')->getId();

        $this->assertContains($categoryId, $this->productCategory->getCategoryIds([$productId])[$productId] ?? []);
    }

    public function testProductIdBatchesCoverEveryProductOnce(): void
    {
        $batches = iterator_to_array($this->productImage->getProductIdBatches(2), false);
        $ids = array_merge([], ...$batches);

        $this->assertSame(array_values(array_unique($ids)), $ids);
        foreach ($batches as $batch) {
            $this->assertLessThanOrEqual(2, count($batch));
        }
    }
}
