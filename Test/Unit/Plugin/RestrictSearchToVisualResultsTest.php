<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Plugin;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use AngelVilaplana\VisualSearch\Plugin\OpenSearch\RestrictSearchToVisualResults;
use Magento\Framework\Search\RequestInterface;
use Magento\OpenSearch\SearchAdapter\Mapper;
use PHPUnit\Framework\TestCase;

class RestrictSearchToVisualResultsTest extends TestCase
{
    private const VISIBILITY_FILTER = ['terms' => ['visibility' => [3, 4]]];
    private const AGGREGATIONS = ['color_bucket' => ['terms' => ['field' => 'color']]];

    public function testVisualSearchReplacesTextClausesWithRankedProductFilter(): void
    {
        $query = $this->plugin([30, 10, 20])->afterBuildQuery(
            $this->createStub(Mapper::class),
            $this->query(),
            $this->request('quick_search_container')
        );

        $bool = $query['body']['query']['bool'];
        $this->assertSame([self::VISIBILITY_FILTER], $bool['must']);
        $this->assertSame([['ids' => ['values' => ['30', '10', '20']]]], $bool['filter']);
        $this->assertArrayNotHasKey('minimum_should_match', $bool);
        $this->assertSame(
            [['30', 3], ['10', 2], ['20', 1]],
            array_map(
                static fn (array $clause): array => [
                    $clause['constant_score']['filter']['ids']['values'][0],
                    $clause['constant_score']['boost'],
                ],
                $bool['should']
            )
        );
        $this->assertSame(self::AGGREGATIONS, $query['body']['aggregations']);
    }

    public function testTextSearchIsUntouched(): void
    {
        $query = $this->query();

        $result = (new RestrictSearchToVisualResults(new VisualSearchContext()))->afterBuildQuery(
            $this->createStub(Mapper::class),
            $query,
            $this->request('quick_search_container')
        );

        $this->assertSame($query, $result);
    }

    public function testOtherSearchRequestsAreUntouched(): void
    {
        $query = $this->query();

        $result = $this->plugin([10])->afterBuildQuery(
            $this->createStub(Mapper::class),
            $query,
            $this->request('catalog_view_container')
        );

        $this->assertSame($query, $result);
    }

    /**
     * @param int[] $productIds
     * @return RestrictSearchToVisualResults
     */
    private function plugin(array $productIds): RestrictSearchToVisualResults
    {
        $context = new VisualSearchContext();
        $context->activate($productIds);

        return new RestrictSearchToVisualResults($context);
    }

    private function request(string $name): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getName')->willReturn($name);

        return $request;
    }

    /**
     * @return array<string,mixed>
     */
    private function query(): array
    {
        return [
            'index' => 'magento2_product_1',
            'body' => [
                'query' => [
                    'bool' => [
                        'must' => [self::VISIBILITY_FILTER],
                        'should' => [['match' => ['_search' => 'visual-search']]],
                        'minimum_should_match' => 1,
                    ],
                ],
                'aggregations' => self::AGGREGATIONS,
            ],
        ];
    }
}
