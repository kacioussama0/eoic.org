<?php

namespace App\Http\Controllers;

use App\Support\ShortCode;
use App\Models\Category;
use App\Models\Magazine;
use App\Models\News;
use App\Models\OrganizationMember;
use App\Models\Post;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index() {

        $slider_posts = Post::with('category','tags')->where('is_published','on')->readableIn()->latest()->take(10)->get();

        return view('home')->with('slider_posts',$slider_posts)
            // The carousel shows the five newest; the section below continues from there.
            ->with('last_posts',$slider_posts->count() > 7 ? $slider_posts->slice(5)->values() : $slider_posts->take(5))
            ->with('categories',Category::allOnce())
            ->with('magazines',Magazine::where('is_published','1')->readableIn()->latest()->take(6)->get())
            ->with('videos',Video::where('is_published','1')->latest()->take(3)->get())
            ->with('news_titles',News::where('is_published','1')->latest()->take(10)->get())
            ->with('settings',Setting::current())
            ->with('tags',Tag::take(11)->get());
    }

    public function posts() {

        $posts = Post::with('category','tags')->where('is_published','on')->readableIn()->latest()->paginate(10);

        abort_if($posts->isEmpty() && $posts->currentPage() > 1, 404);
        seo()->set(['alternates' => array_fill_keys(['ar', 'en', 'fr'], 'posts')])
            ->schema($this->listSchema(__('seo.posts.title'), $posts));

        return view('posts',compact('posts'))->with('settings',Setting::current())->with('topics',Tag::popular(24));
    }

    public function post($slug) {

        $post = $this->findPost($slug);

        if(!$post || (!$post->is_published && !auth()->check())) {
            abort(404);
        }

        $locale = $post->bestLocale($this->localeOfOldSlug($post, $slug));

        // Old, shortened or mistyped address: send visitors and search engines to the permanent one.
        if(!$this->isCurrentPath($post->pagePath(), $locale)) {
            return redirect()->to($post->url($locale), 301);
        }

        $published = fn () => Post::where('is_published','on')->readableIn();

        $this->describePost($post);

        return view('post')->with('settings',Setting::current())
            ->with('post',$post)
            ->with('prev',$published()->with('category')->where('id','<',$post->id)->orderByDesc('id')->first())
            ->with('next',$published()->with('category')->where('id','>',$post->id)->orderBy('id')->first())
            ->with('related',$this->relatedPosts($post))
            ->with('latest',$published()->whereKeyNot($post->id)->latest()->take(5)->get());

    }

    public function shortPost($id) {

        $post = Post::where('is_published','on')->findOrFail(Post::idFromPath($id));

        return redirect()->to($post->url(), 301);
    }

    /** A shared link leads to the page in the language it was shared in. */
    public function shared(string $code) {

        [$id, $section, $locale] = ShortCode::decode($code) ?? abort(404);

        $page = $section === 'books'
            ? Magazine::where('is_published',1)->findOrFail($id)
            : Post::where('is_published','on')->findOrFail($id);

        return redirect()->to($page->url($locale), 301);
    }

    /** By the code, or by the slug used in addresses before ids were added. */
    private function findPost(string $slug): ?Post {

        if(($id = Post::idFromPath($slug)) && $post = Post::find($id)) {
            return $post;
        }

        $columns = collect(['slug','slug_en','slug_fr'])->sortByDesc(fn ($column) => $column === Post::localeColumn('slug'));

        foreach($columns as $column) {
            if($old = Post::where($column, $slug)->orderBy('id')->first()) {
                return $old;
            }
        }

        return null;
    }

    /** The language an old slug was written in, so shared links open in that language. */
    private function localeOfOldSlug(Post $post, string $slug): string {

        $current = app()->getLocale();

        return collect([$current, 'ar', 'en', 'fr'])->first(fn ($locale) => $post->{Post::localeColumn('slug', $locale)} === $slug, $current);
    }

    private function isCurrentPath(string $path, string $locale): bool {

        return rawurldecode(request()->path()) === rawurldecode(localized_path($path, $locale));
    }

    /** Articles that share the most topics with this one. Rare topics say more than common ones. */
    private function relatedPosts(Post $post) {

        $published = fn () => Post::with('category','tags')->where('is_published','on')->readableIn()->whereKeyNot($post->id);

        $links = DB::table('post_tag')->whereIn('tag_id',$post->tags->modelKeys())->get(['post_id','tag_id']);
        $weight = $links->countBy('tag_id')->map(fn ($count) => 1 / $count);
        $scores = $links->groupBy('post_id')->map(fn ($shared) => $shared->sum(fn ($link) => $weight[$link->tag_id]));
        $best = $scores->sortKeysDesc()->sortDesc()->keys()->take(20);

        $related = $best->isEmpty() ? collect() : $published()->whereIn('id',$best)->get()->sortByDesc(fn ($other) => $scores[$other->id])->take(3)->values();

        if($related->count() < 3 && $post->category_id) {
            $related = $related->concat($published()->where('category_id',$post->category_id)->whereNotIn('id',$related->pluck('id'))->latest()->take(3 - $related->count())->get());
        }

        return $related;
    }

    private function describePost(Post $post): void {

        $category = $post->category;
        $image = $post->imageUrl();
        $topics = $post->tags->filter(fn ($tag) => filled($tag->name()));

        seo()->set([
            'tags' => $topics->map->name()->values()->all(),
            'title' => $post->title(),
            'description' => $post->excerpt(155),
            'image' => $image,
            'photo' => $post->imagePath(),
            'section' => $category?->name(),
            'type' => 'article',
            'published' => $post->created_at->toIso8601String(),
            'modified' => ($post->updated_at ?? $post->created_at)->toIso8601String(),
            'alternates' => $post->alternates(),
        ]);

        seo()->breadcrumb(__('home.all-posts'), canonical_url('posts'));

        if($category?->name()) {
            seo()->breadcrumb($category->name(), canonical_url($category->pagePath()));
        }

        seo()->breadcrumb($post->title());

        if(!$post->is_published) {
            seo()->noindex();
        }

        seo()->schema(array_filter([
            '@type' => 'NewsArticle',
            '@id' => seo()->canonical() . '#article',
            'headline' => $post->title(),
            'description' => $post->excerpt(155),
            'image' => $image,
            'datePublished' => seo()->published,
            'dateModified' => seo()->modified,
            'inLanguage' => app()->getLocale(),
            'articleSection' => $category?->name(),
            'keywords' => $topics->map->name()->values()->all(),
            'about' => $topics->map(fn ($tag) => ['@type' => 'Thing', 'name' => $tag->name(), 'url' => canonical_url($tag->pagePath())])->values()->all(),
            'mainEntityOfPage' => seo()->canonical(),
            'author' => seo()->publisher(),
            'publisher' => seo()->publisher(),
            'isAccessibleForFree' => true,
        ]));
    }

    public function category($title) {

        [$category, $locale] = $this->findCategory($title);

        if(!$category) {
            abort(404);
        }

        $locale = $category->bestLocale($locale);

        if(!$this->isCurrentPath($category->pagePath(), $locale)) {
            return redirect()->to($category->url($locale), 301);
        }

        $posts = Post::with('category','tags')->where('category_id',$category->id)->where('is_published','on')->readableIn()->latest()->paginate(10);

        $this->describeList($category, $posts);

        return view('category')->with('settings',Setting::current())
            ->with('category',$category)
            ->with('posts',$posts);

    }

    /** By the code, or by a name in any language as in old addresses. Returns the language too. */
    private function findCategory(string $title): array {

        $current = app()->getLocale();
        $categories = Category::allOnce();

        if($category = $categories->find(Category::idFromPath($title))) {
            return [$category, $current];
        }

        foreach(array_unique([$current, 'ar', 'en', 'fr']) as $locale) {
            if($category = $categories->first(fn ($category) => $category->titleIn($locale) === clean_text($title))) {
                return [$category, $locale];
            }
        }

        // Names corrected in December 2026: links with the old ones still work.
        $renamed = ['أخر الأخبار' => [1, 'ar'], 'Cours' => [5, 'fr'], 'Courses' => [5, 'en'], 'Prémubles' => [14, 'fr']][clean_text($title)] ?? null;

        if($renamed && $category = $categories->find($renamed[0])) {
            return [$category, $renamed[1]];
        }

        return [null, $current];
    }

    private function describeList(Category|Tag $list, $posts): void {

        // Pages past the last one and lists without articles have nothing to index.
        if($posts->isEmpty()) {
            abort_if($posts->currentPage() > 1, 404);
            seo()->noindex();
        }

        seo()->set([
            'title' => $list instanceof Tag ? __('seo.tag_title', ['name' => $list->name()]) : $list->name(),
            'description' => $list instanceof Tag && $posts->isNotEmpty()
                ? __('seo.tag_description', ['name' => $list->name(), 'count' => $posts->total(), 'site' => Setting::current()?->display_name(), 'latest' => $posts->first()->title()])
                : __('seo.category_description', ['name' => $list->name(), 'site' => Setting::current()?->display_name()]),
            'alternates' => $list->alternates(),
            'section' => $list->name(),
        ])->breadcrumb(__('home.all-posts'), canonical_url('posts'))->breadcrumb($list->name());

        seo()->schema($this->listSchema($list->name(), $posts));
    }

    private function listSchema(string $name, $posts): array {

        return [
            '@type' => 'CollectionPage',
            'name' => $name,
            'url' => seo()->canonical(),
            'inLanguage' => app()->getLocale(),
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => $posts->values()->map(fn ($post, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $post->title(),
                    'url' => canonical_url($post->pagePath()),
                ])->all(),
            ],
        ];
    }

    public function tag($id) {

        $tag = Tag::findOrFail(Tag::idFromPath($id));
        $locale = $tag->bestLocale();

        if(!$this->isCurrentPath($tag->pagePath(), $locale)) {
            return redirect()->to($tag->url(), 301);
        }

        $posts = $tag->posts()->with('category','tags')->where('is_published','on')->readableIn()->latest()->paginate(10);

        $this->describeList($tag, $posts);

        return view('tag')->with('settings',Setting::current())
            ->with('topics',Tag::popular(12, $tag))
            ->with('tag',$tag)
            ->with('posts',$posts);

    }

    /** Addresses of the former WordPress site ended with the article's slug. */
    public function legacy() {

        $slug = trim(rawurldecode(last(request()->segments()) ?: ''));

        // Leave files and scanners alone.
        if(mb_strlen($slug) >= 8 && !str_contains($slug, '.') && !str_starts_with(request()->path(), 'wp-')) {
            $prefix = addcslashes(mb_substr($slug, 0, 40), '%_\\') . '%';
            $matches = Post::where('is_published','on')->where(fn ($query) => $query
                ->where('slug','like',$prefix)->orWhere('slug_en','like',$prefix)->orWhere('slug_fr','like',$prefix))->take(2)->get();

            if(count($matches) === 1) {
                $post = $matches->first();

                return redirect()->to($post->url(preg_match('/\p{Arabic}/u', $slug) ? 'ar' : null), 301);
            }
        }

        abort(404);
    }

    /** Suggestions while a visitor types: GET /api/search/{locale}?q=... */
    public function instantSearch(Request $request, string $locale) {

        app()->setLocale($locale);
        $words = Str::squish($request->validate(['q' => 'required|string|min:2|max:100'])['q']);

        $posts = Post::with('category')->select('id','title','title_en','title_fr','image','image_en','image_fr','category_id','created_at')
            ->where('is_published','on')->readableIn()->matching($words)->latest()->take(6)->get();

        $magazines = Magazine::where('is_published',1)->readableIn()->where(Magazine::localeColumn('title'),'like',Post::likeTerm($words))->latest()->take(3)->get();

        return response()->json([
            'posts' => $posts->map(fn ($post) => [
                'title' => $post->title(),
                'url' => localized_url($post->pagePath()),
                'image' => photo_url($post->imagePath()),
                'about' => collect([$post->category?->name(), $post->created_at->translatedFormat('j F Y')])->filter()->values(),
            ]),
            'magazines' => $magazines->map(fn ($magazine) => [
                'title' => $magazine->title(),
                'url' => localized_url($magazine->pagePath()),
                'image' => photo_url($magazine->thumbnail()),
                'about' => [__('home.magazines')],
            ]),
        ])->header('Cache-Control', 'public, max-age=60');
    }

    public function search() {

        if(empty(request('result'))) {
            return redirect()->to(localized_url());
        }

        // Search the language being read, in published posts only.
        $posts = Post::with('category','tags')
            ->where('is_published','on')->readableIn()
            ->matching(request()->string('result'))
            ->latest()->paginate(10)->withQueryString();

        // Result pages stay out of search engines, but keep the language links on the same search.
        seo()->set(['title' => __('seo.search_title', ['word' => request()->string('result')])])->noindex();

        return view('results')->with('posts',$posts)
            ->with('word',request('result'))
            ->with('settings',Setting::current());
    }

    public function who() {

        $settings = Setting::current();

        // The answers come from the site settings, so they stay correct when those change.
        $questions = [
            __('seo.faq.what', ['name' => $settings->display_name()]) => Str::limit(clean_text($settings->description()), 600),
            __('seo.faq.where') => __('seo.faq.where_a', ['address' => $settings->address]),
            __('seo.faq.how') => __('seo.faq.how_a', ['email' => $settings->email, 'phone' => $settings->phone]),
            __('seo.faq.part') => __('seo.faq.part_a'),
        ];

        seo()->schema([
            '@type' => 'FAQPage',
            'inLanguage' => app()->getLocale(),
            'mainEntity' => collect($questions)->map(fn ($answer, $question) => [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ])->values()->all(),
        ]);

        return view('who',compact('settings','questions'))
            ->with('members',OrganizationMember::orderBy('created_at')->orderBy('order')->get());
    }


    public function author($author) {
        if(auth()->check()) {
            if(auth()->user()->type == 'super_admin'){
                $user = User::find($author);
                if (empty($user)) {
                    abort(404);
                }
                $userPosts = $user->posts()->with('category','tags')->latest()->paginate(10);

                return view('author', compact('user', 'userPosts'));
            }
        }

        return abort(404);
    }

    public function projects() {
        $projects = Project::latest()->get();
        return view('projects')->with('settings',Setting::current())
            ->with('projects',$projects);
    }

    public function projectDonate($project) {
        $p = Project::find($project);

        if(!$p -> is_published) {
            abort(404);
        }

        return view('project-donation')->with('settings',Setting::current())
            ->with('project',$p);
    }

    /** Public pages link straight to their translations; this remains for old links and the staff area. */
    public function change_language($locale) {

        abort_unless(array_key_exists($locale,config('locale.languages')), 404);

        Session::put('locale',$locale);

        return redirect()->to(localized_url('', $locale));
    }


    public function members() {
        $members = OrganizationMember::all();
        return view('members',compact('members'));
    }
}
