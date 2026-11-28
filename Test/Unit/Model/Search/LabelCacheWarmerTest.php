<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Search;

use AngelVilaplana\VisualSearch\Model\EnabledStores;
use AngelVilaplana\VisualSearch\Model\Search\CategoryClassifier;
use AngelVilaplana\VisualSearch\Model\Search\LabelCacheWarmer;
use AngelVilaplana\VisualSearch\Model\Search\OutOfCatalogDetector;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class LabelCacheWarmerTest extends TestCase
{
    public function testEveryEnabledStoreIsWarmedUp(): void
    {
        $classifier = $this->createMock(CategoryClassifier::class);
        $classifier->expects($this->exactly(2))->method('warmUp');
        $detector = $this->createMock(OutOfCatalogDetector::class);
        $detector->expects($this->exactly(2))->method('warmUp');

        $this->createWarmer($classifier, $detector, $this->createStub(LoggerInterface::class))->execute();
    }

    public function testFailureIsLoggedAndOtherStoresContinue(): void
    {
        $classifier = $this->createStub(CategoryClassifier::class);
        $classifier->method('warmUp')->willThrowException(new LocalizedException(__('Embedder unavailable.')));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method('warning');

        $this->createWarmer($classifier, $this->createStub(OutOfCatalogDetector::class), $logger)->execute();
    }

    private function createWarmer(
        CategoryClassifier $classifier,
        OutOfCatalogDetector $detector,
        LoggerInterface $logger
    ): LabelCacheWarmer {
        $stores = $this->createStub(EnabledStores::class);
        $stores->method('getIds')->willReturn([1, 2]);

        return new LabelCacheWarmer($stores, $classifier, $detector, $logger);
    }
}
