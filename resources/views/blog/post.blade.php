@extends('layout.app')
@section('content')

<!-- Breadcrumb -->
<div class="breadcrumb-area text-center">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <h1>{{ $blog->title }}</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li><a href="{{ url('/') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="active">{{ $blog->title }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Blog Single -->
<div class="blog-area single full-blog right-sidebar default-padding-bottom">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="blog-content col-xl-8 col-lg-7 col-md-12 pr-35 pr-md-15 pl-md-15 pr-xs-15 pl-xs-15">
                <div class="blog-style-two item">
                    <div class="blog-item-box">
                        <div class="thumb">
                            @if($blog->images->count() > 0)
                            <img src="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}" alt="{{ $blog->title }}">
                            @else
                            <img src="assets_blog/img/blog/placeholder.jpg" alt="Image not found">
                            @endif
                        </div>
                        <div class="info">
                            <div class="meta">
                                <ul>
                                    <li><i class="fas fa-calendar-alt"></i> {{ \Carbon\Carbon::parse($blog->published_at)->format('F d, Y') }}</li>
                                    <li><i class="fas fa-user-circle"></i> {{ $blog->author->name ?? 'Admin' }}</li>
                                    <li>Categories: {{ $blog->categories->pluck('name')->implode(', ') }}</li>
                                </ul>
                            </div>

                            <div class="blog-content-text">
                                {!! $blog->content !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar col-xl-4 col-lg-5 col-md-12 mt-md-50 mt-xs-50">
                <aside>
                    <!-- Categories -->
                    <!-- Categories -->
                    <div class="sidebar-item category">
                        <h4 class="title">Categories</h4>
                        <ul>
                            @foreach($categories as $category)
                            <li>
                                <a href="{{ route('blog.category', $category->id) }}"> <!-- use id or slug if you have slug -->
                                    {{ $category->name }} <span>{{ $category->posts_count }}</span>
                                </a>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                </aside>
            </div>

        </div>
    </div>
</div>

@endsection