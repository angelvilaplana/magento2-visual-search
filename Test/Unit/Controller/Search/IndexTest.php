<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Controller\Search;

use AngelVilaplana\VisualSearch\Api\VisualSearchInterface;
use AngelVilaplana\VisualSearch\Controller\Search\Index;
use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Image\UploadValidator;
use AngelVilaplana\VisualSearch\Model\Search\RateLimiter;
use AngelVilaplana\VisualSearch\Model\Search\ResultStorage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class IndexTest extends TestCase
{
    private const TOKEN = 'abcdefghijklmnopqrstuvwxyz012345';
    private const RESULT_URL = 'https://store.test/visualsearch/result/?token=' . self::TOKEN;

    /**
     * @var array<string,mixed>
     */
    private array $response = [];

    public function testSuccessfulSearchReturnsTokenAndResultUrl(): void
    {
        $this->createController()->execute();

        $this->assertSame(
            ['code' => 200, 'data' => ['token' => self::TOKEN, 'redirectUrl' => self::RESULT_URL]],
            $this->response
        );
    }

    public function testDisabledStoreAnswersNotFound(): void
    {
        $this->createController(enabled: false)->execute();

        $this->assertSame(404, $this->response['code']);
    }

    public function testRateLimitedClientAnswersTooManyRequests(): void
    {
        $this->createController(allowed: false)->execute();

        $this->assertSame(429, $this->response['code']);
    }

    public function testInvalidUploadShowsTheValidationMessage(): void
    {
        $this->createController(failure: new InputException(__('The image is too large.')))->execute();

        $this->assertSame(['code' => 400, 'data' => ['message' => 'The image is too large.']], $this->response);
    }

    public function testInternalErrorIsLoggedAndHiddenFromTheShopper(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->createController(
            failure: new LocalizedException(__('Visual search documents could not be indexed.')),
            logger: $logger
        )->execute();

        $this->assertSame(
            ['code' => 500, 'data' => ['message' => 'Something went wrong. Please try again later.']],
            $this->response
        );
    }

    private function createController(
        bool $enabled = true,
        bool $allowed = true,
        ?\Exception $failure = null,
        ?LoggerInterface $logger = null
    ): Index {
        $this->response = ['code' => 200];
        $json = $this->createStub(Json::class);
        $json->method('setHttpResponseCode')->willReturnCallback(function (int $code) use ($json): Json {
            $this->response['code'] = $code;

            return $json;
        });
        $json->method('setData')->willReturnCallback(function (array $data) use ($json): Json {
            $this->response['data'] = $data;

            return $json;
        });
        $jsonFactory = $this->createStub(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($json);

        $validator = $this->createStub(UploadValidator::class);
        $failure === null
            ? $validator->method('validate')->willReturn('/tmp/php123')
            : $validator->method('validate')->willThrowException($failure);
        $visualSearch = $this->createStub(VisualSearchInterface::class);
        $visualSearch->method('search')->willReturn([3, 1]);
        $resultStorage = $this->createStub(ResultStorage::class);
        $resultStorage->method('save')->willReturn(self::TOKEN);
        $rateLimiter = $this->createStub(RateLimiter::class);
        $rateLimiter->method('attempt')->willReturn($allowed);
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturn(self::RESULT_URL);
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new Index(
            $this->createStub(HttpRequest::class),
            $jsonFactory,
            $visualSearch,
            $validator,
            $resultStorage,
            $rateLimiter,
            $this->createStub(RemoteAddress::class),
            $storeManager,
            $url,
            $config,
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
