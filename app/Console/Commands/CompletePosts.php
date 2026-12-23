<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Tag;
use App\Support\ArticleAssistant;
use App\Support\AssistantException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/**
 * Gives every article its missing translations and its tags. Only empty fields are filled, each article is saved at
 * once, and running the command again continues where it stopped. Every change is written down, for --undo.
 */
class CompletePosts extends Command
{
    protected $signature = 'posts:complete
        {--dry-run : Only count what is missing}
        {--limit=0 : At most this many articles, newest first}
        {--workers=6 : Articles translated at the same time}
        {--only= : "tags" or "translations"}
        {--part= : Used by the workers}
        {--undo : Take back everything this command added}';

    protected $description = 'Translate all articles into the languages they lack, and tag them';

    public function handle(ArticleAssistant $assistant): int
    {
        if ($this->option('undo')) {
            return $this->undo();
        }
        if ($this->option('part')) {
            return $this->translatePart($assistant);
        }

        $posts = $this->posts();
        $untranslated = $posts->filter(fn ($post) => $this->missing($post))->count();
        $untagged = $posts->filter(fn ($post) => $post->tags->isEmpty());
        $this->info("Articles: {$posts->count()}. Without a translation: $untranslated. Without tags: {$untagged->count()}.");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        if (blank(config('services.openai.key'))) {
            $this->error('Set OPENAI_API_KEY in .env first.');

            return self::FAILURE;
        }

        if ($this->option('only') !== 'translations' && $untagged->isNotEmpty() && ! $this->tag($assistant, $posts, $untagged)) {
            return self::FAILURE;
        }
        if ($this->option('only') === 'tags' || ! $untranslated) {
            return self::SUCCESS;
        }

        $workers = max(1, min(12, (int) $this->option('workers')));
        $results = Process::pool(function ($pool) use ($workers) {
            for ($i = 0; $i < $workers; $i++) {
                $pool->forever()->path(base_path())
                    ->command([PHP_BINARY, 'artisan', 'posts:complete', "--part=$i/$workers", '--limit=' . (int) $this->option('limit')]);
            }
        })->start(fn ($type, $output) => $this->output->write($output))->wait();

        $left = $this->posts()->filter(fn ($post) => $this->missing($post))->count();
        $this->info("Finished. Still without a translation: $left." . ($left ? ' Run the command again to retry them.' : ''));

        return $results->successful() && ! $left ? self::SUCCESS : self::FAILURE;
    }

    private function posts()
    {
        return Post::with('tags')->latest()->when((int) $this->option('limit'), fn ($query, $limit) => $query->take($limit))->get();
    }

    /** @return string[] languages to translate into; none when there is no text to start from */
    private function missing(Post $post): array
    {
        return $post->locales() ? array_values(array_diff(['ar', 'en', 'fr'], $post->locales())) : [];
    }

    private function translatePart(ArticleAssistant $assistant): int
    {
        [$part, $parts] = array_map('intval', explode('/', $this->option('part')));

        foreach ($this->posts()->filter(fn ($post) => $post->id % $parts === $part) as $post) {
            foreach ($this->missing($post) as $locale) {
                $from = $post->locales()[0];
                $label = "#$post->id $from > $locale";

                try {
                    $text = $assistant->translate($post->titleIn($from), $post->{Post::localeColumn('content', $from)}, $locale, from: $from);
                    if ($problem = $this->problem($text, $post->{Post::localeColumn('content', $from)})) {
                        $this->warn("$label skipped: $problem");
                        continue;
                    }
                    $this->fill($post, ['title' => $text['title'], 'slug' => $text['slug'], 'content' => $text['content']], $locale);
                    $this->line("$label done: {$text['title']}");
                } catch (AssistantException $error) {
                    $this->warn("$label failed: {$error->getMessage()} $error->detail");
                    if (in_array($error->getMessage(), ['key', 'credit'])) {
                        return self::FAILURE;
                    }
                    if ($error->getMessage() === 'busy') {
                        sleep(app()->runningUnitTests() ? 0 : 30);
                    }
                }
            }
        }

        return self::SUCCESS;
    }

