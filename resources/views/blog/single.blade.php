@extends('layout.app')

@section('content')

<!-- Breadcrumb -->
<!-- <div class="py-4 ">
    <div class="container">
      
    </div>
</div> -->
<style>
    /* .row {
        --bs-gutter-x: 0px !important;
    } */

    /* Remove ALL theme default breadcrumb icons */
    .breadcrumb li::before,
    .breadcrumb-item+.breadcrumb-item::before {
        content: none !important;
    }

    /* Align breadcrumb items cleanly */
    .breadcrumb li {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
    }

    /* SVG alignment */
    .breadcrumb svg {
        margin-right: 4px;
        position: relative;
        top: -1px;
    }

    /* Remove unwanted padding from breadcrumb list */
    .breadcrumb {
        gap: 10px;
    }

    /* Blog Meta Icon + Text */
    .meta ul li {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .meta ul li svg {
        position: relative;
        top: -1px;
    }
</style>
@push('blog-meta')

{{-- Basic SEO --}}
<title>{{ $meta->seo_title ?? $blog->title }}</title>
<meta name="description" content="{{ $meta->seo_description ?? $blog->short_description }}">
<meta name="author" content="{{ $blog->author->name ?? 'Admin' }}">
<meta name="robots" content="max-image-preview:large">

{{-- OG Tags --}}
<meta property="og:locale" content="en_US" />
<meta property="og:site_name" content="Neighbrsnook Pvt. Ltd. - Connecting Neighbors, Building Communities." />
<meta property="og:type" content="article" />
<meta property="og:title" content="{{ $meta->og_title ?? $blog->title }}" />
<meta property="og:description" content="{{ $meta->og_description ?? $blog->short_description }}" />
<meta property="og:url" content="{{ url()->current() }}" />
<meta property="og:image" content="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}" />

{{-- Article Meta --}}
<meta property="article:published_time" content="{{ $blog->created_at }}" />
<meta property="article:modified_time" content="{{ $blog->updated_at }}" />

{{-- Twitter Cards --}}
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $meta->twitter_title ?? $blog->title }}" />
<meta name="twitter:description" content="{{ $meta->twitter_description ?? $blog->short_description }}" />
<meta name="twitter:image" content="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}" />

{{-- JSON-LD Schema --}}
<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Article",
        "headline": "{{ $meta->seo_title ?? $blog->title }}",
        "description": "{{ $meta->seo_description ?? $blog->short_description }}",
        "image": [
            "{{ asset('storage/blog/'.$blog->images->first()->image_url) }}"
        ],
        "author": {
            "@type": "Person",
            "name": "{{ $blog->author->name ?? 'Admin' }}"
        },
        "publisher": {
            "@type": "Organization",
            "name": "Neighbrsnook Pvt. Ltd.",
            "logo": {
                "@type": "ImageObject",
                "url": "{{ asset('assets_blog/img/logo.png') }}"
            }
        },
        "datePublished": "{{ $blog->published_at }}",
        "dateModified": "{{ $blog->updated_at }}"
    }
</script>

@endpush


