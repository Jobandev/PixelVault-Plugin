<?php namespace PixelVault\Publishing\Models;

use October\Rain\Exception\ValidationException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use System\Models\File;

class ImageFile extends File
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_SIDE = 4096;
    private const MAX_PIXELS = 12_000_000;
    private const FORMATS = [
        IMAGETYPE_JPEG => ['image/jpeg', ['jpg', 'jpeg'], 'jpg'],
        IMAGETYPE_PNG => ['image/png', ['png'], 'png'],
        IMAGETYPE_WEBP => ['image/webp', ['webp'], 'webp'],
    ];

    public function beforeSave()
    {
        if (!$this->exists) {
            $this->attachment_type = Image::class;
            $this->is_public = false;
        }

        parent::beforeSave();
    }

    public function fromPost($fileInput)
    {
        $upload = is_string($fileInput) ? files($fileInput) : $fileInput;
        if (!$upload instanceof UploadedFile || !$upload->isValid() ||
            !$upload->getSize() || $upload->getSize() > self::MAX_BYTES) {
            throw $this->invalid('Upload a valid image of 2 MiB or less.');
        }

        $path = $upload->getPathname();
        $dimensions = @getimagesize($path);
        $format = self::FORMATS[$dimensions[2] ?? 0] ?? null;
        if (!$format || $upload->getMimeType() !== $format[0] ||
            !in_array(strtolower($upload->getClientOriginalExtension()), $format[1], true)) {
            throw $this->invalid('Choose a JPEG, PNG, or WebP file with a matching extension.');
        }

        [$width, $height] = $dimensions;
        if ($width < 1 || $height < 1 || $width > self::MAX_SIDE || $height > self::MAX_SIDE ||
            $width * $height > self::MAX_PIXELS) {
            throw $this->invalid('Images must fit within 4096 pixels per side and 12 megapixels.');
        }

        $bytes = file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (!$image) {
            throw $this->invalid('The uploaded image could not be decoded.');
        }

        // Re-encode decoded pixels to discard original metadata and trailing data.
        ob_start();
        try {
            imagesavealpha($image, true);
            $written = match ($dimensions[2]) {
                IMAGETYPE_JPEG => imagejpeg($image, null, 88),
                IMAGETYPE_PNG => imagepng($image),
                IMAGETYPE_WEBP => imagewebp($image, null, 85),
            };
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (!$written || !$encoded || strlen($encoded) > self::MAX_BYTES) {
            throw $this->invalid('The processed image exceeds the storage limit or could not be encoded.');
        }

        return parent::fromData($encoded, 'image.' . $format[2]);
    }

    private function invalid(string $message): ValidationException
    {
        return new ValidationException(['image_file' => $message]);
    }
}

