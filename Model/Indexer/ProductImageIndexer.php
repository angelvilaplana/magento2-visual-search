<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Indexer;

use Magento\Framework\Indexer\ActionInterface as IndexerActionInterface;
use Magento\Framework\Mview\ActionInterface as MviewActionInterface;

class ProductImageIndexer implements IndexerActionInterface, MviewActionInterface
{
    /**
     * @param IndexBuilder $indexBuilder
     */
    public function __construct(
        private readonly IndexBuilder $indexBuilder
    ) {
    }

    /**
     * @inheritdoc
     */
    public function executeFull()
    {
        $this->indexBuilder->rebuildAll();
    }

    /**
     * @inheritdoc
     */
    public function executeList(array $ids)
    {
        $this->indexBuilder->rebuildProducts(array_map('intval', $ids));
    }

    /**
     * @inheritdoc
     */
    public function executeRow($id)
    {
        $this->indexBuilder->rebuildProducts([(int) $id]);
    }

    /**
     * @inheritdoc
     */
    public function execute($ids)
    {
        $this->indexBuilder->rebuildProducts(array_map('intval', $ids));
    }
}
