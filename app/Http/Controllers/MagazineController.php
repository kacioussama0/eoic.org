<?php

namespace App\Http\Controllers;

use App\Models\Magazine;
use \Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

class MagazineController extends Controller
{

    public function index()
    {
        $magazines = Magazine::latest()->paginate(15);
        return view('admin.magazines.index',compact('magazines'));
    }


    public function create()
    {
        return view('admin.magazines.create');

    }


    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'thumbnail' => [
                'required',
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book' => [
                'required',
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],
            'thumbnail_en' => [
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book_en' => [
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],'thumbnail_fr' => [
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book_fr' => [
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],
        ]);

        $bookEN = $bookFR = $thumbnailEN = $thumbnailFR = '';

        if(!empty($request->file('thumbnail_en'))) {
            $thumbnailEN = $request->file('thumbnail_en')->store('magazines/thumbnails/en','public');
        }

        if(!empty($request->file('thumbnail_fr'))) {
            $thumbnailFR= $request->file('thumbnail_fr')->store('magazines/thumbnails/fr','public');
        }


        if(!empty($request->file('book_en'))) {
            $bookEN = $request->file('book_en')->store('magazines/books/en','public');
        }

        if(!empty($request->file('book_fr'))) {
            $bookFR= $request->file('book_fr')->store('magazines/books/fr','public');
        }

        $thumbnail = $request->file('thumbnail')->store('magazines/thumbnails/ar','public');
        $book = $request->file('book')->store('magazines/books/ar','public');

        $magazine = Magazine::create([
            'title' => $request->title,
            'title_en' => $request->title_en,
            'title_fr' => $request->title_fr,
            'thumbnail' => $thumbnail,
            'thumbnail_en' => $thumbnailEN,
            'thumbnail_fr' => $thumbnailFR,
            'book' => $book,
            'book_en' => $bookEN,
            'book_fr' => $bookFR ,
            'is_published' => $request->is_published ? 1 : 0,
        ]);

        return redirect()->to('admin/magazines')->with([
            'success' => __('forms.add-success')
        ]);

    }

    public function books()
    {
        $magazines = Magazine::where('is_published',1)->readableIn()->latest()->paginate(20);
        abort_if($magazines->isEmpty() && $magazines->currentPage() > 1, 404);

        seo()->schema([
            '@type' => 'CollectionPage',
            'name' => __('seo.books.title'),
            'inLanguage' => app()->getLocale(),
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => $magazines->values()->map(fn ($magazine, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $magazine->title(),
                    'url' => canonical_url($magazine->pagePath()),
                ])->all(),
            ],
        ]);

        return view('books',compact('magazines'));
    }

    public function book($magazine)
    {
        $magazine = Magazine::where('is_published',1)->findOrFail(Magazine::idFromPath($magazine));
        $locale = $magazine->bestLocale();

        if (! $magazine->locales()) {
            abort(404);
        }

        // Wrong title or a language this issue doesn't exist in: one permanent address.
        if (rawurldecode(request()->path()) !== rawurldecode(localized_path($magazine->pagePath(), $locale))) {
            return redirect()->to($magazine->url(), 301);
        }

        seo()->set([
            'title' => __('seo.issue', ['title' => $magazine->title()]),
            'description' => __('seo.issue_description', ['title' => $magazine->title(), 'site' => \App\Models\Setting::current()?->display_name()]),
            'image' => $magazine->coverUrl(),
            'photo' => $magazine->thumbnail(),
            'type' => 'article',
            'section' => __('home.magazines'),
            'published' => $magazine->created_at->toIso8601String(),
            'modified' => $magazine->updated_at->toIso8601String(),
            'alternates' => $magazine->alternates(),
        ])->breadcrumb(__('home.magazines'), canonical_url('books'))->breadcrumb($magazine->title());

        seo()->schema(array_filter([
            '@type' => 'PublicationIssue',
            '@id' => seo()->canonical() . '#issue',
            'name' => $magazine->title(),
            'url' => seo()->canonical(),
            'inLanguage' => $locale,
            'image' => $magazine->coverUrl(),
            'datePublished' => $magazine->created_at->toIso8601String(),
            'dateModified' => $magazine->updated_at->toIso8601String(),
            'publisher' => seo()->publisher(),
            'isAccessibleForFree' => true,
        ]));

        $others = Magazine::where('is_published',1)->readableIn()->whereKeyNot($magazine->id)->latest()->take(5)->get();

        return view('book',compact('magazine','others'));
    }

    public function shortBook($id)
    {
        $magazine = Magazine::where('is_published',1)->findOrFail(Magazine::idFromPath($id));

        return redirect()->to($magazine->url(), 301);
    }

    public function edit(Magazine $magazine)
    {
        return view('admin.magazines.edit',compact('magazine'));
    }

    public function update(Request $request, Magazine $magazine)
    {
        $request->validate([
            'title' => 'required',
            'thumbnail' => [
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book' => [
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],
            'thumbnail_en' => [
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book_en' => [
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],'thumbnail_fr' => [
                \Illuminate\Validation\Rules\File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 4)
            ],'book_fr' => [
                \Illuminate\Validation\Rules\File::types([
                    'pdf'
                ])->max(1024 * 100)
            ],
        ]);

        $book = $thumbnail = $bookEN = $thumbnailEN = $bookFR = $thumbnailFR = '';

        if($request->file('book') != null) {
            //unlink(public_path("storage/" . $magazine->book));
            $book = $request->file('book')->store('magazines/books/ar','public');
        }

        if($request->file('thumbnail') != null) {
            //unlink(public_path("storage/" . $magazine->thumbnail));
            $thumbnail = $request->file('thumbnail')->store('magazines/thumbnails/ar','public');
        }

        if($request->file('book_en') != null) {
            //unlink(public_path("storage/" . $magazine->book_en));
            $bookEN = $request->file('book_en')->store('magazines/books/en','public');
        }

        if($request->file('thumbnail_en') != null) {
            //unlink(public_path("storage/" . $magazine->thumbnail_en));
            $thumbnailEN = $request->file('thumbnail_en')->store('magazines/thumbnails/en','public');
        }

        if($request->file('book_fr') != null) {
            //unlink(public_path("storage/" . $magazine->book_fr));
            $bookFR = $request->file('book_fr')->store('magazines/books/fr','public');
        }

        if($request->file('thumbnail_fr') != null) {
            //unlink(public_path("storage/" . $magazine->thumbnail_fr));
            $thumbnailFR = $request->file('thumbnail_fr')->store('magazines/thumbnails/fr','public');
        }

         $magazine->update([
            'title' => $request->title,
            'title_en' => $request->title_en,
            'title_fr' => $request->title_fr,
            'thumbnail' => !empty($thumbnail) ? $thumbnail : $magazine -> thumbnail ,
            'thumbnail_en' => !empty($thumbnailEN) ? $thumbnailEN : $magazine -> thumbnail_en ,
            'thumbnail_fr' => !empty($thumbnailFR) ? $thumbnailFR : $magazine -> thumbnail_fr ,
            'book' => !empty($book) ? $book : $magazine->book,
            'book_en' => !empty($bookEN) ? $bookEN : $magazine->book_en,
            'book_fr' => !empty($bookFR) ? $bookFR : $magazine->book_fr,
            'is_published' => $request->is_published ? 1 : 0,
        ]);


        return redirect()->to('admin/magazines')->with([
            'success' => __('forms.edit-success')
        ]);
    }


    public function destroy(Magazine $magazine)
    {

        if(File::exists(public_path("storage/" . $magazine->thumbnail))) {
            unlink(public_path("storage/" . $magazine->thumbnail));
        }

        if(File::exists(public_path("storage/" . $magazine->thumbnail_en)) && $magazine->thumbnail_en != null) {
            unlink(public_path("storage/" . $magazine->thumbnail_en));
        }


        if(File::exists(public_path("storage/" . $magazine->thumbnail_fr)) && $magazine->thumbnail_fr != null) {
            unlink(public_path("storage/" . $magazine->thumbnail_fr));
        }

        if(File::exists(public_path("storage/" . $magazine->book)) && $magazine->book != null) {
            unlink(public_path("storage/" . $magazine->book));
        }

        if(File::exists(public_path("storage/" . $magazine->book_en))  && $magazine->book_en != null) {
            unlink(public_path("storage/" . $magazine->book_en));
        }

        if(File::exists("storage/" . $magazine->book_fr) && $magazine->book_fr != null)  {
            unlink(public_path("storage/" . $magazine->book_fr));
        }

        $magazine->delete();

        return redirect()->to('admin/magazines')->with([
            'success' => __('forms.deleted-success')
        ]);
    }
}
