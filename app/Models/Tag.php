<?php

namespace App\Models;

use App\Models\Concerns\HasPage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasPage;

    const PAGE_SECTION = 'tag';
    const PAGE_TITLE = 'name';
    const PAGE_REQUIRES = [];

    use HasFactory;

    protected $guarded = [];

    public function posts() {
        return $this -> belongsToMany(Post::class);
    }

    /** The topics with the most articles, or those most often found together with another topic. */
    public static function popular(int $count, ?self $with = null) {

        $published = fn ($query) => $query->where('is_published', 'on')->readableIn()
            ->when($with, fn ($query) => $query->whereHas('tags', fn ($tags) => $tags->whereKey($with->id)));

        return static::query()->when($with, fn ($query) => $query->whereKeyNot($with->id))
            ->whereHas('posts', $published)->withCount(['posts' => $published])->orderByDesc('posts_count')->orderBy('id')
            ->take($count)->get()->filter(fn ($tag) => filled($tag->name()));
    }

    public function name() {

        return $this->titleIn();
    }
}
