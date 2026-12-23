# {!! $settings->blog_name_en !!} (EOIC)

> {!! clean_text($settings->blog_description_en) !!}

- Arabic name: {!! $settings->blog_name !!}
- French name: {!! $settings->blog_name_fr !!}
- Address: {!! $settings->address !!}
- Email: {!! $settings->email !!}
- Phone: {!! $settings->phone !!}
- Languages: Arabic at {!! canonical_url('', 'ar') !!}, English at {!! canonical_url('', 'en') !!}, French at {!! canonical_url('', 'fr') !!}

## Main pages

@foreach(['who-we-are', 'books', 'videos', 'contact', 'join-us', 'volunteer', 'donate'] as $path)
- [{!! __("seo.$path.title", [], 'en') !!}]({!! canonical_url($path, 'en') !!}): {!! __("seo.$path.description", [], 'en') !!}
@endforeach

## Topics

@foreach($categories as $category)
- [{!! $category->titleIn($category->bestLocale('en')) !!}]({!! canonical_url($category->pagePath(), $category->bestLocale('en')) !!})
@endforeach

## Latest magazine issues

@foreach($magazines->filter(fn ($magazine) => $magazine->locales()) as $magazine)
- [{!! $magazine->titleIn($magazine->bestLocale('en')) !!}]({!! canonical_url($magazine->pagePath(), $magazine->bestLocale('en')) !!})
@endforeach

## Latest articles

@foreach($posts->filter(fn ($post) => $post->locales()) as $post)
- [{!! $post->titleIn($post->bestLocale('en')) !!}]({!! canonical_url($post->pagePath(), $post->bestLocale('en')) !!}) ({{$post->created_at->toDateString()}})
@endforeach

## Optional

- [Every page in every language]({!! config('seo.url') !!}/sitemap.xml)
