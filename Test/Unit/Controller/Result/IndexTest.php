<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Controller\Result;

use AngelVilaplana\VisualSearch\Controller\Result\Index;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\ResultStorage;
use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use PHPUnit\Framework\TestCase;

class IndexTest extends TestCase
{
    public function testValidTokenRendersTheSearchPageWithTheVisualResults(): void
    {
        $context = new VisualSearchContext();
        $layerResolver = $this->createMock(Resolver::class);
        $layerResolver->expects($this->once())->method('create')->with(Resolver::CATALOG_LAYER_SEARCH);

        $result = $this->createController([3, 1], $context, $layerResolver)->execute();

        $this->assertInstanceOf(Page::class, $result);
        $this->assertSame([3, 1], $context->getProductIds());
    }

    public function testExpiredTokenRedirectsHomeWithANotice(): void
    {
        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addNoticeMessage');

        $result = $this->createController(null, new VisualSearchContext(), messageManager: $messageManager)->execute();

        $this->assertInstanceOf(Redirect::class, $result);
    }

    public function testDisabledStoreForwardsToNotFound(): void
    {
        $result = $this->createController([3], new VisualSearchContext(), enabled: false)->execute();

        $this->assertInstanceOf(Forward::class, $result);
    }

    /**
     * @param int[]|null $storedProductIds
     * @param VisualSearchContext $context
     * @param Resolver|null $layerResolver
     * @param ManagerInterface|null $messageManager
     * @param bool $enabled
     * @return Index
     */
    private function createController(
        ?array $storedProductIds,
        VisualSearchContext $context,
        ?Resolver $layerResolver = null,
        ?ManagerInterface $messageManager = null,
        bool $enabled = true
    ): Index {
        $pageFactory = $this->createStub(PageFactory::class);
        $pageFactory->method('create')->willReturn($this->createStub(Page::class));
        $forward = $this->createStub(Forward::class);
        $forward->method('forward')->willReturnSelf();
        $forwardFactory = $this->createStub(ForwardFactory::class);
        $forwardFactory->method('create')->willReturn($forward);
        $redirect = $this->createStub(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $resultStorage = $this->createStub(ResultStorage::class);
        $resultStorage->method('load')->willReturn($storedProductIds);
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new Index(
            $this->createStub(RequestInterface::class),
            $pageFactory,
            $forwardFactory,
            $redirectFactory,
            $messageManager ?? $this->createStub(ManagerInterface::class),
            $layerResolver ?? $this->createStub(Resolver::class),
            $resultStorage,
            $context,
            $config
        );
    }
}
