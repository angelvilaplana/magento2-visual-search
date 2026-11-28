<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Cron;

use AngelVilaplana\VisualSearch\Model\Search\LabelCacheWarmer;

class WarmUpLabelCache
{
    /**
     * @param LabelCacheWarmer $labelCacheWarmer
     */
    public function __construct(
        private readonly LabelCacheWarmer $labelCacheWarmer
    ) {
    }

    /**
     * Recompute the label embeddings after the cache was flushed or categories changed.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->labelCacheWarmer->execute();
    }
}
