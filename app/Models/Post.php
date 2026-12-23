<?php

namespace App\Models;

use App\Models\Concerns\HasPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;


class Post extends Model

{
    use HasPage;

    const PAGE_SECTION = 'posts';
    const PAGE_TITLE = 'title';
    const PAGE_REQUIRES = ['content'];

    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];




    public function category() {
        return $this->belongsTo(Category::class);
    }

    public function tags() {
        return $this -> belongsToMany(Tag::class);
    }

    public function user() {
        return $this -> belongsTo(User::class,'created_by');
    }

    public function slug() {

        if(config('app.locale') == 'en')
            return   $this -> slug_en;
        elseif(config('app.locale') == 'fr')
            return  $this-> slug_fr;

        return $this -> slug ;
    }


    public function content() {

        if(config('app.locale') == 'en')
            return   $this -> content_en;
        elseif(config('app.locale') == 'fr')
            return  $this-> content_fr;

        return $this ->  content ;
    }

    public function image() {

        if(config('app.locale') == 'en')
            return   $this -> image_en;
        elseif(config('app.locale') == 'fr')
            return  $this-> image_fr;

        return $this ->  image ;
    }

    public function title() {

        return $this->titleIn();
    }

    /** Articles with these words in the current language, those with them in the title first. */
    public function scopeMatching(Builder $query, string $words): void {

        $title = static::localeColumn('title');

        $query->where(fn ($query) => $query->where($title,'like',static::likeTerm($words))->orWhere(static::localeColumn('content'),'like',static::likeTerm($words)))
            ->orderByRaw("CASE WHEN $title LIKE ? THEN 0 ELSE 1 END", [static::likeTerm($words)]);
    }

    public static function likeTerm(string $words): string {

        return '%' . addcslashes($words, '%_\\') . '%';
    }

    /** Uploaded image for the current language, else the Arabic one; null when there is none. */
    public function imagePath(): ?string {

        return collect([$this->image(), $this->image])->first(fn ($path) => storage_url($path) !== null);
    }

    public function imageUrl(): ?string {

        return storage_url($this->imagePath());
    }

    /** Start of the article as plain text. */
    public function excerpt(int $length = 150): string {

        $text = strip_tags(str_replace('<', ' <', (string) $this->content()));

        return Str::limit(Str::squish(html_entity_decode($text)), $length, '…', preserveWords: true);
    }

    /**
     * Article HTML prepared for the page: one h1 per page, secure links, and photos that load
     * only when reached, in the size the screen needs, with a description.
     */
    public function html(): string {

        $html = preg_replace('~<(/?)h1\b~i', '<$1h2', (string) $this->content());
        $html = preg_replace('~\b(href|src)="https?://(?:www\.)?eoic\.org(/|")~i', '$1="https://eoic.org$2', $html);

        // Photos whose upload was cut off left frames without a picture.
        $empty = '<img\b(?![^>]*\ssrc="[^"])[^>]*>';
        $html = preg_replace(["~<figure\\b[^>]*>\s*$empty\s*</figure>~i", "~$empty~i"], '', $html);

        // Screen readers announce embedded videos by their title.
        $html = preg_replace('~<iframe\b(?![^>]*\stitle="[^"])~i', '<iframe title="' . addcslashes(e($this->title()), '\\$') . '"', $html);

        $html = self::withoutGaps($html);

        $html = preg_replace_callback('~<img\b[^>]*>~i', function ($match) {

            $attribute = fn ($name) => preg_match('~\s' . $name . '="([^"]*)"~i', $match[0], $found) ? html_entity_decode($found[1]) : null;
            $source = (string) $attribute('src');
            $alt = $attribute('alt') ?: $this->title();
            $path = preg_match('~^(?:https://eoic\.org)?/storage/(.+)$~', $source, $found) ? rawurldecode($found[1]) : null;

            $photo = $path && is_resizable_photo($path)
                ? photo_attributes($path, '(min-width: 1200px) 730px, 100vw')
                : 'src="' . e($source) . '"';

            return '<img ' . $photo . ' alt="' . e($alt) . '" loading="lazy">';
        }, $html);

        // Photos that follow each other become one gallery. Those staff sized or placed themselves stay as they are.
        $blank = '(?:\s|&nbsp;|<br\s*/?>)*+';
        $photo = "(?:<figure class=\"image\"[^>]*>$blank<img\b[^>]*>$blank(?:<figcaption\b[^>]*>(?:(?!</figcaption>).)*</figcaption>)?$blank</figure>|<p\b[^>]*>$blank<img\b[^>]*>$blank</p>)";
        $gap = "(?:\s|&nbsp;|<p\b[^>]*>$blank</p>)*+";

        return preg_replace_callback("~$photo(?:$gap$photo)+~is", fn ($match) => '<div class="article-gallery">' . $match[0] . '</div>', $html) ?? $html;
    }

    /** Text pasted from Word brings empty paragraphs, stray line breaks and rows of spaces. The page sets its own distances. */
    public static function withoutGaps(string $html): string {

        $space = '(?:\s|&nbsp;|&#160;|\x{00A0}|[\x{200B}-\x{200F}\x{2060}\x{FEFF}])';
        $inline = 'span|strong|b|em|i|u|font|mark';

        $steps = [
            // Rows of spaces, and hard spaces between two words, which keep lines from breaking.
            '~(?:&nbsp;|&#160;|\x{00A0})~u' => "\u{00A0}",
            '~[ \t\r\n\x{00A0}]*\x{00A0}[ \t\r\n\x{00A0}]+|[ \t\r\n]+\x{00A0}~u' => ' ',
            '~(?<=[\p{L}\p{M},،.؛])\x{00A0}(?=[\p{L}(])~u' => ' ',
            // Line breaks where a paragraph starts or ends, and several in a row.
            "~(<(?:p|h[1-6]|li|div|blockquote|td)\\b[^>]*>(?:<(?:$inline)\\b[^>]*>)*)(?:$space*<br\\s*/?>)+$space*~iu" => '$1',
            "~(?:$space*<br\\s*/?>)+$space*((?:</(?:$inline)>)*</(?:p|h[1-6]|li|div|blockquote|td)>)~iu" => '$1',
            "~<br\\s*/?>(?:$space*<br\\s*/?>)+~iu" => '<span class="line-gap"></span>',
        ];
        $html = preg_replace(array_keys($steps), array_values($steps), $html) ?? $html;

        // Empty blocks, from the inside out: a list may hold only empty items.
        for($i = 0; $i < 4; $i++) {
            $html = preg_replace("~<(p|h[1-6]|li|ul|ol|div|blockquote|figure)\\b[^>]*>(?:$space|<br\\s*/?>|</?(?:$inline)\\b[^>]*>|<a\\b[^>]*>$space*</a>)*+</\\1>~iu", '', $html, -1, $count) ?? $html;
            if(!$count) break;
        }

        return $html;
    }

    /** At a usual reading speed of 200 words a minute. */
    public function readingMinutes(): int {

        return max(1, (int) round(count(preg_split('~\s+~u', clean_text($this->content()), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    }

}
