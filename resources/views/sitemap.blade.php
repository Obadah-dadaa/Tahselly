{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($pages as $route => $priority)
@php $u = $route === 'landing' ? route($route).'/' : route($route); @endphp
@foreach(['en', 'ar'] as $lang)
    <url>
        <loc>{{ url('/' . $lang . parse_url($u, PHP_URL_PATH)) }}</loc>
        <xhtml:link rel="alternate" hreflang="ar" href="{{ url('/ar' . parse_url($u, PHP_URL_PATH)) }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en' . parse_url($u, PHP_URL_PATH)) }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/ar' . parse_url($u, PHP_URL_PATH)) }}" />
        <changefreq>{{ $route === 'landing' ? 'weekly' : 'monthly' }}</changefreq>
        <priority>{{ $priority }}</priority>
    </url>
@endforeach
@endforeach
@foreach($posts as $slug)
@foreach(['en', 'ar'] as $lang)
    <url>
        <loc>{{ route('locale.blog.show', [$lang, $slug]) }}</loc>
        <xhtml:link rel="alternate" hreflang="ar" href="{{ route('locale.blog.show', ['ar', $slug]) }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ route('locale.blog.show', ['en', $slug]) }}" />
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach
@endforeach
</urlset>
