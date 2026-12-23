<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Magazine;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->category = Category::create(['name' => "\tمقالات ", 'name_en' => 'Articles', 'name_fr' => 'Articles']);
    }

    /** Each request starts fresh, as on a real server, with its address encoded as browsers do. */
    public function get($uri, array $headers = [])
    {
        $this->app->forgetScopedInstances();
        Once::flush();

        return parent::get(preg_replace_callback('/[^\x00-\x7F]+/', fn ($match) => rawurlencode($match[0]), $uri), $headers);
    }

    private function article(array $values = []): Post
    {
        return $this->category->posts()->create($values + [
            'title' => 'المراكز الإسلامية في أوروبا ليست بخير!', 'slug' => 'المراكز-الإسلامية-في-أوروبا-ليست-بخير!', 'content' => '<h1>نص</h1><img src="a.png">',
            'title_en' => 'Declaration', 'slug_en' => 'declaration', 'content_en' => '<p>Text "quoted" here</p>',
            'title_fr' => null, 'slug_fr' => '', 'content_fr' => null,
            'image' => 'x.png', 'is_published' => 'on', 'created_by' => User::factory()->create(['type' => 'super_admin'])->id,
        ]);
    }

    private function magazine(array $values = []): Magazine
    {
        return Magazine::create($values + [
            'title' => 'العدد 79', 'title_fr' => 'N° 79 de l&amp;amp;#039;Hégire', 'book' => 'a.pdf', 'book_fr' => 'f.pdf', 'book_en' => '',
            'thumbnail' => 'a.png', 'is_published' => 1,
        ]);
    }

    public function test_slugs_are_short_and_clean()
    {
        $this->assertSame('المراكز-الإسلامية-ليست-بخير', short_slug('المَراكز الإسلامية!! ليست (بخير).', 'ar'));
        $this->assertSame('n-79-de-lhegire', short_slug('N° 79 de l&amp;amp;#039;Hégire', 'fr'));
        $this->assertLessThanOrEqual(60, mb_strlen(short_slug(str_repeat('conference ', 30), 'en')));
        $this->assertSame('', short_slug('!!!', 'en'));
    }

    public function test_the_address_decides_the_language()
    {
        $this->get('/en')->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
        $this->get('/')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
        $this->get('/fr/contact')->assertOk()->assertSee('<html lang="fr" dir="ltr">', false);
        $this->get('/ar/contact')->assertRedirect('/contact')->assertStatus(301);
        $this->get('/change-language/fr')->assertRedirect('/fr');
        $this->get('/change-language/xx')->assertNotFound();
    }

    public function test_every_old_article_address_leads_to_the_permanent_one()
    {
        $post = $this->article();
        $ar = '/' . $post->pagePath();
        $en = '/en/' . $post->pagePath();

        $this->get($ar)->assertOk();
        $this->get($en)->assertOk();
        foreach (["/posts/{$post->slug}" => $ar, "/posts/share/{$post->slug}" => $ar, '/posts/declaration' => $en, '/en/posts/declaration' => $en,
            "/posts/{$post->linkCode()}-wrong" => $ar, "/p/{$post->linkCode()}" => $ar, "/en/p/{$post->linkCode()}" => $en,
            "/fr/posts/{$post->linkCode()}" => $ar, "/{$post->slug}/" => $ar, "/2019/05/{$post->slug}" => $ar] as $old => $new) {
            $response = $this->get($old);
            $response->assertStatus(301);
            $this->assertSame($new, rawurldecode(parse_url($response->headers->get('Location'), PHP_URL_PATH)), $old);
        }
    }

    public function test_repeated_and_numeric_titles_keep_their_own_address()
    {
        $first = $this->article();
        $second = $this->article(['title' => "$first->id أسئلة", 'slug' => "$first->id-أسئلة"]);

        $this->assertNotSame($first->url('en'), $second->url('en'));
        $this->assertMatchesRegularExpression('~^/en/posts/[a-z0-9]{7}$~', parse_url($first->url('en'), PHP_URL_PATH));
        $this->get("/posts/$first->id-أسئلة")->assertRedirect($second->url('ar'));
    }

    public function test_missing_or_hidden_pages_are_not_found()
    {
        $hidden = $this->article(['is_published' => null]);
        foreach (['/posts/nothing', '/posts/999-x', '/category/nothing', '/books/999', '/p/999', '/tag/9', '/cards', '/en/nothing', '/' . $hidden->pagePath(), "/p/{$hidden->linkCode()}", '/books/' . $this->magazine(['is_published' => 0])->id] as $path) {
            $this->get($path)->assertNotFound()->assertSee('noindex', false);
        }
    }

    public function test_magazine_addresses()
    {
        $magazine = $this->magazine();
        $this->get('/books')->assertOk()->assertSee($magazine->url('ar'), false);
        $this->get('/' . $magazine->pagePath())->assertOk()->assertSee('PublicationIssue')->assertSee($magazine->shortUrl(), false);
        $this->get("/b/{$magazine->linkCode()}")->assertStatus(301)->assertRedirect($magazine->url('ar'));
        $this->get("/fr/books/{$magazine->linkCode()}")->assertOk();
        // Not published in English: the issue opens in a language it exists in.
        $this->get("/en/books/{$magazine->linkCode()}")->assertRedirect($magazine->url('ar'));
        $this->get('/en/books')->assertOk()->assertDontSee("books/{$magazine->linkCode()}", false);
    }

    public function test_category_addresses()
    {
        $this->article();
        $id = $this->category->linkCode();
        $this->assertSame("category/$id", $this->category->pagePath());
        $this->get("/category/$id")->assertOk();
        $this->get('/category/مقالات')->assertRedirect($this->category->url('ar'));
        $this->get('/category/Articles')->assertRedirect(url("/en/category/$id"));
        $this->get('/fr/category/Articles')->assertRedirect(url("/fr/category/$id"));
        $this->get("/category/$id?page=9")->assertNotFound();
    }

    public function test_article_metadata()
    {
        $post = $this->article();
        $html = $this->get($post->url('en'))->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://eoic.org/en/posts/' . $post->linkCode() . '">', $html);
        $this->assertSame(3, preg_match_all('/<link rel="alternate" hreflang="(ar|en|x-default)"/', $html));
        $this->assertStringNotContainsString('hreflang="fr" href="https', $html);
        $this->assertStringContainsString('content="Text &quot;quoted&quot; here"', $html);
        $this->assertSame(1, preg_match_all('/<h1\b/', $html));
        $this->assertSame(1, preg_match_all('/<title>/', $html));

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
        $types = array_column(json_decode($match[1], true, 512, JSON_THROW_ON_ERROR)['@graph'], '@type');
        $this->assertSame(['NGO', 'WebSite', 'BreadcrumbList', 'NewsArticle'], $types);

        $arabic = $this->get($post->url('ar'))->getContent();
        $this->assertSame(1, preg_match_all('/<h1\b/', $arabic));
        $this->assertStringContainsString('alt="' . $post->titleIn('ar') . '"', $arabic);
    }

    public function test_every_page_has_one_heading_and_its_own_title_and_description()
    {
        $seen = [];
        foreach (['', '/en', '/fr'] as $prefix) {
            foreach (['', '/who-we-are', '/books', '/videos', '/contact', '/join-us', '/volunteer', '/donate'] as $path) {
                $html = $this->get($prefix . $path ?: '/')->assertOk()->getContent();
                $this->assertSame(1, preg_match_all('/<h1\b/', $html), "h1 on $prefix$path");
                preg_match('~<title>(.*?)</title>\s*<meta name="description" content="(.+?)">~s', $html, $match);
                $this->assertNotContains($match[1], $seen, "title of $prefix$path");
                $this->assertStringContainsString('hreflang="fr" href="https://eoic.org/fr', $html);
                $this->assertStringNotContainsString('seo.', $match[0]);
                $seen[] = $match[1];
            }
        }
    }

    public function test_private_pages_are_not_indexed()
    {
        foreach (['/search?result=x', '/en/search?result=x', '/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('content="noindex, follow"', false)->assertDontSee('rel="canonical"', false);
        }
        $this->get('/en/search')->assertRedirect('/en');
    }

    public function test_www_and_http_lead_to_the_public_address()
    {
        $this->get('https://www.eoic.org/en/books?page=2')->assertStatus(301)->assertRedirect('https://eoic.org/en/books?page=2');
        $this->get('http://eoic.org/contact')->assertRedirect('https://eoic.org/contact');
        $this->get('https://eoic.org/contact')->assertOk();
    }

    public function test_sitemap_and_llms_list_only_public_pages()
    {
        $post = $this->article();
        $hidden = $this->article(['is_published' => null, 'title' => 'مخفي هنا', 'title_en' => 'Hidden one']);
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent());
        $urls = array_map('strval', iterator_to_array($xml->url, false) ? array_map(fn ($url) => $url->loc, iterator_to_array($xml->url, false)) : []);

        $this->assertContains(canonical_url($post->pagePath(), 'ar'), $urls);
        $this->assertContains(canonical_url($post->pagePath(), 'en'), $urls);
        $this->assertSame(array_unique($urls), $urls);
        $this->assertEmpty(array_filter($urls, fn ($url) => str_contains($url, "/{$hidden->linkCode()}")));

        // Every listed address answers directly, without a redirect.
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/llms.txt')->assertOk()->assertSee('European')->assertDontSee('Hidden one');
    }

    public function test_instant_search()
    {
        $post = $this->article();
        $this->article(['is_published' => null]);
        $word = mb_substr($post->title_en, 0, 5);

        $this->getJson('/api/search/en?q=' . urlencode($word))->assertOk()->assertJsonCount(1, 'posts')
            ->assertJsonPath('posts.0.url', $post->url('en'))->assertJsonPath('posts.0.title', $post->titleIn('en'));
        $this->getJson('/api/search/ar?q=' . urlencode('%%'))->assertOk()->assertJsonCount(0, 'posts');
        $this->getJson('/api/search/ar?q=a')->assertUnprocessable();
        $this->getJson('/api/search/de?q=test')->assertNotFound();
    }

    public function test_photos_in_a_row_become_a_gallery()
    {
        $photo = fn ($name, $style = '') => "<figure class=\"image$style\"><img src=\"https://x.org/$name.jpg\"></figure>";
        $post = $this->article(['content' => '<p>نص</p>' . $photo('a') . '<figure class="image"><img></figure><p>&nbsp;</p>' . $photo('b') . '<p>نص</p>' . $photo('c') . $photo('d', ' image_resized')]);

        $html = $post->html();

        $this->assertSame(1, substr_count($html, 'article-gallery'));
        $this->assertMatchesRegularExpression('~article-gallery">.*a\.jpg.*b\.jpg.*</div><p>نص</p><figure class="image"><img src="https://x.org/c\.jpg~su', $html);
        $this->assertSame(4, substr_count($html, '<img'));
        $this->get('/posts')->assertOk()->assertSee($post->url('ar'), false);
        $this->get('/posts?page=9')->assertNotFound();
    }

    public function test_topics_describe_articles_and_connect_them()
    {
        $common = Tag::create(['name' => 'جنيف', 'name_en' => 'Geneva', 'name_fr' => 'Genève']);
        $rare = Tag::create(['name' => 'السلام', 'name_en' => 'Peace', 'name_fr' => 'Paix']);
        $article = $this->article();
        $article->tags()->attach([$common->id, $rare->id]);
        $close = $this->article(['title_en' => 'Close article']);
        $close->tags()->attach($rare);
        foreach (['One', 'Two', 'Three'] as $title) {
            $this->article(['title_en' => $title])->tags()->attach($common);
        }

        $page = $this->get('/en/' . $article->pagePath())->assertOk()
            ->assertSee('<meta property="article:tag" content="Peace">', false)
            ->assertSee('"keywords":["Geneva","Peace"]', false);
        $this->assertSame($close->id, $page->viewData('related')->first()->id);
        $this->assertCount(3, $page->viewData('related'));

        $this->get('/en/' . $rare->pagePath())->assertOk()
            ->assertSee('<title>Peace: news and articles', false)
            ->assertSee('Peace: 2 news items and articles from the', false)
            ->assertSee('Related topics')->assertSee('href="' . $common->url('en') . '"', false);
        $this->get('/en/posts')->assertSee('Browse by topic')->assertSee('href="' . $rare->url('en') . '"', false);
    }

    public function test_shared_links_and_keywords_in_every_language()
    {
        $words = [];
        foreach (['ar' => '/', 'en' => '/en', 'fr' => '/fr'] as $locale => $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('~<meta name="keywords" content="(.+?)">~', $html, $match);
            $words[] = $match[1];
            $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="https://eoic.org/">', $html);
            $this->assertStringContainsString('og:locale" content="' . ['ar' => 'ar_AR', 'en' => 'en_US', 'fr' => 'fr_FR'][$locale] . '"', $html);
            $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $html);
        }
        $this->assertCount(3, array_unique($words));

        $post = $this->article();
        $post->update(['image' => 'posts/ar/photo.jpg']);
        $html = $this->get($post->url('ar'))->getContent();
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertMatchesRegularExpression('~og:image" content="[^"]+/photos/share/posts/ar/photo\.jpg"~', $html);
        $this->assertStringContainsString('property="article:section"', $html);
    }

    public function test_shared_links_are_short_and_keep_their_language()
    {
        $post = $this->article();
        $html = $this->get($post->url('en'))->getContent();
        $code = \App\Support\ShortCode::encode($post->id, 'posts', 'en');

        $this->assertStringContainsString('data-copy-link="' . url($code) . '"', $html);
        $this->get("/$code")->assertStatus(301)->assertRedirect($post->url('en'));
        $this->get('/' . \App\Support\ShortCode::encode($post->id, 'posts', 'ar'))->assertRedirect($post->url('ar'));
        $this->get('/' . \App\Support\ShortCode::encode(999999, 'posts', 'ar'))->assertNotFound();
        $this->get('/p/' . $post->linkCode())->assertRedirect($post->url('ar'));

        $seen = [];
        foreach ([1, 2, 762, 44000000] as $id) {
            foreach (['posts', 'books'] as $section) {
                foreach (['ar', 'en', 'fr'] as $locale) {
                    $seen[] = $code = \App\Support\ShortCode::encode($id, $section, $locale);
                    $this->assertSame([$id, $section, $locale], \App\Support\ShortCode::decode($code));
                }
            }
        }
        $this->assertCount(24, array_unique($seen));
    }
}
