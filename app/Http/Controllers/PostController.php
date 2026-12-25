<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Intervention\Image\Image;

class PostController extends Controller
{

    public function __construct() {
        $this -> middleware('auth');
    }


    public function index()
    {
        $posts = Post::with('category')->latest()->paginate(15);


        return view('admin.posts.index',compact('posts'));

    }

    public function create()
    {
        $categories = Category::all();

        if(empty($categories)) {
            return redirect()->route('categories.index');
        }

        $tags = Tag::all();

        return view('admin.posts.create',compact('categories','tags'));
    }


    public function store(Request $request)
    {
        // Start Post Validation

        $request->validate([

            'title' => 'required|min:5|max:255|unique:posts',
            'title_en' => 'nullable|string|max:255',
            'title_fr' => 'nullable|string|max:255',
            'slug_en' => 'nullable|string|max:255',
            'slug_fr' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|exists:tags,id',
            'new_tags' => 'nullable|array|max:20',
            'new_tags.*.name' => 'required|string|min:2|max:50',
            'new_tags.*.name_en' => 'nullable|string|max:50',
            'new_tags.*.name_fr' => 'nullable|string|max:50',
            'category' => 'required|exists:categories,id',
            'created_at' => 'nullable|date',
            'content' => 'required|min:20',

            'image'=> [
                'required',
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ],
            'image_en'=> [
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ],
            'image_fr'=> [
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ]
        ]);

        // End Post Validation


        // Start Image Upload

        $image = $imageFR = $imageEN = '';

        $image = $request->file('image')->store('posts/ar','public');

        if(!empty($request->file('image_en'))) {
            $imageEN = $request->file('image_en')->store('posts/en','public');
        }

        if(!empty($request->file('image_fr'))) {
            $imageFR = $request->file('image_fr')->store('posts/fr','public');
        }

        // End Image Upload


        // Start Store Post To Database


        $post = Category::find($request->category)->posts()->create([
            'title' => $request->title,
            'title_fr' => $request->title_fr,
            'title_en' => $request->title_en,
            'slug' => short_slug($request->title,'ar'),
            'slug_en' => short_slug($request->slug_en ?: $request->title_en,'en'),
            'slug_fr' => short_slug($request->slug_fr ?: $request->title_fr,'fr'),
            'category_id' => $request->category,
            'content' => $request['content'],
            'content_fr' => $request['content_fr'],
            'content_en' => $request['content_en'],
            'created_by' => Auth::id(),
            'created_at' => $request->created_at ?: now(),
            'is_published' => ($request->is_published == null) ? null : 'on' ,
            'image' => $image,
            'image_en' => $imageEN ? $imageEN : $image,
            'image_fr' => $imageFR ? $imageFR : $image
        ]);

        // End Store Post To Database


        // Start Attach Tags To Post

        $post -> tags()->attach($this->tagIds($request));

        // End Attach Tags To Post


        return redirect()->to('admin/posts')->with([
            'success' =>  __('forms.add-success')
        ]);

    }


    public function show(Post $post)
    {
        return redirect()->to('posts/' . $post->slug());
    }

    public function edit(Post $post)
    {

        $categories = Category::all();
        $tags = Tag::all();
        return view('admin.posts.edit',compact('categories','post','tags'));

    }

    public function update(Request $request, Post $post)
    {
        // Start Post Validation

        $request->validate([

            'title' => 'required|min:5|max:255|unique:posts,title,' . $post->id,
            'title_en' => 'nullable|string|max:255',
            'title_fr' => 'nullable|string|max:255',
            'slug_en' => 'nullable|string|max:255',
            'slug_fr' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|exists:tags,id',
            'new_tags' => 'nullable|array|max:20',
            'new_tags.*.name' => 'required|string|min:2|max:50',
            'new_tags.*.name_en' => 'nullable|string|max:50',
            'new_tags.*.name_fr' => 'nullable|string|max:50',
            'category' => 'required|exists:categories,id',
            'created_at' => 'nullable|date',
            'content' => 'required|min:20',

            'image'=> [
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ],
            'image_en'=> [
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ],
            'image_fr'=> [
                File::types([
                    'jpg','gif','png','webp','svg'
                ])->max(1024 * 5)
            ]
        ]);

        // End Post Validation


        // Start Image Upload

        $image = $imageFR = $imageEN = '';

        if(!empty($request->file('image'))) {

            if(Storage::exists(public_path("storage/" . $post->image))) {
                unlink(public_path("storage/" . $post->image));
            }

            $image = $request->file('image')->store('posts/ar/','public');

            if($post -> image == $post -> image_en) {
                $imageEN = $image;
            }

            if($post -> image == $post -> image_fr) {
                $imageFR = $image;
            }

        }

        if(!empty($request->file('image_en'))) {

            $this->deleteReplaced($post, 'image_en');
            $imageEN = $request->file('image_en')->store('posts/en/','public');
        }

        if(!empty($request->file('image_fr'))) {

            $this->deleteReplaced($post, 'image_fr');

            $imageFR = $request->file('image_fr')->store('posts/fr/','public');
        }

        // End Image Upload

        // Start Update Post To Database


        $post->update([
            'title' => $request->title,
            'title_fr' => $request->title_fr,
            'title_en' => $request->title_en,
            // Existing slugs are kept unless staff change them: old links to the article are recognised by them.
            'slug' => $post->slug ?: short_slug($request->title,'ar'),
            'slug_en' => $this->slug($request->slug_en, $post->slug_en, $request->title_en, 'en'),
            'slug_fr' => $this->slug($request->slug_fr, $post->slug_fr, $request->title_fr, 'fr'),
            'category_id' => $request->category,
            'content' => $request['content'],
            'content_fr' => $request['content_fr'],
            'content_en' => $request['content_en'],
            'created_by' => Auth::id(),
            'created_at' => $request->created_at ?: $post->created_at,
            'is_published' => ($request->is_published == null) ? null : 'on' ,
            'image' => $image ? $image : $post -> image,
            'image_en' => $imageEN ? $imageEN : $post -> image_en,
            'image_fr' => $imageFR ? $imageFR : $post -> image_fr
        ]);

        // End Update Post To Database


        $post -> tags()->sync($this->tagIds($request));



        return redirect()->to('admin/posts')->with(
            [
                'success' =>  __('forms.edit-success')
            ]
        );

    }



