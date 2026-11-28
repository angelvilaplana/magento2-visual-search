<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Controller\Result;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Search\ResultStorage;
use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * Renders the visual search results with the catalog search result page, filters included.
 */
class Index implements HttpGetActionInterface
{
    public const TOKEN_PARAM = 'token';

    /**
     * @param RequestInterface $request
     * @param PageFactory $pageFactory
     * @param ForwardFactory $forwardFactory
     * @param RedirectFactory $redirectFactory
     * @param ManagerInterface $messageManager
     * @param Resolver $layerResolver
     * @param ResultStorage $resultStorage
     * @param VisualSearchContext $context
     * @param Config $config
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly PageFactory $pageFactory,
        private readonly ForwardFactory $forwardFactory,
        private readonly RedirectFactory $redirectFactory,
        private readonly ManagerInterface $messageManager,
        private readonly Resolver $layerResolver,
        private readonly ResultStorage $resultStorage,
        private readonly VisualSearchContext $context,
        private readonly Config $config
    ) {
    }

    /**
     * Render the products found for the search token.
     *
     * @return Page|Forward|Redirect
     */
    public function execute(): Page|Forward|Redirect
    {
        if (!$this->config->isEnabled()) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $productIds = $this->resultStorage->load((string) $this->request->getParam(self::TOKEN_PARAM));
        if ($productIds === null) {
            $this->messageManager->addNoticeMessage(
                __('This search has expired. Please search with your image again.')
            );

            return $this->redirectFactory->create()->setPath('');
        }

        $this->context->activate($productIds);
        $this->layerResolver->create(Resolver::CATALOG_LAYER_SEARCH);

        return $this->pageFactory->create();
    }
}
