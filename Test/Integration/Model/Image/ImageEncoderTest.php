<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Test\Integration\Model\Image;

use AngelVilaplana\VisualSearch\Model\Image\ImageEncoder;
use Magento\Framework\Exception\InputException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ImageEncoderTest extends TestCase
{
    private const MAX_SIDE = 512;

    /**
     * @var string[]
     */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            unlink($file);
        }
    }

    public function testTransparentPngBecomesWhiteJpeg(): void
    {
        $image = imagecreatetruecolor(40, 40);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $encoded = $this->encoder()->encode($this->save($image, 'png'));
        $result = imagecreatefromstring($encoded);

        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($encoded)[2]);
        $this->assertNotFalse($result);
        $this->assertGreaterThan(250, imagecolorat($result, 20, 20) & 0xFF);
    }

    public function testLargeImageIsResizedKeepingItsProportions(): void
    {
        $encoded = $this->encoder()->encode($this->save(imagecreatetruecolor(2000, 1000), 'jpg'));

        $this->assertSame([self::MAX_SIDE, self::MAX_SIDE / 2], array_slice(getimagesizefromstring($encoded), 0, 2));
    }

    public function testNonImageFileIsRejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'visual_search_');
        file_put_contents($path, '<?php echo "not an image";');
        $this->files[] = $path;

        $this->expectException(InputException::class);

        $this->encoder()->encode($path);
    }

    private function encoder(): ImageEncoder
    {
        return Bootstrap::getObjectManager()->create(ImageEncoder::class);
    }

    private function save(\GdImage $image, string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), 'visual_search_') . '.' . $extension;
        $extension === 'png' ? imagepng($image, $path) : imagejpeg($image, $path);
        $this->files[] = $path;

        return $path;
    }
}
