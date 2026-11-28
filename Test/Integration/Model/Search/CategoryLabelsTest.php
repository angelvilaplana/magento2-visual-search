<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Search;

use AngelVilaplana\VisualSearch\Model\Search\CategoryLabels;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Men',
            'url_key' => 'visual-search-men',
        ],
        'men'
    ),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Jackets',
            'url_key' => 'visual-search-men-jackets',
            'parent_id' => '$men.id$',
        ],
        'men_jackets'
    ),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Women',
            'url_key' => 'visual-search-women',
        ],
        'women'
    ),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Jackets',
            'url_key' => 'visual-search-women-jackets',
            'parent_id' => '$women.id$',
        ],
        'women_jackets'
    ),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Bags',
            'url_key' => 'visual-search-bags',
        ],
        'bags'
    ),
    DataFixture(
        CategoryFixture::class,
        [
            'name' => 'Old Collection',
            'url_key' => 'visual-search-inactive',
            'is_active' => false,
        ],
        'inactive'
    ),
]
class CategoryLabelsTest extends TestCase
{
    public function testActiveLeafCategoriesAreGroupedByName(): void
    {
        $labels = Bootstrap::getObjectManager()->create(CategoryLabels::class)->getLabels(1);
        $labelledIds = array_merge([], ...array_values($labels));

        $this->assertContains($this->id('bags'), $labels['Bags'] ?? []);
        $this->assertContains($this->id('men_jackets'), $labels['Jackets'] ?? []);
        $this->assertContains($this->id('women_jackets'), $labels['Jackets'] ?? []);
        $this->assertNotContains($this->id('men'), $labelledIds, 'Parent categories are not product types.');
        $this->assertNotContains($this->id('inactive'), $labelledIds, 'Inactive categories are not recognized.');
    }

    public function testConfiguredCategoriesReplaceTheLeafCategories(): void
    {
        Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class)->setValue(
            'visual_search/category_recognition/categories',
            implode(',', [$this->id('bags'), $this->id('men')]),
            ScopeInterface::SCOPE_STORE,
            'default'
        );

        $labels = Bootstrap::getObjectManager()->create(CategoryLabels::class)->getLabels(1);

        $this->assertSame(['Bags' => [$this->id('bags')], 'Men' => [$this->id('men')]], $labels);
    }

    private function id(string $fixture): int
    {
        return (int) DataFixtureStorageManager::getStorage()->get($fixture)->getId();
    }
}