    /** A translation that lost something is not published; staff can do that article in its form. */
    private function problem(array $text, string $original): ?string
    {
        $length = fn ($html) => mb_strlen(clean_text($html));

        return match (true) {
            $text['title'] === '' => 'no title',
            $text['missing'] > 0 => "$text[missing] pictures or links lost",
            $length($text['content']) < $length($original) * .5 => 'too short',
            strlen($text['content']) > 65000 => 'too long to store',
            default => null,
        };
    }

    /** Fills empty columns only, looking at the database again: staff may have written meanwhile. */
    private function fill(Post $post, array $values, string $locale): void
    {
        $fresh = $post->fresh();
        $values = collect($values)->mapWithKeys(fn ($value, $column) => [Post::localeColumn($column, $locale) => $value])
            ->filter(fn ($value, $column) => $fresh && in_array(trim((string) $fresh->$column), ['', 'null'], true) && $value !== '')->all();

        if ($values) {
            $fresh->update($values);
            $this->note(['post' => $post->id, 'filled' => array_map('md5', $values)]);
        }
    }

    /** One shared list of topics first, so that each tag page gathers many articles. */
    private function tag(ArticleAssistant $assistant, $posts, $untagged): bool
    {
        try {
            if (Tag::count() < 20) {
                foreach ($assistant->topics($posts->map(fn ($post) => $post->titleIn($post->bestLocale('ar')))->filter()->values()->all(), Tag::pluck('name')->all()) as $names) {
                    $tag = Tag::firstOrCreate(['name' => $names['name']], $names);
                    $tag->wasRecentlyCreated && $this->note(['tag' => $tag->id]);
                }
            }
            $tags = Tag::pluck('name', 'id');
            $this->info("Tags: {$tags->count()}");

            foreach ($untagged->chunk(20) as $group) {
                $texts = $group->mapWithKeys(fn ($post) => [$post->id => $post->titleIn($post->bestLocale('ar')) . ': '
                    . mb_substr(clean_text($post->{Post::localeColumn('content', $post->bestLocale('ar'))}), 0, 400)]);

                foreach ($assistant->chooseTags($texts->all(), $tags->all()) as $id => $chosen) {
                    $added = $group->firstWhere('id', $id)->tags()->syncWithoutDetaching($chosen)['attached'];
                    $added && $this->note(['post' => $id, 'tags' => $added]);
                }
                $this->line('Tagged ' . $group->pluck('id')->join(', '));
            }
        } catch (AssistantException $error) {
            $this->error("Tagging stopped: {$error->getMessage()} $error->detail");

            return false;
        }

        return true;
    }

    private function log(): string
    {
        return storage_path('app/posts-complete.jsonl');
    }

    private function note(array $change): void
    {
        file_put_contents($this->log(), json_encode($change) . "\n", FILE_APPEND | LOCK_EX);
    }

    private function undo(): int
    {
        $changes = is_file($this->log()) ? array_map(fn ($line) => json_decode($line, true), file($this->log())) : [];

        foreach ($changes as $change) {
            if (isset($change['tag'])) {
                Tag::find($change['tag'])?->delete();
            } elseif ($post = Post::withTrashed()->find($change['post'])) {
                $post->tags()->detach($change['tags'] ?? []);
                // Texts that staff have edited since are kept.
                $same = array_filter($change['filled'] ?? [], fn ($hash, $column) => md5((string) $post->$column) === $hash, ARRAY_FILTER_USE_BOTH);
                $same && $post->update(array_map(fn () => null, $same));
            }
        }
        $changes && rename($this->log(), $this->log() . '.' . time());
        $this->info(count($changes) . ' changes taken back.');

        return self::SUCCESS;
    }
}
