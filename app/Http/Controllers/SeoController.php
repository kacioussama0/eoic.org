<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Magazine;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    const STATIC_PAGES = ['', 'who-we-are', 'posts', 'books', 'videos', 'contact', 'join-us', 'volunteer', 'donate'];

    /** Every public page in every language it exists in. Rebuilt at most once an hour. */
    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $pages = collect(self::STATIC_PAGES)->map(fn ($path) => [array_fill_keys(['ar', 'en', 'fr'], $path), null]);

            foreach ([$this->posts(), $this->magazines(), Category::whereHas('posts', fn ($query) => $query->where('is_published', 'on'))->get(), Tag::whereHas('posts')->get()] as $records) {
                $pages = $pages->concat($records->map(fn ($record) => [
                    $record->alternates(),
                    $record instanceof Category || $record instanceof Tag ? null : $record->updated_at?->toAtomString(),
                ]));
            }

            return view('sitemap', ['pages' => $pages])->render();
        });

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Plain summary of the site for AI assistants (llmstxt.org). */
    public function llms()
    {
        $text = Cache::remember('llms.txt', 3600, fn () => view('llms', [
            'settings' => Setting::current(),
            'categories' => Category::whereHas('posts', fn ($query) => $query->where('is_published', 'on'))->get(),
            'posts' => $this->posts()->take(40),
            'magazines' => $this->magazines()->take(12),
        ])->render());

        return response($text)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Published posts, newest first, knowing only whether each content exists instead of loading it. */
    protected function posts()
    {
        $columns = ['id', 'title', 'title_en', 'title_fr', 'slug', 'slug_en', 'slug_fr', 'created_at', 'updated_at'];
        $query = Post::where('is_published', 'on')->select($columns);

        foreach (['content', 'content_en', 'content_fr'] as $column) {
            $query->selectRaw("CASE WHEN COALESCE($column, '') = '' THEN NULL ELSE '1' END AS $column");
        }

        return $query->latest()->get();
    }

    protected function magazines()
    {
        return Magazine::where('is_published', 1)->latest()->get();
    }
}
