<?php

namespace App\Models;

use App\Models\Concerns\HasPage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasPage;

    const PAGE_SECTION = 'category';
    const PAGE_TITLE = 'name';
    const PAGE_REQUIRES = [];

    use SoftDeletes;
    use HasFactory;

    protected $guarded = [];

    /**
     * Get every category, querying the database only once per request.
     */
    public static function allOnce(): Collection
    {
        return once(fn () => static::all());
    }

    public function posts() {
        return $this->hasMany(Post::class);
    }

    public function name() {

        return $this->titleIn();
    }
}
