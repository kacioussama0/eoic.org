<?php

namespace App\Http\Controllers;

use App\Models\Magazine;
use Illuminate\Support\Facades\Http;

/** Serves uploaded photos as small WebP copies, made once and then reused. */
class PhotoController extends Controller
{
    const WIDTHS = [400, 800, 1200];

    public function show(int $width, string $path)
    {
        abort_unless(in_array($width, self::WIDTHS) && is_resizable_photo($path), 404);

        $copy = storage_path("app/photos/$width/" . sha1($path) . '.webp');

        if (! is_file($copy) && ! $this->resize($path, $width, $copy)) {
            $original = storage_url($path);

            return $original ? redirect()->away($original) : abort(404);
        }

        return response()->file($copy, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    /** The picture beside a shared link: 1200 x 630 and light, because WhatsApp leaves out heavy photos. The whole photo stays visible. */
    public function share(string $path)
    {
        abort_unless(is_resizable_photo($path), 404);

        $copy = storage_path('app/photos/share/' . sha1($path) . '.jpg');

        if (! is_file($copy)) {
            $image = $this->load($path);

            if (! $image) {
                $original = storage_url($path);

                return $original ? redirect()->away($original) : abort(404);
            }

            [$width, $height] = [imagesx($image), imagesy($image)];
            $card = imagecreatetruecolor(1200, 630);
            imagefill($card, 0, 0, imagecolorallocate($card, 46, 49, 146));

            // Photos close to the shape of the card fill it; covers and posters are shown whole.
            $scale = $width / $height > 1.3 && $width / $height < 2.6 ? max(1200 / $width, 630 / $height) : min(1200 / $width, 630 / $height);
            [$w, $h] = [(int) round($width * $scale), (int) round($height * $scale)];
            imagecopyresampled($card, $image, intdiv(1200 - $w, 2), $h > 630 ? (int) ((630 - $h) * .3) : intdiv(630 - $h, 2), 0, 0, $w, $h, $width, $height);

            ob_start();
            imagejpeg($card, null, 80);
            abort_unless($this->write($copy, ob_get_clean()), 500);
        }

        return response()->file($copy, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /** The magazine PDF, for copies of the site whose files live on the public server: browsers refuse it from another domain. */
    public function book(string $locale, string $magazine)
    {
        $magazine = Magazine::findOrFail(Magazine::idFromPath($magazine));
        $path = $magazine->{Magazine::localeColumn('book', $locale)};
        abort_unless($magazine->is_published && filled($path) && uses_remote_storage(), 404);

        $copy = storage_path('app/books/' . sha1($path) . '.pdf');

        if (! is_file($copy)) {
            $response = Http::timeout(60)->get(remote_storage_url($path));
            abort_unless($response->successful(), 404);
            $this->write($copy, $response->body());
        }

        return response()->file($copy, ['Content-Type' => 'application/pdf']);
    }

    private function load(string $path): \GdImage|false
    {
        $data = is_file(public_path("storage/$path")) ? file_get_contents(public_path("storage/$path"))
            : (uses_remote_storage() ? rescue(fn () => Http::timeout(20)->get(remote_storage_url($path))->throw()->body(), null, false) : null);

        $size = $data ? @getimagesizefromstring($data) : false;

        // Very large pictures would exhaust the server's memory: those keep their original.
        if (! $size || $size[0] * $size[1] > 30_000_000 || ! function_exists('imagewebp') || ! $image = @imagecreatefromstring($data)) {
            return false;
        }

        imagepalettetotruecolor($image);

        // Phones store the rotation beside the picture; the copy loses that note, so turn the pixels.
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data('data://image/jpeg;base64,' . base64_encode($data))['Orientation'] ?? 0] ?? 0;
            $image = $angle ? imagerotate($image, $angle, 0) : $image;
        }

        return $image;
    }

    private function resize(string $path, int $width, string $copy): bool
    {
        if (! $image = $this->load($path)) {
            return false;
        }

        if (imagesx($image) > $width) {
            $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
            $small = imagecreatetruecolor($width, $height);
            imagealphablending($small, false);
            imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
            $image = $small;
        }

        imagesavealpha($image, true);
        ob_start();
        $done = imagewebp($image, null, 78);
        $webp = ob_get_clean();

        return $done && $webp && $this->write($copy, $webp);
    }

    /** Written beside its final place and then moved, so no visitor receives half a file. */
    private function write(string $file, string $contents): bool
    {
        @mkdir(dirname($file), 0755, true);
        $temporary = $file . '.' . uniqid();

        return file_put_contents($temporary, $contents) !== false && rename($temporary, $file);
    }
}
