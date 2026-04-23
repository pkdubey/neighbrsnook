<!DOCTYPE html>
<html lang="en">


<head>
    <!-- BASIC SEO -->
    <title>Neighbrsnook – Your Neighbourhood App</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Neighbrsnook is your neighbourhood app for community updates, events, recommendations, hyperlocal marketplace, and connecting with neighbours. Download the free app today!">
    <meta name="robots" content="index, follow">

    <!-- Canonical -->
<link rel="canonical" href="{{ url()->current() }}">


    <!-- Open Graph (Facebook / LinkedIn) -->
    <meta property="og:title" content="Neighbrsnook – Your Neighbourhood App">
    <meta property="og:description" content="Stay connected with your neighbourhood. Get updates, events, recommendations and more on Neighbrsnook.">
    <meta property="og:url" content="https://neighbrsnook.com/">
    <meta property="og:site_name" content="Neighbrsnook">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://neighbrsnook.com/assets_blog/img/logo-dark.png') }}">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Neighbrsnook – Your Neighbourhood App">
    <meta name="twitter:description" content="Your neighbourhood app for updates, events, groups and hyperlocal marketplace.">
    <meta name="twitter:image" content="https://neighbrsnook.com/assets_blog/img/logo-dark.png') }}">

    <!-- JSON-LD SCHEMA: Website -->
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "WebSite",
            "name": "Neighbrsnook",
            "url": "https://neighbrsnook.com/"
        }
    </script>

    <!-- JSON-LD SCHEMA: Organization -->
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "Organization",
            "name": "Neighbrsnook",
            "url": "https://neighbrsnook.com/",
            "logo": "https://neighbrsnook.com/assets_blog/img/logo-dark.png') }}",
            "sameAs": [
                "https://www.facebook.com/profile.php?id=61572297501905",
                "https://instagram.com",
                "https://twitter.com"
            ]
        }
    </script>

    <!-- Facebook Pixel -->
    <script>
        ! function(f, b, e, v, n, t, s) {
            if (f.fbq) return;
            n = f.fbq = function() {
                n.callMethod ?
                    n.callMethod.apply(n, arguments) : n.queue.push(arguments)
            };
            if (!f._fbq) f._fbq = n;
            n.push = n);
        n.loaded = !0;
        n.version = '2.0';
        n.queue = [];
        t = b.createElement(e);
        t.async = !0;
        t.src = 'https://connect.facebook.net/en_US/fbevents.js';
        s = b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t, s)
        }(window, document, 'script');
        fbq('init', '616808327740986');
        fbq('track', 'PageView');
    </script>

    <noscript>
        <img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=616808327740986&ev=PageView&noscript=1" />
    </noscript>

    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-Y0RKNNTGPJ"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', 'G-Y0RKNNTGPJ');
    </script>



    <!-- ========== Favicon Icon ========== -->
    <link rel="shortcut icon" href="assets_blog/img/favicon.png') }}" type="image/x-icon">

    <link rel="icon" href="https://neighbrsnook.com/wp-content/uploads/2024/11/favicon-150x150.png') }}" sizes="32x32" />
    <link rel="icon" href="https://neighbrsnook.com/wp-content/uploads/2024/11/favicon.png') }}" sizes="192x192" />
    <link rel="apple-touch-icon" href="https://neighbrsnook.com/wp-content/uploads/2024/11/favicon.png') }}" />

    <!-- ========== Start Stylesheet ========== -->
    <!-- ========== Start Stylesheet ========== -->
    <link href="{{ asset('assets_blog/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/font-awesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/magnific-popup.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/swiper-bundle.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/animate.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/validnavs.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/helper.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/unit-test.css') }}" rel="stylesheet">
    <link href="{{ asset('assets_blog/css/style.css') }}" rel="stylesheet">




</head>

