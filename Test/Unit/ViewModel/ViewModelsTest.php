<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\ViewModel;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\ViewModel\SearchForm;
use AngelVilaplana\VisualSearch\ViewModel\SearchPhoto;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class ViewModelsTest extends TestCase
{
    public function testSearchFormConfiguresTheJavaScriptComponent(): void
    {
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturn('https://store.test/visualsearch/search/');
        $config = $this->createStub(Config::class);
        $config->method('getMaxUploadSize')->willReturn(5242880);

        $mageInit = json_decode((new SearchForm($url, new Json(), $config))->getMageInit(), true);

        $this->assertSame(
            [
                'searchUrl' => 'https://store.test/visualsearch/search/',
                'maxFileSize' => 5242880,
                'maxImageSide' => 1024,
                'photoStorageKeyPrefix' => SearchPhoto::STORAGE_KEY_PREFIX,
            ],
            $mageInit['AngelVilaplana_VisualSearch/js/visual-search']
        );
    }

    public function testSearchFormExposesEachValueForOtherFrontends(): void
    {
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturn('https://store.test/visualsearch/search/');
        $config = $this->createStub(Config::class);
        $config->method('getMaxUploadSize')->willReturn(5242880);

        $viewModel = new SearchForm($url, new Json(), $config);

        $this->assertSame('https://store.test/visualsearch/search/', $viewModel->getSearchUrl());
        $this->assertSame(5242880, $viewModel->getMaxFileSize());
        $this->assertSame(1024, $viewModel->getMaxImageSide());
        $this->assertSame(SearchPhoto::STORAGE_KEY_PREFIX, $viewModel->getPhotoStorageKeyPrefix());
    }

    public function testSearchPhotoReadsThePhotoStoredForTheToken(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn('abc123');

        $viewModel = new SearchPhoto($request, new Json());
        $mageInit = json_decode($viewModel->getMageInit(), true);

        $this->assertSame(SearchPhoto::STORAGE_KEY_PREFIX . 'abc123', $viewModel->getStorageKey());
        $this->assertSame(
            ['storageKey' => SearchPhoto::STORAGE_KEY_PREFIX . 'abc123'],
            $mageInit['AngelVilaplana_VisualSearch/js/visual-search-photo']
        );
    }
}
