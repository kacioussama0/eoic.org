<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Magazine;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_every_text_exists_in_all_languages(): void
    {
        foreach (glob(lang_path('en/*.php')) as $file) {
            $name = basename($file, '.php');
            // These hold texts as keys, or are optional.
            $keys = fn ($locale) => collect(Arr::dot(require lang_path("$locale/$name.php")))->keys()
                ->reject(fn ($key) => preg_match('/^(beneficiary-list|custom|attributes)\b/', $key))->sort()->values()->all();

            foreach (['ar', 'fr'] as $locale) {
                $this->assertSame([], array_values(array_diff($keys('en'), $keys($locale))), "$locale/$name misses texts");
                $this->assertSame([], array_values(array_diff($keys($locale), $keys('en'))), "en/$name misses texts");
            }
        }
    }

    public function test_long_lists_are_paginated(): void
    {
        $category = Category::create(['name' => 'مقالات', 'name_en' => 'Articles', 'name_fr' => 'Articles']);

        foreach (range(1, 21) as $i) {
            Magazine::create(['title' => "العدد $i", 'thumbnail' => "$i.jpg", 'book' => "$i.pdf", 'is_published' => 1]);
            $category->posts()->create(['title' => "خبر $i", 'slug' => "خبر-$i", 'content' => 'نص', 'image' => "$i.jpg", 'is_published' => 'on']);
        }

        $this->get('/books')->assertOk()->assertSee('page=2');
        $this->get('/books?page=2')->assertOk();
        $this->get('/books?page=9')->assertNotFound();
        $this->get('/search?result=' . rawurlencode('خبر'))->assertOk()->assertSee('page=3')->assertSee('result=', false);
        $this->get('/')->assertOk()->assertSee('photos/800/', false);
    }

    public function test_photos_are_resized_and_only_photos_are_served(): void
    {
        $image = imagecreatetruecolor(1000, 500);
        ob_start();
        imagejpeg($image);
        Http::fake(['*' => Http::response(ob_get_clean())]);

        $path = 'posts/test-' . uniqid() . '.jpg';
        $copy = storage_path('app/photos/400/' . sha1($path) . '.webp');

        try {
            $this->get("/photos/400/$path")->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->assertSame([400, 200], array_slice(getimagesize($copy), 0, 2));
        } finally {
            @unlink($copy);
        }

        $this->get("/photos/401/$path")->assertNotFound();
        $this->get('/photos/400/posts/file.php')->assertNotFound();
        $this->get('/photos/400/..%2F..%2F.env')->assertNotFound();
    }

    public function test_article_photos_are_optimized(): void
    {
        $category = Category::create(['name' => 'مقالات', 'name_en' => 'Articles', 'name_fr' => 'Articles']);
        $post = $category->posts()->create(['title' => 'خبر', 'slug' => 'خبر', 'image' => 'a.jpg', 'is_published' => 'on',
            'content' => '<p><img src="https://eoic.org/storage/posts/images/a.jpg"><img src="https://example.com/b.jpg"></p>']);

        $this->assertStringContainsString('/photos/800/posts/images/a.jpg', $post->html());
        $this->assertStringContainsString('src="https://example.com/b.jpg"', $post->html());
        $this->assertSame(2, substr_count($post->html(), 'loading="lazy"'));
    }

    public function test_staff_lists_open_in_every_language(): void
    {
        $admin = User::factory()->create(['type' => 'super_admin']);

        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach (['', '/posts', '/categories', '/tags', '/news', '/cards', '/magazines', '/videos', '/projects', '/users', '/organization-members', '/messages', '/join-us', '/settings', '/junk', '/profile'] as $page) {
                $this->actingAs($admin)->withSession(['locale' => $locale])->get("/admin$page")->assertOk();
            }
        }
    }

    public function test_pages_can_be_used_with_a_screen_reader()
    {
        foreach (['/', '/en', '/fr/contact', '/en/posts'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('class="skip-link" href="#content"', $html);
            $this->assertSame(1, substr_count($html, '<main id="content"'));
            $this->assertStringContainsString('id="access"', $html);
            $this->assertDoesNotMatchRegularExpression('~\baccess\.(?!js)\w~', $html, 'A text of the reading aids is missing');
            preg_match_all('~\sid="([^"]+)"~', $html, $ids);
            $this->assertSame([], array_values(array_diff_assoc($ids[1], array_unique($ids[1]))), "$path uses an id twice");
        }

        \Livewire\Livewire::test(\App\Http\Livewire\Contact::class)->call('send')
            ->assertSeeHtml('aria-invalid="true" aria-describedby="subject-error"')->assertSeeHtml('id="subject-error" role="alert"');
    }

    public function test_pasted_magazine_titles_are_cleaned()
    {
        $magazine = \App\Models\Magazine::create(['title' => "\u{202B}العــــدد 80  شعبان 1448 ه\u{202C}", 'title_fr' => 'N° 80 de l&amp;#039;Hégire', 'thumbnail' => 'a.jpg', 'book' => 'a.pdf', 'is_published' => 1]);

        $this->assertSame('العدد 80 شعبان 1448 هـ', $magazine->title);
        $this->assertSame("N° 80 de l'Hégire", $magazine->title_fr);
    }

    public function test_articles_have_no_empty_gaps()
    {
        $clean = fn ($html) => \App\Models\Post::withoutGaps($html);

        $this->assertSame('<p>A</p><p>B</p>', $clean('<p>&nbsp;</p><p>A<br>&nbsp;</p><p style="x"><strong>&nbsp;</strong><br></p><ul><li> </li></ul><p><br>B</p>'));
        $this->assertSame('<p>A B C</p>', $clean('<p>A&nbsp;&nbsp; &nbsp;B&nbsp;C</p>'));
        $this->assertSame('<p>38' . "\u{00A0}" . '% « oui »</p>', $clean('<p>38&nbsp;% « oui »</p>'));
        $this->assertSame('<p>A<br>B<span class="line-gap"></span>C</p>', $clean('<p>A<br>B<br>&nbsp;<br>C</p>'));
        $this->assertSame('<p><img src="a.jpg"></p><table><tr><td></td></tr></table>', $clean('<p><img src="a.jpg"></p><table><tr><td></td></tr></table>'));
    }
}
