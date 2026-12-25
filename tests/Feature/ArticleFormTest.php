<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\LinkCode;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleFormTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->category = Category::create(['name' => 'مقالات', 'name_en' => 'Articles', 'name_fr' => 'Articles']);
        $this->actingAs(User::factory()->create(['type' => 'super_admin']));
    }

    /** Prepared answers instead of OpenAI. */
    private function openai(...$responses): void
    {
        config(['services.openai.key' => 'test']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::sequence($responses)]);
    }

    private function answer(array $data, string $type = 'response.completed', array $more = [])
    {
        $output = [['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($data)]]]];
        $events = [['type' => 'response.created'], ['type' => 'response.output_text.delta', 'delta' => '{'], ['type' => $type, 'response' => $more + ['output' => $output]]];

        return Http::response(implode('', array_map(fn ($event) => "event: {$event['type']}\ndata: " . json_encode($event) . "\n\n", $events)), 200, ['Content-Type' => 'text/event-stream']);
    }

    private function article(array $values = []): array
    {
        return $values + ['title' => 'اجتماع الهيئة في جنيف', 'content' => '<p>هذا نص المقال العربي الطويل</p><img src="https://eoic.org/storage/posts/a.jpg"><a href="https://x.org">رابط</a>'];
    }

    public function test_translation_keeps_pictures_and_links(): void
    {
        $this->openai($this->answer(['title' => 'Meeting in Geneva', 'slug' => 'Geneva Meeting', 'content' => '<p>Text</p><img src="u1">', 'tags' => ['Dialogue']]));

        $data = $this->postJson('/admin/posts/translate', $this->article(['locale' => 'en', 'tags' => ['الحوار']]))->assertOk();
        $data = json_decode($data->streamedContent(), true)['data'];

        $this->assertSame('geneva-meeting', $data['slug']);
        $this->assertStringContainsString('src="https://eoic.org/storage/posts/a.jpg"', $data['content']);
        $this->assertSame(1, $data['missing']);
        $this->assertSame(['الحوار' => 'Dialogue'], $data['tags']);
        Http::assertSent(fn ($request) => $request['store'] === false && $request['text']['format']['strict'] && ! str_contains($request['input'], 'eoic.org'));
    }

    public function test_suggestions_are_limited_to_what_can_be_applied(): void
    {
        $this->openai($this->answer(['titles' => ['أ ب ج'], 'category' => $this->category->id, 'tags' => [99], 'new_tags' => [['name' => 'جنيف', 'name_en' => 'Geneva', 'name_fr' => 'Genève']],
            'corrections' => [['before' => 'العربي', 'after' => 'العربيّ', 'reason' => 'x'], ['before' => 'غائب', 'after' => 'y', 'reason' => 'x']]]));

        $data = json_decode($this->postJson('/admin/posts/suggest', $this->article())->streamedContent(), true)['data'];

        $this->assertSame([], $data['tags']);
        $this->assertCount(1, $data['corrections']);
        $this->assertSame($this->category->id, $data['category']);
    }

    public function test_other_forms_are_translated_and_corrected(): void
    {
        $fields = ['title' => 'مشروع هاذا', 'description' => '<p>نص</p><a href="https://eoic.org/x">رابط</a>'];
        $this->openai($this->answer(['title' => 'Project', 'description' => '<p>Text</p><a href="u1">link</a>']),
            $this->answer(['corrections' => [['field' => 'title', 'before' => 'هاذا', 'after' => 'هذا', 'reason' => 'x'], ['field' => 'title', 'before' => 'غائب', 'after' => 'y', 'reason' => 'x']]]));

        $data = json_decode($this->postJson('/admin/assistant/translate', ['locale' => 'en', 'fields' => $fields])->streamedContent(), true)['data'];
        $this->assertSame(['title' => 'Project', 'description' => '<p>Text</p><a href="https://eoic.org/x">link</a>'], $data['fields']);
        $data = json_decode($this->postJson('/admin/assistant/suggest', ['fields' => $fields])->streamedContent(), true)['data'];
        $this->assertCount(1, $data['corrections']);

        $this->postJson('/admin/assistant/suggest', ['fields' => ['bad name!' => 'x']])->assertUnprocessable();
        $this->postJson('/admin/assistant/translate', ['locale' => 'de', 'fields' => $fields])->assertUnprocessable();
    }

    public function test_all_articles_get_translations_and_tags_that_can_be_taken_back(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir() . '/eoic-' . uniqid());
        mkdir(storage_path('app'), recursive: true);
        $post = Post::create($this->article(['slug' => 'x', 'image' => 'x', 'category_id' => $this->category->id, 'is_published' => 'on', 'title_en' => 'My own title']));
        $links = '<img src="u1"><a href="u2">link</a>';
        $this->openai(
            $this->answer(['tags' => [['name' => 'جنيف', 'name_en' => 'Geneva', 'name_fr' => 'Genève']]]),
            $this->answer(['articles' => [['article' => $post->id, 'tags' => [1, 77]], ['article' => 999, 'tags' => [1]]]]),
            $this->answer(['title' => 'Meeting', 'slug' => 'meeting', 'content' => "<p>English text that is long enough</p>$links", 'tags' => []]),
            $this->answer(['title' => 'Réunion', 'slug' => 'reunion', 'content' => '<p>Texte assez long mais sans image</p>', 'tags' => []]),
        );

        $this->artisan('posts:complete', ['--only' => 'tags'])->assertSuccessful();
        $this->artisan('posts:complete', ['--part' => '0/1'])->expectsOutputToContain('2 pictures or links lost')->assertSuccessful();

        $post->refresh();
        $this->assertSame(['Geneva'], $post->tags->pluck('name_en')->all());
        $this->assertSame('My own title', $post->title_en);
        $this->assertStringContainsString('https://eoic.org/storage/posts/a.jpg', $post->content_en);
        $this->assertNull($post->content_fr);

        $this->artisan('posts:complete', ['--undo' => true])->assertSuccessful();
        $post = $post->fresh();
        $this->assertSame([0, 0, null, 'My own title'], [Tag::count(), $post->tags->count(), $post->content_en, $post->title_en]);
    }

    public function test_problems_are_explained(): void
    {
        $error = fn ($status, $code) => Http::response(['error' => ['message' => 'x', 'type' => 'x', 'code' => $code]], $status);
        $refusal = ['output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'no']]]]];
        $cases = [[$error(401, null), 'key'], [$error(429, 'rate_limit_exceeded'), 'busy'], [$error(429, 'insufficient_quota'), 'credit'], [$error(400, 'model_not_found'), 'failed'],
            [$this->answer([], more: $refusal), 'refused'], [$this->answer([], 'response.incomplete', ['incomplete_details' => ['reason' => 'max_output_tokens']]), 'long'],
            [$this->answer([], 'response.failed', ['error' => ['code' => 'server_is_overloaded']]), 'busy'], [$this->answer([], 'response.in_progress'), 'network'], [$this->answer(['title' => 'x']), 'failed']];

        foreach ($cases as [$response, $reason]) {
            $this->openai($response);
            $answer = json_decode($this->postJson('/admin/posts/translate', $this->article(['locale' => 'fr']))->streamedContent(), true);
            $this->assertSame(__("ai.errors.$reason"), $answer['error']);
        }

        config(['services.openai.key' => null]);
        $answer = json_decode($this->postJson('/admin/posts/translate', $this->article(['locale' => 'fr']))->streamedContent(), true);
        $this->assertSame(__('ai.errors.key'), $answer['error']);

        auth()->logout();
        $this->postJson('/admin/posts/translate', $this->article(['locale' => 'fr']))->assertUnauthorized();
    }

    public function test_saving_an_article_with_new_tags_and_a_chosen_address(): void
    {
        Storage::fake('public');
        $old = Tag::create(['name' => 'سويسرا', 'name_en' => 'Switzerland', 'name_fr' => 'Suisse']);
        $form = $this->article(['category' => $this->category->id, 'title_en' => 'The "first" meeting', 'content_en' => '<p>Text</p>', 'slug_en' => 'Geneva 2026', 'created_at' => '2026-12-23 10:00', 'is_published' => 'on',
            'tags' => [$old->id], 'new_tags' => [['name' => 'الحوار', 'name_en' => 'Dialogue', 'name_fr' => 'Dialogue'], ['name' => 'سويسرا']]]);

        $this->post('/admin/posts', $form + ['image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors()->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame(2, Tag::count());
        $this->assertCount(2, $post->tags);
        $this->get('/posts/geneva-2026')->assertRedirect($post->url('en'));
        $this->get($post->url('en'))->assertOk()->assertSee('#Dialogue');

        // Editing shows quotes correctly, and saving again changes neither the text nor the address.
        foreach (['/admin/posts/create', "/admin/posts/$post->id/edit"] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
        }
        $this->assertStringContainsString('value="The &quot;first&quot; meeting"', $html);
        $this->put("/admin/posts/$post->id", $form)->assertSessionHasNoErrors();
        $this->assertSame('geneva-2026', $post->fresh()->slug_en);
    }

    public function test_no_field_shares_its_id_with_another_element(): void
    {
        // The text editor once replaced the whole form, because the page around it was also called "content".
        $post = Post::create($this->article(['slug' => 'x', 'image' => 'x', 'category_id' => $this->category->id]));

        foreach (['posts/create', "posts/$post->id/edit", 'projects/create', 'magazines/create', 'news/create'] as $page) {
            preg_match_all('/<[a-z][^>]*\sid="([^"]+)"/', $this->get("/admin/$page")->assertOk()->getContent(), $found);
            $this->assertSame([], array_values(array_diff_assoc($found[1], array_unique($found[1]))), $page);
        }
    }

    public function test_photos_can_be_replaced_and_choices_survive_an_error(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posts/fr/old.jpg', 'x');
        Storage::disk('public')->put('posts/ar/a.jpg', 'x');
        $post = Post::create($this->article(['slug' => 'x', 'image' => 'posts/ar/a.jpg', 'image_en' => 'posts/en/gone.jpg', 'image_fr' => 'posts/fr/old.jpg', 'category_id' => $this->category->id, 'is_published' => 'on', 'created_at' => '2026-01-02 10:00']));
        $form = $this->article(['category' => $this->category->id, 'created_at' => '']);

        $this->put("/admin/posts/$post->id", $form + ['image_en' => UploadedFile::fake()->image('e.jpg'), 'image_fr' => UploadedFile::fake()->image('f.jpg')])->assertSessionHasNoErrors()->assertRedirect();
        $post->refresh();
        Storage::disk('public')->assertExists([$post->image, $post->image_en, $post->image_fr])->assertMissing('posts/fr/old.jpg');
        $this->assertSame('2026-01-02 10:00', $post->created_at->format('Y-m-d H:i'));

        $post->update(['is_published' => 'on']);
        $edit = "/admin/posts/$post->id/edit";
        $this->from($edit)->put("/admin/posts/$post->id", ['title' => 'x', 'created_at' => '2026-05-06T07:08'] + $form)->assertSessionHasErrors('title');
        $html = $this->get($edit)->assertOk()->assertSee('value="2026-05-06T07:08"', false)->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="is_published"[^>]*checked/', $html);

        $this->put("/admin/posts/$post->id", ['category' => 999] + $form)->assertSessionHasErrors('category');
    }

    public function test_link_codes_are_unique_and_reversible(): void
    {
        $codes = array_map(fn ($id) => LinkCode::encode($id, 'posts'), range(1, 3000));

        $this->assertCount(3000, array_unique($codes));
        foreach ([1, 2, 774, 3000] as $id) {
            $this->assertSame($id, LinkCode::decode($codes[$id - 1], 'posts'));
            $this->assertNotSame($codes[$id - 1], LinkCode::encode($id, 'books'));
        }
        $this->assertSame(2 ** 31 - 1, LinkCode::decode(LinkCode::encode(2 ** 31 - 1, 'tag'), 'tag'));
        $this->assertNull(LinkCode::decode('774', 'posts'));
        $this->assertNull(LinkCode::decode('opening', 'posts'));
    }

    public function test_every_form_page_opens(): void
    {
        foreach (['posts' => 1, 'categories' => 1, 'tags' => 1, 'news' => 1, 'cards' => 0, 'magazines' => 1, 'videos' => 1, 'projects' => 1, 'users' => 0, 'organization-members' => 1] as $section => $assistant) {
            $this->assertSame((bool) $assistant, str_contains($this->get("/admin/$section/create")->assertOk()->getContent(), 'id="assistant"'), $section);
        }
        $this->get('/admin/settings')->assertOk();
        $this->get("/admin/categories/{$this->category->id}/edit")->assertOk();
    }
}
