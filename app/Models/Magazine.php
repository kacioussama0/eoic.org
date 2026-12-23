<?php

namespace App\Models;

use App\Models\Concerns\HasPage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Magazine extends Model
{
    use HasPage;

    const PAGE_SECTION = 'books';
    const PAGE_TITLE = 'title';
    const PAGE_REQUIRES = ['book'];

    use HasFactory;
    protected $guarded = [];

    /** Titles pasted from a layout program bring stretched letters, hidden direction marks and unfinished year endings. */
    protected static function booted(): void
    {
        static::saving(function (Magazine $magazine) {
            foreach (['title', 'title_en', 'title_fr'] as $column) {
                if (!$magazine->isDirty($column) || blank($magazine->$column)) {
                    continue;
                }

                $title = html_entity_decode(html_entity_decode($magazine->$column, ENT_QUOTES | ENT_HTML5), ENT_QUOTES | ENT_HTML5);
                $title = preg_replace('~[\x{0640}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2069}\x{FEFF}]~u', '', $title);
                $title = preg_replace('~(\d{4})\s*(?:هجرية?|ه)$~u', '$1 هـ', trim($title));
                $magazine->$column = trim(preg_replace('~\s+~u', ' ', $title));
            }
        });
    }

    public function title() {

        return $this->titleIn();
    }

    public function thumbnail() {

        if(config('app.locale') == 'en')
            return   $this -> thumbnail_en;
        elseif(config('app.locale') == 'fr')
            return  $this->thumbnail_fr;

        return $this -> thumbnail ;
    }


    public function book() {

        if(config('app.locale') == 'en')
            return   $this -> book_en;
        elseif(config('app.locale') == 'fr')
            return  $this->book_fr;

        return $this -> book ;
    }

    /** URL of the cover for the current language, or null when the file is missing. */
    public function coverUrl(): ?string {

        return storage_url($this->thumbnail());
    }

    /** Address the reader loads the PDF from. */
    public function bookUrl(): ?string {

        return is_file(public_path('storage/' . $this->book())) || !uses_remote_storage()
            ? asset('storage/' . $this->book())
            : route('book.file', [app()->getLocale(), $this->linkCode()]);
    }

}
