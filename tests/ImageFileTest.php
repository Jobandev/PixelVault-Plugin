<?php namespace PixelVault\Publishing\Tests;

use October\Rain\Exception\ValidationException;
use TestCase;
use PixelVault\Publishing\Models\ImageFile;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImageFileTest extends TestCase
{
    private string $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->source = tempnam(sys_get_temp_dir(), 'pixelvault-test-');
    }

    protected function tearDown(): void
    {
        unlink($this->source);
        parent::tearDown();
    }

    public function testRejectsTextNamedLikeAnImage(): void
    {
        file_put_contents($this->source, 'This is plain text.');

        $this->expectException(ValidationException::class);
        (new ImageFile)->fromPost($this->upload());
    }

    public function testRejectsImageWithMismatchedExtension(): void
    {
        imagepng(imagecreatetruecolor(4, 4), $this->source);

        $this->expectException(ValidationException::class);
        (new ImageFile)->fromPost($this->upload('photo.jpg'));
    }

    public function testRejectsExcessiveDimensions(): void
    {
        imagepng(imagecreatetruecolor(4097, 1), $this->source);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('4096 pixels');
        (new ImageFile)->fromPost($this->upload());
    }

    public function testRejectsOversizedUpload(): void
    {
        file_put_contents($this->source, str_repeat('x', 2 * 1024 * 1024 + 1));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('2 MiB');
        (new ImageFile)->fromPost($this->upload());
    }

    public function testReencodesImageWithoutRetainingTrailingBytes(): void
    {
        imagepng(imagecreatetruecolor(4, 4), $this->source);
        file_put_contents($this->source, 'payload-trailer', FILE_APPEND);

        $file = new class extends ImageFile {
            public string $encoded;
            public string $name;

            public function fromFile($filePath, $filename = null)
            {
                $this->encoded = file_get_contents($filePath);
                $this->name = $filename;

                return $this;
            }
        };

        $file->fromPost($this->upload());
        $this->assertSame('image.png', $file->name);
        $this->assertStringNotContainsString('payload-trailer', $file->encoded);
        $this->assertSame([4, 4, IMAGETYPE_PNG], array_slice(getimagesizefromstring($file->encoded), 0, 3));
    }

    private function upload(string $name = 'photo.png'): UploadedFile
    {
        return new UploadedFile($this->source, $name, 'image/png', UPLOAD_ERR_OK, true);
    }
}

