<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Config\Model\Config\Factory as ConfigFactory;
use Magento\Config\Model\Config\TypePool;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppArea('adminhtml'),
    AppIsolation(true),
    DbIsolation(true),
]
class ConfigTest extends TestCase
{
    private const API_KEY_PATH = 'visual_search/embedder/api_key';
    private const API_KEY = 'b2f1c7e0a9d84f3e8c6a5b4d3e2f1a0b';

    public function testApiKeyIsStoredEncryptedAndReadDecrypted(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(ConfigFactory::class)->create([
            'data' => [
                'section' => 'visual_search',
                'groups' => ['embedder' => ['fields' => ['api_key' => ['value' => self::API_KEY]]]],
            ],
        ])->save();
        $objectManager->get(ReinitableConfigInterface::class)->reinit();

        $storedValue = $this->storedValue();

        $this->assertNotSame('', $storedValue);
        $this->assertStringNotContainsString(self::API_KEY, $storedValue);
        $this->assertSame(self::API_KEY, $objectManager->create(Config::class)->getEmbedderApiKey());
    }

    public function testApiKeyIsSensitiveAndNotExportedToSharedConfig(): void
    {
        $typePool = Bootstrap::getObjectManager()->get(TypePool::class);

        $this->assertTrue($typePool->isPresent(self::API_KEY_PATH, TypePool::TYPE_SENSITIVE));
    }

    private function storedValue(): string
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return (string) $connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName('core_config_data'), 'value')
                ->where('path = ?', self::API_KEY_PATH)
                ->where('scope = ?', 'default')
        );
    }
}
