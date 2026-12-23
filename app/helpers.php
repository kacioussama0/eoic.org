<?php

use App\Support\Seo;
use Illuminate\Support\Str;

/** Path of a page in a language: Arabic has no prefix, the others start with their code. */
function localized_path(string $path = '', ?string $locale = null): string
{
    $locale ??= app()->getLocale();
    [$path, $fragment] = array_pad(explode('#', trim($path, '/'), 2), 2, null);

    $segments = array_filter([$locale === 'ar' ? null : $locale, ...explode('/', $path)], fn ($part) => filled($part));

    return implode('/', array_map('rawurlencode', $segments)) . ($fragment ? '#' . $fragment : '');
}

/** Link to a page in the current (or given) language. */
function localized_url(string $path = '', ?string $locale = null): string
{
    return url(localized_path($path, $locale));
}

/** The one public address of a page, whatever host the request came in on. */
function canonical_url(string $path = '', ?string $locale = null): string
{
    return rtrim(config('seo.url') . '/' . localized_path($path, $locale), '/') . (localized_path($path, $locale) === '' ? '/' : '');
}

function is_home(): bool
{
    return request()->is('/', 'en', 'fr');
}

function seo(): Seo
{
    return app(Seo::class);
}

/** Plain text from HTML or from text whose entities were escaped more than once. */
function clean_text(?string $text): string
{
    $text = strip_tags(str_replace('<', ' <', (string) $text));

    for ($i = 0; $i < 4 && $text !== ($decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5)); $i++) {
        $text = $decoded;
    }

    return Str::squish($text);
}

/** Short, readable slug. Arabic letters are kept; other languages become plain ASCII. */
function short_slug(?string $text, string $locale): string
{
    $text = clean_text($text);
    $text = $locale === 'ar'
        ? preg_replace('/[\p{Mn}\x{0640}]+/u', '', mb_strtolower($text))
        : Str::lower(Str::ascii(str_replace(['’', "'", '`'], '', $text)));
    $slug = trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $text), '-');

    // Cut long titles at the last whole word.
    return mb_strlen($slug) > 60 ? preg_replace('/-[^-]*$/u', '', mb_substr($slug, 0, 61)) : $slug;
}

/** True on copies of the site (such as localhost) whose uploads live on the public server. */
function uses_remote_storage(): bool
{
    return request()->getHost() !== parse_url(config('seo.storage'), PHP_URL_HOST);
}

function remote_storage_url(string $path): string
{
    return config('seo.storage') . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
}

/** Address of an uploaded file: this server's copy, else the public one; null when there is none. */
function storage_url(?string $path): ?string
{
    return match (true) {
        blank($path) => null,
        is_file(public_path("storage/$path")) => asset("storage/$path"),
        uses_remote_storage() => remote_storage_url($path),
        default => null,
    };
}

function is_resizable_photo(string $path): bool
{
    return preg_match('~^[\w-][\w./-]*\.(jpe?g|png|webp)$~i', $path) && ! str_contains($path, '..');
}

/** src, srcset and sizes of an uploaded photo. $sizes says how wide it is shown. */
function photo_attributes(?string $path, string $sizes = '(min-width: 992px) 400px, 100vw'): \Illuminate\Support\HtmlString
{
    if (blank($path) || ! is_resizable_photo($path)) {
        return new \Illuminate\Support\HtmlString('src="' . e(storage_url($path)) . '"');
    }

    $copy = fn ($width) => route('photo', ['width' => $width, 'path' => $path]);
    $set = collect(\App\Http\Controllers\PhotoController::WIDTHS)->map(fn ($width) => $copy($width) . " {$width}w")->join(', ');

    return new \Illuminate\Support\HtmlString('src="' . e($copy(800)) . '" srcset="' . e($set) . '" sizes="' . e($sizes) . '" decoding="async"');
}

/** One fixed size of an uploaded photo, for CSS backgrounds. */
function photo_url(?string $path, int $width = 400): ?string
{
    return filled($path) && is_resizable_photo($path) ? route('photo', ['width' => $width, 'path' => $path]) : storage_url($path);
}
