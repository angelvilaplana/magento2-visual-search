<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Index;

use AngelVilaplana\VisualSearch\Model\Index\ClientProvider;
use Magento\AdvancedSearch\Model\Client\ClientInterface;
use Magento\AdvancedSearch\Model\Client\ClientResolver;
use Magento\Framework\Exception\LocalizedException;
use Magento\OpenSearch\Model\SearchClient;
use PHPUnit\Framework\TestCase;

class ClientProviderTest extends TestCase
{
    public function testOpenSearchClientIsCreatedOnce(): void
    {
        $client = $this->createStub(SearchClient::class);
        $resolver = $this->createMock(ClientResolver::class);
        $resolver->expects($this->once())->method('create')->willReturn($client);
        $provider = new ClientProvider($resolver);

        $this->assertSame($client, $provider->getClient());
        $this->assertSame($client, $provider->getClient());
    }

    public function testOtherSearchEnginesAreRejected(): void
    {
        $resolver = $this->createStub(ClientResolver::class);
        $resolver->method('create')->willReturn($this->createStub(ClientInterface::class));

        $this->expectException(LocalizedException::class);

        (new ClientProvider($resolver))->getClient();
    }
}