    /** The chosen tags, plus new ones typed in the article form. */
    private function tagIds(Request $request): array
    {
        $new = collect($request->new_tags)->map(fn ($tag) => Tag::firstOrCreate(
            ['name' => clean_text($tag['name'])],
            ['name_en' => $tag['name_en'] ?? null, 'name_fr' => $tag['name_fr'] ?? null],
        )->id);

        return collect($request->tags)->map(fn ($id) => (int) $id)->concat($new)->unique()->values()->all();
    }

    /** Removes the photo a new one replaces, unless another language shows the same one. A missing file is no problem. */
    private function deleteReplaced(Post $post, string $column): void
    {
        $others = collect(['image', 'image_en', 'image_fr'])->reject(fn ($name) => $name === $column)->map(fn ($name) => $post->$name);

        if(filled($post->$column) && !$others->contains($post->$column)) {
            Storage::disk('public')->delete($post->$column);
        }
    }

    private function slug(?string $typed, ?string $stored, ?string $title, string $locale): string
    {
        return filled($stored) && in_array(trim((string) $typed), ['', trim($stored)], true) ? $stored : short_slug($typed ?: $title, $locale);
    }

    public function junk()
    {

        $trashedPosts = Post::onlyTrashed()->with('category')->latest('deleted_at')->paginate(15);
        return view('admin.posts.trashed',compact('trashedPosts'));
    }


    public function restoredTrashed($id)
    {

        $post = Post::withTrashed()->where('id',$id)->first();

        $post -> restore();


        return redirect()->to('admin/posts')->with(
            ['success' => __('forms.restore-success')]
        );
    }


    public function deleteTrashed($id)
    {

        $post = Post::withTrashed()->where('id',$id)->first();


        if(Storage::exists(public_path("storage/" . $post->image))) {
            unlink(public_path("storage/" . $post->image));
        }

        if(Storage::exists(public_path("storage/" . $post->image_en))) {
            unlink(public_path("storage/" . $post->image_en));
        }

        if(Storage::exists(public_path("storage/" . $post->image_fr))) {
            unlink(public_path("storage/" . $post->image_fr));
        }


        $post -> forceDelete();

        return redirect()->back()->with([
            'success' => __('forms.deleted-success')
        ]);
    }


    public function destroy(Post $post)
    {
        $post -> delete();
        return redirect()->back()->with([
            'success' => __('forms.deleted-success')
        ]);
    }

    public function uploadImage(Request $request) {

        if($request -> hasFile('upload')) {
            // The editor shows this message to staff.
            $check = validator($request->only('upload'), ['upload' => 'image|mimes:jpg,jpeg,png,gif,webp|max:10240']);
            if($check->fails()) {
                return response()->json(['uploaded' => 0, 'error' => ['message' => $check->errors()->first()]]);
            }

            $image = $request->file('upload')->store('posts/images','public');
            return response()->json(['filename' => $image , 'uploaded' => 1 , 'url' => asset('storage/' . $image)]);
        }

        return  "";

    }

    public function filtering(Request $request) {



        $posts = Post::with('category')->whereAny(['title','title_en','title_fr'],'like','%' . addcslashes((string) $request->title,'%_\\') . '%')->latest()->paginate(15)->withQueryString();

        return view('admin.posts.index',compact('posts'));


    }





}
