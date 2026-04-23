@extends('admin.layout.app')

@section('content')
    <!-- END: Top Bar -->
    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 2xl:col-span-9">
            <div class="grid grid-cols-12 gap-6">
                <!-- BEGIN: General Report -->
                <div class="col-span-12 mt-8">
                    <div class="intro-y flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            General Report
                        </h2>
                        <a href="" class="ml-auto flex items-center text-theme-1 dark:text-theme-10"> <i
                                data-feather="refresh-ccw" class="w-4 h-4 mr-3"></i> Reload Data </a>
                    </div>
                    <div class="grid grid-cols-12 gap-6 mt-5">
                        <!-- Members Request Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.members_request') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="user-plus" class="report-box__icon text-theme-9"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $memberRequestCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Member Requests</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Members Verified Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.members') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="user-check" class="report-box__icon text-theme-9"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $memberVerifiedCount ?? 0 }}
                                        </div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Verified Members</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Business Request Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('request.business') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="briefcase" class="report-box__icon text-theme-12"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $businessRequestCount ?? 0 }}
                                        </div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Business Requests</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Business Approved Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('approved.business') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="check-circle" class="report-box__icon text-theme-12"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $businessApprovedCount ?? 0 }}
                                        </div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Business Approved</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Post Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('posts.index') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="shopping-cart" class="report-box__icon text-theme-10"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $postCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Posts</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Event Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.events.index') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="calendar" class="report-box__icon text-theme-8"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $eventCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Events</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Group Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('Index.groups') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="users" class="report-box__icon text-theme-12"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $groupCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Groups</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Poll Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.poll.list') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="bar-chart-2" class="report-box__icon text-theme-6"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $pollCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Polls</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Market Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.marketplace.products.index') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="dollar-sign" class="report-box__icon text-theme-11"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $marketCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Market</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Contact Us Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.index') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="mail" class="report-box__icon text-theme-6"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $ContactUsCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Contact Us</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <!-- Report Content Box -->
                        <div class="col-span-12 sm:col-span-6 xl:col-span-2 intro-y">
                            <a href="{{ route('admin.post_reports.index') }}">
                                <div class="report-box zoom-in">
                                    <div class="box p-3">
                                        <div class="flex">
                                            <i data-feather="alert-triangle" class="report-box__icon text-theme-6"></i>
                                        </div>
                                        <div class="text-xl font-medium leading-8 mt-3">{{ $ReportCount ?? 0 }}</div>
                                        <div class="text-2xs font-bold text-gray-600 mt-1">Report Content</div>
                                    </div>
                                </div>
                            </a>
                        </div>

                    </div>
                </div>
                <!-- END: General Report -->
                <!-- BEGIN: Members Report -->
                <div class="col-span-12 lg:col-span-6 mt-8">
                    <div class="intro-y block sm:flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Members Report
                        </h2>
                        <div class="sm:ml-auto mt-3 sm:mt-0 relative text-gray-700 dark:text-gray-300">
                            <i data-feather="calendar" class="w-4 h-4 z-10 absolute my-auto inset-y-0 ml-3 left-0"></i>
                            <input type="month" class="form-control sm:w-56 box pl-10" id="members-month-filter"
                                name="members-month-filter" value="{{ request('month') ?? date('Y-m') }}">
                        </div>
                    </div>
                    <div class="intro-y box p-5 mt-12 sm:mt-5">
                        <div class="flex flex-col xl:flex-row xl:items-center">
                            <div class="flex">
                                <div>
                                    <div class="text-theme-19 dark:text-gray-300 text-lg xl:text-xl font-medium">
                                        {{ $membersThisMonth ?? 0 }}</div>
                                    <div class="mt-0.5 text-gray-600 dark:text-gray-600">This Month</div>
                                </div>
                                <div
                                    class="w-px h-12 border border-r border-dashed border-gray-300 dark:border-dark-5 mx-4 xl:mx-5">
                                </div>
                                <div>
                                    <div class="text-gray-600 dark:text-gray-600 text-lg xl:text-xl font-medium">
                                        {{ $membersLastMonth ?? 0 }}</div>
                                    <div class="mt-0.5 text-gray-600 dark:text-gray-600">Last Month</div>
                                </div>
                            </div>
                            <div class="xl:ml-auto mt-5 xl:mt-0">
                                <div class="dropdown">
                                    <button class="dropdown-toggle btn btn-outline-secondary font-normal"
                                        aria-expanded="false">
                                        Filter by Status <i data-feather="chevron-down" class="w-4 h-4 ml-2"></i>
                                    </button>
                                    <div class="dropdown-menu w-40">
                                        <div class="dropdown-menu__content box dark:bg-dark-1 p-2 overflow-y-auto h-32">
                                            <a href="{{ route('admin.dashboard', ['status' => 'all']) }}"
                                                class="flex items-center block p-2 transition duration-300 ease-in-out bg-white dark:bg-dark-1 hover:bg-gray-200 dark:hover:bg-dark-2 rounded-md">All
                                                Members</a>
                                            <a href="{{ route('admin.dashboard', ['status' => 'joining']) }}"
                                                class="flex items-center block p-2 transition duration-300 ease-in-out bg-white dark:bg-dark-1 hover:bg-gray-200 dark:hover:bg-dark-2 rounded-md">Members
                                                Joining</a>
                                            <a href="{{ route('admin.dashboard', ['status' => 'deleted']) }}"
                                                class="flex items-center block p-2 transition duration-300 ease-in-out bg-white dark:bg-dark-1 hover:bg-gray-200 dark:hover:bg-dark-2 rounded-md">Members
                                                Delete</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="report-chart" style="height:300px">
                            <canvas id="member-report-line-chart"></canvas>
                        </div>
                        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                        <script>
                            let chartLabels = @json($chartLabels);
                            let chartData = @json($chartData);
                            let memberChartInstance = null;

                            function renderChart() {
                                const canvas = document.getElementById('member-report-line-chart');
                                if (!canvas) return;
                                const ctx = canvas.getContext('2d');
                                if (memberChartInstance) {
                                    memberChartInstance.data.labels = chartLabels;
                                    memberChartInstance.data.datasets[0].data = chartData;
                                    memberChartInstance.update();
                                } else {
                                    memberChartInstance = new Chart(ctx, {
                                        type: 'line',
                                        data: {
                                            labels: chartLabels,
                                            datasets: [{
                                                label: 'New Members',
                                                data: chartData,
                                                borderColor: '#3b82f6',
                                                backgroundColor: 'rgba(59,130,246,0.1)',
                                                tension: 0.4,
                                                fill: true,
                                                pointRadius: 3,
                                                pointHoverRadius: 5
                                            }]
                                        },
                                        options: {
                                            responsive: true,
                                            maintainAspectRatio: false
                                        }
                                    });
                                }
                            }
                            renderChart();

                            // Optionally, block "dummy data" injection from other scripts:
                            setInterval(function() {
                                if (
                                    memberChartInstance &&
                                    (
                                        JSON.stringify(memberChartInstance.data.labels) !== JSON.stringify(chartLabels) ||
                                        JSON.stringify(memberChartInstance.data.datasets[0].data) !== JSON.stringify(chartData)
                                    )
                                ) {
                                    // Re-apply correct data to block overwrites
                                    memberChartInstance.data.labels = chartLabels;
                                    memberChartInstance.data.datasets[0].data = chartData;
                                    memberChartInstance.update();
                                }
                            }, 5000); // check every 5s
                        </script>
                    </div>
                </div>
                <!-- END: Members Report -->
                <!-- BEGIN: Weekly Top Seller -->
                <div class="col-span-12 sm:col-span-6 lg:col-span-3 mt-8">
                    <div class="intro-y flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Business Report
                        </h2>
                        <a href="" class="ml-auto text-theme-1 dark:text-theme-10 truncate">Show More</a>
                    </div>
                    <div class="intro-y box p-5 mt-5">
                        <canvas class="mt-3" id="business-status-pie-chart" height="300"></canvas>

                        <div class="mt-8">
                            <div class="flex items-center mb-2">
                                <div class="w-2 h-2" style="background:#3b82f6;border-radius:9999px;margin-right:12px;">
                                </div>
                                <span class="truncate">Approved</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $businessPiePercent['Approved'] }}%</span>
                            </div>
                            <div class="flex items-center mb-2">
                                <div class="w-2 h-2" style="background:#f59e42;border-radius:9999px;margin-right:12px;">
                                </div>
                                <span class="truncate">Pending</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $businessPiePercent['Pending'] }}%</span>
                            </div>
                            <div class="flex items-center mb-2">
                                <div class="w-2 h-2" style="background:#ef4444;border-radius:9999px;margin-right:12px;">
                                </div>
                                <span class="truncate">Rejected</span>
                                <div
                                    class="h-px flex-1 border flex-1 border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $businessPiePercent['Rejected'] }}%</span>
                            </div>
                            <div class="flex items-center">
                                <div class="w-2 h-2" style="background:#a1a1aa;border-radius:9999px;margin-right:12px;">
                                </div>
                                <span class="truncate">Inactive</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $businessPiePercent['Inactive'] }}%</span>
                            </div>
                        </div>

                        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                        <script>
                            const businessPieData = @json(array_values($businessPieData));
                            const pieColors = [
                                "#3b82f6", // Approved: blue
                                "#f59e42", // Pending: orange
                                "#ef4444", // Rejected: red
                                "#a1a1aa" // Inactive: gray
                            ];
                            const ctxPie = document.getElementById("business-status-pie-chart").getContext('2d');

                            if (window.businessPieInstance) {
                                window.businessPieInstance.destroy();
                            }
                            window.businessPieInstance = new Chart(ctxPie, {
                                type: 'pie',
                                data: {
                                    // You can keep the labels in data, but they won’t be displayed without the legend
                                    labels: [],
                                    datasets: [{
                                        data: businessPieData,
                                        backgroundColor: pieColors,
                                        borderWidth: 1
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: {
                                            display: false // <-- Hides legend/suggestions!
                                        },
                                        title: {
                                            display: false // <-- No title on chart
                                        }
                                    }
                                }
                            });
                        </script>
                    </div>
                </div>
                <!-- END: Weekly Top Seller -->
                <!-- BEGIN: Sales Report -->
                <div class="col-span-12 sm:col-span-6 lg:col-span-3 mt-8">
                    <div class="intro-y flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Sales Report
                        </h2>
                        <a href="" class="ml-auto text-theme-1 dark:text-theme-10 truncate">Show More</a>
                    </div>
                    <div class="intro-y box p-5 mt-5">
                        <canvas class="mt-3" id="report-donut-chart" height="300"></canvas>
                        <div class="mt-8">
                            <div class="flex items-center">
                                <div class="w-2 h-2 bg-theme-11 rounded-full mr-3"></div>
                                <span class="truncate">Active</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $activeCount }}</span>
                            </div>
                            <div class="flex items-center mt-4">
                                <div class="w-2 h-2 bg-theme-1 rounded-full mr-3"></div>
                                <span class="truncate">Inactive</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $inactiveCount }}</span>
                            </div>
                            <div class="flex items-center mt-4">
                                <div class="w-2 h-2 bg-theme-12 rounded-full mr-3"></div>
                                <span class="truncate">Sold</span>
                                <div class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                </div>
                                <span class="font-medium xl:ml-auto">{{ $soldCount }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                    window.productSaleReport = {
                        active: {{ $activeCount }},
                        inactive: {{ $inactiveCount }},
                        sold: {{ $soldCount }}
                    };
                </script>

                <!-- Chart.js CDN -->
                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                <!-- Render the chart -->
                <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        const ctx = document.getElementById('report-donut-chart').getContext('2d');

                        if (window.reportDonutChart) {
                            window.reportDonutChart.destroy();
                        }
                        window.reportDonutChart = new Chart(ctx, {
                            type: 'doughnut',
                            data: {
                                labels: ['Active', 'Inactive', 'Sold'],
                                datasets: [{
                                    data: [
                                        window.productSaleReport.active,
                                        window.productSaleReport.inactive,
                                        window.productSaleReport.sold
                                    ],
                                    backgroundColor: [
                                        '#22C55E', // bg-theme-11
                                        '#3B82F6', // bg-theme-1
                                        '#FACC15' // bg-theme-12
                                    ],
                                    borderWidth: 2,
                                    borderColor: '#fff'
                                }]
                            },
                            options: {
                                cutout: '70%',
                                plugins: {
                                    legend: {
                                        display: false
                                    },
                                    tooltip: {
                                        callbacks: {
                                            label: function(context) {
                                                return context.label + ": " + context.raw;
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    });
                </script>
                <!-- END: Sales Report -->

                <!-- BEGIN: Schedules -->
                <div class="col-span-12 md:col-span-6 xl:col-span-4 2xl:col-span-12 mt-3">
                    <div class="intro-x flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Upcoming Events
                        </h2>
                        <a href="{{ route('admin.events.index') }}"
                            class="ml-auto text-theme-1 dark:text-theme-10 truncate flex items-center">
                            <i data-feather="plus" class="w-4 h-4 mr-1"></i> View All Events
                        </a>
                    </div>
                    <div class="mt-5">
                        <div class="intro-x box">
                            <div class="p-5">
                                @forelse($upcomingEvents as $event)
                                    <div class="flex items-center {{ !$loop->last ? 'mb-4' : '' }}">
                                        <div class="w-2 h-2 bg-theme-11 rounded-full mr-3"></div>
                                        <span class="truncate">{{ $event->title }}</span>
                                        <div
                                            class="h-px flex-1 border border-r border-dashed border-gray-300 mx-3 xl:hidden">
                                        </div>
                                        <span
                                            class="font-medium xl:ml-auto">{{ \Carbon\Carbon::parse($event->event_date)->format('d M') }}</span>
                                    </div>
                                @empty
                                    <div class="text-center py-6 text-gray-500">No upcoming events</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
                <!-- END: Schedules -->
                <!-- BEGIN: Recent Activities -->
                <div class="col-span-12 md:col-span-6 xl:col-span-4 2xl:col-span-12 mt-3">
                    <div class="intro-x flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Recent Activities
                        </h2>
                        <a href="" class="ml-auto text-theme-1 dark:text-theme-10 truncate">Show More</a>
                    </div>
                    <div class="report-timeline mt-5 relative">
                        @forelse($recentActivities as $activity)
                            <div class="intro-x relative flex items-center mb-3">
                                <div class="report-timeline__image">
                                    <div class="w-10 h-10 flex-none image-fit rounded-full overflow-hidden">
                                        @if (optional($activity['user'])->userpic && Storage::exists('public/' . $activity['user']->userpic))
                                            <img alt="{{ $activity['user']->name }}"
                                                src="{{ asset('storage/' . $activity['user']->userpic) }}">
                                        @else
                                            <div
                                                class="w-full h-full bg-theme-1 flex items-center justify-center text-white font-bold">
                                                {{ substr(optional($activity['user'])->name ?? 'U', 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="box px-5 py-3 ml-4 flex-1 zoom-in">
                                    <div class="flex items-center">
                                        <div class="font-medium">{{ optional($activity['user'])->name ?? 'Unknown User' }}
                                        </div>
                                        <div class="text-xs text-gray-500 ml-auto">
                                            {{ $activity['time']->diffForHumans() }}</div>
                                    </div>
                                    <div class="text-gray-600 mt-1">{{ $activity['action'] }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-gray-500">No recent activities</div>
                        @endforelse
                    </div>
                </div>
                <!-- END: Recent Activities -->
                <!-- BEGIN: Top Active Members -->
                <div class="col-span-12 md:col-span-6 xl:col-span-4 2xl:col-span-12 mt-3">
                    <div class="intro-x flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Top Active Members
                        </h2>
                        <a href="{{ route('admin.members') }}"
                            class="ml-auto text-theme-1 dark:text-theme-10 truncate">Show More</a>
                    </div>
                    <div class="mt-5">
                        @forelse($topMembers as $member)
                            <div class="intro-y">
                                <div class="box px-4 py-4 mb-3 flex items-center zoom-in">
                                    <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                                        @if ($member->userpic && Storage::exists('public/' . $member->userpic))
                                            <img alt="{{ $member->name }}"
                                                src="{{ asset('storage/' . $member->userpic) }}">
                                        @else
                                            <div
                                                class="w-full h-full bg-theme-1 flex items-center justify-center text-white font-bold">
                                                {{ substr($member->name, 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="ml-4 mr-auto">
                                        <div class="font-medium">{{ $member->name }}</div>
                                        <div class="text-gray-600 text-xs mt-0.5">
                                            {{ $member->created_at->format('d M Y') }}</div>
                                    </div>
                                    <div
                                        class="py-1 px-2 rounded-full text-xs bg-theme-9 text-white cursor-pointer font-medium">
                                        {{ $member->posts_count + $member->events_count + $member->businesses_count }}
                                        Activities
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-gray-500">No active members yet</div>
                        @endforelse
                        <a href="{{ route('admin.members') }}"
                            class="intro-y w-full block text-center rounded-md py-4 border border-dotted border-theme-15 dark:border-dark-5 text-theme-16 dark:text-gray-600">View
                            More</a>
                    </div>
                </div>
                <!-- END: Top Active Members -->
                <!-- BEGIN: General Report -->
                <div class="col-span-12 grid grid-cols-12 gap-6 mt-8">
                    <div class="col-span-12 sm:col-span-6 2xl:col-span-3 intro-y">
                        <div class="box p-5 zoom-in">
                            <div class="flex items-center">
                                <div class="w-2/4 flex-none">
                                    <div class="text-lg font-medium truncate">Total Posts</div>
                                    <div class="text-gray-600 mt-1">{{ $totalPosts }} Posts</div>
                                </div>
                                <div class="flex-none ml-auto relative">
                                    <div
                                        class="w-20 h-20 flex items-center justify-center bg-theme-1 rounded-full text-white text-2xl font-bold">
                                        {{ $totalPosts }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-span-12 sm:col-span-6 2xl:col-span-3 intro-y">
                        <div class="box p-5 zoom-in">
                            <div class="flex items-center">
                                <div class="w-2/4 flex-none">
                                    <div class="text-lg font-medium truncate">Total Groups</div>
                                    <div class="text-gray-600 mt-1">{{ $totalGroups }} Groups</div>
                                </div>
                                <div class="flex-none ml-auto relative">
                                    <div
                                        class="w-20 h-20 flex items-center justify-center bg-theme-12 rounded-full text-white text-2xl font-bold">
                                        {{ $totalGroups }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-span-12 sm:col-span-6 2xl:col-span-3 intro-y">
                        <div class="box p-5 zoom-in">
                            <div class="flex items-center">
                                <div class="w-2/4 flex-none">
                                    <div class="text-lg font-medium truncate">Total Events</div>
                                    <div class="text-gray-600 mt-1">{{ $totalEvents }} Events</div>
                                </div>
                                <div class="flex-none ml-auto relative">
                                    <div
                                        class="w-20 h-20 flex items-center justify-center bg-theme-9 rounded-full text-white text-2xl font-bold">
                                        {{ $totalEvents }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-span-12 sm:col-span-6 2xl:col-span-3 intro-y">
                        <div class="box p-5 zoom-in">
                            <div class="flex items-center">
                                <div class="w-2/4 flex-none">
                                    <div class="text-lg font-medium truncate">Total Businesses</div>
                                    <div class="text-gray-600 mt-1">{{ $totalBusinesses }} Businesses</div>
                                </div>
                                <div class="flex-none ml-auto relative">
                                    <div
                                        class="w-20 h-20 flex items-center justify-center bg-theme-11 rounded-full text-white text-2xl font-bold">
                                        {{ $totalBusinesses }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- END: General Report -->
                <!-- BEGIN: Weekly Top Products -->
                <div class="col-span-12 mt-6">
                    <div class="intro-y block sm:flex items-center h-10">
                        <h2 class="text-lg font-medium truncate mr-5">
                            Recent Marketplace Products
                        </h2>
                        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
                            <a href="{{ route('admin.marketplace.products.index') }}"
                                class="btn box flex items-center text-gray-700 dark:text-gray-300">
                                <i data-feather="eye" class="hidden sm:block w-4 h-4 mr-2"></i> View All
                            </a>
                        </div>
                    </div>
                    <div class="intro-y overflow-auto lg:overflow-visible mt-8 sm:mt-0">
                        <table class="table table-report sm:mt-2">
                            <thead>
                                <tr>
                                    <th class="whitespace-nowrap">PRODUCT NAME</th>
                                    <th class="text-center whitespace-nowrap">SELLER</th>
                                    <th class="text-center whitespace-nowrap">PRICE</th>
                                    <th class="text-center whitespace-nowrap">STATUS</th>
                                    <th class="text-center whitespace-nowrap">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topProducts as $product)
                                    <tr class="intro-x">
                                        <td>
                                            <a href="{{ route('admin.marketplace.products.view', $product->id) }}"
                                                class="font-medium whitespace-nowrap">
                                                {{ Str::limit($product->p_title, 40) }}
                                            </a>
                                            <div class="text-gray-600 text-xs whitespace-nowrap mt-0.5">
                                                {{ optional($product->category)->name ?? 'Uncategorized' }}
                                            </div>
                                        </td>
                                        <td class="text-center">{{ optional($product->user)->name ?? 'N/A' }}</td>
                                        <td class="text-center">₹{{ number_format($product->p_price, 2) }}</td>
                                        <td class="w-40">
                                            <div
                                                class="flex items-center justify-center {{ $product->p_status == 1 ? 'text-theme-9' : 'text-theme-6' }}">
                                                <i data-feather="check-square" class="w-4 h-4 mr-2"></i>
                                                {{ $product->p_status == 1 ? 'Active' : 'Inactive' }}
                                            </div>
                                        </td>
                                        <td class="table-report__action w-56">
                                            <div class="flex justify-center items-center">
                                                <a class="flex items-center mr-3"
                                                    href="{{ route('admin.marketplace.products.view', $product->id) }}">
                                                    <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-8 text-gray-500">No products available
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- END: Weekly Top Products -->
            </div>
        </div>
    </div>
@endsection