<body>

    <!-- Start Preloader 
    ============================================= -->
    <div id="preloader">
        <div id="gixus-preloader" class="gixus-preloader">
            <div class="animation-preloader">
                <div class="spinner"></div>
                <div class="txt-loading">

                    <span data-text-preloader="N" class="letters-loading">N</span>
                    <span data-text-preloader="E" class="letters-loading">E</span>
                    <span data-text-preloader="I" class="letters-loading">I</span>
                    <span data-text-preloader="G" class="letters-loading">G</span>
                    <span data-text-preloader="H" class="letters-loading">H</span>
                    <span data-text-preloader="B" class="letters-loading">B</span>
                    <span data-text-preloader="R" class="letters-loading">R</span>
                    <span data-text-preloader="S" class="letters-loading">S</span>
                    <span data-text-preloader="N" class="letters-loading">N</span>
                    <span data-text-preloader="0" class="letters-loading">0</span>
                    <span data-text-preloader="0" class="letters-loading">0</span>
                    <span data-text-preloader="K" class="letters-loading">K</span>

                </div>
            </div>

            <div class="loader">
                <div class="row">
                    <div class="col-3 loader-section section-left">
                        <div class="bg"></div>
                    </div>
                    <div class="col-3 loader-section section-left">
                        <div class="bg"></div>
                    </div>
                    <div class="col-3 loader-section section-right">
                        <div class="bg"></div>
                    </div>
                    <div class="col-3 loader-section section-right">
                        <div class="bg"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- End Preloader -->


    <!-- Header 
    ============================================= -->
    <header>
        <!-- Start Navigation -->
        <nav class="navbar mobile-sidenav navbar-sticky navbar-default validnavs navbar-fixed white no-background">

            <div class="container d-flex justify-content-between align-items-center">


                <!-- Start Header Navigation -->
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                        <!-- Hamburger SVG -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="#000">
                            <path d="M3 6h18M3 12h18M3 18h18" stroke="#000" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>
                    <a class="navbar-brand" href="/">
                        <img src="{{ asset('assets_blog/img/logo-light.png') }}" class="logo logo-display" alt="Logo">
                        <img src="{{ asset('assets_blog/img/logo-dark.png') }}" class="logo logo-scrolled" alt="Logo">
                    </a>
                </div>
                <!-- End Header Navigation -->

                <!-- Collect the nav links, forms, and other content for toggling -->
                <div class="collapse navbar-collapse" id="navbar-menu">

                    <div class="collapse-header">
                        <img src="{{ asset('assets_blog/img/logo-dark.png') }}" alt="Logo">
                        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu">
                            <!-- Close X SVG -->
                            <svg width="20" height="20" viewBox="0 0 24 24">
                                <path d="M18 6L6 18M6 6l12 12" stroke="#000" stroke-width="2" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>

                    <ul class="nav navbar-nav navbar-center" data-in="fadeInDown" data-out="fadeOutUp">
                        <li class="dropdown megamenu-fw">
                            <a href="/" class="smooth-menu" data-toggle="dropdown">Home</a>

                        </li>
                        <li>
                            <a class="smooth-menu" href="#about">About</a>
                        </li>
                        <li>
                            <a class="smooth-menu" href="#services">Why Neighbrsnook</a>
                        </li>
                        <li>
                            <a class="smooth-menu" href="#projects">Download</a>
                        </li>

                        <li>
                            <a class="smooth-menu" href="/blogs">Blog</a>
                        </li>
                    </ul>
                </div><!-- /.navbar-collapse -->

                <div class="attr-right">

                </div>

            </div>
            <!-- Overlay screen for menu -->
            <div class="overlay-screen"></div>
            <!-- End Overlay screen for menu -->
        </nav>
        <!-- End Navigation -->
    </header>
    <!-- End Header -->

    @yield('content')

    <!-- Start Footer 
    ============================================= -->
    <footer class="bg-gray overflow-hidden">

        <div class="container">
            <div class="f-items default-padding">
                <div class="row">

                    <!-- Logo + About + Social + Address -->
                    <div class="col-lg-4 col-md-6 footer-item pr-30 pr-md-15 pr-xs-15">
                        <div class="f-item address">
                            <img src="/assets_blog/img/footer-logo.png') }}" alt="Neighbrsnook Footer Logo">

                            <p>Your bridge to a connected, engaged, and thriving neighbourhood.</p>

                          
                            <ul class="footer-social">
    <li>
        <a href="https://www.facebook.com/profile.php?id=61566902651108"
           style="display:inline-block;height:45px;width:45px;line-height:45px;text-align:center;
           border-radius:50%;background:#1877F2;color:#fff;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                <path d="M22 12C22 6.48 17.52 2 12 2C6.48 2 2 6.48 2 12C2 17 5.66 21.13 10.44 21.88V14.89H7.9V12H10.44V9.8C10.44 7.29 11.93 5.91 14.22 5.91C15.31 5.91 16.45 6.1 16.45 6.1V8.57H15.18C13.93 8.57 13.56 9.34 13.56 10.14V12H16.33L15.89 14.89H13.56V21.88C18.34 21.13 22 17 22 12Z"/>
            </svg>
        </a>
    </li>

    <li>
        <a href="https://www.instagram.com/neighbrsnook/"
           style="display:inline-block;height:45px;width:45px;line-height:45px;text-align:center;
           border-radius:50%;
           background:linear-gradient(45deg,#f58529,#dd2a7b,#8134af,#515bd4);
           color:#fff;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                <path d="M7 2C4.24 2 2 4.24 2 7V17C2 19.76 4.24 22 7 22H17C19.76 22 22 19.76 22 17V7C22 4.24 19.76 2 17 2H7ZM12 8C14.21 8 16 9.79 16 12C16 14.21 14.21 16 12 16C9.79 16 8 14.21 8 12C8 9.79 9.79 8 12 8ZM17.5 6.5C18.05 6.5 18.5 6.95 18.5 7.5C18.5 8.05 18.05 8.5 17.5 8.5C16.95 8.5 16.5 8.05 16.5 7.5C16.5 6.95 16.95 6.5 17.5 6.5Z" />
            </svg>
        </a>
    </li>
</ul>


                            <!-- <ul class="contact-address mt-25">
                            <li>
                                <p>Our Location</p>
                                <h4>
                                    <a href="https://maps.app.goo.gl/vX8ongsWg2ndUnAD6">
                                        BGR Tower, 3rd Floor, Plot 1, Maharaja Agrasen Marg, Film City, Sector 16A, Noida, Uttar Pradesh 201301
                                    </a>
                                </h4>
                            </li>
                        </ul> -->
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="col-lg-2 col-md-6 footer-item">
                        <div class="f-item link">
                            <h4 class="widget-title">Quick Links</h4>
                            <ul>
                                <li><a href="/privacy-policy/">Privacy Policy</a></li>
                                <li><a href="/terms-conditions/">Terms &amp; Conditions</a></li>
                                <li><a href="/delete-account/">Delete Account</a></li>
                                <li><a href="/contact/">Contact Us</a></li>
                                <li><a href="/blogs/">Blogs</a></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Empty Column (Removed Title) -->
                    <div class="col-lg-2 col-md-6 footer-item">
                        <div class="f-item link">
                            <h4 class="widget-title"></h4>
                            <ul>
                                <li><a href="#"></a></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Newsletter -->
                    <!-- <div class="col-lg-4 col-md-6 footer-item">
                        <div class="f-item newsletter">
                            <h4 class="widget-title">Newsletter</h4>

                            <p>Join our subscribers list to get the latest news.</p>

                            <form action="#" method="post" class="newsletter-form">
                                <input type="email" name="email" placeholder="Your Email" class="form-control">
                                <button type="submit"><svg width="14" height="14" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M2.01 21L23 12L2.01 3L2 10L17 12L2 14L2.01 21Z" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div> -->

                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom bg-dark text-light">
            <div class="container">
                <div class="row">

                    <div class="col-lg-6">
                        © Copyright 2025.
                        All Rights Reserved by
                        <a href="https://neighbrsnook.com/">Neighbrsnook Pvt. Ltd.</a>
                    </div>

                    <div class="col-lg-6 text-end">
                        <ul class="link-list">
                            <li><a href="#"></a></li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>

    </footer>

    <!-- End Footer -->

    <!-- jQuery Frameworks
    ============================================= -->
    <script src="{{ asset('assets_blog/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/jquery.appear.js') }}"></script>
    <script src="{{ asset('assets_blog/js/jquery.easing.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/progress-bar.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/isotope.pkgd.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/imagesloaded.pkgd.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/magnific-popup.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/count-to.js') }}"></script>
    <script src="{{ asset('assets_blog/js/jquery.nice-select.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/circle-progress.js') }}"></script>
    <script src="{{ asset('assets_blog/js/wow.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/YTPlayer.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/validnavs.js') }}"></script>
    <script src="{{ asset('assets_blog/js/jquery.lettering.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/jquery.circleType.js') }}"></script>
    <script src="{{ asset('assets_blog/js/gsap.js') }}"></script>
    <script src="{{ asset('assets_blog/js/ScrollTrigger.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/SplitText.min.js') }}"></script>
    <script src="{{ asset('assets_blog/js/main.js') }}"></script>

</body>

</html>
