<?php

use Illuminate\Support\Facades\Route;



// Route::get('members',[\App\Http\Controllers\BlogController::class,'members'])->name('members');
Route::get('author/{author}',[\App\Http\Controllers\BlogController::class,'author'])->name('author');
//Route::get('projects',[\App\Http\Controllers\BlogController::class,'projects'])->name('projects');
//Route::get('projects/{project}',[\App\Http\Controllers\BlogController::class,'projectDonate'])->name('projects.donate');
//Route::post('projects/checkout',[\App\Http\Controllers\ProjectController::class,'checkout'])->name('cart.checkout');
Route::get('payment',[\App\Http\Controllers\PaypalController::class,'payment'])->name('payment');
Route::post('donate',[\App\Http\Controllers\PaypalController::class,'donate'])->name('donate.process');
Route::get('cancel',[\App\Http\Controllers\PaypalController::class,'cancel'])->name('payment.cancel');
Route::get('payment/success',[\App\Http\Controllers\PaypalController::class,'success'])->name('payment.success');

Auth::routes(['register' => false]);

// Public pages: Arabic at the root, English under /en and French under /fr.
$pages = function () {
    Route::get('/',[\App\Http\Controllers\BlogController::class,'index'])->name('home');
    Route::get('who-we-are',[\App\Http\Controllers\BlogController::class,'who'])->name('who-we-are');
    Route::get('volunteer',[\App\Http\Controllers\VolunteerController::class,'create'])->name('volunteer');
    Route::get('donate',[\App\Http\Controllers\DonateController::class,'index'])->name('donate');
    Route::get('contact',[\App\Http\Controllers\MessageController::class,'create'])->name('contact');
    Route::post('contact',[\App\Http\Controllers\MessageController::class,'store']);
    Route::get('join-us',[\App\Http\Controllers\JoinController::class,'create'])->name('join-us');
    Route::get('videos',[\App\Http\Controllers\VideoController::class,'videos'])->name('videos');
    Route::get('books',[\App\Http\Controllers\MagazineController::class,'books'])->name('books');
    Route::get('books/{magazine}',[\App\Http\Controllers\MagazineController::class,'book'])->name('book');
    Route::get('search',[\App\Http\Controllers\BlogController::class,'search'])->name('search');

    // Old sharing addresses, then articles, categories and tags.
    Route::get('posts',[\App\Http\Controllers\BlogController::class,'posts'])->name('posts');
    Route::get('posts/share/{slug}',[\App\Http\Controllers\BlogController::class,'post'])->where('slug','.*');
    Route::get('posts/{slug}',[\App\Http\Controllers\BlogController::class,'post'])->where('slug','.*')->name('post.slug');
    Route::get('category/{title}',[\App\Http\Controllers\BlogController::class,'category'])->where('title','.*')->name('category.show');
    Route::get('tag/{id}',[\App\Http\Controllers\BlogController::class,'tag'])->name('tag.show');

    // Short links for sharing.
    Route::get('p/{id}',[\App\Http\Controllers\BlogController::class,'shortPost'])->where('id','[a-z0-9]+')->name('short.post');
    Route::get('b/{id}',[\App\Http\Controllers\MagazineController::class,'shortBook'])->where('id','[a-z0-9]+')->name('short.book');
};

foreach (['en', 'fr'] as $locale) {
    Route::group(['prefix' => $locale, 'as' => "$locale.", 'localized' => true], $pages);
}
Route::group(['localized' => true], $pages);

Route::get('ar/{path?}', fn ($path = '') => redirect()->to(localized_url($path, 'ar'), 301))->where('path', '.*');
Route::get('change-language/{locale}',[\App\Http\Controllers\BlogController::class,'change_language'])->name('change-lang');
Route::get('photos/share/{path}',[\App\Http\Controllers\PhotoController::class,'share'])->where('path','.*')->withoutMiddleware('web')->name('photo.share');
Route::get('photos/{width}/{path}',[\App\Http\Controllers\PhotoController::class,'show'])->whereNumber('width')->where('path','.*')->withoutMiddleware('web')->name('photo');
Route::get('book-file/{locale}/{magazine}',[\App\Http\Controllers\PhotoController::class,'book'])->whereIn('locale',['ar','en','fr'])->name('book.file');
Route::get('sitemap.xml',[\App\Http\Controllers\SeoController::class,'sitemap']);
Route::get('llms.txt',[\App\Http\Controllers\SeoController::class,'llms']);

