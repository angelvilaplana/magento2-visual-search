<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Unit\Model\Image;

use AngelVilaplana\VisualSearch\Model\Image\TransparencyFlattener;
use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\TestCase;

class TransparencyFlattenerTest extends TestCase
{
    public function testTransparentPixelsBecomeWhiteJpeg(): void
    {
        $image = imagecreatetruecolor(4, 4);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $flattened = (new TransparencyFlattener())->flatten($png);
        $result = imagecreatefromstring($flattened);

        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($flattened)[2]);
        $this->assertNotFalse($result);
        $this->assertGreaterThan(250, imagecolorat($result, 1, 1) & 0xFF);
    }

    public function testInvalidImageIsRejected(): void
    {
        $this->expectException(InputException::class);

        (new TransparencyFlattener())->flatten('not an image');
    }
}
