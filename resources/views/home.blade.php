@extends('layout.home')
@section('content')
<style>
    .banner-thumb.dark {
        background-blend-mode: normal !important;
    }

    .banner-thumb.shadow.dark::before,
    .banner-thumb.dark::before {
        background: none !important;
        box-shadow: none !important;
    }

    /* Theme ke default icons hatane ke liye */
    .custom-tick li::before {
        content: "";
        /* pehle clear */
    }

    /* Custom White Tick Add */
    .custom-tick li {
        position: relative;
        padding-left: 25px !important;
        /* space for icon */
        list-style: none !important;
        /* remove bullet */
    }

    .custom-tick li::before {
        content: "✔";
        /* tumhara icon */
        position: absolute;
        left: 0;
        top: 0;
        color: #ffffff;
        /* WHITE COLOR */
        font-size: 18px;
        /* size change here */
        font-weight: bold;
    }

    .blog-img {
        width: 100%;
        /* Container ke width ke according adjust ho */
        height: 450px;
        /* Fixed height, chahe image chhoti ya badi ho */
        object-fit: cover;
        /* Image ko crop karke container me fit kare */
        display: block;
    }


    .project-button-prev,
    .project-button-next {
        width: 40px;
        height: 40px;
        background: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    }

    .project-button-prev svg,
    .project-button-next svg,
    .btn-explore svg {
        width: 16px;
        height: 16px;
        stroke: #ffffffff;
    }

    .btn-explore {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #ffffffff;
        font-weight: 600;
        text-decoration: none;
    }

    .btn-explore:hover svg {
        transform: translateX(3px);
        transition: 0.3s;
    }
</style>

<!-- Start Banner Area 
    ============================================= -->
<div class="banner-area banner-style-two content-right navigation-custom-large zoom-effect overflow-hidden text-light">
    <!-- Slider main container -->
    <div class="banner-fade">
        <!-- Additional required wrapper -->
        <div class="swiper-wrapper">

            <!-- Single Item -->
            <div class="swiper-slide banner-style-two">
                <div class="banner-thumb bg-cover shadow dark" style="background: url(assets_blog/img/Image-1.jpg);"></div>
                <div class="container">
                    <div class="row align-center">
                        <div class="col-xl-7 offset-xl-5 col-lg-10 offset-lg-1">
                            <div class="content">
                                <h2>Your Neighbourhood App</h2>
                                <h4>From news to Neighbours - everything you need, just a tap away</h4>
                                <div class="button">
                                    <a class="btn circle btn-gradient btn-md " href="contact-us.html">Download Your Free Community App</a>
                                </div>
                                <!-- <div class="shape-circle"></div> -->
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Shape -->
                <div class="banner-angle-shape">
                    <div class="shape-item" style="background: url(assets_blog/img/2.png);"></div>
                </div>
                <!-- End Shape -->
            </div>
            <!-- End Single Item -->

            <!-- Single Item -->
            <div class="swiper-slide banner-style-two">
                <div class="banner-thumb bg-cover shadow dark" style="background: url(assets_blog/img/people-happy-support-stacking-community-scaled.jpg);"></div>
                <div class="container">
                    <div class="row align-center">
                        <div class="col-xl-7 offset-xl-5 col-lg-10 offset-lg-1">
                            <div class="content">

                                <h2>Born in India, Built for Every Neighbourhood</h2>
                                <h4>Neighbrsnook started with a mission to bring people closer and build friendly, dependable & safe neighbourhoods – and we’re just getting started!</h4>
                                <div class="button">
                                    <a class="btn circle btn-gradient btn-md animation" href="contact-us.html"> Download The App </a>
                                </div>
                                <!-- <div class="shape-circle"></div> -->
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Shape -->
                <div class="banner-angle-shape">
                    <div class="shape-item" style="background: url(assets_blog/img/2.png);"></div>
                </div>
                <!-- End Shape -->
            </div>
            <!-- End Single Item -->

            <!-- Single Item -->
            <div class="swiper-slide banner-style-two">
                <div class="banner-thumb bg-cover shadow dark" style="background: url(assets_blog/img/they-are-looking-cell-phone-together-couch-1-min-scaled.jpg);"></div>
                <div class="container">
                    <div class="row align-center">
                        <div class="col-xl-7 offset-xl-5 col-lg-10 offset-lg-1">
                            <div class="content">

                                <h2>Events, Updates, Recommendations, and More - Right Where You Are</h2>
                                <h4>Discover local events, join groups, and make your neighbourhood thrive.</h4>
                                <div class="button">
                                    <a class="btn circle btn-gradient btn-md animation" href="contact-us.html"> Download The App </a>
                                </div>
                                <!-- <div class="shape-circle"></div> -->
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Shape -->
                <div class="banner-angle-shape">
                    <div class="shape-item" style="background: url(assets_blog/img/2.png);"></div>
                </div>
                <!-- End Shape -->
            </div>
            <!-- End Single Item -->

        </div>

        <!-- Pagination -->
        <div class="swiper-pagination"></div>

    </div>
