<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Index;

use Magento\AdvancedSearch\Model\Client\ClientResolver;
use Magento\Framework\Exception\LocalizedException;
use Magento\OpenSearch\Model\SearchClient;

/**
 * Reuses the OpenSearch connection configured for the Magento catalog search.
 */
class ClientProvider
{
    /**
     * @var SearchClient|null
     */
    private ?SearchClient $client = null;

    /**
     * @param ClientResolver $clientResolver
     */
    public function __construct(
        private readonly ClientResolver $clientResolver
    ) {
    }

    /**
     * Get the OpenSearch client for the configured search engine.
     *
     * @return SearchClient
     * @throws LocalizedException
     */
    public function getClient(): SearchClient
    {
        if ($this->client === null) {
            $client = $this->clientResolver->create();
            if (!$client instanceof SearchClient) {
                throw new LocalizedException(__('Visual search requires OpenSearch as the catalog search engine.'));
            }
            $this->client = $client;
        }

        return $this->client;
    }
}
