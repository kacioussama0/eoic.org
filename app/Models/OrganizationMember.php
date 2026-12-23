<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizationMember extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function full_name() {

        return $this->inLanguage('name', in_array(config('app.locale'), ['en', 'fr']) ? 'name_latin' : 'name');
    }

    public function occupation() {

        return $this->inLanguage('occupation', match (config('app.locale')) {
            'en' => 'occupation_en',
            'fr' => 'occupation_fr',
            default => 'occupation',
        });
    }

    /** Falls back to Arabic when empty. Some stored texts contain encoded characters such as &#039;. */
    private function inLanguage(string $arabic, string $column): string {

        return html_entity_decode((string) ($this->$column ?: $this->$arabic), ENT_QUOTES);
    }
}
