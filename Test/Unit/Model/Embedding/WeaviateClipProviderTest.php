<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Embedding;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Embedding\WeaviateClipProvider;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WeaviateClipProviderTest extends TestCase
{
    public function testEmbedImagesSendsBatchesAndReturnsUnitVectors(): void
    {
        $curl = $this->createMock(Curl::class);
        $curl->expects($this->exactly(2))
            ->method('post')
            ->with('http://embedder:8080/vectorize', $this->isString());
        $curl->method('getStatus')->willReturn(200);
        $curl->method('getBody')->willReturnOnConsecutiveCalls(
            '{"imageVectors":[[3,4],[0,2]]}',
            '{"imageVectors":[[1,0]]}'
        );

        $vectors = $this->createProvider($curl, 2)->embedImages(['first', 'second', 'third']);

        $this->assertEqualsWithDelta([[0.6, 0.8], [0.0, 1.0], [1.0, 0.0]], $vectors, 0.0001);
    }

    public function testEmbedTextsSendsTextsAndReturnsUnitVectors(): void
    {
        $curl = $this->createMock(Curl::class);
        $curl->expects($this->once())
            ->method('post')
            ->with('http://embedder:8080/vectorize', '{"texts":["a photo of jackets"]}');
        $curl->method('getStatus')->willReturn(200);
        $curl->method('getBody')->willReturn('{"textVectors":[[0,5]]}');

        $vectors = $this->createProvider($curl, 16)->embedTexts(['a photo of jackets']);

        $this->assertEqualsWithDelta([[0.0, 1.0]], $vectors, 0.0001);
    }

    public function testApiKeyIsSentAsBearerToken(): void
    {
        $headers = $this->sentHeaders('secret-key');

        $this->assertSame('Bearer secret-key', $headers['Authorization'] ?? null);
    }

    public function testNoAuthorizationHeaderIsSentWithoutApiKey(): void
    {
        $headers = $this->sentHeaders('');

        $this->assertArrayNotHasKey('Authorization', $headers);
        $this->assertSame('application/json', $headers['Content-Type'] ?? null);
    }

    public function testEmbedImagesFailsOnServerError(): void
    {
        $curl = $this->createStub(Curl::class);
        $curl->method('getStatus')->willReturn(500);

        $this->expectException(LocalizedException::class);

        $this->createProvider($curl, 16)->embedImages(['image']);
    }

    public function testEmbedImagesFailsWhenVectorCountDoesNotMatch(): void
    {
        $curl = $this->createStub(Curl::class);
        $curl->method('getStatus')->willReturn(200);
        $curl->method('getBody')->willReturn('{"imageVectors":[[1,0]]}');

        $this->expectException(LocalizedException::class);

        $this->createProvider($curl, 16)->embedImages(['first', 'second']);
    }

    /**
     * @param string $apiKey
     * @return array<string,string>
     */
    private function sentHeaders(string $apiKey): array
    {
        $headers = [];
        $curl = $this->createStub(Curl::class);
        $curl->method('addHeader')->willReturnCallback(
            static function (string $name, string $value) use (&$headers): void {
                $headers[$name] = $value;
            }
        );
        $curl->method('getStatus')->willReturn(200);
        $curl->method('getBody')->willReturn('{"textVectors":[[1,0]]}');

        $this->createProvider($curl, 16, $apiKey)->embedTexts(['a photo of jackets']);

        return $headers;
    }

    private function createProvider(Curl $curl, int $batchSize, string $apiKey = ''): WeaviateClipProvider
    {
        $curlFactory = $this->createStub(CurlFactory::class);
        $curlFactory->method('create')->willReturn($curl);
        $config = $this->createStub(Config::class);
        $config->method('getEmbedderEndpoint')->willReturn('http://embedder:8080');
        $config->method('getEmbedderTimeout')->willReturn(30);
        $config->method('getEmbedderBatchSize')->willReturn($batchSize);
        $config->method('getEmbedderApiKey')->willReturn($apiKey);

        return new WeaviateClipProvider($curlFactory, new Json(), $config, $this->createStub(LoggerInterface::class));
    }
}
