<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Image;

use AngelVilaplana\VisualSearch\Model\Config;
use AngelVilaplana\VisualSearch\Model\Image\UploadValidator;
use Magento\Framework\Exception\InputException;
use Magento\Framework\File\Mime;
use Magento\Framework\File\Uploader;
use Magento\Framework\File\UploaderFactory;
use Magento\Framework\Filesystem\Driver\File;
use PHPUnit\Framework\TestCase;

class UploadValidatorTest extends TestCase
{
    private const PATH = '/tmp/php123';
    private const MAX_UPLOAD_SIZE = 1000;

    public function testValidImageReturnsItsPath(): void
    {
        $this->assertSame(self::PATH, $this->createValidator($this->png(10, 10))->validate($this->upload(), 1));
    }

    public function testMissingFileIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->createValidator($this->png(10, 10))->validate(null, 1);
    }

    public function testFailedUploadIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->createValidator($this->png(10, 10))->validate(['error' => UPLOAD_ERR_PARTIAL] + $this->upload(), 1);
    }

    public function testPathNotCreatedByAnUploadIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->createValidator($this->png(10, 10), false)->validate($this->upload(), 1);
    }

    public function testFileOverSizeLimitIsRejected(): void
    {
        $this->expectException(InputException::class);

        $upload = ['size' => self::MAX_UPLOAD_SIZE + 1] + $this->upload();

        $this->createValidator($this->png(10, 10))->validate($upload, 1);
    }

    public function testNonImageMimeTypeIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->createValidator($this->png(10, 10), true, 'text/html')->validate($this->upload(), 1);
    }

    public function testImageWithTooManyPixelsIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->createValidator($this->png(6000, 6000))->validate($this->upload(), 1);
    }

    /**
     * @return array<string,mixed>
     */
    private function upload(): array
    {
        return ['error' => UPLOAD_ERR_OK, 'tmp_name' => self::PATH, 'size' => 100];
    }

    private function png(int $width, int $height): string
    {
        $image = imagecreate($width, $height);
        imagecolorallocate($image, 255, 255, 255);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function createValidator(
        string $contents,
        bool $uploaded = true,
        string $mime = 'image/png'
    ): UploadValidator {
        $uploaderFactory = $this->createStub(UploaderFactory::class);
        if ($uploaded) {
            $uploaderFactory->method('create')->willReturn($this->createStub(Uploader::class));
        } else {
            $uploaderFactory->method('create')->willThrowException(new \InvalidArgumentException());
        }
        $fileDriver = $this->createStub(File::class);
        $fileDriver->method('fileGetContents')->willReturn($contents);
        $mimeType = $this->createStub(Mime::class);
        $mimeType->method('getMimeType')->willReturn($mime);
        $config = $this->createStub(Config::class);
        $config->method('getMaxUploadSize')->willReturn(self::MAX_UPLOAD_SIZE);

        return new UploadValidator($uploaderFactory, $fileDriver, $mimeType, $config);
    }
}
