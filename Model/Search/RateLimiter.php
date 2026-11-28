<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Limits how many searches a client can run per minute.
 */
class RateLimiter
{
    private const CACHE_KEY_PREFIX = 'visual_search_rate_';
    private const WINDOW_SECONDS = 60;

    /**
     * @param CacheInterface $cache
     * @param DateTime $dateTime
     * @param Config $config
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly DateTime $dateTime,
        private readonly Config $config
    ) {
    }

    /**
     * Register an attempt for the client and tell whether it is within the allowed rate.
     *
     * @param string $clientId
     * @param int $storeId
     * @return bool
     */
    public function attempt(string $clientId, int $storeId): bool
    {
        $window = intdiv($this->dateTime->gmtTimestamp(), self::WINDOW_SECONDS);
        $key = self::CACHE_KEY_PREFIX . hash('sha256', $clientId . '|' . $window);
        $attempts = (int) $this->cache->load($key) + 1;

        if ($attempts > $this->config->getRateLimit($storeId)) {
            return false;
        }

        $this->cache->save((string) $attempts, $key, [], self::WINDOW_SECONDS);

        return true;
    }
}
