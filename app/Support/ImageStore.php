<?php

namespace App\Support;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Her pictures (covers, pictures in essays and stories): opened with GD, made no bigger than they need to be,
 * stored as WebP on the media disk.
 */
class ImageStore
{
    /** The widths, in pixels, of the smaller copies made of a cover. A copy is never made wider than the original. */
    public const VARIANT_WIDTHS = [120, 240, 480, 960];

    private const QUALITY = 84;

    /**
     * The validation rules for an uploaded picture: a JPG, PNG or WebP no bigger than the given size.
     *
     * @return list<string>
     */
    public static function uploadRules(int $maxKilobytes = 15360): array
    {
        return ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKilobytes];
    }

    /**
     * @param  string  $field  the form field, for the error message
     */
    public static function store(UploadedFile $file, string $folder, int $maxSide, User $by, string $field): Media
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ValidationException::withMessages([$field => 'That picture couldn’t be opened. Try another.']);
        }

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, $maxSide / max($width, $height));

        if ($scale < 1) {
            $image = imagescale($image, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC) ?: $image;
        }

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $bytes = (string) ob_get_clean();

        $disk = (string) config('eyiwetemi.media_disk');
        $path = $folder.'/'.Str::uuid().'.webp';
        Storage::disk($disk)->put($path, $bytes, 'public');

        return Media::query()->create([
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime' => 'image/webp',
            'size' => strlen($bytes),
            'width' => imagesx($image),
            'height' => imagesy($image),
            'uploaded_by' => $by->id,
        ]);
    }

    /**
     * The address of one smaller copy: `covers/x.webp` becomes `covers/x-w480.webp`.
     *
     * @throws InvalidArgumentException when the path is not a WebP
     */
    public static function variantPath(string $path, int $width): string
    {
        if (! str_ends_with($path, '.webp')) {
            throw new InvalidArgumentException('A picture without a WebP path has no smaller copies: '.$path);
        }

        return substr($path, 0, -strlen('.webp')).'-w'.$width.'.webp';
    }

    /**
     * Writes each smaller copy that the picture has no file for yet, then records the widths that exist.
     * Running it again writes nothing new.
     *
     * @return int how many files were written
     *
     * @throws RuntimeException when the stored picture cannot be opened
     */
    public static function makeVariants(Media $media): int
    {
        $disk = Storage::disk($media->disk);
        $image = @imagecreatefromstring((string) $disk->get($media->path));

        if ($image === false) {
            throw new RuntimeException('The picture at '.$media->path.' could not be opened.');
        }

        $written = 0;
        $widths = [];

        foreach (self::VARIANT_WIDTHS as $width) {
            if ($width >= imagesx($image)) {
                continue;
            }

            $widths[] = $width;
            $path = self::variantPath($media->path, $width);

            if ($disk->exists($path)) {
                continue;
            }

            $scaled = imagescale($image, $width, -1, IMG_BICUBIC);

            if ($scaled === false) {
                throw new RuntimeException('The picture at '.$media->path.' could not be made '.$width.' px wide.');
            }

            ob_start();
            imagewebp($scaled, null, self::QUALITY);
            $disk->put($path, (string) ob_get_clean(), 'public');
            $written++;
        }

        $media->forceFill([
            'variant_widths' => $widths,
            'width' => $media->width ?? imagesx($image),
            'height' => $media->height ?? imagesy($image),
        ])->save();

        return $written;
    }

    /**
     * Deletes every smaller copy of a picture, whether or not its record lists them.
     */
    public static function deleteVariants(Media $media): void
    {
        $disk = Storage::disk($media->disk);

        foreach (self::VARIANT_WIDTHS as $width) {
            $disk->delete(self::variantPath($media->path, $width));
        }
    }
}