</div>
<!-- End Main -->
<!-- End Main -->

<!-- Start About
    ============================================= -->
<div id="about" class="about-style-three-area default-padding">
    <div class="container">
        <div class="row align-center">

            <div class="col-lg-6">
                <div class="about-style-three-info">
                    <h4 class="sub-title">About Neighbrsnook</h4>

                    <p class="split-text">
                        Think of Neighbrsnook as your neighbourhood’s go-to spot, right on your phone! Whether
                        it’s finding out about local events, getting the latest neighbourhood news updates, or just
                        connecting with neighbours nearby, getting local help, Neighbrsnook brings everyone
                        together.
                    </p>
                    <div class="right-info bg-gradient text-light wow fadeInLeft" data-wow-delay="400ms">
                        <ul class="custom-tick">
                            <li>Community Powered - Event Ready - Verified Profiles</li>
                            <li>Latest Updates - Recommendations by Neighbours - Locals Only - Easy to Use</li>
                            <li>Expertise Item</li>

                        </ul>
                    </div>
                    <!-- <div class="info-grid mt-50">
                        <div class="left-info wow fadeInLeft" data-wow-delay="200ms">
                            <div class="fun-fact-card-two">
                                <h4 class="sub-title">Our Expertise</h4>
                                <div class="counter-title">
                                    <div class="counter">
                                        <div class="timer" data-to="26" data-speed="2000">26</div>
                                        <div class="operator">+</div>
                                    </div>
                                </div>
                                <span class="medium">Years of experience</span>
                            </div>
                        </div>
                        <div class="right-info bg-gradient text-light wow fadeInLeft" data-wow-delay="400ms">
                            <ul class="list-style-three">
                                <li>Network security</li>
                                <li>Mobile networking</li>
                                <li>Cloud computing</li>
                                <li>Information technology consulting</li>
                                <li>Backup solutions</li>
                                <li>Hardware support</li>
                            </ul>
                        </div>
                    </div> -->
                </div>
            </div>
            <div class="col-lg-5 offset-lg-1">
                <div class="thumb-style-two wow fadeInUp">
                    <img src="assets_blog/img/Below-image-5-min.jpg" alt="Image Not Found">
                </div>
            </div>

        </div>
    </div>
</div>
<!-- End About -->




<!-- Start Why Choose Us 
============================================= -->
<div id="services" class="choose-us-style-two-area relative bg-dark text-light">
    <div class="container">
        <div class="row align-center m-4">

            <div class="col-xl-6 order-xl-last pl-80 pl-md-15 pl-xs-15 choose-us-style-two-content">
                <div class="info-style-one">

                    <h4 class="sub-title">Why Neighbrsnook?</h4>

                    <h2 class="title split-text">Because with us, you can:</h2>

                    <p class="split-text"></p>

                    <ul class="custom-tick">

                        <li class="wow fadeInUp">

                            <h4>Stay in the Know</h4>
                            <p>Get instant updates on local events, safety alerts, and community news to stay informed about everything happening around you.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Marketplace for Locals</h4>
                            <p>Buy, or sell with people you trust. Feel free to donate!</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Plan Events Together</h4>
                            <p>Host or join neighbourhood events and bring your community closer.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Find a Carpool Buddy Nearby</h4>
                            <p>Save time, money, and the planet by carpooling with neighbours.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Lost &amp; Found Tracker</h4>
                            <p>Lost your keys? Found a wandering pup? List it here and let your community help.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Volunteer Locally</h4>
                            <p>Make a difference by joining hands with your neighbours to support local causes.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Promote Home Businesses</h4>
                            <p>Showcase your home-based business to your local audience and grow within your community.</p>
                        </li>

                        <li class="wow fadeInUp">
                            <h4>Just Ask a Neighbour</h4>
                            <p>Whether you need a recommendation, advice, or local information, simply ask your neighbours and get real-time answers from those nearby.</p>
                        </li>

                    </ul>

                    <a class="btn btn-md circle btn-gradient animation mt-20" href="https://neighbrsnook.com/#download">
                        Download The App
                    </a>

                </div>
            </div>

            <div class="col-xl-6">
                <div class="thumb-style-three">
                    <img src="assets_blog/img/illustration/7.png" alt="Image Not Found">

                </div>
            </div>

        </div>
    </div>
