<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_ENABLED = 'visual_search/general/enabled';
    private const XML_PATH_EMBEDDER_ENDPOINT = 'visual_search/embedder/endpoint';
    private const XML_PATH_EMBEDDER_API_KEY = 'visual_search/embedder/api_key';
    private const XML_PATH_EMBEDDER_TIMEOUT = 'visual_search/embedder/timeout';
    private const XML_PATH_EMBEDDER_BATCH_SIZE = 'visual_search/embedder/batch_size';
    private const XML_PATH_RESULT_LIMIT = 'visual_search/search/result_limit';
    private const XML_PATH_MAX_UPLOAD_SIZE = 'visual_search/search/max_upload_size';
    private const XML_PATH_RATE_LIMIT = 'visual_search/search/rate_limit';
    private const XML_PATH_RECOGNITION_ENABLED = 'visual_search/category_recognition/enabled';
    private const XML_PATH_RECOGNITION_CATEGORIES = 'visual_search/category_recognition/categories';
    private const XML_PATH_RECOGNITION_THRESHOLD = 'visual_search/category_recognition/threshold';
    private const XML_PATH_RELEVANCE_MARGIN = 'visual_search/search/relevance_margin';
    private const XML_PATH_NEAR_IDENTICAL = 'visual_search/search/near_identical_similarity';
    private const XML_PATH_DETECT_OUT_OF_CATALOG = 'visual_search/category_recognition/detect_out_of_catalog';
    private const XML_PATH_INDEX_PREFIX = 'catalog/search/opensearch_index_prefix';
    private const BYTES_PER_MEGABYTE = 1048576;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Check whether visual search is enabled for the store.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Get the embedding server base URL without a trailing slash.
     *
     * @return string
     */
    public function getEmbedderEndpoint(): string
    {
        return rtrim((string) $this->scopeConfig->getValue(self::XML_PATH_EMBEDDER_ENDPOINT), '/');
    }

    /**
     * Get the decrypted API key sent to the embedding server; empty when none is configured.
     *
     * @return string
     */
    public function getEmbedderApiKey(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_EMBEDDER_API_KEY));
    }

    /**
     * Get the embedding server request timeout in seconds.
     *
     * @return int
     */
    public function getEmbedderTimeout(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_EMBEDDER_TIMEOUT);
    }

    /**
     * Get how many images are sent to the embedding server per request.
     *
     * @return int
     */
    public function getEmbedderBatchSize(): int
    {
        return max(1, (int) $this->scopeConfig->getValue(self::XML_PATH_EMBEDDER_BATCH_SIZE));
    }

    /**
     * Get the maximum number of products returned by a search.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getResultLimit(?int $storeId = null): int
    {
        return max(1, (int) $this->scopeConfig->getValue(
            self::XML_PATH_RESULT_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * Get the maximum accepted upload size in bytes.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getMaxUploadSize(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_MAX_UPLOAD_SIZE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) * self::BYTES_PER_MEGABYTE;
    }

    /**
     * Get the number of searches allowed per client and minute.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getRateLimit(?int $storeId = null): int
    {
        return max(1, (int) $this->scopeConfig->getValue(
            self::XML_PATH_RATE_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * Check whether search results are limited to the category recognized in the image.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCategoryRecognitionEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_RECOGNITION_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get the IDs of the categories the image can be recognized as; empty means all leaf categories.
     *
     * @param int|null $storeId
     * @return int[]
     */
    public function getRecognitionCategoryIds(?int $storeId = null): array
    {
        $value = (string) $this->scopeConfig->getValue(
            self::XML_PATH_RECOGNITION_CATEGORIES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return array_values(array_filter(array_map('intval', explode(',', $value))));
    }

    /**
     * Get the minimum probability for a recognized category to be applied.
     *
     * @param int|null $storeId
     * @return float
     */
    public function getRecognitionThreshold(?int $storeId = null): float
    {
        return (float) $this->scopeConfig->getValue(
            self::XML_PATH_RECOGNITION_THRESHOLD,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get how much less similar than the best result a product can be and still be shown.
     *
     * @param int|null $storeId
     * @return float
     */
    public function getRelevanceMargin(?int $storeId = null): float
    {
        return (float) $this->scopeConfig->getValue(
            self::XML_PATH_RELEVANCE_MARGIN,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get the similarity above which a product is shown even outside the recognized category.
     *
     * @param int|null $storeId
     * @return float
     */
    public function getNearIdenticalSimilarity(?int $storeId = null): float
    {
        return (float) $this->scopeConfig->getValue(
            self::XML_PATH_NEAR_IDENTICAL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Check whether photos of products the store does not sell return no results.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isOutOfCatalogDetectionEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_DETECT_OUT_OF_CATALOG,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get the OpenSearch index prefix shared with the Magento catalog search indices.
     *
     * @return string
     */
    public function getIndexPrefix(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_INDEX_PREFIX);
    }
}
