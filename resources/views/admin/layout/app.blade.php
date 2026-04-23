<!DOCTYPE html>

<html lang="en" class="light">
<!-- BEGIN: Head -->

<head>
    <meta charset="utf-8">
    <link href="{{ asset('dist/images/nbh_logo_green.png') }}" rel="shortcut icon">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content=" admin">
    <meta name="keywords" content="admin">

    <title>Dashboard - Neighbrsnook</title>

    <!-- BEGIN: CSS Assets-->
    <link rel="stylesheet" href="{{ asset('dist/css/app.css') }}" />
    <!-- END: CSS Assets-->
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    @stack('manualcss')

    @if (session()->has('success') || session()->has('error') || session()->has('message'))
        <div class="fixed inset-0 flex items-center justify-center z-50 bg-black bg-opacity-80">
            <div id="flash-message"
                class="px-6 py-4 rounded-lg text-white text-center shadow-lg transition-opacity duration-500 opacity-100"
                style="display: none; min-width: 300px; background-color: #1a1a1a;">

                @if (session('success'))
                    <div class="bg-green-600 px-6 py-4 rounded-lg shadow-md text-white">
                        ✅ {{ session('success') }}
                    </div>
                @elseif(session('error'))
                    <div class="bg-red-600 px-6 py-4 rounded-lg shadow-md text-white">
                        ❌ {{ session('error') }}
                    </div>
                @elseif(session('message'))
                    <div class="bg-blue-600 px-6 py-4 rounded-lg shadow-md text-white">
                        ℹ️ {{ session('message') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

            </div>
        </div>


        <script>
            document.addEventListener("DOMContentLoaded", function() {
                let flashMessage = document.getElementById('flash-message');
                if (flashMessage) {
                    flashMessage.style.display = "block"; // Show the message
                    setTimeout(() => {
                        flashMessage.style.opacity = "0"; // Fade out effect
                        setTimeout(() => flashMessage.remove(), 500); // Remove after fade-out
                    }, 10000); // Hide after 10 seconds
                }
            });
        </script>
    @endif

</head>
<!-- END: Head -->

<body class="main">
    <!-- BEGIN: Mobile Menu -->
    <div class="mobile-menu md:hidden">
        <div class="mobile-menu-bar">
            <a href="" class="flex mr-auto">
                <img alt="Admin" class="w-6" src="{{ asset('dist/images/nbh_logo_white.png') }}">
            </a>
            <a href="javascript:;" id="mobile-menu-toggler"> <i data-feather="bar-chart-2"
                    class="w-8 h-8 text-white transform -rotate-90"></i> </a>
        </div>
        <ul class="border-t border-theme-29 py-5 hidden">
            <li>
                <a href="{{ route('admin.dashboard') }}" class="menu menu--active">
                    <div class="menu__icon"> <i data-feather="home"></i> </div>
                    <div class="menu__title"> Dashboard <i data-feather="chevron-down"
                            class="menu__sub-icon transform rotate-180"></i> </div>
                </a>

            </li>
            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Members <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <li>
                        <a href="{{ route('admin.members_request') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Member Request </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.members') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Member List </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('members.info.index') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Members Info </div>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('admin.members_reachout') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Reachout NH </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.user_deletions') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Delete User Account </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.referrals.referred-list') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Referred List </div>
                        </a>
                    </li>

                </ul>
            </li>
            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Neighbourhood <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <li>
                        <a href="{{ route('neighborhood.create') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title">Create Neighbourhood</div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('neighborhood.index') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Neighbourhood List </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('neighborhood.search') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Search Neighbourhood </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('auto.form') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> Upload Neighbourhood </div>
                        </a>
                    </li>

                </ul>
            </li>
            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Business <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <li>
                        <a href="{{ route('approved.business') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Business List </div>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('approved.business') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> Business Approved</div>
                        </a>
                    </li>

                </ul>
            </li>
            <li>
                <a href="{{ route('posts.index') }}" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Admin Posts </div>
                </a>
            </li>

            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Admin User <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <li>
                        <a href="{{ route('admin.list') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Admin List </div>
                        </a>
                    </li>

                    <li>
                        <a href="{{ route('admin.create.form') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> Admin Creation</div>
                        </a>
                    </li>



                </ul>
            </li>

            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Groups <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <li>
                        <a href="{{ route('Index.groups') }}" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> Groups List </div>
                        </a>
                    </li>

                </ul>
            </li>

            <li>
                <a href="javascript:;" class="menu">
                    <div class="menu__icon"> <i data-feather="users"></i> </div>
                    <div class="menu__title"> Whats App <i data-feather="chevron-down" class="menu__sub-icon "></i>
                    </div>
                </a>
                <ul class="">
                    <!-- <li>
                        <a href="/admin/message" class="menu menu--active">
                            <div class="menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="menu__title"> WhatsApp 2nd Step Rem </div>
                        </a>
                    </li> -->

                    <li>
                        <a href="{{ route('market.form') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> WhatsApp Marketing</div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('message.status.2nd') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> WhatsApp Status 2nd Step</div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('message.status.mark') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> WhatsApp Status Marketing</div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('message.status.pro') }}" class="menu menu--active">
                            <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                            <div class="side-menu__title"> WhatsApp Status production</div>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:;" class="menu">
                            <div class="menu__icon"> <i data-feather="volume-2"></i> </div>
                            <div class="menu__title"> Announcements <i data-feather="chevron-down"
                                    class="menu__sub-icon "></i>
                            </div>
                        </a>
                        <ul class="">
                            <li>
                                <a href="{{ route('admin.announcements.create') }}" class="menu menu--active">
                                    <div class="menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="menu__title"> Create Announcement</div>
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.announcements.index') }}" class="menu menu--active">
                                    <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="side-menu__title"> Announcement List</div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="javascript:;" class="menu">
                            <div class="menu__icon"> <i data-feather="star"></i> </div>
                            <div class="menu__title"> App Settings <i data-feather="chevron-down"
                                    class="menu__sub-icon "></i>
                            </div>
                        </a>
                        <ul class="">
                            <li>
                                <a href="{{ route('App.Settings') }}" class="menu menu--active">
                                    <div class="menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="menu__title"> Update App Settings</div>
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('App.Limit') }}" class="menu menu--active">
                                    <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="side-menu__title"> Update App Limits</div>
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.faq.index') }}" class="menu menu--active">
                                    <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="side-menu__title"> Faq </div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="javascript:;" class="menu">
                            <div class="menu__icon"> <i data-feather="star"></i> </div>
                            <div class="menu__title"> Sponsor Posts <i data-feather="chevron-down"
                                    class="menu__sub-icon "></i>
                            </div>
                        </a>
                        <ul class="">
                            <li>
                                <a href="{{ route('admin.sponsor-posts.create') }}" class="menu menu--active">
                                    <div class="menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="menu__title"> Create Sponsor Post</div>
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.sponsor-posts.index') }}" class="menu menu--active">
                                    <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                    <div class="side-menu__title"> Sponsor Post List</div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="{{ route('admin.poll.list') }}" class="menu">
                            <div class="side-menu__icon"><i data-feather="inbox"></i></div>
                            <div class="side-menu__title"> Polls </div>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
    <!-- END: Mobile Menu -->


    <div class="flex">
        <!-- BEGIN: Side Menu -->
        <nav class="side-nav">
            <a href="{{ route('admin.dashboard') }}" class="intro-x flex items-center pl-5 pt-4">
                <img alt="Admin" class="w-6" src="{{ asset('dist/images/nbh_logo_white.png') }}">
                <span class="hidden xl:block text-white text-lg ml-3"> Ne<span class="font-medium">ighbrsnook</span>
                </span>
            </a>
            <div class="side-nav__devider my-6"></div>
            <ul>
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="side-menu side-menu--active">
                        <div class="side-menu__icon"> <i data-feather="home"></i> </div>
                        <div class="side-menu__title">Dashboard</div>
                    </a>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="users"></i> </div>
                        <div class="side-menu__title">
                            Members
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('admin.members_request') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Member Request </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.members') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Members List </div>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('members.info.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Members Info </div>
                            </a>
                        </li>



                        <li>
                            <a href="{{ route('admin.members_reachout') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Reachout NH </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.user_deletions') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Delete User Account </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.referrals.referred-list') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Referred List </div>
                            </a>
                        </li>

                    </ul>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="map-pin"></i> </div>
                        <div class="side-menu__title">
                            Neighbourhood
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('neighborhood.create') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Create Neighbourhood </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('neighborhood.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Neighbourhood List</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('neighborhood.search') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Search Neighbourhood</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('auto.form') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Upload Neighbourhood</div>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="briefcase"></i> </div>
                        <div class="side-menu__title">
                            Business
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('approved.business') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Business List</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('request.business') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Business Request</div>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Near By Module -->
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="map"></i></div>
                        <div class="side-menu__title">
                            Nearby
                            <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                        </div>
                    </a>
                    <ul class="">
                        <!-- Categories -->
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="layers"></i></div>
                                <div class="side-menu__title">
                                    Categories
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('nearby.categories.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus-circle"></i></div>
                                        <div class="side-menu__title">Add Category</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('nearby.categories.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="list"></i></div>
                                        <div class="side-menu__title">Category List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <!-- Subcategories -->
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="grid"></i></div>
                                <div class="side-menu__title">
                                    Subcategories
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('nearby.subcategories.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus-circle"></i></div>
                                        <div class="side-menu__title">Add Subcategory</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('nearby.subcategories.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="list"></i></div>
                                        <div class="side-menu__title">Subcategory List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <!-- Business Approvals -->
                        <li>
                            <a href="{{ route('nearby.approvals.index') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="check-circle"></i></div>
                                <div class="side-menu__title">Business Approvals</div>
                            </a>
                        </li>

                        <!-- Businesses Management -->
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="briefcase"></i></div>
                                <div class="side-menu__title">
                                    Businesses
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('nearby.businesses.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus-circle"></i></div>
                                        <div class="side-menu__title">Add Business</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('nearby.businesses.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="list"></i></div>
                                        <div class="side-menu__title">Business List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <!-- Sponsor Banners -->
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="image"></i></div>
                                <div class="side-menu__title">
                                    Sponsor Banners
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('nearby.sponsor-banners.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus-circle"></i></div>
                                        <div class="side-menu__title">Add Banner</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('nearby.sponsor-banners.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="list"></i></div>
                                        <div class="side-menu__title">Banner List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="{{ route('posts.index') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="file-text"></i> </div>
                        <div class="side-menu__title"> Posts </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.poll.list') }}" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="bar-chart-2"></i></div>
                        <div class="side-menu__title"> Polls </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.events.index') }}" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="calendar"></i></div>
                        <div class="side-menu__title"> Events </div>
                    </a>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="users"></i> </div>
                        <div class="side-menu__title">
                            Groups
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('Index.groups') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Groups List</div>
                            </a>
                        </li>

                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="shopping-cart"></i> </div>
                        <div class="side-menu__title">
                            Market Place
                            <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>

                    <ul class="">
                        <li>
                            <a href="{{ route('admin.marketplace.products.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="plus-circle"></i> </div>
                                <div class="side-menu__title"> Products List </div>
                            </a>
                        </li>
                        {{-- Directory --}}
                        <li>
                            <a href="{{ route('admin.marketplace.category.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="plus-circle"></i> </div>
                                <div class="side-menu__title"> Categories </div>
                            </a>
                        </li>

                    </ul>

                </li>
                <li>
                    <a href="{{ route('mail') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-feather="file-text"></i> </div>
                        <div class="side-menu__title"> Mail Validation </div>
                    </a>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="database"></i> </div>
                        <div class="side-menu__title">
                            Production User Data
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('User.Data') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Delhi User Data</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('User.Data.all') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> All User Data</div>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="user-check"></i> </div>
                        <div class="side-menu__title">
                            Admin User
                            <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('admin.list') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Admin List</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.create.form') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Admin Creation</div>
                            </a>
                        </li>

                        {{-- Roles dropdown --}}
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="shield"></i> </div>
                                <div class="side-menu__title">
                                    Role
                                    <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('roles.index') }}" class="side-menu">
                                        <div class="side-menu__icon"> <i data-feather="list"></i> </div>
                                        <div class="side-menu__title"> Role List</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('roles.create') }}" class="side-menu">
                                        <div class="side-menu__icon"> <i data-feather="plus-square"></i> </div>
                                        <div class="side-menu__title"> Create Role</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        {{-- Permissions dropdown --}}
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="lock"></i> </div>
                                <div class="side-menu__title">
                                    Permission
                                    <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('permissions.index') }}" class="side-menu">
                                        <div class="side-menu__icon"> <i data-feather="list"></i> </div>
                                        <div class="side-menu__title"> Permission List</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('permissions.create') }}" class="side-menu">
                                        <div class="side-menu__icon"> <i data-feather="plus-square"></i> </div>
                                        <div class="side-menu__title"> Create Permission</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="book-open"></i> </div>
                        <div class="side-menu__title">
                            Blogs
                            <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('blog.panel.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="list"></i> </div>
                                <div class="side-menu__title"> Blog Index</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('blog.panel.create') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="plus-circle"></i> </div>
                                <div class="side-menu__title"> Create Blog</div>
                            </a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="message-square"></i> </div>
                        <div class="side-menu__title">
                            WhatsApp
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('message.form') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp 2nd Step Rem</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('market.form') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Marketing</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('message.status.2nd') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Status 2nd Step</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('message.status.mark') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Status Marketing</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('message.status.pro') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Status production</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('whatsappStatus.data') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Status production New</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('festive.form') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp festive</div>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('admin.whatsapp.non_registereds') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> WhatsApp Non-Register Status</div>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="volume-2"></i> </div>
                        <div class="side-menu__title">
                            Announcements
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('admin.announcements.create') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Create Announcement</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.announcements.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Announcement List</div>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="settings"></i> </div>
                        <div class="side-menu__title">
                            App Settings
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('App.Settings') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> App Setting Update</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('App.Limit') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> App Limit Update</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.faq.index') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Faq</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.post_reports.index') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Reported Transactions</div>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="dollar-sign"></i> </div>
                        <div class="side-menu__title">
                            Sponsor Posts
                            <div class="side-menu__sub-icon "> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('admin.sponsor-posts.create') }}" class="side-menu side-menu--active">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Create Sponsor Post</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.sponsor-posts.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="activity"></i> </div>
                                <div class="side-menu__title"> Sponsor Post List</div>
                            </a>
                        </li>
                    </ul>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"> <i data-feather="book"></i> </div>
                        <div class="side-menu__title">
                            Directory
                            <div class="side-menu__sub-icon"> <i data-feather="chevron-down"></i> </div>
                        </div>
                    </a>
                    <ul class="">
                        {{-- Directory --}}
                        <li>
                            <a href="{{ route('admin.directory.create') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="plus-circle"></i> </div>
                                <div class="side-menu__title"> Create Directory </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.directory.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="list"></i> </div>
                                <div class="side-menu__title"> Directory List </div>
                            </a>
                        </li>

                        {{-- Divider --}}
                        <li class="mt-2 border-t border-gray-200"></li>

                        {{-- Directory Categories --}}
                        <li>
                            <a href="{{ route('admin.directory.categories.form') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="plus"></i> </div>
                                <div class="side-menu__title"> Add Category </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.directory.categories.index') }}" class="side-menu">
                                <div class="side-menu__icon"> <i data-feather="layers"></i> </div>
                                <div class="side-menu__title"> Category List </div>
                            </a>
                        </li>
                    </ul>
                </li>



                <li>
                    <a href="{{ route('admin.index') }}" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="mail"></i></div>
                        <div class="side-menu__title"> Contact Us </div>
                    </a>
                </li>
                {{-- 📁 CATEGORIES (MAIN DROPDOWN) --}}
                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="layers"></i></div>
                        <div class="side-menu__title">
                            Categories
                            <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                        </div>
                    </a>
                    <ul class="">
                        {{-- Post Categories (Nested Dropdown) --}}
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="edit-3"></i></div>
                                <div class="side-menu__title">
                                    Post Categories
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('categories.post.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus-circle"></i></div>
                                        <div class="side-menu__title">Add Post Category</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('categories.post.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="list"></i></div>
                                        <div class="side-menu__title">Post Category List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        {{-- Business Categories (Nested Dropdown) --}}
                        <li>
                            <a href="javascript:;" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="briefcase"></i></div>
                                <div class="side-menu__title">
                                    Business Categories
                                    <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                                </div>
                            </a>
                            <ul class="">
                                <li>
                                    <a href="{{ route('categories.business.create') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="plus"></i></div>
                                        <div class="side-menu__title"> Add Business Category</div>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('categories.business.index') }}" class="side-menu">
                                        <div class="side-menu__icon"><i data-feather="layers"></i></div>
                                        <div class="side-menu__title"> Business Category List</div>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon"><i data-feather="layers"></i></div>
                        <div class="side-menu__title">
                            Notifications
                            <div class="side-menu__sub-icon"><i data-feather="chevron-down"></i></div>
                        </div>
                    </a>
                    <ul class="">
                        <li>
                            <a href="{{ route('templatesView') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="list"></i></div>
                                <div class="side-menu__title"> App Notifications Template</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('email.templates.view') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="list"></i></div>
                                <div class="side-menu__title"> Email Notifications Template</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.notifications.index') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="list"></i></div>
                                <div class="side-menu__title"> InApp Notifications History</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.notifications.create') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="list"></i></div>
                                <div class="side-menu__title"> Create InApp Notifications</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('FirebaseNotiData.index') }}" class="side-menu">
                                <div class="side-menu__icon"><i data-feather="list"></i></div>
                                <div class="side-menu__title"> Trasnaction Notifications Status</div>
                            </a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu">
                        <div class="side-menu__icon">
                            <i data-feather="tag"></i>
                        </div>
                        <div class="side-menu__title">
                            Master Data
                            <div class="side-menu__sub-icon">
                                <i data-feather="chevron-down"></i>
                            </div>
                        </div>
                    </a>

                    <ul class="">
                        <li>
                            <a href="{{ route('admin.interests.index') }}" class="side-menu">
                                <div class="menu__icon">
                                    <i data-feather="list"></i>
                                </div>
                                <div class="menu__title"> Interests</div>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('profession.index') }}" class="side-menu">
                                <div class="menu__icon">
                                    <i data-feather="activity"></i>
                                </div>
                                <div class="menu__title"> Profession</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('reason.index') }}" class="side-menu">
                                <div class="menu__icon">
                                    <i data-feather="activity"></i>
                                </div>
                                <div class="menu__title"> Reason</div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.registration-messages.index') }}" class="side-menu">
                                <div class="menu__icon">
                                    <i data-feather="activity"></i>
                                </div>
                                <div class="menu__title"> Registration Message</div>
                            </a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:;" class="side-menu" onclick="toggleMenu(this)">
                        <div class="side-menu__icon">
                            <i data-feather="message-circle"></i>
                        </div>
                        <div class="side-menu__title">
                            Chat Bot
                            <div class="side-menu__sub-icon">
                                <i data-feather="chevron-down"></i>
                            </div>
                        </div>
                    </a>

                    <!-- Sub Menu -->
                    <ul class="sub-menu" style="display: none;">
                        <li>
                            <a href="{{ route('admin.question.index') }}" class="side-menu">
                                <div class="side-menu__icon">
                                    <i data-feather="list"></i>
                                </div>
                                <div class="side-menu__title">Question</div>
                            </a>
                        </li>

                        {{-- <li>
                    <a href="" class="side-menu">
                        <div class="side-menu__icon">
                            <i data-feather="list"></i>
                        </div>
                        <div class="side-menu__title">Answer</div>
                    </a>
                </li> --}}
                    </ul>
                </li>


        </nav>
        <!-- END: Side Menu -->
        <!-- BEGIN: Content -->
        <div class="content">
            <!-- BEGIN: Top Bar -->
            <div class="top-bar">
                <!-- BEGIN: Breadcrumb -->
                <!--<div class="-intro-x breadcrumb mr-auto hidden sm:flex"> <a href="">Application</a> <i
                        data-feather="chevron-right" class="breadcrumb__icon"></i> <a href=""
                        class="breadcrumb--active">Dashboard</a> </div>-->
                <!-- END: Breadcrumb -->
                <!-- BEGIN: Breadcrumb -->
                <div class="-intro-x breadcrumb mr-auto hidden sm:flex">
                    <a href="{{ route('admin.dashboard') }}">Dashboard</a>

                </div>
                <!-- END: Breadcrumb -->

                <!-- BEGIN: Search -->
                <div class="intro-x relative mr-3 sm:mr-6">
                    <div class="search hidden sm:block">
                        <input type="text"
                            class="search__input form-control border-transparent placeholder-theme-13"
                            placeholder="Search...">
                        <i data-feather="search" class="search__icon dark:text-gray-300"></i>
                    </div>
                    <a class="notification sm:hidden" href=""> <i data-feather="search"
                            class="notification__icon dark:text-gray-300"></i> </a>
                    <div class="search-result">
                        <div class="search-result__content">
                            <div class="search-result__content__title">Pages</div>
                            <div class="mb-5">
                                <a href="" class="flex items-center">
                                    <div
                                        class="w-8 h-8 bg-theme-18 text-theme-9 flex items-center justify-center rounded-full">
                                        <i class="w-4 h-4" data-feather="inbox"></i>
                                    </div>
                                    <div class="ml-3">Mail Settings</div>
                                </a>
                                <a href="" class="flex items-center mt-2">
                                    <div
                                        class="w-8 h-8 bg-theme-17 text-theme-11 flex items-center justify-center rounded-full">
                                        <i class="w-4 h-4" data-feather="users"></i>
                                    </div>
                                    <div class="ml-3">Users & Permissions</div>
                                </a>
                                <a href="" class="flex items-center mt-2">
                                    <div
                                        class="w-8 h-8 bg-theme-14 text-theme-10 flex items-center justify-center rounded-full">
                                        <i class="w-4 h-4" data-feather="credit-card"></i>
                                    </div>
                                    <div class="ml-3">Transactions Report</div>
                                </a>
                            </div>
                            <div class="search-result__content__title">Users</div>
                            <div class="mb-5">
                                <a href="" class="flex items-center mt-2">
                                    <div class="w-8 h-8 image-fit">
                                        <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                            src="{{ asset('dist/images/profile-3.jpg') }}">
                                    </div>
                                    <div class="ml-3">Denzel Washington</div>
                                    <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">
                                        denzelwashington@left4code.com</div>
                                </a>
                                <a href="" class="flex items-center mt-2">
                                    <div class="w-8 h-8 image-fit">
                                        <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                            src="{{ asset('dist/images/profile-5.jpg') }}">
                                    </div>
                                    <div class="ml-3">Kevin Spacey</div>
                                    <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">
                                        kevinspacey@left4code.com</div>
                                </a>
                                <a href="" class="flex items-center mt-2">
                                    <div class="w-8 h-8 image-fit">
                                        <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                            src="{{ asset('dist/images/profile-6.jpg') }}">
                                    </div>
                                    <div class="ml-3">Brad Pitt</div>
                                    <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">
                                        bradpitt@left4code.com</div>
                                </a>
                                <a href="" class="flex items-center mt-2">
                                    <div class="w-8 h-8 image-fit">
                                        <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                            src="{{ asset('dist/images/profile-6.jpg') }}">
                                    </div>
                                    <div class="ml-3">Denzel Washington</div>
                                    <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">
                                        denzelwashington@left4code.com</div>
                                </a>
                            </div>
                            <div class="search-result__content__title">Products</div>
                            <a href="" class="flex items-center mt-2">
                                <div class="w-8 h-8 image-fit">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/preview-14.jpg') }}">
                                </div>
                                <div class="ml-3">Dell XPS 13</div>
                                <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">PC &amp; Laptop
                                </div>
                            </a>
                            <a href="" class="flex items-center mt-2">
                                <div class="w-8 h-8 image-fit">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/preview-10.jpg') }}">
                                </div>
                                <div class="ml-3">Dell XPS 13</div>
                                <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">PC &amp; Laptop
                                </div>
                            </a>
                            <a href="" class="flex items-center mt-2">
                                <div class="w-8 h-8 image-fit">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/preview-15.jpg') }}">
                                </div>
                                <div class="ml-3">Nike Air Max 270</div>
                                <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">Sport &amp;
                                    Outdoor
                                </div>
                            </a>
                            <a href="" class="flex items-center mt-2">
                                <div class="w-8 h-8 image-fit">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/preview-5.jpg') }}">
                                </div>
                                <div class="ml-3">Nikon Z6</div>
                                <div class="ml-auto w-48 truncate text-gray-600 text-xs text-right">Photography</div>
                            </a>
                        </div>
                    </div>
                </div>
                <!-- END: Search -->
                <!-- BEGIN: Notifications -->
                <div class="intro-x dropdown mr-auto sm:mr-6">
                    <div class="dropdown-toggle notification notification--bullet cursor-pointer" role="button"
                        aria-expanded="false"> <i data-feather="bell"
                            class="notification__icon dark:text-gray-300"></i> </div>
                    <div class="notification-content pt-2 dropdown-menu">
                        <div class="notification-content__box dropdown-menu__content box dark:bg-dark-6">
                            <div class="notification-content__title">Notifications</div>
                            <div class="cursor-pointer relative flex items-center ">
                                <div class="w-12 h-12 flex-none image-fit mr-1">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/profile-3.jpg') }}">
                                    <div
                                        class="w-3 h-3 bg-theme-9 absolute right-0 bottom-0 rounded-full border-2 border-white">
                                    </div>
                                </div>
                                <div class="ml-2 overflow-hidden">
                                    <div class="flex items-center">
                                        <a href="javascript:;" class="font-medium truncate mr-5">Denzel
                                            Washington</a>
                                        <div class="text-xs text-gray-500 ml-auto whitespace-nowrap">05:09 AM</div>
                                    </div>
                                    <div class="w-full truncate text-gray-600 mt-0.5">Contrary to popular belief,
                                        Lorem Ipsum is not simply random text. It has roots in a piece of classical
                                        Latin literature from 45 BC, making it over 20</div>
                                </div>
                            </div>
                            <div class="cursor-pointer relative flex items-center mt-5">
                                <div class="w-12 h-12 flex-none image-fit mr-1">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/profile-5.jpg') }}">
                                    <div
                                        class="w-3 h-3 bg-theme-9 absolute right-0 bottom-0 rounded-full border-2 border-white">
                                    </div>
                                </div>
                                <div class="ml-2 overflow-hidden">
                                    <div class="flex items-center">
                                        <a href="javascript:;" class="font-medium truncate mr-5">Kevin Spacey</a>
                                        <div class="text-xs text-gray-500 ml-auto whitespace-nowrap">01:10 PM</div>
                                    </div>
                                    <div class="w-full truncate text-gray-600 mt-0.5">Contrary to popular belief,
                                        Lorem Ipsum is not simply random text. It has roots in a piece of classical
                                        Latin literature from 45 BC, making it over 20</div>
                                </div>
                            </div>
                            <div class="cursor-pointer relative flex items-center mt-5">
                                <div class="w-12 h-12 flex-none image-fit mr-1">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/profile-6.jpg') }}">
                                    <div
                                        class="w-3 h-3 bg-theme-9 absolute right-0 bottom-0 rounded-full border-2 border-white">
                                    </div>
                                </div>
                                <div class="ml-2 overflow-hidden">
                                    <div class="flex items-center">
                                        <a href="javascript:;" class="font-medium truncate mr-5">Brad Pitt</a>
                                        <div class="text-xs text-gray-500 ml-auto whitespace-nowrap">06:05 AM</div>
                                    </div>
                                    <div class="w-full truncate text-gray-600 mt-0.5">It is a long established fact
                                        that a reader will be distracted by the readable content of a page when looking
                                        at its layout. The point of using Lorem </div>
                                </div>
                            </div>
                            <div class="cursor-pointer relative flex items-center mt-5">
                                <div class="w-12 h-12 flex-none image-fit mr-1">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ url('dist/images/profile-6.jpg') }}">
                                    <div
                                        class="w-3 h-3 bg-theme-9 absolute right-0 bottom-0 rounded-full border-2 border-white">
                                    </div>
                                </div>
                                <div class="ml-2 overflow-hidden">
                                    <div class="flex items-center">
                                        <a href="javascript:;" class="font-medium truncate mr-5">Denzel
                                            Washington</a>
                                        <div class="text-xs text-gray-500 ml-auto whitespace-nowrap">05:09 AM</div>
                                    </div>
                                    <div class="w-full truncate text-gray-600 mt-0.5">Contrary to popular belief,
                                        Lorem Ipsum is not simply random text. It has roots in a piece of classical
                                        Latin literature from 45 BC, making it over 20</div>
                                </div>
                            </div>
                            <div class="cursor-pointer relative flex items-center mt-5">
                                <div class="w-12 h-12 flex-none image-fit mr-1">
                                    <img alt="Rubick Tailwind HTML Admin Template" class="rounded-full"
                                        src="{{ asset('dist/images/profile-12.jpg') }}">
                                    <div
                                        class="w-3 h-3 bg-theme-9 absolute right-0 bottom-0 rounded-full border-2 border-white">
                                    </div>
                                </div>
                                <div class="ml-2 overflow-hidden">
                                    <div class="flex items-center">
                                        <a href="javascript:;" class="font-medium truncate mr-5">Denzel
                                            Washington</a>
                                        <div class="text-xs text-gray-500 ml-auto whitespace-nowrap">05:09 AM</div>
                                    </div>
                                    <div class="w-full truncate text-gray-600 mt-0.5">It is a long established fact
                                        that a reader will be distracted by the readable content of a page when looking
                                        at its layout. The point of using Lorem </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- END: Notifications -->
                <!-- BEGIN: Account Menu -->

                <div class="intro-x dropdown w-8 h-8">
                    <div class="dropdown-toggle w-8 h-8 rounded-full overflow-hidden shadow-lg image-fit zoom-in
    flex items-center justify-center bg-theme-26 text-white font-bold"
                        role="button" aria-expanded="false">

                        @php
                            $pic = Session::get('userpicinfo');
                            $admin = Auth::guard('admin')->user();
                            $firstLetter = $admin ? strtoupper(substr($admin->name ?? 'A', 0, 1)) : 'A';
                        @endphp

                        @if (!empty($pic))
                            <img alt="Admin" src="{{ $pic }}">
                        @else
                            {{ $firstLetter }}
                        @endif
                    </div>

                    <div class="dropdown-menu w-56">
                        <div class="dropdown-menu__content box bg-theme-26 dark:bg-dark-6 text-white">
                            <div class="p-4 border-b border-theme-27 dark:border-dark-3">

                                <div class="font-medium">


                                </div>
                                <div class="text-xs text-theme-28 mt-0.5 dark:text-gray-600">
                                    @if (Auth::guard('admin')->check())
                                        Username : {{ Auth::guard('admin')->user()->username }}<br>
                                        Name : {{ Auth::guard('admin')->user()->name }}
                                        {{ Auth::guard('admin')->user()->last_name }}<br>
                                        Email : {{ Auth::guard('admin')->user()->email }}
                                    @endif

                                </div>
                            </div>
                            <div class="p-2">
                                <a href="{{ route('admin.update.form', Auth::guard('admin')->user()->id) }}"
                                    class="flex items-center block p-2 transition duration-300 ease-in-out hover:bg-theme-1 dark:hover:bg-dark-3 rounded-md">
                                    <i data-feather="user" class="w-4 h-4 mr-2"></i> Profile </a>
                                <a href="{{ route('admin.create.form') }}"
                                    class="flex items-center block p-2 transition duration-300 ease-in-out hover:bg-theme-1 dark:hover:bg-dark-3 rounded-md">
                                    <i data-feather="edit" class="w-4 h-4 mr-2"></i> Add Account </a>
                                <a href="{{ route('admin.update.form', Auth::guard('admin')->user()->id) }}"
                                    class="flex items-center block p-2 transition duration-300 ease-in-out hover:bg-theme-1 dark:hover:bg-dark-3 rounded-md">
                                    <i data-feather="lock" class="w-4 h-4 mr-2"></i> Reset Password </a>

                            </div>
                            <div class="p-2 border-t border-theme-27 dark:border-dark-3">
                                <a href="{{ route('admin.auth.logout') }}"
                                    class="flex items-center block p-2 transition duration-300 ease-in-out hover:bg-theme-1 dark:hover:bg-dark-3 rounded-md">
                                    <i data-feather="toggle-right" class="w-4 h-4 mr-2"></i> Logout </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- END: Account Menu -->
            </div>









            @yield('content')
        </div>
        <!-- END: Content -->
    </div>


    <!-- Add this in the <head> or just before closing </body> -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="{{ asset('dist/js/app.js') }}"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // CKEditor ka default instance initialize karne ka safe check
            const editorElement = document.querySelector('#custom_await_message');

            if (typeof ClassicEditor !== 'undefined') {
                ClassicEditor
                    .create(editorElement)
                    .catch(error => console.error('CKEditor error:', error));
            } else if (typeof CKEDITOR !== 'undefined' && CKEDITOR.replace) {
                // Agar theme me purana CKEditor 4 type build bundled hai
                CKEDITOR.replace('custom_await_message');
            } else {
                console.warn('No CKEditor instance found in default JS.');
            }
        });
    </script>

    <!-- END: JS Assets-->
    @stack('scripts')
    <!-- body ke end me -->
    @stack('members.scripts')

</body>


</html>
