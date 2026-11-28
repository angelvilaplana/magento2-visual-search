<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Plugin;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use AngelVilaplana\VisualSearch\Plugin\Catalog\RunSearchWithoutQueryText;
use AngelVilaplana\VisualSearch\Plugin\CatalogSearch\ShowVisualSearchTexts;
use AngelVilaplana\VisualSearch\Plugin\Search\SkipSearchTermStatistics;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Layer\Search\CollectionFilter;
use Magento\CatalogSearch\Block\Result;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection;
use Magento\Search\Model\Query;
use PHPUnit\Framework\TestCase;

class SearchPagePluginsTest extends TestCase
{
    public function testVisualSearchGivesTheCollectionAPlaceholderText(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects($this->once())->method('addSearchFilter')->with(VisualSearchContext::SEARCH_TEXT);

        (new RunSearchWithoutQueryText($this->activeContext()))->afterFilter(
            $this->createStub(CollectionFilter::class),
            null,
            $collection,
            $this->createStub(Category::class)
        );
    }

    public function testTextSearchCollectionIsUntouched(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects($this->never())->method('addSearchFilter');

        (new RunSearchWithoutQueryText(new VisualSearchContext()))->afterFilter(
            $this->createStub(CollectionFilter::class),
            null,
            $collection,
            $this->createStub(Category::class)
        );
    }

    public function testVisualSearchReplacesResultTexts(): void
    {
        $plugin = new ShowVisualSearchTexts($this->activeContext());
        $block = $this->createStub(Result::class);

        $this->assertSame('Search results for your photo', (string) $plugin->afterGetSearchQueryText($block, 'Search'));
        $this->assertSame(
            'We could not find products similar to your image.',
            (string) $plugin->afterGetNoResultText($block, 'Minimum Search query length is 3')
        );
    }

    public function testTextSearchKeepsResultTexts(): void
    {
        $plugin = new ShowVisualSearchTexts(new VisualSearchContext());
        $block = $this->createStub(Result::class);

        $this->assertSame('Search', $plugin->afterGetSearchQueryText($block, 'Search'));
        $this->assertNull($plugin->afterGetNoResultText($block, null));
    }

    public function testVisualSearchIsNotSavedInSearchTermStatistics(): void
    {
        $query = $this->createStub(Query::class);

        $result = (new SkipSearchTermStatistics($this->activeContext()))->aroundSaveNumResults(
            $query,
            fn (): Query => $this->fail('Search term statistics must not be saved.'),
            5
        );

        $this->assertSame($query, $result);
    }

    public function testTextSearchStatisticsAreSaved(): void
    {
        $query = $this->createStub(Query::class);
        $saved = false;

        (new SkipSearchTermStatistics(new VisualSearchContext()))->aroundSaveNumResults(
            $query,
            static function () use (&$saved, $query): Query {
                $saved = true;

                return $query;
            },
            5
        );

        $this->assertTrue($saved);
    }

    private function activeContext(): VisualSearchContext
    {
        $context = new VisualSearchContext();
        $context->activate([1, 2]);

        return $context;
    }
}
