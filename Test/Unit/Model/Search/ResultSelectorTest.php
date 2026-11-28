<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Model\Search\ResultSelector;
use PHPUnit\Framework\TestCase;

class ResultSelectorTest extends TestCase
{
    public function testSelectSortsBySimilarityAndDropsResultsBeyondMargin(): void
    {
        $selected = (new ResultSelector())->select([7 => 0.70, 3 => 0.80, 9 => 0.60, 5 => 0.75], 10, 0.12);

        $this->assertSame([3, 5, 7], $selected);
    }

    public function testSelectAppliesLimit(): void
    {
        $this->assertSame([3, 5], (new ResultSelector())->select([7 => 0.70, 3 => 0.80, 5 => 0.75], 2, 1.0));
    }

    public function testSelectReturnsNothingWithoutCandidates(): void
    {
        $this->assertSame([], (new ResultSelector())->select([], 10, 0.12));
    }
}
