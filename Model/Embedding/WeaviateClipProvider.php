<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Embedding;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Client for the Weaviate multi2vec-clip inference server (POST /vectorize).
 */
class WeaviateClipProvider implements EmbeddingProviderInterface
{
    private const VECTORIZE_PATH = '/vectorize';
    private const HTTP_OK = 200;
    private const AUTHORIZATION_SCHEME = 'Bearer ';

    /**
     * @param CurlFactory $curlFactory
     * @param Json $json
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly Json $json,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritdoc
     */
    public function embedImages(array $images): array
    {
        return $this->embed('images', 'imageVectors', array_map('base64_encode', $images));
    }

    /**
     * @inheritdoc
     */
    public function embedTexts(array $texts): array
    {
        return $this->embed('texts', 'textVectors', $texts);
    }

    /**
     * Embed the inputs in batches and return unit-length vectors.
     *
     * @param string $inputField
     * @param string $outputField
     * @param string[] $inputs
     * @return float[][]
     * @throws LocalizedException
     */
    private function embed(string $inputField, string $outputField, array $inputs): array
    {
        $vectors = [];
        foreach (array_chunk($inputs, $this->config->getEmbedderBatchSize()) as $batch) {
            array_push($vectors, ...$this->requestVectors($inputField, $outputField, $batch));
        }

        return array_map($this->normalize(...), $vectors);
    }

    /**
     * Send one batch to the embedding server.
     *
     * @param string $inputField
     * @param string $outputField
     * @param string[] $inputs
     * @return float[][]
     * @throws LocalizedException
     */
    private function requestVectors(string $inputField, string $outputField, array $inputs): array
    {
        $curl = $this->curlFactory->create();
        $curl->setTimeout($this->config->getEmbedderTimeout());
        $curl->addHeader('Content-Type', 'application/json');
        $apiKey = $this->config->getEmbedderApiKey();
        if ($apiKey !== '') {
            $curl->addHeader('Authorization', self::AUTHORIZATION_SCHEME . $apiKey);
        }

        try {
            $curl->post(
                $this->config->getEmbedderEndpoint() . self::VECTORIZE_PATH,
                $this->json->serialize([$inputField => $inputs])
            );
            $response = $curl->getStatus() === self::HTTP_OK ? $this->json->unserialize($curl->getBody()) : [];
        } catch (\Exception $exception) {
            $this->logger->error('Visual search embedding request failed.', ['exception' => $exception]);
            $response = [];
        }

        $vectors = $response[$outputField] ?? null;
        if (!is_array($vectors) || count($vectors) !== count($inputs)) {
            $this->logger->error('Unexpected embedding server response.', ['status' => $curl->getStatus()]);
            throw new LocalizedException(__('The image could not be processed. Please try again later.'));
        }

        return $vectors;
    }

    /**
     * Scale a vector to unit length so inner product equals cosine similarity.
     *
     * @param float[] $vector
     * @return float[]
     */
    private function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(static fn (float $value): float => $value * $value, $vector)));
        if ($length == 0.0) {
            return $vector;
        }

        return array_map(static fn (float $value): float => $value / $length, $vector);
    }
}