Route::prefix('admin')->middleware('auth')->group(function() {
    Route::get('/',[\App\Http\Controllers\AdminController::class,'admin']);
    Route::post('updateProfile',[\App\Http\Controllers\AdminController::class,'updateProfile'])->name('updateProfile');
    Route::post('updatePassword',[\App\Http\Controllers\AdminController::class,'updatePassword'])->name('updatePassword');
    Route::patch('updateImage',[\App\Http\Controllers\AdminController::class,'updateImage'])->name('updateImage');
    Route::get('profile',[\App\Http\Controllers\AdminController::class,'profile'])->name('admin/profile');
    Route::resource('settings',\App\Http\Controllers\SettingController::class)->except(['create','show','edit']);
    Route::resource('users',\App\Http\Controllers\UserController::class)->name('','users')->except('show');
    Route::resource('categories',\App\Http\Controllers\CategoryController::class);
    Route::resource('tags',\App\Http\Controllers\TagController::class)->except('show');
    Route::resource('posts',\App\Http\Controllers\PostController::class);
    Route::get('post/{title?}',[\App\Http\Controllers\PostController::class,'filtering'])->name('posts.search');
    Route::resource('projects',\App\Http\Controllers\ProjectController::class);
    Route::get('junk',[\App\Http\Controllers\PostController::class,'junk']);
    Route::post('posts/translate',[\App\Http\Controllers\AssistantController::class,'translate'])->middleware('throttle:20,1')->name('posts.translate');
    Route::post('posts/suggest',[\App\Http\Controllers\AssistantController::class,'suggest'])->middleware('throttle:20,1')->name('posts.suggest');
    Route::post('assistant/translate',[\App\Http\Controllers\AssistantController::class,'translateFields'])->middleware('throttle:20,1')->name('assistant.translate');
    Route::post('assistant/suggest',[\App\Http\Controllers\AssistantController::class,'correctFields'])->middleware('throttle:20,1')->name('assistant.suggest');
    Route::post('posts/uploadImage',[\App\Http\Controllers\PostController::class,'uploadImage'])->name('posts.uploadImage');
    Route::patch('trashed/restore/{id}',[\App\Http\Controllers\PostController::class,'restoredTrashed'])->name('posts.restore');
    Route::delete('trashed/delete/{id}',[\App\Http\Controllers\PostController::class,'deleteTrashed'])->name('posts.delete');
    Route::resource('join-us',\App\Http\Controllers\JoinController::class)->name('','join-us')->except(['show','edit','update']);
    Route::resource('organization-members',\App\Http\Controllers\OrganizationMemberController::class);
    Route::resource('messages',\App\Http\Controllers\MessageController::class)->name('','messages')->except(['show','edit','update']);
    Route::delete('removeAllMessages',[\App\Http\Controllers\MessageController::class,'destroyAll'])->name('removeAllMessages');
    Route::resource('magazines',\App\Http\Controllers\MagazineController::class)->name('','magazines')->except('show');
    Route::resource('cards',\App\Http\Controllers\CardController::class)->name('','cards');
    Route::resource('videos',\App\Http\Controllers\VideoController::class)->name('','videos');
    Route::resource('news',\App\Http\Controllers\NewsController::class)->name('','news');
});

// Shared links such as /YY8nJ.
Route::get('{code}',[\App\Http\Controllers\BlogController::class,'shared'])->where('code',\App\Support\ShortCode::PATTERN)->name('shared');

// Addresses of the former website, then "not found".
Route::fallback([\App\Http\Controllers\BlogController::class,'legacy']);
