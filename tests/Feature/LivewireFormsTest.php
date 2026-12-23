<?php

namespace Tests\Feature;

use App\Http\Livewire\Contact;
use App\Http\Livewire\JoinUs;
use App\Http\Livewire\Magazine\Create;
use App\Http\Livewire\Volunteer;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireFormsTest extends TestCase
{
    use RefreshDatabase;

    protected $seeder = SettingsSeeder::class;

    protected $seed = true;

    public function test_contact_form_stores_a_message()
    {
        Livewire::test(Contact::class)
            ->set('name', 'Test User')
            ->set('email', 'user@example.com')
            ->set('subject', 'A subject')
            ->set('message', 'A message that is long enough')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('name', '');

        $this->assertDatabaseHas('messages', ['email' => 'user@example.com']);
    }

    public function test_contact_form_validates_input()
    {
        Livewire::test(Contact::class)->call('send')->assertHasErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_join_and_volunteer_forms_store_the_cv()
    {
        Storage::fake('public');

        $common = ['name' => 'Test User', 'email' => 'user@example.com', 'phone' => '0123456789', 'dob' => '1990-01-01', 'gender' => 'x'];

        Livewire::test(JoinUs::class)
            ->set($common)
            ->set('cv', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))
            ->call('send')
            ->assertHasNoErrors();

        Livewire::test(Volunteer::class)
            ->set($common + ['time' => 'x', 'country' => 'x', 'domain' => 'x'])
            ->set('cv', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))
            ->call('send')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('joins', 1);
        $this->assertDatabaseCount('volunteers', 1);
        $this->assertCount(2, Storage::disk('public')->files('cv'));
    }

    public function test_magazine_can_be_created()
    {
        Storage::fake('public');

        Livewire::test(Create::class)
            ->set('title', 'Issue 1')
            ->set('thumbnail', UploadedFile::fake()->create('cover.png', 10, 'image/png'))
            ->set('book', UploadedFile::fake()->create('book.pdf', 10, 'application/pdf'))
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirect('admin/magazines');

        $this->assertDatabaseHas('magazines', ['title' => 'Issue 1']);
    }
}
