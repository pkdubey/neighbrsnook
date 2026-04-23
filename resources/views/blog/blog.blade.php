@extends('layout.app')

@section('content')
@push('blog-meta')

<!-- SEO Essential Tags -->
<title>Blogs - Neighbrsnook Pvt. Ltd.</title>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />

<!-- Robots -->
<meta name="robots" content="index, follow, max-image-preview:large" />

<!-- Canonical -->
<link rel="canonical" href="https://neighbrsnook.com/blogs/" />

<!-- Open Graph -->
<meta property="og:locale" content="en_US" />
<meta property="og:site_name" content="Neighbrsnook Pvt. Ltd. - Connecting Neighbors, Building Communities." />
<meta property="og:type" content="article" />
<meta property="og:title" content="Blogs - Neighbrsnook Pvt. Ltd." />
<meta property="og:url" content="https://neighbrsnook.com/blogs/" />
<meta property="article:published_time" content="2024-10-18T08:55:07+00:00" />
<meta property="article:modified_time" content="2024-12-02T06:21:49+00:00" />

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="Blogs - Neighbrsnook Pvt. Ltd." />

<!-- JSON-LD Schema -->
<script type="application/ld+json">
{
  "@context":"https://schema.org",
  "@graph":[
    {
      "@type":"BreadcrumbList",
      "itemListElement":[
        {"@type":"ListItem","position":1,"name":"Home","item":"https://neighbrsnook.com"},
        {"@type":"ListItem","position":2,"name":"Blogs","item":"https://neighbrsnook.com/blogs/"}
      ]
    },
    {
      "@type":"Organization",
      "name":"Neighbrsnook Pvt. Ltd.",
      "description":"Connecting Neighbors, Building Communities.",
      "url":"https://neighbrsnook.com"
    },
    {
      "@type":"WebPage",
      "url":"https://neighbrsnook.com/blogs/",
      "name":"Blogs - Neighbrsnook Pvt. Ltd.",
      "inLanguage":"en-US",
      "datePublished":"2024-10-18T08:55:07+00:00",
      "dateModified":"2024-12-02T06:21:49+00:00"
    }
  ]
}
</script>
@endpush


<!-- Start Breadcrumb -->
<div class="breadcrumb-area text-center">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <h1>Latest Blog</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li>
                            <a href="/">
                                <!-- Home SVG -->
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="black">
                                    <path d="M12 3l9 8h-3v9h-5v-6H11v6H6v-9H3z"></path>
                                </svg>
                                Home
                            </a>
                        </li>
                        <li class="active">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="black" style="margin-top:-2px;">
                            <path d="M9 18l6-6-6-6" stroke="black" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                        </svg> 
                        Blog</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
<!-- End Breadcrumb -->

<!-- Start Blog -->
<div class="blog-area home-blog blog-grid default-padding-bottom">
    <div class="container">
        <div class="blog-item-box">
            <div class="row">

                @foreach($blogs as $blog)
                <div class="col-xl-4 col-md-6 col-lg-6 mb-50">
                    <div class="home-blog-style-one-item animate" data-animate="fadeInUp" data-delay="100ms">

                        <div class="home-blog-thumb v2">

                            @if($blog->images->count() > 0)
                            <a href="{{ route('blog.single', $blog->slug) }}">
                                <img src="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}" alt="{{ $blog->title }}">
                            </a>
                            @else
                            <img src="assets_blog/img/blog/placeholder.jpg" alt="Image not Found">
                            @endif

                            <ul class="home-blog-meta">
                                <li>{{ $blog->categories->pluck('name')->implode(', ') }}</li>
                                <li>{{ \Carbon\Carbon::parse($blog->created_at)->format('F d, Y') }}</li>
                            </ul>

                        </div>

                        <div class="content">
                            <div class="info">
                                <h4 class="blog-title">
                                    <a href="{{ route('blog.single', $blog->slug) }}">{{ $blog->title }}</a>
                                </h4>

                                <a href="{{ route('blog.single', $blog->slug) }}" class="btn-read-more">
                                    Read More

                                    <!-- Right Arrow SVG -->
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                        <path d="M5 12h14M13 5l7 7-7 7" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>

                            </div>
                        </div>

                    </div>
                </div>
                @endforeach

            </div>
        </div>

        <!-- Pagination -->
        <div class="row">
            <div class="col-md-12 pagi-area text-center">
                {{ $blogs->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>
<!-- End Blog -->

@endsection
