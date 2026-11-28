<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model;

use Magento\Store\Model\StoreManagerInterface;

class EnabledStores
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config
    ) {
    }

    /**
     * Get the IDs of the active stores where visual search is enabled.
     *
     * @return int[]
     */
    public function getIds(): array
    {
        $storeIds = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            if ($store->getIsActive() && $this->config->isEnabled($storeId)) {
                $storeIds[] = $storeId;
            }
        }

        return $storeIds;
    }
}
