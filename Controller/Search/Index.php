<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Controller\Search;

use AngelVilaplana\VisualSearch\Api\VisualSearchInterface;
use AngelVilaplana\VisualSearch\Controller\Result\Index as ResultController;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Image\UploadValidator;
use AngelVilaplana\VisualSearch\Model\Search\RateLimiter;
use AngelVilaplana\VisualSearch\Model\Search\ResultStorage;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Index implements HttpPostActionInterface
{
    private const UPLOAD_FIELD = 'image';
    private const HTTP_BAD_REQUEST = 400;
    private const HTTP_NOT_FOUND = 404;
    private const HTTP_TOO_MANY_REQUESTS = 429;
    private const HTTP_INTERNAL_ERROR = 500;

    /**
     * @param HttpRequest $request
     * @param JsonFactory $jsonFactory
     * @param VisualSearchInterface $visualSearch
     * @param UploadValidator $uploadValidator
     * @param ResultStorage $resultStorage
     * @param RateLimiter $rateLimiter
     * @param RemoteAddress $remoteAddress
     * @param StoreManagerInterface $storeManager
     * @param UrlInterface $url
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly HttpRequest $request,
        private readonly JsonFactory $jsonFactory,
        private readonly VisualSearchInterface $visualSearch,
        private readonly UploadValidator $uploadValidator,
        private readonly ResultStorage $resultStorage,
        private readonly RateLimiter $rateLimiter,
        private readonly RemoteAddress $remoteAddress,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $url,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Search products similar to the uploaded image and return the result page URL.
     *
     * @return Json
     */
    public function execute(): Json
    {
        $storeId = (int) $this->storeManager->getStore()->getId();

        if (!$this->config->isEnabled($storeId)) {
            return $this->error(__('Visual search is not available.'), self::HTTP_NOT_FOUND);
        }

        if (!$this->rateLimiter->attempt((string) $this->remoteAddress->getRemoteAddress(), $storeId)) {
            return $this->error(
                __('Too many searches. Please wait a minute and try again.'),
                self::HTTP_TOO_MANY_REQUESTS
            );
        }

        try {
            $imagePath = $this->uploadValidator->validate($this->request->getFiles(self::UPLOAD_FIELD), $storeId);
            $token = $this->resultStorage->save($this->visualSearch->search($imagePath, $storeId));
        } catch (InputException $exception) {
            return $this->error($exception->getMessage(), self::HTTP_BAD_REQUEST);
        } catch (\Exception $exception) {
            $this->logger->error('Visual search failed.', ['exception' => $exception]);

            return $this->error(__('Something went wrong. Please try again later.'), self::HTTP_INTERNAL_ERROR);
        }

        $redirectUrl = $this->url->getUrl(
            'visualsearch/result',
            ['_query' => [ResultController::TOKEN_PARAM => $token]]
        );

        return $this->jsonFactory->create()->setData(['token' => $token, 'redirectUrl' => $redirectUrl]);
    }

    /**
     * Build an error response.
     *
     * @param \Stringable|string $message
     * @param int $statusCode
     * @return Json
     */
    private function error(\Stringable|string $message, int $statusCode): Json
    {
        return $this->jsonFactory->create()
            ->setHttpResponseCode($statusCode)
            ->setData(['message' => (string) $message]);
    }
}