</div>
<!-- End Why Choose Us -->








<!-- Start Testimonials 
============================================= -->
<div class="testimonial-style-two-area bg-dark default-padding text-light bg-cover"
    style="background-image: url('assets_blog/img/5-1.jpg');">

    <div class="container">
        <div class="row">

            <!-- Left Text / Heading -->
            <div class="col-lg-4">
                <div class="testimonial-two-info">
                    <div class="icon">
                        <img src="assets_blog/img/quote.png" alt="Icon">
                    </div>


                    <h2 class="split-text">
                        Stories<br>
                        That<br>
                        Inspire<br>
                        Community<br>
                        Spirit
                    </h2>
                </div>
            </div>

            <!-- Right Testimonials Slider -->
            <div class="col-lg-8 pl-60 pl-md-15 pl-xs-15">
                <div class="testimonial-style-two-carousel swiper">

                    <div class="swiper-wrapper">

                        <!-- Testimonial 1 -->
                        <div class="swiper-slide">
                            <div class="testimonial-style-two">
                                <div class="item">
                                    <div class="text-info">
                                        <p>“Thanks to the app, our RWA meetings now have full attendance!"</p>
                                    </div>
                                    <div class="content">
                                        <div class="thumb">
                                            <img src="assets_blog/img/v1.jpg" alt="Author">
                                        </div>
                                        <div class="info">
                                            <h4>Rohit</h4>
                                            <span>Greater Kailash - II</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Testimonial 2 -->
                        <div class="swiper-slide">
                            <div class="testimonial-style-two">
                                <div class="item">
                                    <div class="text-info">
                                        <p>“I sold my old furniture to a neighbour in just hours!"</p>
                                    </div>
                                    <div class="content">
                                        <div class="thumb">
                                            <img src="assets_blog/img/v1.jpg" alt="Author">
                                        </div>
                                        <div class="info">
                                            <h4>Sameer</h4>
                                            <span>Malviya Nagar</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Testimonial 3 -->
                        <div class="swiper-slide">
                            <div class="testimonial-style-two">
                                <div class="item">
                                    <div class="text-info">
                                        <p>“I found the perfect yoga class just around the corner through Neighbrsnook!"</p>
                                    </div>
                                    <div class="content">
                                        <div class="thumb">
                                            <img src="assets_blog/img/v1.jpg" alt="Author">
                                        </div>
                                        <div class="info">
                                            <h4>Priya</h4>
                                            <span>Hauz Khas</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </div>
    </div>

</div>
<!-- End Testimonials -->

