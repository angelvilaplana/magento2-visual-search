<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testEndpointHasNoTrailingSlash(): void
    {
        $config = $this->config(['visual_search/embedder/endpoint' => 'http://embedder:8080/']);

        $this->assertSame('http://embedder:8080', $config->getEmbedderEndpoint());
    }

    public function testApiKeyIsTrimmed(): void
    {
        $config = $this->config(['visual_search/embedder/api_key' => " secret-key\n"]);

        $this->assertSame('secret-key', $config->getEmbedderApiKey());
    }

    public function testApiKeyIsEmptyWhenNotConfigured(): void
    {
        $this->assertSame('', $this->config([])->getEmbedderApiKey());
    }

    public function testUploadSizeIsConvertedFromMegabytesToBytes(): void
    {
        $this->assertSame(5242880, $this->config(['visual_search/search/max_upload_size' => '5'])->getMaxUploadSize());
    }

    public function testRecognitionCategoriesAreParsedFromTheMultiselectValue(): void
    {
        $config = $this->config(['visual_search/category_recognition/categories' => '14,23,,abc,16']);

        $this->assertSame([14, 23, 16], $config->getRecognitionCategoryIds());
    }

    public function testEmptyRecognitionCategoriesMeansAllLeafCategories(): void
    {
        $this->assertSame([], $this->config([])->getRecognitionCategoryIds());
    }

    public function testCountsNeverDropBelowOne(): void
    {
        $config = $this->config([
            'visual_search/embedder/batch_size' => '0',
            'visual_search/search/result_limit' => '-3',
            'visual_search/search/rate_limit' => '',
        ]);

        $this->assertSame(1, $config->getEmbedderBatchSize());
        $this->assertSame(1, $config->getResultLimit());
        $this->assertSame(1, $config->getRateLimit());
    }

    /**
     * @param array<string,string> $values
     * @return Config
     */
    private function config(array $values): Config
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $values[$path] ?? null
        );

        return new Config($scopeConfig);
    }
}