<!-- Blog Layout -->
<div class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ url('/') }}">
                        <svg width="14" height="14" fill="black" viewBox="0 0 24 24" style="margin-top:-2px;">
                            <path d="M12 3l9 8h-3v9h-5v-6H11v6H6v-9H3z" />
                        </svg>
                        Home
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ url('/blogs') }}">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="black" style="margin-top:-2px;">
                            <path d="M9 18l6-6-6-6" stroke="black" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>

                        Blogs
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="black" style="margin-top:-2px;">
                        <path d="M9 18l6-6-6-6" stroke="black" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>

                    {{ $blog->title }}
                </li>
            </ol>
        </nav>
        <div class="row">

            <!-- BLOG CONTENT (9 cols) -->
            <div class="col-lg-7 col-md-12">

                <!-- Title -->
                <h1 class="mb-3">{{ $blog->title }}</h1>

                <!-- Meta -->
                <ul class="list-inline text-muted mb-3">

                    <li class="list-inline-item">
                        <svg width="14" height="14" fill="black" viewBox="0 0 24 24" style="margin-top:-2px;">
                            <path d="M19 4h-1V2h-2v2H8V2H6v2H5C3.9 4 3 4.9 3 6v14c0 
                            1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 
                            16H5V10h14v10z" />
                        </svg>
                        {{ \Carbon\Carbon::parse($blog->published_at)->format('F d, Y') }}
                    </li>

                    <li class="list-inline-item">
                        <svg width="14" height="14" fill="black" viewBox="0 0 24 24" style="margin-top:-2px;">
                            <path d="M12 12c2.7 0 5-2.3 5-5s-2.3-5-5-5S7 4.3 7 7s2.3 
                            5 5 5zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z" />
                        </svg>
                        {{ $blog->author->name ?? 'Admin' }}
                    </li>

                </ul>

                <!-- Image -->
                <div class="mb-4">
                    @if($blog->images->count() > 0)
                    <img src="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}"
                        class="img-fluid rounded"
                        alt="{{ $blog->title }}">
                    @else
                    <img src="/assets_blog/img/blog/placeholder.jpg"
                        class="img-fluid rounded"
                        alt="No Image">
                    @endif
                </div>

                <!-- Content -->
                <div class="content">
                    {!! $blog->content !!}
                </div>

            </div>

            <!-- SIDEBAR (3 cols) -->
            <div class="col-lg-3 col-md-12 mt-5 mt-lg-0 ml-lg-4">

                <!-- APP DOWNLOAD BANNER -->
                <div id="sidebar-app-box" class="mb-4">
                    <a href="https://neighbrsnook.com/#projects" target="_blank">
                        <img src="{{ asset('assets_blog/img/neighbrsook-app-download-icon.jpg') }}"
                            alt="Download Neighbrsnook App"
                            class="img-fluid rounded shadow-sm">

                    </a>
                </div>

                <div class="card shadow-sm" style="margin-top: 40 px;">
                    <div class="card-header">
                        <strong>Categories</strong>
                    </div>

                    <ul class="list-group list-group-flush">
                        @foreach($categories as $cat)
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="{{ route('blog.category', $cat->id) }}">
                                {{ $cat->name }}
                            </a>
                            <span class="badge bg-dark text-light">{{ $cat->posts_count }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <!-- SHARE BUTTONS -->
                <!-- SHARE BUTTONS BELOW BLOG CONTENT -->
                <div class="sidebar-item bg-secondary"
                    style="padding:15px !important; border-radius:8px !important; margin:20px 0 !important;">

                    <div class="a2a_kit a2a_kit_size_32 addtoany_list"
                        style="line-height: 32px; display:flex !important; flex-wrap:wrap !important; gap:8px !important;">

                        <!-- Facebook -->
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url('blogs/'.$blog->slug)) }}" title="Facebook" target="_blank" rel="nofollow noopener"
                            style="display:inline-flex !important; width:32px !important; height:32px !important;">
                            <span class="a2a_svg"
                                style="background-color:#0866FF !important; width:32px !important; height:32px !important; 
                display:flex !important; align-items:center !important; justify-content:center !important; 
                border-radius:4px !important;">
                                <svg viewBox="0 0 32 32" width="18" height="18">
                                    <path fill="#fff"
                                        d="M28 16c0-6.627-5.373-12-12-12S4 9.373 4 16c0 5.628 3.875 10.35 9.101 11.647v-7.98h-2.474V16H13.1v-1.58c0-4.085 1.849-5.978 5.859-5.978.76 0 2.072.15 2.608.298v3.325c-.283-.03-.775-.045-1.386-.045-1.967 0-2.728.745-2.728 2.683V16h3.92l-.673 3.667h-3.247v8.245C23.395 27.195 28 22.135 28 16">
                                    </path>
                                </svg>
                            </span>
                        </a>

                        <!-- WhatsApp -->
                        <a href="https://wa.me/?text={{ urlencode(url('blogs/'.$blog->slug)) }}" title="WhatsApp" target="_blank" rel="nofollow noopener"
                            style="display:inline-flex !important; width:32px !important; height:32px !important;">
                            <span class="a2a_svg"
                                style="background-color:#12AF0A !important; width:32px !important; height:32px !important; 
                display:flex !important; align-items:center !important; justify-content:center !important; 
                border-radius:4px !important;">
                                <svg viewBox="0 0 32 32" width="18" height="18">
                                    <path fill="#FFF"
                                        d="M16.21 4.41C9.973 4.41 4.917 9.465 4.917 15.7c0 2.134.592 4.13 1.62 5.832L4.5 27.59l6.25-2.002a11.24 11.24 0 0 0 5.46 1.404c6.234 0 11.29-5.055 11.29-11.29 0-6.237-5.056-11.292-11.29-11.292m0 20.69c-1.91 0-3.69-.57-5.173-1.553l-3.61 1.156 1.173-3.49a9.35 9.35 0 0 1-1.79-5.512c0-5.18 4.217-9.4 9.4-9.4s9.397 4.22 9.397 9.4c0 5.188-4.214 9.4-9.398 9.4z" />
                                </svg>
                            </span>
                        </a>

                        <!-- LinkedIn -->
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url('blogs/'.$blog->slug)) }}" title="LinkedIn" target="_blank" rel="nofollow noopener"
                            style="display:inline-flex !important; width:32px !important; height:32px !important;">
                            <span class="a2a_svg"
                                style="background-color:#007BB5 !important; width:32px !important; height:32px !important; 
                display:flex !important; align-items:center !important; justify-content:center !important; 
                border-radius:4px !important;">
                                <svg viewBox="0 0 32 32" width="18" height="18">
                                    <path fill="#FFF"
                                        d="M6.227 12.61h4.19v13.48h-4.19zm2.095-6.7a2.43 2.43 0 0 1 0 4.86c-1.344 0-2.428-1.09-2.428-2.43s1.084-2.43 2.428-2.43m4.72 6.7h4.02v1.84h.058c.56-1.058 1.927-2.176 3.965-2.176 4.238 0 5.02 2.792 5.02 6.42v7.395h-4.183v-6.56c0-1.564-.03-3.574-2.178-3.574-2.18 0-2.514 1.7-2.514 3.46v6.668h-4.187z" />
                                </svg>
                            </span>
                        </a>

                        <!-- Twitter -->
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(url('blogs/'.$blog->slug)) }}" title="Twitter" target="_blank" rel="nofollow noopener"
                            style="display:inline-flex !important; width:32px !important; height:32px !important;">
                            <span class="a2a_svg"
                                style="background-color:#1D9BF0 !important; width:32px !important; height:32px !important; 
                display:flex !important; align-items:center !important; justify-content:center !important; 
                border-radius:4px !important;">
                                <svg viewBox="0 0 32 32" width="18" height="18">
                                    <path fill="#FFF"
                                        d="M28 8.557a10 10 0 0 1-2.828.775 4.93 4.93 0 0 0 2.166-2.725 9.7 9.7 0 0 1-3.13 1.194 4.92 4.92 0 0 0-3.593-1.55 4.924 4.924 0 0 0-4.794 6.049c-4.09-.21-7.72-2.17-10.15-5.15a4.94 4.94 0 0 0-.665 2.477c0 1.71.87 3.214 2.19 4.1a5 5 0 0 1-2.23-.616v.06c0 2.39 1.7 4.38 3.952 4.83-.414.115-.85.174-1.297.174q-.476-.001-.928-.086a4.935 4.935 0 0 0 4.6 3.42 9.9 9.9 0 0 1-6.114 2.107q-.597 0-1.175-.068a13.95 13.95 0 0 0 7.55 2.213c9.056 0 14.01-7.507 14.01-14.013q0-.32-.015-.637c.96-.695 1.795-1.56 2.455-2.55z" />
                                </svg>
                            </span>
                        </a>

                    </div>
                </div>



            </div>


        </div>
    </div>
