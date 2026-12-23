<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/** Search, sharing and answer-engine metadata of the current page. One instance per request. */
class Seo
{
    public ?string $title = null;
    public ?string $description = null;
    public ?string $image = null;
    /** Storage path of the picture, for the card shown beside shared links. */
    public ?string $photo = null;
    public ?string $section = null;
    public string $type = 'website';
    public ?string $published = null;
    public ?string $modified = null;

    /** Language => path without language prefix. */
    public array $alternates = [];
    public array $schemas = [];

    /** Topics of an article, in the language of the page. */
    public array $tags = [];
    public array $keywords = [];
    protected array $breadcrumbs = [];
    protected bool $noindex = false;
    protected bool $resolved = false;

    public function set(array $values): static
    {
        foreach ($values as $key => $value) {
            $this->$key = $value;
        }

        return $this;
    }

    public function noindex(): static
    {
        $this->noindex = true;

        return $this;
    }

    public function breadcrumb(string $name, ?string $url = null): static
    {
        $this->breadcrumbs[] = [$name, $url];

        return $this;
    }

    public function schema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /** Fill in what the controller left open from lang/{locale}/seo.php, by page path. */
    public function resolve(?string $sectionTitle = null): static
    {
        if ($this->resolved) {
            return $this;
        }
        $this->resolved = true;

        $path = preg_replace('~^(en|fr)(/|$)~', '', request()->path());
        $key = in_array($path, ['', '/']) ? 'home' : $path;
        $isStaticPage = Lang::has("seo.$key.title");

        if ($isStaticPage && ! $this->alternates && $this->isLocalizedRoute()) {
            $this->alternates = array_fill_keys(['ar', 'en', 'fr'], $key === 'home' ? '' : $key);
        }

        $this->title ??= $isStaticPage ? __("seo.$key.title") : ($sectionTitle ?: null);
        $this->description ??= $isStaticPage ? __("seo.$key.description") : __('seo.home.description');

        // What the page is about first, then what the organization is known for.
        $general = explode('|', __('seo.keywords.home'));
        $own = $key !== 'home' && Lang::has("seo.keywords.$key") ? explode('|', __("seo.keywords.$key")) : [];
        $this->keywords = array_slice(array_values(array_unique(array_filter([
            ...$this->tags, $this->section, ...$own, ...($this->tags ? array_slice($general, 0, 3) : $general),
        ]))), 0, 14);

        if ($isStaticPage && $key !== 'home' && ! $this->breadcrumbs) {
            $this->breadcrumb($this->title);
        }

        return $this;
    }

    protected function isLocalizedRoute(): bool
    {
        return (bool) request()->route()?->getAction('localized');
    }

    public function indexable(): bool
    {
        return ! $this->noindex && $this->isLocalizedRoute() && $this->alternates;
    }

    public function fullTitle(): string
    {
        $site = Setting::current()?->display_name();
        $page = request()->integer('page') > 1 ? ' (' . request()->integer('page') . ')' : '';

        return is_home() || ! $this->title ? $this->title ?? $site : Str::limit($this->title, 90) . "$page | $site";
    }

    public function canonical(): ?string
    {
        $locale = app()->getLocale();

        if (! isset($this->alternates[$locale])) {
            return null;
        }

        $page = request()->integer('page');

        return canonical_url($this->alternates[$locale], $locale) . ($page > 1 ? "?page=$page" : '');
    }

    /** Address of this page in another language, or that language's homepage when it isn't translated. */
    public function inLocale(string $locale): string
    {
        return localized_url($this->alternates[$locale] ?? '', $locale);
    }

    public function imageUrl(): string
    {
        return $this->hasShareCard() ? route('photo.share', $this->photo) : ($this->image ?? asset('assets/imgs/share.png'));
    }

    public function hasShareCard(): bool
    {
        return filled($this->photo) && is_resizable_photo($this->photo);
    }

    public function jsonLd(): array
    {
        $home = canonical_url('', 'ar');
        $settings = Setting::current();
        $locale = app()->getLocale();
        $names = array_values(array_unique(array_filter([$settings?->blog_name, $settings?->blog_name_en, $settings?->blog_name_fr])));

        $graph = [
            array_filter([
                '@type' => 'NGO',
                '@id' => "{$home}#organization",
                'name' => $settings?->display_name(),
                'alternateName' => ['EOIC', ...array_values(array_diff($names, [$settings?->display_name()]))],
                'url' => $home,
                'logo' => ['@type' => 'ImageObject', 'url' => config('seo.url') . '/assets/imgs/icon-512.png', 'width' => 512, 'height' => 512],
                'description' => clean_text($settings?->description()),
                'email' => $settings?->email,
                'telephone' => $settings?->phone,
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => $settings?->address, 'addressCountry' => 'CH'],
                'areaServed' => 'Europe',
                'sameAs' => [
                    'https://www.facebook.com/MEDIA.EOIC/',
                    'https://www.instagram.com/eoic_geneva/',
                    'https://www.youtube.com/channel/UCi_iTZfHrRN19Wtwo4vM4EA',
                    'https://twitter.com/EOIC_Geneva',
                ],
            ]),
            [
                '@type' => 'WebSite',
                '@id' => "{$home}#website",
                'url' => $home,
                'name' => $settings?->display_name(),
                'publisher' => ['@id' => "{$home}#organization"],
                'inLanguage' => ['ar', 'en', 'fr'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => canonical_url('search', $locale) . '?result={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        if ($this->breadcrumbs && $this->canonical()) {
            $items = [[__('home.home'), canonical_url('', $locale)], ...$this->breadcrumbs];
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($item, $i) => array_filter([
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1],
                ]), $items, array_keys($items)),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => [...$graph, ...$this->schemas]];
    }

    public function publisher(): array
    {
        return ['@id' => canonical_url('', 'ar') . '#organization'];
    }
}
