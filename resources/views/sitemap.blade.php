{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($pages as [$alternates, $modified])
@foreach($alternates as $locale => $path)
<url><loc>{{canonical_url($path, $locale)}}</loc>@if($modified)<lastmod>{{$modified}}</lastmod>@endif
@if(count($alternates) > 1)
@foreach($alternates as $code => $other)
<xhtml:link rel="alternate" hreflang="{{$code}}" href="{{canonical_url($other, $code)}}"/>
@endforeach
<xhtml:link rel="alternate" hreflang="x-default" href="{{canonical_url(reset($alternates), array_key_first($alternates))}}"/>
@endif
</url>
@endforeach
@endforeach
</urlset>