</div>
<div id="floating-app-popup">
    <a href="https://neighbrsnook.com/#projects" target="_blank">
        <img src="{{ asset('assets_blog/img/neighbrsook-app-download-icon.jpg') }}"
            class="popup-img">
    </a>
</div>
<style>
    #floating-app-popup {
        position: fixed;
        bottom: 20px;
        right: 20px;
        /* ⬅️ LEFT se RIGHT */
        z-index: 9999;
        display: none;
        opacity: 0;
        transform: translateX(40px);
        /* ⬅️ Right side se slide-in */
        transition: all 0.45s ease;
    }

    #floating-app-popup.show {
        display: block;
        opacity: 1;
        transform: translateX(0);
        /* Slide to visible position */
    }

    #floating-app-popup .popup-img {
        width: 250px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
    }

     @media (max-width: 480px) {
        .popup-img {
            width: 65px;
        }
        #floating-app-popup {
            bottom: 15px;
            right: 15px;
        }
    }
</style>


<script>
document.addEventListener("DOMContentLoaded", function () {

    const sidebarBox = document.getElementById("sidebar-app-box");
    const popup = document.getElementById("floating-app-popup");

    if (!popup) return;

    function checkVisibility() {

        // 🔥 MOBILE / SMALL SCREEN → always show
        if (window.innerWidth < 768) {
            popup.classList.add("show");
            return; // sidebar logic skip
        }

        // 🔥 DESKTOP logic
        if (!sidebarBox) return;

        const rect = sidebarBox.getBoundingClientRect();

        if (rect.bottom < 0) {
            popup.classList.add("show");
        } else {
            popup.classList.remove("show");
        }
    }

    window.addEventListener("scroll", checkVisibility);
    window.addEventListener("resize", checkVisibility);
    checkVisibility(); // load time par bhi
});
</script>


@endsection