<!-- Start Blog Slider (Case Studies Style) -->
<div class="gallery-style-one-area bg-gray default-padding">
    <div class="container">
        <div class="row">
            <div class="col-xl-6 col-lg-9">
                <div class="site-heading">
                    <h4 class="sub-title">Blog Insight</h4>
                    <h2 class="title split-text">
                        <div class="line">Valuable insights to help your startup</div>
                    </h2>
                </div>
            </div>
            <div class="col-xl-6 col-lg-3">
                <div class="project-navigation-items">
                    <div class="project-swiper-nav">
                        <!-- Pagination -->
                        <div class="project-pagination swiper-pagination-fraction"></div>
                        <div class="project-button-prev">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="19" y1="12" x2="5" y2="12"></line>
                                <polyline points="12 19 5 12 12 5"></polyline>
                            </svg>
                        </div>

                        <div class="project-button-next">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fill">
        <div class="row">
            <div class="gallery-style-one-carousel swiper">
                <div class="swiper-wrapper">
                    @foreach($latestBlogs as $blog)
                    <div class="swiper-slide">
                        <div class="gallery-style-one">
                            <img src="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}"
                                alt="{{ $blog->title }}" class="blog-img">
                            <div class="overlay">
                                <div class="info">
                                    <h4><a href="{{ url('blogs/'.$blog->slug) }}">{{ $blog->title }}</a></h4>
                                    <span>
                                        @if($blog->categories->first())
                                        {{ $blog->categories->first()->name }}
                                        @else
                                        General
                                        @endif
                                    </span>
                                    <p>{{ Str::limit($blog->short_description ?? $blog->title, 100) }}</p>
                                    <li>@isset($blog->created_at)
                                        {{ $blog->created_at->format('d M, Y') }}
                                        @endisset
                                    </li>
                                </div>
                                <a href="{{ url('blogs/'.$blog->slug) }}" class="btn-explore">
                                    Explore
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                        <polyline points="12 5 19 12 12 19"></polyline>
                                    </svg>
                                </a>

                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Blog Slider -->


<!-- Download Section -->
<section id="projects" class="download-section position-relative text-white" style="background: var(--color-primary);">


    <!-- Background Slider -->


    <!-- Content -->
    <div class="container py-5">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">

                <h4 class="fw-bold mb-3">Don’t Miss Out – Join Your Neighbourhood Today</h4>
                <p class="mb-4" style="color:#ffffff !important;">
                    Download Neighbrsnook to connect with neighbours, explore events,
                    and unlock your community’s full potential.
                </p>


                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <!-- Play Store -->
                    <a href="https://play.google.com/store/apps/details?id=com.app_neighbrsnook">
                        <img src="/assets_blog/img/Icon-1.png"
                            alt="Android" class="store-btn">
                    </a>

                    <!-- App Store -->
                    <a href="https://apps.apple.com/in/app/neighbrsnook/id6746369263">
                        <img src="/assets_blog/img/Icon-2.png"
                            alt="iOS" class="store-btn">
                    </a>
                </div>

            </div>
        </div>
    </div>

</section>
<style>
    .team-style-two-item .info {
        text-align: center !important;
    }
</style>
<div id="team" class="team-style-two-area default-padding">
    <div class="container">
        <div class="row">
            <div class="col-xl-6 offset-xl-3 col-lg-8 offset-lg-2">
                <div class="site-heading text-center">
                    <h4 class="sub-title">Team Members</h4>
                    <h2 class="title split-text">
                        <div class="line" style="display: block; text-align: center; position: relative;">
                            <div style="display: inline-block;">Meet</div>
                            <div style="display: inline-block;">the</div>
                            <div style="display: inline-block;">Faces</div>
                            <div style="display: inline-block;">Behind</div>
                            <div style="display: inline-block;">Neighbrsnook</div>
                        </div>
                    </h2>
                </div>
            </div>
        </div>
    </div>


    <div class="container">
        <div class="row justify-content-center text-center">

            <!-- Pallavi -->
            <div class="col-lg-4 col-md-6 team-style-two wow fadeInUp">
                <div class="team-style-two-item" style="background-image: url(assets/img/shape/15.webp);">
                    <div class="thumb">
                        <img src="{{ asset('assets_blog/img/pallavi.jpg') }}" alt="Pallavi Kanungo">

                    </div>

                    <div class="info">
                        <h4><a href="#">Pallavi Kanungo</a></h4>
                        <span>Co-founder & CEO</span>
                    </div>
                </div>
            </div>

            <!-- Upali -->
            <div class="col-lg-4 col-md-6 team-style-two wow fadeInUp" data-wow-delay="200ms">
                <div class="team-style-two-item" style="background-image: url(assets/img/shape/15.webp);">
                    <div class="thumb">
                        <img src="{{ asset('assets_blog/img/upali.jpg') }}" alt="Upali Patnaik">
                    </div>
                    <div class="info">
                        <h4><a href="#">Upali Patnaik</a></h4>
                        <span>Co-founder & CTO</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

@endsection