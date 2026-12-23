<?php

namespace App\Models\Concerns;

use App\Support\LinkCode;
use Illuminate\Database\Eloquent\Builder;

/**
 * A model with a public page in each language, at "{section}/{code}".
 * The code stands for the id and finds the record, so titles may repeat or change without breaking links.
 *
 * Models define PAGE_SECTION, PAGE_TITLE (title column) and PAGE_REQUIRES (columns that must be filled).
 */
trait HasPage
{
    public static function localeColumn(string $column, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar' ? $column : "{$column}_{$locale}";
    }

    public function titleIn(?string $locale = null): ?string
    {
        $title = clean_text($this->{static::localeColumn(static::PAGE_TITLE, $locale)});

        return $title === '' || $title === 'null' ? null : $title;
    }

    public function availableIn(string $locale): bool
    {
        return $this->titleIn($locale) !== null
            && collect(static::PAGE_REQUIRES)->every(fn ($column) => filled($this->{static::localeColumn($column, $locale)}));
    }

    /** Languages this record can be read in. */
    public function locales(): array
    {
        return array_values(array_filter(['ar', 'en', 'fr'], fn ($locale) => $this->availableIn($locale)));
    }

    /** The given language when available, otherwise the first one that is. */
    public function bestLocale(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $locales = $this->locales();

        return in_array($locale, $locales) ? $locale : ($locales[0] ?? 'ar');
    }

    /** The same in every language; the language itself is in front of it, as in "en/posts/k7m2x9q". */
    public function pagePath(): string
    {
        return static::PAGE_SECTION . '/' . $this->linkCode();
    }

    public function url(?string $locale = null): string
    {
        $locale = $this->bestLocale($locale);

        return localized_url($this->pagePath(), $locale);
    }

    /** Language => path, for language links and the sitemap. */
    public function alternates(): array
    {
        return collect($this->locales())->mapWithKeys(fn ($locale) => [$locale => $this->pagePath()])->all();
    }

    public function scopeReadableIn(Builder $query, ?string $locale = null): void
    {
        foreach ([static::PAGE_TITLE, ...static::PAGE_REQUIRES] as $column) {
            $query->whereNotNull(static::localeColumn($column, $locale))
                ->whereNotIn(static::localeColumn($column, $locale), ['', 'null']);
        }
    }

    /** Permanent short address for sharing, such as /YY8nJ: one for each language. */
    public function shortUrl(): string
    {
        return url(\App\Support\ShortCode::encode($this->id, static::PAGE_SECTION, $this->bestLocale()));
    }

    /** The id a code stands for, or null. Words after the code are ignored. */
    public static function idFromPath(string $segment): ?int
    {
        return LinkCode::decode(explode('-', $segment)[0], static::PAGE_SECTION);
    }

    /** Stands for the id in public addresses. */
    public function linkCode(): string
    {
        return LinkCode::encode($this->id, static::PAGE_SECTION);
    }
}
