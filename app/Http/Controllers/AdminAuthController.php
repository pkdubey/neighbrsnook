<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\UserConversation;
use App\Models\Business;
use App\Models\Post;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\MarketplaceProduct;
use App\Models\ContactUs;
use App\Models\PostReport;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use App\Models\AwaitMsg;
use Illuminate\Support\Facades\Hash;
use App\Services\mail;
use App\Services\MailService;
use App\Services\WhatsAppService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use InAppNotiService as GlobalInAppNotiService;
use App\Models\Welcome;
use App\Models\Notification;
use Carbon\Carbon;
use App\Models\Role;
use App\Models\Permission;
use App\Models\RolePermission;
use App\Models\SubPermission;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MembersExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Comment;
use App\Models\EventJoin;
use App\Models\EventComment;
use App\Models\PollVote;
use App\Models\GroupUser;
use App\Models\BusinessRating;
use App\Models\BusinessReview;
use App\Exports\MembersApprovedExport;
use App\Models\Neighborhood;
use App\Models\UserNeighborhoodReachoutStatus;
use App\Models\UserHold;
use Illuminate\Support\Facades\Validator;
use App\Models\AwaitHistory;
use App\Models\UserNeighborhoodRequest;
use App\Models\UserDeletionRequest;
use App\Models\UserDeactivation;
use Illuminate\Support\Facades\Http;
use App\Events\UserStatusUpdated;
use App\Exports\MembersReachoutExport;


class AdminAuthController extends Controller
{

	// Members Reachout Custom Date

	public function exportMembersReachoutnow()
	{
		$from = '2026-01-05';
		$to   = '2026-02-26';

		return Excel::download(
			new MembersReachoutExport($from, $to),
			'members_reachout_05Jan_to_26Feb_2026.xlsx'
		);
	}

	public function login()
	{
		return view('admin.auth.login');
	}

	public function auth_login(Request $request)
	{
		$request->validate([
			'email' => 'required|email',
			'password' => 'required',
		]);

		$email = $request->input('email');
		$password = $request->input('password');

		$credentials = ['email' => $email, 'password' => $password];

		if (Auth::guard('admin')->attempt($credentials)) {
			$adminId = Auth::guard('admin')->id(); // current admin id

			if ($adminId == 9) {
				return redirect()->route('admin.blog.dashboard');
			} else {
				return redirect()->route('admin.dashboard');
			}
		} else {
			return redirect()->back()->withInput()->with('error', 'Invalid Credentials');
		}
	}

	public function auth_logout()
	{
		Auth::guard('admin')->logout();
		session()->invalidate();
		session()->regenerateToken();

		return redirect()->route('admin.login')->with('success', 'You Logout Successfully');
	}


	public function AdminList()
	{
		$admins = Admin::all();
		// dd($admins);
		return view('admin.admin.index', compact('admins'));
	}

	public function AdminCreateForm()
	{

		$admins = Admin::all();
		$roles = Role::all();
		return view('admin.admin.create', compact('roles'));
	}

	public function AdminStore(Request $request)
	{
		$data = $request->validate([
			'username' => 'required|unique:admins,username',
			'email' => 'required|email|unique:admins,email',
			'password' => 'required',
			'name' => 'required',
			'last_name' => 'nullable',
			'phone_no' => 'nullable',
			'city_name' => 'nullable',
			'country' => 'nullable',
			'address' => 'nullable',
			'role_id' => 'required|exists:roles,id',
		]);

		$data['password'] = Hash::make($data['password']);
		// dd($data);
		$store = Admin::Create($data);

		if ($store) {
			return redirect()->route('admin.list')->with('success', 'Admin Created Successfully');
		} else {
			return redirect()->back()->with('error', 'Error in Creating Admin , Fill the Data Correctly');
		}
	}

	public function AdminUpdateForm(Request $request, $id)
	{
		$admin = Admin::find($id);

		$roles = Role::all();
		return view('admin.admin.update', compact('admin', 'roles'));
	}


	public function AdminUpdate(Request $request, $id)
	{
		$admin = Admin::find($id);
		$data = $request->validate([
			'username' => 'required|unique:admins,username,' . $id,
			'email' => 'required|email|unique:admins,email,' . $id,
			'password' => 'nullable',
			'name' => 'required',
			'last_name' => 'nullable',
			'phone_no' => 'nullable',
			'city_name' => 'nullable',
			'country' => 'nullable',
			'address' => 'nullable',
			'role_id' => 'required|exists:roles,id',
		]);
		if (!empty($data['password'])) {
			$data['password'] = Hash::make($data['password']);
		} else {
			$data['password'] = $admin->password;
		}

		// dd($data);
		$update = $admin->update($data);
		if ($update) {
			return redirect()->route('admin.list')->with('success', 'Admin Updated Successfully');
		} else {
			return redirect()->back()->with('error', 'Error in Updating Admin , Fill the Data Correctly');
		}
	}


	public function AdminDelete($id)
	{
		$admin = Admin::find($id);
		$admin->delete();
		return redirect()->route('admin.list')->with('success', 'Admin Deleted Successfully');
	}



	public function dashboard(Request $request)
	{
		$status = $request->input('status', 'all'); // get status from filter
		// Members
		$memberRequestCount = User::where('verified', 0)
			->whereIn('unverified', [0, 1])
			->count();

		$memberVerifiedCount = User::where('verified', 1)
			->where('unverified', 0)
			->count();

		// Business
		$businessRequestCount = Business::where('status', 0)->count();
		$businessApprovedCount = Business::where('status', 1)->count();

		// Post
		$postCount = class_exists('App\\Models\\Post') ? Post::count() : 0;

		// Event
		$eventCount = class_exists('App\\Models\\Event') ? Event::count() : 0;

		// Group
		$groupCount = class_exists('App\\Models\\Group') ? Group::count() : 0;

		// Poll
		$pollCount = class_exists('App\\Models\\Poll') ? Poll::count() : 0;

		// Market
		$marketCount = class_exists('App\\Models\\MarketplaceProduct') ? MarketplaceProduct::count() : 0;

		// Contact Us
		$ContactUsCount = class_exists('App\\Models\\ContactUs') ? ContactUs::where('status', 0)->count() : 0;

		// Report counts
		$ReportCount = class_exists('App\\Models\\PostReport') ? PostReport::where('admin_status', 0)->count() : 0;

		$month = $request->input('month', date('Y-m'));

		// Parse selected month
		$selectedMonth = Carbon::parse($month . '-01');
		$startOfMonth = $selectedMonth->startOfMonth();
		$endOfMonth = $selectedMonth->endOfMonth();
		$startOfLastMonth = $selectedMonth->copy()->subMonth()->startOfMonth();
		$endOfLastMonth = $selectedMonth->copy()->subMonth()->endOfMonth();

		// This month and last month counts
		$membersThisMonth = User::whereBetween('created_at', [$startOfMonth, $endOfMonth])->count();
		$membersLastMonth = User::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();

		// Get members grouped by day (for selected month)
		$monthlyUserChart = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
			->whereBetween('created_at', [$startOfMonth, $endOfMonth])
			->groupBy('date')
			->orderBy('date')
			->get();

		// Market Product Status Counts
		$activeCount   = MarketplaceProduct::where('p_status', 1)->count();
		$inactiveCount = MarketplaceProduct::where('p_status', 0)->count();
		$soldCount     = MarketplaceProduct::where('sale_status', 0)->count();
		
		// Top Members (based on activity)
		$topMembers = User::where('verified', 1)
			->withCount(['posts', 'events', 'businesses'])
			->orderByRaw('(posts_count + events_count + businesses_count) DESC')
			->take(5)
			->get();

		// Top Products (marketplace)
		$topProducts = MarketplaceProduct::with(['user', 'category'])
			->where('p_status', 1)
			->orderBy('created_at', 'desc')
			->take(4)
			->get();

		// Recent Activities
		$recentActivities = collect();
		$recentPosts = Post::with('user')->latest()->take(2)->get()->map(function($post) {
			return [
				'type' => 'post',
				'user' => $post->user,
				'action' => 'created a new post',
				'time' => $post->created_at,
				'data' => $post
			];
		});
		$recentEvents = Event::with('user')->latest()->take(2)->get()->map(function($event) {
			return [
				'type' => 'event',
				'user' => $event->user,
				'action' => 'created a new event',
				'time' => $event->created_at,
				'data' => $event
			];
		});
		$recentActivities = $recentActivities->merge($recentPosts)->merge($recentEvents)
			->sortByDesc('time')->take(4);

		// Important Notes (pending ContactUs)
		$importantNotes = ContactUs::where('status', 0)
			->orderBy('created_at', 'desc')
			->take(3)
			->get();

		// Upcoming Events
		$upcomingEvents = Event::where('event_date', '>=', now())
			->orderBy('event_date', 'asc')
			->take(3)
			->get();

		// Bottom Stats
		$totalPosts = Post::count();
		$totalGroups = Group::count();
		$totalEvents = Event::count();
		$totalBusinesses = Business::count();
		$totalMarketplace = MarketplaceProduct::count();

		// Prepare data for chart
		$chartLabels = [];
		$chartData = [];

		$daysInMonth = $startOfMonth->daysInMonth;

		// Filter for only "joining" or "deleted" if requested
		$memberQuery = User::query();

		if ($status == 'joining') {
			$memberQuery->where('verified', 0)->whereIn('unverified', [0, 1]);
		} elseif ($status == 'deleted') {
			// adjust for your deleted members criteria (example)
			$memberQuery->where('status', 0); // or use soft-deleted logic if you have it
		}

		// For the chart
		$monthlyUserChart = $memberQuery->selectRaw('DATE(created_at) as date, COUNT(*) as count')
			->whereBetween('created_at', [$startOfMonth, $endOfMonth])
			->groupBy('date')
			->orderBy('date')
			->get();

		for ($i = 1; $i <= $daysInMonth; $i++) {
			$date = $startOfMonth->copy()->day($i)->toDateString();
			$count = $monthlyUserChart->firstWhere('date', $date)->count ?? 0;
			$chartLabels[] = $date;
			$chartData[] = $count;
		}

		// Counts for pie chart
		$businessApproved = Business::where('status', 1)->count();
		$businessPending  = Business::where('status', 0)->where('rejected', '!=', 1)->count();
		$businessRejected = Business::where('rejected', 1)->count();
		$businessInactive = Business::where('active_status', 1)->count();

		$businessTotal = $businessApproved + $businessPending + $businessRejected + $businessInactive;

		// For percentage (avoid div by zero)
		if ($businessTotal > 0) {
			$businessPieData = [
				'Approved' => $businessApproved,
				'Pending' => $businessPending,
				'Rejected' => $businessRejected,
				'Inactive' => $businessInactive,
			];
			$businessPiePercent = [
				'Approved' => round($businessApproved / $businessTotal * 100),
				'Pending' => round($businessPending / $businessTotal * 100),
				'Rejected' => round($businessRejected / $businessTotal * 100),
				'Inactive' => round($businessInactive / $businessTotal * 100),
			];
		} else {
			$businessPieData = $businessPiePercent = [
				'Approved' => 0,
				'Pending' => 0,
				'Rejected' => 0,
				'Inactive' => 0,
			];
		}

		return view('admin.dashboard.index', compact(
			'memberRequestCount',
			'memberVerifiedCount',
			'businessRequestCount',
			'businessApprovedCount',
			'postCount',
			'eventCount',
			'groupCount',
			'pollCount',
			'marketCount',
			'ContactUsCount',
			'ReportCount',
			'membersThisMonth',
			'membersLastMonth',
			'chartLabels',
			'chartData',
			'businessPieData',
			'businessPiePercent',
			'activeCount',
			'inactiveCount',
			'soldCount',
			'topMembers',
			'topProducts',
			'recentActivities',
			'importantNotes',
			'upcomingEvents',
			'totalPosts',
			'totalGroups',
			'totalEvents',
			'totalBusinesses',
			'totalMarketplace'
		));
	}

	public function check()
	{
		return view('admin.dashboard.check');
	}


	public function dashboardblog(Request $request)
	{
		return view('admin.blogs.dashboard');
	}


	// Pavan: fixed url redirection
	public function DeleteMembers(Request $request)
	{
		$request->validate([
			'user_id' => 'required|exists:users,id',
		]);

		$id = $request->input('user_id');
		$source = $request->input('source');

		if ($id == 2 || $id == 1 || $id == 61) {
			return redirect()->route('admin.members_request')
				->with('error', 'User Not Deleted this is admin user');
		}

		$del = User::find($id)?->delete();

		$source = session('members_source');

		if ($del) {

			if ($source == 'members') {
				return redirect()->route('admin.members')
					->with('success','User Deleted Successfully');
			}

			return redirect()->route('admin.members_request')->with('success','User Deleted Successfully');
		}

		return redirect()->route('admin.members_request')->with('error','User Not Deleted');
	}



	public function MembersInfo(Request $request)
	{
		$search = $request->input('query');

		$users = User::where('verified', 1)
			->with('Neighborhood', 'City', 'latestDevice')
			->when($search, function ($q) use ($search) {
				$q->where(function ($q) use ($search) {
					$q->where('name', 'like', "%{$search}%")
						->orWhere('phone_no', 'like', "%{$search}%")
						->orWhereHas('Neighborhood', function ($nq) use ($search) {
							$nq->where('name', 'like', "%{$search}%")
								->orWhere('pincode', 'like', "%{$search}%");
						})
						->orWhereHas('City', function ($cq) use ($search) {
							$cq->where('name', 'like', "%{$search}%");
						})
						->orWhereHas('latestDevice', function ($dq) use ($search) {
							$dq->where('device_platform', 'like', "%{$search}%");
						});
				});
			})
			->latest()
			->paginate(20)
			->appends(request()->query());

		if ($request->ajax()) {
			return view('admin.partials.members-info', compact('users'))->render();
		}

		return view('admin.members.member_info', compact('users'));
	}

	public function MembersInfoProfile(Request $request, $id)
	{
		try {
			// First, check if user exists and is verified
			$user = User::where('id', $id)
				->where('verified', 1)
				->with([
					'Neighborhood:id,name',
					'city:id,name',
					'latestDevice',
					'posts' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'groups' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'markets' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'businesses' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'events' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'polls' => function ($query) {
						$query->with('neighborhood:id,name')->latest();
					},
					'businessRatings',
					'businessReviews'
				])
				->first();

			// Check if user exists
			if (!$user) {
				abort(404, 'User not found or not verified');
			}

			// Get counts
			$postcomment = Comment::where('user_id', $id)->count();
			$eventjoined = EventJoin::where('user_id', $id)->count();
			$eventcomment = EventComment::where('user_id', $id)->count();
			$polevoted = PollVote::where('user_id', $id)->count();
			$groupjoined = GroupUser::where('user_id', $id)->count();
			$businessrating = BusinessRating::where('user_id', $id)->count();
			$businessreview = BusinessReview::where('user_id', $id)->count();

			// Latest Data with proper null handling
			$latestData = collect();

			// Posts
			if ($user->posts->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->posts->take(5)->map(function ($p) {
						return [
							'module'        => 'Post',
							'id'            => $p->id,
							'title'         => $p->message ?? 'No Title',
							'neighbourhood' => $p->neighborhood->name ?? 'N/A',
							'created'       => $p->created_at,
							'action'        => route('getpostsDetails', $p->id),
						];
					})
				);
			}

			// Groups
			if ($user->groups->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->groups->take(5)->map(function ($g) {
						return [
							'module'        => 'Group',
							'id'            => $g->id,
							'title'         => $g->name ?? 'No Name',
							'neighbourhood' => $g->neighborhood->name ?? 'N/A',
							'created'       => $g->created_at,
							'action'        => route('group.view', $g->id),
						];
					})
				);
			}

			// Polls
			if ($user->polls->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->polls->take(5)->map(function ($pl) {
						return [
							'module'        => 'Poll',
							'id'            => $pl->id,
							'title'         => $pl->title ?? 'No Title',
							'neighbourhood' => $pl->neighborhood->name ?? 'N/A',
							'created'       => $pl->created_at,
							'action'        => route('admin.poll.view', $pl->id),
						];
					})
				);
			}

			// Events
			if ($user->events->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->events->take(5)->map(function ($ev) {
						return [
							'module'        => 'Event',
							'id'            => $ev->id,
							'title'         => $ev->title ?? 'No Title',
							'neighbourhood' => $ev->neighborhood->name ?? 'N/A',
							'created'       => $ev->created_at,
							'action'        => route('admin.events.show', $ev->id),
						];
					})
				);
			}

			// Businesses
			if ($user->businesses->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->businesses->take(5)->map(function ($b) {
						return [
							'module'        => 'Business',
							'id'            => $b->id,
							'title'         => $b->name ?? 'No Name',
							'neighbourhood' => $b->neighborhood->name ?? 'N/A',
							'created'       => $b->created_at,
							'action'        => route('business.view', $b->id),
						];
					})
				);
			}

			// Markets
			if ($user->markets->isNotEmpty()) {
				$latestData = $latestData->merge(
					$user->markets->take(5)->map(function ($m) {
						return [
							'module'        => 'Market',
							'id'            => $m->id,
							'title'         => $m->p_title ?? 'No Title',
							'neighbourhood' => $m->neighborhood->name ?? 'N/A',
							'created'       => $m->created_at,
							'action'        => route('admin.marketplace.products.view', $m->id),
						];
					})
				);
			}

			// Sort and limit
			$latestData = $latestData->sortByDesc('created')->take(10)->values();

			// Universal Data with proper null handling
			$universalData = [
				'posts' => $user->posts->map(function ($p) {
					return [
						'id'      => $p->id,
						'title'   => $p->message ?? 'No Message',
						'neighbourhood' => $p->neighborhood->name ?? 'N/A',
						'created' => optional($p->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('getpostsDetails', $p->id),
					];
				})->toArray(),

				'groups' => $user->groups->map(function ($g) {
					return [
						'id'      => $g->id,
						'title'   => $g->name ?? 'No Name',
						'neighbourhood' => $g->neighborhood->name ?? 'N/A',
						'created' => optional($g->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('group.view', $g->id),
					];
				})->toArray(),

				'polls' => $user->polls->map(function ($pl) {
					return [
						'id'      => $pl->id,
						'title'   => $pl->title ?? 'No Title',
						'neighbourhood' => $pl->neighborhood->name ?? 'N/A',
						'created' => optional($pl->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('admin.poll.view', $pl->id),
					];
				})->toArray(),

				'events' => $user->events->map(function ($ev) {
					return [
						'id'      => $ev->id,
						'title'   => $ev->title ?? 'No Title',
						'neighbourhood' => $ev->neighborhood->name ?? 'N/A',
						'created' => optional($ev->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('admin.events.show', $ev->id),
					];
				})->toArray(),

				'businesses' => $user->businesses->map(function ($b) {
					return [
						'id'      => $b->id,
						'title'   => $b->name ?? 'No Name',
						'neighbourhood' => $b->neighborhood->name ?? 'N/A',
						'created' => optional($b->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('business.view', $b->id),
					];
				})->toArray(),

				'markets' => $user->markets->map(function ($m) {
					return [
						'id'      => $m->id,
						'title'   => $m->p_title ?? 'No Title',
						'neighbourhood' => $m->neighborhood->name ?? 'N/A',
						'created' => optional($m->created_at)->format('d M Y') ?? 'N/A',
						'action'  => route('admin.marketplace.products.view', $m->id),
					];
				})->toArray(),

				'post_comments' => Comment::where('user_id', $id)
					->with(['post.neighborhood:id,name'])
					->get()
					->map(function ($c) {
						return [
							'id' => $c->id,
							'title' => $c->message ?? 'No Comment',
							'neighbourhood' => optional($c->post)->neighborhood->name ?? 'N/A',
							'created' => optional($c->created_at)->format('d M Y') ?? 'N/A',
							'action' => $c->post_id ? route('getpostsDetails', $c->post_id) : '#',
						];
					})->toArray(),

				'event_comments' => EventComment::where('user_id', $id)
					->with(['event.neighborhood:id,name'])
					->get()
					->map(function ($ec) {
						return [
							'id' => $ec->id,
							'title' => $ec->comment ?? 'No Comment',
							'neighbourhood' => optional($ec->event)->neighborhood->name ?? 'N/A',
							'created' => optional($ec->created_at)->format('d M Y') ?? 'N/A',
							'action' => $ec->event_id ? route('admin.events.show', $ec->event_id) : '#',
						];
					})->toArray(),

				'event_joins' => EventJoin::where('user_id', $id)
					->with(['event.neighborhood:id,name'])
					->get()
					->map(function ($ej) {
						return [
							'id' => $ej->id,
							'title' => optional($ej->event)->title ?? 'No Event',
							'neighbourhood' => optional($ej->event)->neighborhood->name ?? 'N/A',
							'created' => optional($ej->created_at)->format('d M Y') ?? 'N/A',
							'action' => $ej->event_id ? route('admin.events.show', $ej->event_id) : '#',
						];
					})->toArray(),

				'business_reviews' => BusinessReview::where('user_id', $id)
					->with(['business.neighborhood:id,name'])
					->get()
					->map(function ($br) {
						return [
							'id' => $br->id,
							'title' => $br->review ?? 'No Review',
							'neighbourhood' => optional($br->business)->neighborhood->name ?? 'N/A',
							'created' => optional($br->created_at)->format('d M Y') ?? 'N/A',
							'action' => $br->business_id ? route('business.view', $br->business_id) : '#',
						];
					})->toArray(),

				'business_ratings' => BusinessRating::where('user_id', $id)
					->with(['business.neighborhood:id,name'])
					->get()
					->map(function ($br) {
						return [
							'id' => $br->id,
							'title' => $br->rating_value ?? 'No Rating',
							'neighbourhood' => optional($br->business)->neighborhood->name ?? 'N/A',
							'created' => optional($br->created_at)->format('d M Y') ?? 'N/A',
							'action' => $br->business_id ? route('business.view', $br->business_id) : '#',
						];
					})->toArray(),

				'group_joins' => GroupUser::where('user_id', $id)
					->with(['group.neighborhood:id,name'])
					->get()
					->map(function ($gj) {
						return [
							'id' => $gj->id,
							'title' => optional($gj->group)->name ?? 'No Group',
							'neighbourhood' => optional($gj->group)->neighborhood->name ?? 'N/A',
							'created' => optional($gj->created_at)->format('d M Y') ?? 'N/A',
							'action' => $gj->group_id ? route('group.view', $gj->group_id) : '#',
						];
					})->toArray(),

				'poll_votes' => PollVote::where('user_id', $id)
					->with(['poll.neighborhood:id,name'])
					->get()
					->map(function ($pj) {
						return [
							'id' => $pj->id,
							'title' => optional($pj->poll)->title ?? 'No Poll',
							'neighbourhood' => optional($pj->poll)->neighborhood->name ?? 'N/A',
							'created' => optional($pj->created_at)->format('d M Y') ?? 'N/A',
							'action' => $pj->poll_id ? route('admin.poll.view', $pj->poll_id) : '#',
						];
					})->toArray(),
			];

			return view('admin.members.member_info_profile', compact(
				'user',
				'universalData',
				'postcomment',
				'eventjoined',
				'eventcomment',
				'polevoted',
				'groupjoined',
				'businessrating',
				'businessreview',
				'latestData'
			));
		} catch (\Exception $e) {
			\Log::error("=== ERROR DETAILS ===");
			\Log::error("File: " . $e->getFile());
			\Log::error("Line: " . $e->getLine());
			\Log::error("Message: " . $e->getMessage());
			\Log::error("Trace: " . $e->getTraceAsString());

			throw $e; // Re-throw to see error in browser if APP_DEBUG=true
		}
	}

	//Pavan: fixed search by status name
	public function members()
	{
		$query = User::where('verified', 1)->with(
			'Neighborhood',
			'City',
			'latestDevice',
			'awaiting.awaitBy',
			'approval.verifiedBy',
			'currentLocation',
			'neighborhoodRequests',
			'referralUsedFor.referrerUser'
		);

		// Status mapping for verified members
		$statusMap = [
			'pending' => function ($q) {
				$q->where('first_step', 1)
					->where('second_step', 1)
					->where('third_step', 1)
					->where('verified', 0);
			},
			'active' => function ($q) {
				$q->where('verified', 1);
			},
			'incomplete' => function ($q) {
				$q->where(function ($query) {
					$query->where('first_step', 0)
						->orWhere('second_step', 0)
						->orWhere('third_step', 0);
				})->where('verified', 0);
			},
			'all_verified' => function ($q) {
				// Show all verified users (default)
				$q->where('verified', 1);
			}
		];

		// Apply status filter if selected
		if ($status = request('status')) {
			if (array_key_exists($status, $statusMap)) {
				$statusMap[$status]($query);
			}

			// If "all" is selected, remove the verified filter to show all users
			if ($status === 'all') {
				$query = User::with(
					'Neighborhood',
					'City',
					'latestDevice',
					'awaiting.awaitBy',
					'approval.verifiedBy',
					'currentLocation',
					'neighborhoodRequests',
					'referralUsedFor.referrerUser'
				);
			}
		}
		
		// Apply city filter
		if ($cityId = request('city')) {
			$query->where('city_id', $cityId);
		}

		// Apply neighborhood filter
		if ($neighborhoodId = request('neighborhood')) {
			$query->where('neighborhood_id', $neighborhoodId);
		}

		// Apply date filter
		if ($dateFrom = request('date_from')) {
			$dateType = request('date_type', 'created_at');
			$query->whereDate($dateType, '>=', $dateFrom);
		}
		if ($dateTo = request('date_to')) {
			$dateType = request('date_type', 'created_at');
			$query->whereDate($dateType, '<=', $dateTo);
		}

		// Apply search filter
		if ($search = request('search')) {
			$searchLower = strtolower(trim($search));
			$query->where(function ($q) use ($search, $searchLower, $statusMap) {
				if (array_key_exists($searchLower, $statusMap)) {
					$statusMap[$searchLower]($q);
				} else {
					$q->where('name', 'like', "%{$search}%")
						->orWhere('phone_no', 'like', "%{$search}%")
						->orWhere('email', 'like', "%{$search}%")
						->orWhereHas('Neighborhood', function ($subQ) use ($search) {
							$subQ->where('name', 'like', "%{$search}%")
								->orWhere('pincode', 'like', "%{$search}%");
						})
						->orWhereHas('City', function ($subQ) use ($search) {
							$subQ->where('name', 'like', "%{$search}%");
						})
						->orWhereHas('latestDevice', function ($subQ) use ($search) {
							$subQ->where('device_platform', 'like', "%{$search}%");
						});
				}
			});
		}

		$users = $query->orderBy('id', 'desc')->paginate(20);

		// Append search parameter to pagination links
		if (request('search')) {
			$users->appends(['search' => request('search')]);
		}

		// Also append status parameter if exists
		if (request('status')) {
			$users->appends(['status' => request('status')]);
		}

		if (request()->ajax()) {
			return view('admin.partials.members-list-table', compact('users'))->render();
		}

		return view('admin.members.index', compact('users'));
	}

	/**
	 * Get conversation history for a specific user
	 */
	public function getMemberConversations($userId)
	{
		try {
			// Log the request for debugging
			\Log::info('getMemberConversations called', [
				'user_id' => $userId,
				'ajax' => request()->ajax(),
				'url' => request()->fullUrl(),
				'method' => request()->method(),
				'headers' => request()->headers->all()
			]);

			// Check if user is authenticated
			if (!Auth::guard('admin')->check()) {
				\Log::error('Admin not authenticated');
				return response()->json([
					'success' => false,
					'error' => 'Authentication required'
				], 401);
			}

			$user = User::find($userId);

			if (!$user) {
				\Log::error('User not found', ['user_id' => $userId]);
				return response()->json([
					'success' => false,
					'error' => 'User not found'
				], 404);
			}

			// Check if conversations relationship exists
			if (!method_exists($user, 'conversations')) {
				\Log::error('Conversations relationship not found on User model');
				return response()->json([
					'success' => false,
					'error' => 'Conversations relationship not configured'
				], 500);
			}

			$conversations = $user->conversations()
				->with('admin')
				->latest()
				->paginate(20);

			\Log::info('Conversations found', ['count' => $conversations->count()]);

			$formatted = $conversations->map(function ($conv) {
				return [
					'id' => $conv->id,
					'message' => nl2br(e($conv->message)),
					'type' => $conv->type,
					'created_at' => $conv->formatted_created_at ?? $conv->created_at->format('d M Y, h:i A'),
					'admin_name' => $conv->admin->username ?? 'System',
					'attachments' => $conv->attachments
				];
			});

			return response()->json([
				'success' => true,
				'conversations' => $formatted,
				'has_more' => $conversations->hasMorePages()
			]);
		} catch (\Exception $e) {
			\Log::error('Error in getMemberConversations: ' . $e->getMessage(), [
				'file' => $e->getFile(),
				'line' => $e->getLine(),
				'trace' => $e->getTraceAsString()
			]);

			return response()->json([
				'success' => false,
				'error' => 'Server error: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * Store a new conversation message
	 * Renamed from store() to saveMemberConversation()
	 */
	public function saveMemberConversation(Request $request)
	{
		$request->validate([
			'user_id' => 'required|exists:users,id',
			'message' => 'required|string',
			'type' => 'required|in:text,note,call,email,whatsapp'
		]);

		$conversation = UserConversation::create([
			'user_id' => $request->user_id,
			'admin_id' => Auth::guard('admin')->id(),
			'message' => $request->message,
			'type' => $request->type,
			'attachments' => $request->attachments
		]);

		// Load the admin relationship for response
		$conversation->load('admin');

		if ($request->ajax()) {
			return response()->json([
				'success' => true,
				'conversation' => [
					'id' => $conversation->id,
					'message' => nl2br(e($conversation->message)),
					'type' => $conversation->type,
					'created_at' => $conversation->formatted_created_at,
					'admin_name' => $conversation->admin->username ?? 'You'
				]
			]);
		}
		
		$source = session('members_source');

		if ($conversation) {

			if ($source == 'members') {
				return redirect()->route('admin.members')
					->with('success','Conversation saved successfully');
			}

			return redirect()->route('admin.members_request')->with('success','Conversation saved successfully');
		}

		return redirect()->route('admin.members_request')->with('error','Conversation is not save');

		// return redirect()->route('admin.members_request')->with('success', 'Conversation saved successfully');
	}

	/**
	 * Get latest conversations for multiple users
	 * Renamed from getLatestForUsers() to fetchLatestMemberConversations()
	 */
	public function fetchLatestMemberConversations(Request $request)
	{
		$request->validate([
			'user_ids' => 'required|array',
			'user_ids.*' => 'exists:users,id'
		]);

		$userIds = $request->user_ids;

		$latest = UserConversation::whereIn('user_id', $userIds)
			->with('admin')
			->latestPerUser()
			->get()
			->keyBy('user_id');

		if ($request->ajax()) {
			return response()->json($latest);
		}

		return $latest;
	}

	/**
	 * Get conversation statistics
	 * New method for reporting
	 */
	public function getConversationStats(Request $request)
	{
		$query = UserConversation::query();

		// Apply date filters if provided
		if ($request->has('start_date')) {
			$query->whereDate('created_at', '>=', $request->start_date);
		}
		if ($request->has('end_date')) {
			$query->whereDate('created_at', '<=', $request->end_date);
		}

		// Stats by type
		$statsByType = (clone $query)
			->selectRaw('type, COUNT(*) as total')
			->groupBy('type')
			->get();

		// Stats by admin
		$statsByAdmin = (clone $query)
			->selectRaw('admin_id, COUNT(*) as total')
			->with('admin:id,username')
			->groupBy('admin_id')
			->get()
			->map(function ($item) {
				return [
					'admin_name' => $item->admin->username ?? 'Unknown',
					'total' => $item->total
				];
			});

		// Overall stats
		$overall = [
			'total_conversations' => $query->count(),
			'unique_users' => (clone $query)->distinct('user_id')->count('user_id'),
			'unique_admins' => (clone $query)->distinct('admin_id')->count('admin_id'),
			'last_7_days' => (clone $query)->whereDate('created_at', '>=', now()->subDays(7))->count(),
			'last_30_days' => (clone $query)->whereDate('created_at', '>=', now()->subDays(30))->count()
		];

		if ($request->ajax()) {
			return response()->json([
				'overall' => $overall,
				'by_type' => $statsByType,
				'by_admin' => $statsByAdmin
			]);
		}

		return view('admin.conversations.stats', compact('overall', 'statsByType', 'statsByAdmin'));
	}

	/**
	 * Delete a conversation
	 * New method for conversation management
	 */
	public function deleteMemberConversation($id)
	{
		$conversation = UserConversation::findOrFail($id);

		// Check permission - only allow if user is admin or conversation owner
		if (Auth::guard('admin')->id() != $conversation->admin_id) {
			if (request()->ajax()) {
				return response()->json(['error' => 'Unauthorized'], 403);
			}
			return redirect()->back()->with('error', 'You can only delete your own conversations');
		}

		$conversation->delete();

		if (request()->ajax()) {
			return response()->json(['success' => true]);
		}

		return redirect()->back()->with('success', 'Conversation deleted successfully');
	}

	//Pavan: fixed search by status name
	public function members_request()
	{
		// Remove the where('verified', 0) to include all users
		$query = User::with(
			'Neighborhood',
			'City',
			'latestDevice',
			'awaiting.awaitBy',
			'approval.verifiedBy',
			'currentLocation',
			'neighborhoodRequests',
			'holds',
			'latestConversation'
		);

		// Status mapping for search - make them MUTUALLY EXCLUSIVE
		$statusMap = [
			'pending' => function ($q) {
				$q->where('first_step', 1)
					->where('second_step', 1)
					->where('third_step', 1)
					->where('verified', 0)
					->where('unverified', 0)
					->where('status', 1)
					->where('hold_status', 0)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE ALL reachout users
			},
			'active' => function ($q) {
				$q->where('verified', 1)
					->where('status', 1)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE reachout users
			},
			'deactivated' => function ($q) {
				$q->where('status', 0)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE reachout users
			},
			'hold' => function ($q) {
				$q->where('hold_status', 1)
					->where('status', 1)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE reachout users
			},
			'awaited' => function ($q) {
				$q->where('unverified', 1)
					->where('status', 1)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE reachout users
			},
			'reachout' => function ($q) {
				// Show ALL users with reachout requests (any date)
				$q->whereHas('activeReachoutRequest')
					->where('status', 1);
			},
			'incomplete' => function ($q) {
				$q->where(function ($query) {
					$query->where('first_step', 0)
						->orWhere('second_step', 0)
						->orWhere('third_step', 0);
				})
					->where('verified', 0)
					->where('unverified', 0)
					->where('hold_status', 0)
					->where('status', 1)
					->whereDoesntHave('activeReachoutRequest'); // EXCLUDE reachout users
			}
		];

		// Get the search and status parameters
		$search = request('search');
		$status = request('status');

		// Start with base query
		$baseQuery = clone $query;

		// If search is provided
		if ($search) {
			$searchLower = strtolower(trim($search));

			// Check for partial status keyword matches
			$matchedStatus = null;
			foreach (array_keys($statusMap) as $statusKey) {
				if (strpos($statusKey, $searchLower) !== false) {
					$matchedStatus = $statusKey;
					break;
				}
			}

			// If search term is a status keyword
			if ($matchedStatus) {
				// Apply ONLY that status filter (clean query)
				$statusMap[$matchedStatus]($query);
			} else {
				// Regular search - check if we have status filter from dropdown
				if ($status && array_key_exists($status, $statusMap)) {
					// Apply dropdown status filter first
					$statusMap[$status]($query);
				} else {
					// No dropdown status, show only unverified by default
					$query->where('verified', 0);
				}

				// Then apply the text search
				$query->where(function ($q) use ($search) {
					$searchLower = strtolower(trim($search));
					
					$q->where('name', 'like', "%{$search}%")
						->orWhere('phone_no', 'like', "%{$search}%")
						->orWhere('email', 'like', "%{$search}%")
						->orWhereHas('Neighborhood', function ($subQ) use ($search) {
							$subQ->where('name', 'like', "%{$search}%")
								->orWhere('pincode', 'like', "%{$search}%");
						})
						->orWhereHas('City', function ($subQ) use ($search) {
							$subQ->where('name', 'like', "%{$search}%");
						})
						->orWhereHas('latestDevice', function ($subQ) use ($search) {
							$subQ->where('device_platform', 'like', "%{$search}%");
						})
						// Add search for From Location (currentLocation)
						->orWhereHas('currentLocation', function ($subQ) use ($search) {
							$subQ->where('address', 'like', "%{$search}%");
						})
						// Add search for For Location (neighborhoodRequests area)
						->orWhereHas('neighborhoodRequests', function ($subQ) use ($search) {
							$subQ->where('area', 'like', "%{$search}%")
								->where('autosearch', 0); // Only show manual entries where autosearch is 0
						})
						// Also search in activeReachoutRequest for For Location
						->orWhereHas('activeReachoutRequest', function ($subQ) use ($search) {
							$subQ->where('area', 'like', "%{$search}%");
						})
						// Search for Location Service status (ON/OFF)
						->orWhere(function ($subQ) use ($searchLower) {
							if ($searchLower === 'on') {
								$subQ->whereHas('currentLocation', function ($locQ) {
									$locQ->whereNotNull('latitude')
										->whereNotNull('longitude');
								});
							} elseif ($searchLower === 'off') {
								$subQ->where(function($q) {
									$q->whereDoesntHave('currentLocation')
										->orWhereHas('currentLocation', function ($locQ) {
											$locQ->whereNull('latitude')
												->orWhereNull('longitude');
										});
								});
							}
						})
						// Search for Doc Status (uploaded/later)
						->orWhere(function ($subQ) use ($searchLower) {
							if (strpos($searchLower, 'upload') !== false || strpos($searchLower, 'doc') !== false) {
								$subQ->where('doc_status', 1);
							} elseif (strpos($searchLower, 'later') !== false || strpos($searchLower, 'do') !== false) {
								$subQ->where('doc_status', 0);
							}
						});
				});
			}
		} else {
			// No search, check dropdown status
			if ($status && array_key_exists($status, $statusMap)) {
				$statusMap[$status]($query);
			} else {
				// Default: show only unverified
				$query->where('verified', 0);
			}
		}

		$users = $query
			->withCount(['conversations as total_conversations'])
			->orderByRaw('COALESCE(user_updated_at, updated_at) DESC')
			->paginate(20)
			->withQueryString();

		if (request()->ajax()) {
			return view('admin.partials.members-request-list-table', compact('users'))->render();
		}

		return view('admin.members.request', compact('users'));
	}
	
	public function members_reachout()
	{
		$query = User::whereHas('activeReachoutRequest') // only users with reachout request
			->with(['City', 'Neighborhood', 'latestDevice', 'activeReachoutRequest', 'neighborhoodRequests']);

		if ($search = request('search')) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
					->orWhere('phone_no', 'like', "%{$search}%")
					->orWhereHas('Neighborhood', function ($q) use ($search) {
						$q->where('name', 'like', "%{$search}%")
							->orWhere('pincode', 'like', "%{$search}%");
					})
					->orWhereHas('City', function ($q) use ($search) {
						$q->where('name', 'like', "%{$search}%");
					})
					->orWhereHas('latestDevice', function ($q) use ($search) {
						$q->where('device_platform', 'like', "%{$search}%");
					})
					// Search in UserNeighborhoodRequest fields
					->orWhereHas('neighborhoodRequests', function ($q) use ($search) {
						$q->where('area', 'like', "%{$search}%")
							->orWhere('nbd_address', 'like', "%{$search}%")
							->orWhere('address', 'like', "%{$search}%");
					});
			});
		}

		$users = $query->orderBy('id', 'desc')->paginate(10);

		foreach ($users as $user) {
			$avail_neighbourhood = "N/A";
			$neigh_avail = null;

			if ($user->activeReachoutRequest && $user->activeReachoutRequest->area) {
				$neigh_avail = Neighborhood::where('name', $user->activeReachoutRequest->area)
				->where('city_id', $user->activeReachoutRequest->city_id)
				->first();
				if ($neigh_avail) {
					$avail_neighbourhood = $neigh_avail->name;
				}
			}

			$user->available_neighbourhood = $avail_neighbourhood;
			if ($neigh_avail) {
				$user->neigh_avail_id = $neigh_avail->id;
			}
		}

		if (request()->ajax()) {
			return view('admin.partials.members-reachout-list-table', compact('users'))->render();
		}

		return view('admin.members.reachout', compact('users'));
	}

	// public function member_details_new(Request $request, $id)
	// {
	//     // Load user with relationships
	//     $user = User::with([
	//         'Neighborhood.defaultNearbyNeighborhoods',
	//         'City',
	//         'approval',
	//         'nearbyNeighborhoods.neighborhood',
	//         'latestDevice',
	//         'awaiting',
	//         'holds'
	//     ])->findOrFail($id);

	//     $awaitMessages = AwaitMsg::orderBy('created_at', 'desc')->get();

	//     // Default radius 5 km
	//     $radius = 5.0;
	//     $lati = $user->Neighborhood->latitude;
	//     $longi = $user->Neighborhood->longitude;

	//     // Nearby neighborhoods within 5 km
	//     $neighborhoods = Neighborhood::select('*')
	//         ->selectRaw(
	//             '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) 
	//         * cos(radians(longitude) - radians(?)) + sin(radians(?)) 
	//         * sin(radians(latitude)))) AS distance',
	//             [$lati, $longi, $lati]
	//         )
	//         ->having('distance', '<=', $radius)
	//         ->where('id', '!=', $user->Neighborhood->id) // exclude current
	//         ->orderBy('distance', 'asc')
	//         ->get();

	//     return view('admin.members.details', compact('user', 'awaitMessages', 'neighborhoods'));
	// }

	public function member_details(Request $request, $id)
	{
		// Store the source and page parameter for redirect after actions
		if ($request->has('from')) {
			$source = $request->from;
			session(['members_source' => $source]);
			
			// Build return URL with page parameter if present
			if ($source == 'members') {
				$returnUrl = route('admin.members');
			} else {
				$returnUrl = route('admin.members_request');
			}
			
			// Add page parameter if present
			if ($request->has('page')) {
				$returnUrl .= '?page=' . $request->page;
			}
			
			session(['members_return_url' => $returnUrl]);
		} elseif (!session()->has('members_source')) {
			// Default to members_request if no source is set
			session(['members_source' => 'members_request']);
			session(['members_return_url' => route('admin.members_request')]);
		}
		try {
			// Load user with relationships
			$user = User::with([
				'Neighborhood.defaultNearbyNeighborhoods',
				'Neighborhood.city',
				'Neighborhood.state',
				'Neighborhood.country',
				'City',
				'approval',
				'nearbyNeighborhoods.neighborhood',
				'latestDevice',
				'awaiting',
				'holds',
				'latestHold',
				'currentLocation',
				'interests',
				'professions',
				'reasons',
				'forlocation',
				'activeReachoutRequest',
				'neighborhoodRequests',
				'posts.comments',
				'groups',
				'markets',
				'businesses',
				'businessRatings',
				'businessReviews',
				'events',
				'polls',
				'markets',
				'devices',
				'awaitHistories',
				'referralUsedFor.referrerUser',
				'userLog'
			])->findOrFail($id);

			// CLEAN THE ADDRESS TEXT AND DOC TEXT BEFORE ANY dd() or return
			if (!empty($user->address_text)) {
				$user->address_text = $this->cleanTextForJavaScript($user->address_text);
			}

			if (!empty($user->doc_text)) {
				$user->doc_text = $this->cleanTextForJavaScript($user->doc_text);
			}

			// Also clean other text fields that might contain special characters
			if (!empty($user->text_name)) {
				$user->text_name = $this->cleanTextForJavaScript($user->text_name);
			}

			if (!empty($user->text_dob)) {
				$user->text_dob = $this->cleanTextForJavaScript($user->text_dob);
			}
			
			// FIX: Clean double-encoded JSON fields that cause serialization errors
			// These fields are cast as 'json' in the model but contain double-encoded strings in DB
			$jsonFields = ['passport', 'aadhar', 'voter_id', 'driving_license', 'rent_docs'];
			foreach ($jsonFields as $field) {
				$value = $user->getAttributes()[$field] ?? null;
				if (is_string($value)) {
					// Remove double encoding: ""[]"" -> []
					if (preg_match('/^""(.*)""$/', $value)) {
						$value = preg_replace('/^""(.*)""$/', '$1', $value);
					}
					// Remove single encoding and unescape: "[]" -> []
					if (preg_match('/^"(.*)"$/', $value)) {
						$value = preg_replace('/^"(.*)"$/', '$1', $value);
						$value = str_replace(['\\"', '\\/'], ['"', '/'], $value);
					}
					// Now decode the cleaned JSON
					$decoded = json_decode($value, true);
					if (json_last_error() === JSON_ERROR_NONE) {
						$user->setAttribute($field, $decoded);
					} else {
						// If still can't decode, set to empty array
						$user->setAttribute($field, []);
					}
				}
			}

			// Now you can dd() to check the cleaned data
			// dd($user); // Uncomment to check the cleaned data

			$postcomment = comment::where('user_id', $id)->count();
			$eventjoined = EventJoin::where('user_id', $id)->count();
			$eventcomment = EventComment::where('user_id', $id)->count();
			$polevoted = PollVote::where('user_id', $id)->count();
			$groupjoined = GroupUser::where('user_id', $id)->count();
			$businessrating = BusinessRating::where('user_id', $id)->count();
			$businessreview = BusinessReview::where('user_id', $id)->count();

			$universalData = [
				'await_histories' => $user->awaitHistories->map(function ($history) {
					return [
						'id' => $history->id,
						'awaited_by' => $history->awaitedBy?->username ?? 'Unknown',
						'custom_msg' => $history->custom_msg,
						'created' => optional($history->created_at)->format('d M Y H:i:s'),
					];
				}),
				'posts' => $user->posts->map(function ($p) {
					return [
						'id' => $p->id,
						'title' => $p->message,
						'neighbourhood' => $p->neighborhood->name,
						'created' => optional($p->created_at)->format('d M Y'),
						'action' => route('getpostsDetails', $p->id),
					];
				}),
				'groups' => $user->groups->map(function ($g) {
					return [
						'id' => $g->id,
						'title' => $g->name,
						'neighbourhood' => $g->neighborhood->name,
						'created' => optional($g->created_at)->format('d M Y'),
						'action' => route('group.view', $g->id),
					];
				}),
				'polls' => $user->polls->map(function ($pl) {
					return [
						'id' => $pl->id,
						'title' => $pl->title,
						'neighbourhood' => $pl->neighborhood->name,
						'created' => optional($pl->created_at)->format('d M Y'),
						'action' => route('admin.poll.view', $pl->id),
					];
				}),
				'events' => $user->events->map(function ($pl) {
					return [
						'id' => $pl->id,
						'title' => $pl->title,
						'neighbourhood' => $pl->neighborhood->name,
						'created' => optional($pl->created_at)->format('d M Y'),
						'action' => route('admin.events.show', $pl->id),
					];
				}),
				'businesses' => $user->businesses->map(function ($pl) {
					return [
						'id' => $pl->id,
						'title' => $pl->name,
						'neighbourhood' => $pl->neighborhood->name,
						'created' => optional($pl->created_at)->format('d M Y'),
						'action' => route('business.view', $pl->id),
					];
				}),
				'markets' => $user->markets->map(function ($pl) {
					return [
						'id' => $pl->id,
						'title' => $pl->p_title,
						'neighbourhood' => $pl->neighborhood->name,
						'created' => optional($pl->created_at)->format('d M Y'),
						'action' => route('admin.marketplace.products.view', $pl->id),
					];
				}),
				'post_comments' => Comment::where('user_id', $id)->with('post.neighborhood')->get()->map(function ($c) {
					return [
						'id' => $c->id,
						'title' => $c->message,
						'neighbourhood' => optional($c->post->neighborhood)->name,
						'created' => optional($c->created_at)->format('d M Y'),
						'action' => route('getpostsDetails', $c->post_id),
					];
				}),
				'event_comments' => EventComment::where('user_id', $id)->with('event.neighborhood')->get()->map(function ($ec) {
					return [
						'id' => $ec->id,
						'title' => $ec->comment,
						'neighbourhood' => optional($ec->event->neighborhood)->name,
						'created' => optional($ec->created_at)->format('d M Y'),
						'action' => route('admin.events.show', $ec->event_id),
					];
				}),
				'event_joins' => EventJoin::where('user_id', $id)->with('event.neighborhood')->get()->map(function ($ej) {
					return [
						'id' => $ej->id,
						'title' => $ej->event->title,
						'neighbourhood' => optional($ej->event->neighborhood)->name,
						'created' => optional($ej->created_at)->format('d M Y'),
						'action' => route('admin.events.show', $ej->event_id),
					];
				}),
				'business_reviews' => BusinessReview::where('user_id', $id)->with('business.neighborhood')->get()->map(function ($br) {
					return [
						'id' => $br->id,
						'title' => $br->review,
						'neighbourhood' => optional($br->business->neighborhood)->name,
						'created' => optional($br->created_at)->format('d M Y'),
						'action' => route('business.view', $br->business_id),
					];
				}),
				'business_ratings' => BusinessRating::where('user_id', $id)->with('business.neighborhood')->get()->map(function ($br) {
					return [
						'id' => $br->id,
						'title' => $br->rating_value,
						'neighbourhood' => optional($br->business->neighborhood)->name,
						'created' => optional($br->created_at)->format('d M Y'),
						'action' => route('business.view', $br->business_id),
					];
				}),
				'group_joins' => GroupUser::where('user_id', $id)
					->with('group.neighborhood')
					->get()
					->map(function ($gj) {
						return [
							'id' => $gj->id,
							'title' => $gj->group->name,
							'neighbourhood' => optional($gj->group->neighborhood)->name,
							'created' => optional($gj->created_at)->format('d M Y'),
							'action' => route('group.view', $gj->group_id),
						];
					}),
				'poll_votes' => PollVote::where('user_id', $id)
					->with('poll.neighborhood')
					->get()
					->map(function ($pj) {
						return [
							'id' => $pj->id,
							'title' => $pj->poll->title,
							'neighbourhood' => optional($pj->poll->neighborhood)->name,
							'created' => optional($pj->created_at)->format('d M Y'),
							'action' => route('admin.poll.view', $pj->poll_id),
						];
					}),
			];

			$awaitMessages = AwaitMsg::get();
			$neighborhoodCityId = $user->Neighborhood->city_id ?? $user->city_id;

			// $neighborhoods = Neighborhood::where('status', 1)
				// ->where('city_id', $neighborhoodCityId)
				// ->orderByRaw('
					// CASE 
						// WHEN name LIKE "Sector %" 
						// THEN 
							// CASE 
								// WHEN name LIKE "%Dwarka" THEN "S_Dwarka"
								// WHEN name LIKE "%Rohini" THEN "S_Rohini"
								// ELSE name
							// END
						// ELSE name 
					// END ASC,
					// CASE 
						// WHEN name LIKE "Sector %" 
						// THEN LPAD(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(name, " ", 2), " ", -1) AS UNSIGNED), 5, "0")
						// ELSE "" 
					// END ASC
				// ')
				// ->get();
			$neighborhoods = Neighborhood::where('status', 1)
				->where('city_id', $neighborhoodCityId)
				->orderByRaw('
					CASE 
						WHEN name REGEXP "^[0-9]" THEN 0
						WHEN name REGEXP "^[A-Za-z]" THEN 1
						ELSE 2
					END,
					CASE 
						WHEN name REGEXP "^[0-9]" THEN CAST(name AS UNSIGNED)
						ELSE 0
					END,
					name ASC
				')
				->get();

			// Get current neighborhood data with proper error handling
			$currentNeighborhood = $user->Neighborhood;
			$mapData = null;

			if ($currentNeighborhood) {
				if ($currentNeighborhood->latitude && $currentNeighborhood->longitude) {
					$mapData = [
						'neighborhood_id' => $currentNeighborhood->id,
						'latitude' => (float) $currentNeighborhood->latitude,
						'longitude' => (float) $currentNeighborhood->longitude,
						'primary_radius' => $currentNeighborhood->primary_radius ?? 5,
						'name' => $currentNeighborhood->name,
						'area' => $currentNeighborhood->area,
						'city' => optional($currentNeighborhood->city)->name,
						'state' => optional($currentNeighborhood->state)->name,
						'country' => optional($currentNeighborhood->country)->name
					];
				}
			}

			// Get neighborhood request data
			$requestLocationData = null;

			// Check for reachout request first (priority 1)
			$reachoutRequest = $user->activeReachoutRequest;
			if ($reachoutRequest && $reachoutRequest->latitude && $reachoutRequest->longitude) {
				$requestLocationData = $this->prepareNeighborhoodRequestData($reachoutRequest);
			}
			// Then check for current location request (priority 2)
			elseif ($user->forlocation && $user->forlocation->latitude && $user->forlocation->longitude) {
				$requestLocationData = $this->prepareNeighborhoodRequestData($user->forlocation);
			}
			// Finally, check any neighborhood request (priority 3)
			elseif ($user->neighborhoodRequests && $user->neighborhoodRequests->latitude && $user->neighborhoodRequests->longitude) {
				$requestLocationData = $this->prepareNeighborhoodRequestData($user->neighborhoodRequests);
			}
			
			// Get document address coordinates
			$documentAddressCoordinates = ['latitude' => null, 'longitude' => null];
			if (!empty($user->address_text)) {
				$geocoded = $this->geocodeAddress($user->address_text);
				if ($geocoded) {
					$documentAddressCoordinates = [
						'latitude' => $geocoded['lat'],
						'longitude' => $geocoded['lng']
					];
				}
			}

			return view('admin.members.details_new', compact(
				'user',
				'awaitMessages',
				'neighborhoods',
				'universalData',
				'postcomment',
				'eventjoined',
				'eventcomment',
				'polevoted',
				'groupjoined',
				'businessrating',
				'businessreview',
				'mapData',
				'requestLocationData',
				'documentAddressCoordinates'
			));
		} catch (\Exception $e) {
			\Log::error('Error in member_details method: ' . $e->getMessage());
			\Log::error('Stack trace: ' . $e->getTraceAsString());

			// Return error response
			return back()->with('error', 'Error loading member details: ' . $e->getMessage());
		}
	}

	/**
	 * Clean text by removing special characters and normalizing format for JavaScript
	 */
	private function cleanTextForJavaScript($text)
	{
		if (empty($text)) {
			return $text;
		}

		// Convert to string if it's not already
		$text = (string) $text;

		// Trim whitespace
		$text = trim($text);

		// Remove control characters
		$text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

		// Replace special characters with their ASCII equivalents
		$specialChars = [
			'é' => 'e',
			'è' => 'e',
			'ê' => 'e',
			'ë' => 'e',
			'á' => 'a',
			'à' => 'a',
			'â' => 'a',
			'ä' => 'a',
			'ã' => 'a',
			'å' => 'a',
			'í' => 'i',
			'ì' => 'i',
			'î' => 'i',
			'ï' => 'i',
			'ó' => 'o',
			'ò' => 'o',
			'ô' => 'o',
			'ö' => 'o',
			'õ' => 'o',
			'ø' => 'o',
			'ú' => 'u',
			'ù' => 'u',
			'û' => 'u',
			'ü' => 'u',
			'ý' => 'y',
			'ÿ' => 'y',
			'ç' => 'c',
			'ñ' => 'n',
			'ß' => 'ss',
			'æ' => 'ae',
			'œ' => 'oe',
		];

		$text = strtr($text, $specialChars);

		// Normalize line breaks - IMPORTANT: Keep as actual line breaks, not escaped
		$text = str_replace("\r\n", "\n", $text);
		$text = str_replace("\r", "\n", $text);

		// Remove multiple consecutive line breaks
		$text = preg_replace("/\n\s*\n/", "\n", $text);

		// Remove spaces at beginning and end of each line
		$lines = explode("\n", $text);
		$lines = array_map('trim', $lines);
		$text = implode("\n", $lines);

		// Remove empty lines
		$text = preg_replace("/^\n+|\n+$/", '', $text);

		return $text;
	}

	// Helper method to prepare neighborhood request data
	private function prepareNeighborhoodRequestData($neighborhoodRequest)
	{
		// Get full address from coordinates using reverse geocoding
		$fullAddress = $this->getAddressFromCoordinates(
			$neighborhoodRequest->latitude,
			$neighborhoodRequest->longitude
		);

		return [
			'latitude' => (float) $neighborhoodRequest->latitude,
			'longitude' => (float) $neighborhoodRequest->longitude,
			'address' => $fullAddress ?? $neighborhoodRequest->address, // Use geocoded address or stored one
			'nbd_address' => $neighborhoodRequest->nbd_address,
			'area' => $neighborhoodRequest->area,
			'city' => optional($neighborhoodRequest->city)->name,
			'state' => optional($neighborhoodRequest->state)->name,
			'country' => optional($neighborhoodRequest->country)->name,
			'pincode' => $neighborhoodRequest->pincode,
			'reachout' => (bool) $neighborhoodRequest->reachout,
			'autosearch' => (bool) $neighborhoodRequest->autosearch,
			'remarks' => $neighborhoodRequest->remarks,
			'created_at' => $neighborhoodRequest->created_at->format('d M Y, h:i A'),
			'request_type' => $neighborhoodRequest->reachout ? 'Reachout Request' : 'Location Request'
		];
	}

	// Method to get address from coordinates using Google Maps API
	private function getAddressFromCoordinates($latitude, $longitude)
	{
		if (!$latitude || !$longitude) {
			return null;
		}

		try {
			$apiKey = config('services.google_maps.key');

			if (!$apiKey) {
				return null;
			}

			$url = "https://maps.googleapis.com/maps/api/geocode/json";

			$response = Http::get($url, [
				'latlng' => "{$latitude},{$longitude}",
				'key' => $apiKey
			]);

			$data = $response->json();

			if ($data['status'] === 'OK' && !empty($data['results'][0])) {
				return $data['results'][0]['formatted_address'];
			}

			return null;
		} catch (\Exception $e) {
			\Log::error('Reverse geocoding failed: ' . $e->getMessage());
			return null;
		}
	}


	public function neighbouhood_ajax(Request $request)
	{
		$request->validate([
			'n_id' => 'required|exists:neighborhoods,id',
			'user_id' => 'required|exists:users,id',
		]);

		$n_id = $request->input('n_id');

		// Load neighborhood with its default nearby neighborhoods and include member counts
		$neigh = Neighborhood::with(['defaultNearbyNeighborhoods.defaultNearby'])
			->findOrFail($n_id);

		// Transform the nearby neighborhoods to include member counts
		$nearbyWithCounts = $neigh->defaultNearbyNeighborhoods->map(function ($nearby) {
			$neighborhood = $nearby->defaultNearby;

			// Calculate member counts directly
			$memberCount = $neighborhood ? User::where('neighborhood_id', $neighborhood->id)->count() : 0;
			$verifiedCount = $neighborhood ? User::where('neighborhood_id', $neighborhood->id)
				->where('verified', 1)
				->count() : 0;

			return [
				'id' => $nearby->id,
				'neighborhood_id' => $nearby->neighborhood_id,
				'default_nearby_neighborhood_id' => $nearby->default_nearby_neighborhood_id,
				'default_nearby' => $neighborhood ? [
					'id' => $neighborhood->id,
					'name' => $neighborhood->name,
					'latitude' => $neighborhood->latitude,
					'longitude' => $neighborhood->longitude,
					'primary_radius' => $neighborhood->primary_radius,
					'area' => $neighborhood->area,
					'member_count' => $memberCount,
					'verified_count' => $verifiedCount
				] : null,
				'nearby_member_count' => $memberCount,
				'nearby_verified_users_count' => $verifiedCount,
			];
		});

		return response()->json([
			'neighborhood' => $neigh,
			'nearby' => $nearbyWithCounts
		]);
	}

	public function neighbouhood_ajax_store(Request $request)
	{
		$request->validate([
			'neighborhood_id' => 'required|exists:neighborhoods,id',
			'user_id' => 'required|exists:users,id',
		]);
		$n_id = $request->input('neighborhood_id');
		$neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);
		$user = User::find($request->input('user_id'));

		$denearby = $neigh->defaultNearbyNeighborhoods;

		// dd($denearby);


		$user->neighborhood_id  = $n_id;
		$user->save();

		NearbyNeighborhood::where('user_id', $user->id)->delete();


		foreach ($denearby as $dby) {
			NearbyNeighborhood::create([
				'user_id' => $user->id,
				'neighborhood_id' => $dby->default_nearby_neighborhood_id,
				'status' => 1
			]);
		}

		return redirect()->back()->with('success', 'User Neighbourhood and nearby neighbourhood updated successfully');
	}

	/**
	 * NEW METHOD: Get neighborhoods near specified coordinates
	 */
	public function getNearbyFromCoordinates(Request $request)
	{
		try {
			$request->validate([
				'latitude' => 'required|numeric',
				'longitude' => 'required|numeric',
				'radius' => 'required|numeric|min:1|max:100',
				'exclude_neighborhood_id' => 'nullable|exists:neighborhoods,id',
				'user_id' => 'required|exists:users,id'
			]);

			$lat = $request->input('latitude');
			$lng = $request->input('longitude');
			$radius = $request->input('radius'); // in kilometers
			$excludeId = $request->input('exclude_neighborhood_id');

			// Get all active neighborhoods
			$neighborhoods = Neighborhood::where('status', 1)
				->whereNotNull('latitude')
				->whereNotNull('longitude')
				->when($excludeId, function ($query) use ($excludeId) {
					return $query->where('id', '!=', $excludeId);
				})
				->get();

			$nearbyNeighborhoods = [];

			foreach ($neighborhoods as $neighborhood) {
				$distance = $this->calculateDistance(
					$lat,
					$lng,
					$neighborhood->latitude,
					$neighborhood->longitude
				);

				// If within specified radius
				if ($distance <= $radius) {
					$nearbyNeighborhoods[] = [
						'id' => $neighborhood->id,
						'name' => $neighborhood->name,
						'latitude' => $neighborhood->latitude,
						'longitude' => $neighborhood->longitude,
						'primary_radius' => $neighborhood->primary_radius ?? 5,
						'area' => $neighborhood->area,
						'distance' => round($distance, 2),
						'member_count' => User::where('neighborhood_id', $neighborhood->id)->count(),
						'verified_count' => User::where('neighborhood_id', $neighborhood->id)
							->where('verified', 1)
							->count()
					];
				}
			}

			// Sort by distance
			usort($nearbyNeighborhoods, function ($a, $b) {
				return $a['distance'] <=> $b['distance'];
			});

			return response()->json([
				'success' => true,
				'neighborhoods' => $nearbyNeighborhoods,
				'total' => count($nearbyNeighborhoods),
				'center' => [
					'lat' => $lat,
					'lng' => $lng,
					'radius' => $radius
				]
			]);
		} catch (\Exception $e) {
			\Log::error('Error in getNearbyFromCoordinates: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Error loading nearby neighborhoods: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * NEW METHOD: Check if document address matches any neighborhood
	 */
	public function checkAddressMatch(Request $request)
	{
		try {
			$request->validate([
				'address' => 'required|string',
				'user_id' => 'required|exists:users,id',
				'neighborhood_id' => 'nullable|exists:neighborhoods,id'
			]);

			$address = $request->input('address');
			$userId = $request->input('user_id');
			$currentNeighborhoodId = $request->input('neighborhood_id');

			// Get all active neighborhoods with their coordinates
			$neighborhoods = Neighborhood::where('status', 1)
				->whereNotNull('latitude')
				->whereNotNull('longitude')
				->get();

			if ($neighborhoods->isEmpty()) {
				return response()->json([
					'success' => true,
					'match' => false,
					'message' => 'No neighborhoods with coordinates found',
					'matched_neighborhoods' => []
				]);
			}

			// Geocode the document address to get coordinates
			$coordinates = $this->geocodeAddress($address);

			if (!$coordinates) {
				return response()->json([
					'success' => true,
					'match' => false,
					'message' => 'Could not geocode the address',
					'matched_neighborhoods' => []
				]);
			}

			$matchedNeighborhoods = [];
			$potentialNeighborhoods = [];

			// Check each neighborhood
			foreach ($neighborhoods as $neighborhood) {
				$distance = $this->calculateDistance(
					$coordinates['lat'],
					$coordinates['lng'],
					$neighborhood->latitude,
					$neighborhood->longitude
				);

				$radiusKm = $neighborhood->primary_radius ?? 5;

				// If within radius, it's a match
				if ($distance <= $radiusKm) {
					$matchedNeighborhoods[] = [
						'id' => $neighborhood->id,
						'name' => $neighborhood->name,
						'distance' => round($distance, 2),
						'radius' => $radiusKm,
						'is_current' => ($neighborhood->id == $currentNeighborhoodId)
					];
				}
				// If within 2x radius, it's a potential match
				elseif ($distance <= ($radiusKm * 2)) {
					$potentialNeighborhoods[] = [
						'id' => $neighborhood->id,
						'name' => $neighborhood->name,
						'distance' => round($distance, 2),
						'radius' => $radiusKm
					];
				}
			}

			// Sort matches by distance
			usort($matchedNeighborhoods, function ($a, $b) {
				return $a['distance'] <=> $b['distance'];
			});

			// Update user's match_ocr_status if there's a match
			if (!empty($matchedNeighborhoods)) {
				$user = User::find($userId);
				if ($user) {
					$user->match_ocr_status = true;
					$user->save();
				}
			}

			return response()->json([
				'success' => true,
				'match' => !empty($matchedNeighborhoods),
				'matched_neighborhoods' => $matchedNeighborhoods,
				'potential_neighborhoods' => array_slice($potentialNeighborhoods, 0, 5), // Limit to 5
				'document_coordinates' => $coordinates
			]);
		} catch (\Exception $e) {
			\Log::error('Error in checkAddressMatch: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Error checking address match: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * NEW METHOD: Load neighborhoods within circle radius
	 */
	public function loadCircleNeighborhoods(Request $request)
	{
		try {
			$request->validate([
				'user_id' => 'required|exists:users,id',
				'latitude' => 'required|numeric',
				'longitude' => 'required|numeric',
				'radius' => 'required|numeric|min:1|max:100'
			]);

			$userId = $request->input('user_id');
			$lat = $request->input('latitude');
			$lng = $request->input('longitude');
			$radius = $request->input('radius'); // in kilometers

			// Get all active neighborhoods except the user's current one
			$user = User::find($userId);
			$currentNeighborhoodId = $user->neighborhood_id;

			$neighborhoods = Neighborhood::where('status', 1)
				->whereNotNull('latitude')
				->whereNotNull('longitude')
				->when($currentNeighborhoodId, function ($query) use ($currentNeighborhoodId) {
					return $query->where('id', '!=', $currentNeighborhoodId);
				})
				->get();

			$circleNeighborhoods = [];

			foreach ($neighborhoods as $neighborhood) {
				$distance = $this->calculateDistance(
					$lat,
					$lng,
					$neighborhood->latitude,
					$neighborhood->longitude
				);

				// If within the specified radius
				if ($distance <= $radius) {
					$circleNeighborhoods[] = [
						'id' => $neighborhood->id,
						'name' => $neighborhood->name,
						'latitude' => $neighborhood->latitude,
						'longitude' => $neighborhood->longitude,
						'primary_radius' => $neighborhood->primary_radius ?? 5,
						'area' => $neighborhood->area,
						'distance' => round($distance, 2),
						'member_count' => User::where('neighborhood_id', $neighborhood->id)->count(),
						'verified_count' => User::where('neighborhood_id', $neighborhood->id)
							->where('verified', 1)
							->count()
					];
				}
			}

			// Sort by distance
			usort($circleNeighborhoods, function ($a, $b) {
				return $a['distance'] <=> $b['distance'];
			});

			return response()->json([
				'success' => true,
				'neighborhoods' => $circleNeighborhoods,
				'total' => count($circleNeighborhoods),
				'center' => [
					'lat' => $lat,
					'lng' => $lng,
					'radius' => $radius
				]
			]);
		} catch (\Exception $e) {
			\Log::error('Error in loadCircleNeighborhoods: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Error loading circle neighborhoods: ' . $e->getMessage()
			], 500);
		}
	}

	/**
	 * Helper method: Geocode address using Google Maps API
	 */
	private function geocodeAddress($address)
	{
		try {
			$apiKey = config('services.google_maps.key');

			if (!$apiKey) {
				\Log::error('Google Maps API key not found');
				return null;
			}

			$url = "https://maps.googleapis.com/maps/api/geocode/json";

			$response = \Illuminate\Support\Facades\Http::get($url, [
				'address' => $address,
				'key' => $apiKey
			]);

			$data = $response->json();

			if ($data['status'] === 'OK' && !empty($data['results'][0])) {
				$location = $data['results'][0]['geometry']['location'];
				return [
					'lat' => $location['lat'],
					'lng' => $location['lng'],
					'formatted_address' => $data['results'][0]['formatted_address']
				];
			}

			\Log::warning('Geocoding failed for address: ' . $address, ['status' => $data['status']]);
			return null;
		} catch (\Exception $e) {
			\Log::error('Geocoding error: ' . $e->getMessage());
			return null;
		}
	}

	/**
	 * Helper method: Calculate distance between two coordinates using Haversine formula
	 */
	private function calculateDistance($lat1, $lon1, $lat2, $lon2)
	{
		if (!$lat1 || !$lon1 || !$lat2 || !$lon2) {
			return PHP_INT_MAX; // Return large number if coordinates missing
		}

		$earthRadius = 6371; // Radius of the earth in km

		$latDelta = deg2rad($lat2 - $lat1);
		$lonDelta = deg2rad($lon2 - $lon1);

		$a = sin($latDelta / 2) * sin($latDelta / 2) +
			cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
			sin($lonDelta / 2) * sin($lonDelta / 2);

		$c = 2 * atan2(sqrt($a), sqrt(1 - $a));

		return $earthRadius * $c; // Distance in km
	}

	public function showReachout($id)
	{
		$user = User::with([
			'City',
			'Neighborhood',
			'activeReachoutRequest',
			'neighborhoodRequests',
			'currentLocation'
		])->findOrFail($id);

		$city_id = $user->neighborhoodRequests->city_id ?? $user->currentLocation->city_id ?? $user->city_id;
		
		// exclude id=0 and order by name ascending
		$neighbourhoods = Neighborhood::where('id', '!=', 0)
			->where('status', 1)
			->where('city_id', $city_id)
			->orderBy('name', 'asc')
			->get();

		return view('admin.members.reachout_show', compact('user', 'neighbourhoods'));
	}

	//Pavan: add features to updatd dob and fixed redirect as per pro
	public function MemberEdit(Request $request)
	{
		$id = $request->input('user_id');

		// Force JSON response for this endpoint
		$request->headers->set('Accept', 'application/json');

		$validator = Validator::make($request->all(), [
			'user_id'  => 'required|exists:users,id',
			'name'     => 'nullable|string|max:100',
			'email'    => [
				'nullable',
				'email',
				'max:100',
				Rule::unique('users', 'email')->ignore($id),
			],
			'phone_no' => [
				'nullable',
				'string',
				'max:20',
				Rule::unique('users', 'phone_no')->ignore($id),
			],
			'dob'      => 'nullable|date|before:today',
			'address_text' => 'nullable|string|max:5000'
		], [
			'name.string'      => 'Name must be a valid text.',
			'name.max'         => 'Name cannot exceed 100 characters.',
			'email.email'      => 'Please enter a valid email address.',
			'email.max'        => 'Email cannot exceed 100 characters.',
			'email.unique'     => 'This email is already registered.',
			'phone_no.string'  => 'Phone number must be valid.',
			'phone_no.max'     => 'Phone number cannot exceed 20 characters.',
			'phone_no.unique'  => 'This phone number is already registered.',
			'dob.date'         => 'Date of Birth must be a valid date.',
			'dob.before'       => 'Date of Birth must be in the past.',
			'address_text.max' => 'Address cannot exceed 5000 characters.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'message' => $validator->errors()->first(),
				'errors' => $validator->errors()
			], 422);
		}

		// Block admin users
		if (in_array($id, [1, 2, 61])) {
			return response()->json([
				'success' => false,
				'message' => 'This user cannot be edited'
			], 403);
		}

		$user = User::find($id);

		if (!$user) {
			return response()->json([
				'success' => false,
				'message' => 'User not found'
			], 404);
		}

		// Update user fields
		$updateData = [];
		$updatedField = null;
		$fieldName = '';

		if ($request->has('name') && $request->input('name') !== null) {
			$updateData['name'] = trim($request->input('name'));
			$updatedField = 'name';
			$fieldName = 'Name';
		}
		if ($request->has('email') && $request->input('email') !== null) {
			$updateData['email'] = trim($request->input('email'));
			$updatedField = 'email';
			$fieldName = 'Email';
		}
		if ($request->has('phone_no') && $request->input('phone_no') !== null) {
			$updateData['phone_no'] = trim($request->input('phone_no'));
			$updatedField = 'phone';
			$fieldName = 'Phone';
		}
		if ($request->has('dob') && $request->input('dob') !== null) {
			$updateData['dob'] = $request->input('dob');
			$updatedField = 'dob';
			$fieldName = 'Date of Birth';
		}
		if ($request->has('address_text')) {
			// Clean the address text before saving
			$addressText = $request->input('address_text');
			$addressText = trim($addressText);
			$addressText = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $addressText);

			// Replace special characters with ASCII equivalents
			$specialChars = [
				'é' => 'e',
				'è' => 'e',
				'ê' => 'e',
				'ë' => 'e',
				'á' => 'a',
				'à' => 'a',
				'â' => 'a',
				'ä' => 'a',
				'ã' => 'a',
				'å' => 'a',
				'í' => 'i',
				'ì' => 'i',
				'î' => 'i',
				'ï' => 'i',
				'ó' => 'o',
				'ò' => 'o',
				'ô' => 'o',
				'ö' => 'o',
				'õ' => 'o',
				'ø' => 'o',
				'ú' => 'u',
				'ù' => 'u',
				'û' => 'u',
				'ü' => 'u',
				'ý' => 'y',
				'ÿ' => 'y',
				'ç' => 'c',
				'ñ' => 'n',
				'ß' => 'ss',
			];
			$addressText = strtr($addressText, $specialChars);

			$addressText = str_replace("\r\n", "\n", $addressText);
			$addressText = str_replace("\r", "\n", $addressText);
			$addressText = preg_replace("/\n\s*\n/", "\n", $addressText);

			$updateData['address_text'] = $addressText;
			$updatedField = 'address_text';
			$fieldName = 'Address';
		}

		// Check if anything to update
		if (empty($updateData)) {
			return response()->json([
				'success' => false,
				'message' => 'No data provided for update'
			], 400);
		}

		try {
			$user->fill($updateData);
			$user->save();

			// Prepare response value based on what was updated
			$responseData = [
				'success' => true,
				'message' => $fieldName . ' updated successfully!',
				'field' => $updatedField,
				'fieldName' => $fieldName
			];

			// Add the updated value to response
			switch ($updatedField) {
				case 'name':
					$responseData['value'] = $user->name;
					break;
				case 'email':
					$responseData['value'] = $user->email;
					break;
				case 'phone':
					$responseData['value'] = $user->phone_no ?? 'N/A';
					break;
				case 'dob':
					$responseData['value'] = $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d-m-Y') : 'N/A';
					break;
				case 'address_text':
					// Clean the value for JSON response
					$value = $user->address_text ?? 'N/A';
					$value = trim($value);
					$value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);

					// Replace special characters with ASCII equivalents
					$specialChars = [
						'é' => 'e',
						'è' => 'e',
						'ê' => 'e',
						'ë' => 'e',
						'á' => 'a',
						'à' => 'a',
						'â' => 'a',
						'ä' => 'a',
						'ã' => 'a',
						'å' => 'a',
						'í' => 'i',
						'ì' => 'i',
						'î' => 'i',
						'ï' => 'i',
						'ó' => 'o',
						'ò' => 'o',
						'ô' => 'o',
						'ö' => 'o',
						'õ' => 'o',
						'ø' => 'o',
						'ú' => 'u',
						'ù' => 'u',
						'û' => 'u',
						'ü' => 'u',
						'ý' => 'y',
						'ÿ' => 'y',
						'ç' => 'c',
						'ñ' => 'n',
						'ß' => 'ss',
					];
					$value = strtr($value, $specialChars);

					$responseData['value'] = $value;
					break;
			}

			return response()->json($responseData);
		} catch (\Exception $e) {
			\Log::error('User update failed: ' . $e->getMessage());

			return response()->json([
				'success' => false,
				'message' => 'Failed to update ' . strtolower($fieldName) . ': ' . $e->getMessage()
			], 500);
		}
	}

	// Controller
	public function searchneighbourhoods(Request $request)
	{
		$term = $request->get('q', '');

		$query = Neighborhood::select('id', 'name');

		if ($term) {
			$query->where(function ($q) use ($term) {
				$q->where('name', 'like', "%{$term}%")
					->orWhere('area', 'like', "%{$term}%")
					->orWhere('description', 'like', "%{$term}%");
			});
		}

		$results = $query->limit(20)->get();

		return response()->json($results);
	}


	public function process(Request $request, $id)
	{
		$user = User::find($id);
		if (!$user) {
			return redirect()->back()->with('error', 'User not found.');
		}
		if ($request->filled('neighbourhood_id')) {
			$user->neighborhood_id = $request->neighbourhood_id;
			$user->save();
		}
		$user = User::with('neighborhood.defaultNearbyNeighborhoods')->find($id);

		$neighbourhood_name = $user->neighborhood->name ?? 'N/A';

		$data = [
			'latitude'   => $user->neighborhood->latitude,
			'longitude'  => $user->neighborhood->longitude,
			'address'    => $user->neighborhood->geo_address ?? "N/A",
			'country_id' => $user->neighborhood->country_id,
			'state_id'   => $user->neighborhood->state_id,
			'city_id'    => $user->neighborhood->city_id,
			'pincode'    => $user->neighborhood->pincode,
		];

		$reamrks = $request->input('remarks');

		$user->update($data);

		$default_ids = $user->neighborhood->defaultNearbyNeighborhoods->pluck('default_nearby_neighborhood_id')->toArray();
		// dd($default_ids);
		$existing_neighborhoods = NearbyNeighborhood::where('user_id', $id)->pluck('neighborhood_id')->toArray();
		$new_neighborhoods = array_diff($default_ids, $existing_neighborhoods);

		foreach ($new_neighborhoods as $neighborhood_id) {
			NearbyNeighborhood::create([
				'user_id' => $id,
				'neighborhood_id' => $neighborhood_id,
				'status' => 1,
			]);
		}

		// 2. Save reachout status
		UserNeighborhoodReachoutStatus::create([
			'user_neighborhood_request_id' => $user->activeReachoutRequest?->id,
			'processed' => true,
			'rejected' => false,
			'processed_by' => auth('admin')->id(),
			'remarks' => $request->remarks ?? null,
		]);

		$reachout = UserNeighborhoodRequest::where('user_id', $user->id)->first();

		$reachout->update([
			'reachout' => 0,
		]);

		$displayName = $user->name;


		$user->update([
			'second_step' => 1,
		]);

		// 3. Email
		$to = $user->email;
		$subject = 'Your Reachout Request Has Been Approved';
		$message = "
    <html>
        <head><title>Reachout Approved</title></head>
        <body>
            <p>Hi <strong>{$displayName}</strong>,</p>
        
			<p>$reamrks</p>
         
            <p>– The Neighboursnook Team</p>
        </body>
    </html>";
		(new MailService())->mail($to, $subject, $message);

		// 4. Push
		$title = "Reachout Request Approved 🎉";
		$body  = "Hi {$displayName}, your reachout request is approved. Welcome to {$neighbourhood_name}!";
		// dd($body);
		// if ($user->firebase_token) {
		// 	(new PushNotiService())->send($user->firebase_token, $title, $body);
		// }


		return redirect()->route('admin.members_request')->with('success', 'Reachout request approved');
	}


	public function processold(Request $request, $id)
	{
		$user = User::with('neighborhood.defaultNearbyNeighborhoods')->find($id);

		if (!$user) {
			return redirect()->back()->with('error', 'User not found.');
		}

		if ($request->filled('neighbourhood_id')) {
			$user->neighborhood_id = $request->neighbourhood_id;
		}


		// $user->verified   = 1;
		// $user->unverified = 0;
		// $user->save();
		if ($request->filled('neighbourhood_id')) {
			$user->neighborhood_id = $request->neighbourhood_id;
			$user->save();
		}

		$displayName = !empty($user->name);

		$reachout = UserNeighborhoodRequest::where('user_id', $user->id)->first();

		// 1. Approve logic (similar to approval method)
		// $approved_user = Approval::where('user_id', $id)->first();
		// if (!$approved_user) {
		//     Approval::create([
		//         'user_id' => $id,
		//         'name' => 1,
		//         'dob' => 1,
		//         'address' => 1,
		//     ]);
		// }

		$user->update([
			'second_step' => 1,
		]);

		// Welcome + notification
		$neighbourhood_name = $user->neighborhood->name ?? 'N/A';
		// dd($neighbourhood_name);
		// $welcomeMsg = "{$displayName} has joined {$neighbourhood_name}";

		// Welcome::create([
		//     'user_id' => $user->id,
		//     'welcome_msg' => $welcomeMsg,
		// ]);

		// Notification::create([
		//     'transaction_id' => $user->id,
		//     'transaction_type' => 'User Approved',
		//     'user_id' => $user->id,
		//     'neighborhood_id' => $user->neighborhood_id,
		//     'title' => 'New Member Joined',
		//     'message' => $welcomeMsg,
		//     'status' => 1,
		// ]);

		// Assign nearby neighborhoods
		$default_ids = $user->neighborhood->defaultNearbyNeighborhoods->pluck('default_nearby_neighborhood_id')->toArray();
		// dd($default_ids);
		$existing_neighborhoods = NearbyNeighborhood::where('user_id', $id)->pluck('neighborhood_id')->toArray();
		$new_neighborhoods = array_diff($default_ids, $existing_neighborhoods);

		foreach ($new_neighborhoods as $neighborhood_id) {
			NearbyNeighborhood::create([
				'user_id' => $id,
				'neighborhood_id' => $neighborhood_id,
				'status' => 1,
			]);
		}


		// 2. Save reachout status
		UserNeighborhoodReachoutStatus::create([
			'user_neighborhood_request_id' => $user->activeReachoutRequest?->id,
			'processed' => true,
			'rejected' => false,
			'processed_by' => auth('admin')->id(),
			'remarks' => $request->remarks ?? null,
		]);


		$reachout->update([
			'reachout' => 0,
		]);
		// 3. Email
		$to = $user->email;
		$subject = 'Your Reachout Request Has Been Approved';
		$message = "
    <html>
        <head><title>Reachout Approved</title></head>
        <body>
            <p>Hi <strong>{$displayName}</strong>,</p>
            <p>Congratulations! 🎉 Your reachout request has been approved for the neighbourhood: <strong>{$neighbourhood_name}</strong>.</p>
            <p>You can now connect with your neighbours and explore the community features.</p>
            <p>– The NeighboursNook Team</p>
        </body>
    </html>";
		(new MailService())->mail($to, $subject, $message);

		// 4. Push
		$title = "Reachout Request Approved 🎉";
		$body  = "Hi {$displayName}, your reachout request is approved. Welcome to {$neighbourhood_name}!";
		// (new PushNotiService())->send($user->firebase_token, $title, $body);

		return redirect()->route('admin.members')->with('success', 'Reachout request approved');
	}

	public function reject(Request $request, $id)
	{
		$user = User::find($id);

		if (!$user) {
			return redirect()->back()->with('error', 'User not found.');
		}

		$displayName = !empty($user->name) ? $user->name : $user->first_name;

		UserNeighborhoodReachoutStatus::create([
			'user_neighborhood_request_id' => $user->activeReachoutRequest?->id,
			'processed' => false,
			'rejected' => true,
			'processed_by' => auth('admin')->id(),
			'remarks' => $request->remarks ?? null,
		]);

		$to = $user->email;
		$subject = 'Your Reachout Request Has Been Rejected';
		$message = "
    <html>
        <head><title>Reachout Rejected</title></head>
        <body>
            <p>Hi <strong>{$displayName}</strong>,</p>
            <p>Unfortunately, your reachout request has been rejected ❌.</p>
            <p>You may contact support for further details.</p>
            <p>– The NeighboursNook Team</p>
        </body>
    </html>";
		(new MailService())->mail($to, $subject, $message);

		$title = "Reachout Request Rejected ❌";
		$body  = "Hi {$displayName}, unfortunately your reachout request was rejected.";
		// (new PushNotiService())->send($user->firebase_token, $title, $body);

		return redirect()->back()->with('error', 'Reachout request rejected.');
	}

	public function hold(Request $request)
	{
		$request->validate([
			'user_id' => 'required|exists:users,id',
			'remarks' => 'nullable|string'
		]);

		$admin_id = auth('admin')->id();
		$id = $request->input('user_id');
		$user = User::find($request->input('user_id'));

		if (!$user) {
			return redirect()->back()->with('error', 'User Not Exist');
		}

		$user->hold_status = 1;
		$user->unverified = 0;
		$update = $user->update();

		$awaiting_user = Awaiting::where('user_id', $id)->first();
		if ($awaiting_user) {
			$awaiting_user->delete();
		}

		if ($update) {
			$holding =  UserHold::create([
				'user_id' => $request->input('user_id'),
				'hold_by' => $admin_id,
				'remarks' => $request->input('remarks'),

			]);
		}
		if ($holding) {
			// Redirect to the stored return URL
			$returnUrl = session('members_return_url', route('admin.members_request'));
			return redirect($returnUrl)->with('success', 'User on Hold Status Now');
		}
	}

	public function exportMembers()
	{
		return Excel::download(new MembersApprovedExport(), 'members_approved.xlsx');
	}

	public function exportMembersRequest()
	{
		return Excel::download(new MembersExport('members_request'), 'members_request.xlsx');
	}

	public function exportMembersReachout()
	{
		return Excel::download(new MembersExport('members_reachout'), 'members_reachout.xlsx');
	}

	public function exportMembersPdf()
	{
		$export = new MembersApprovedExport();
		$data = $export->collection()->map(function ($user) use ($export) {
			return $export->map($user);
		});
		$headings = $export->headings();

		$pdf = \PDF::loadView('admin.members.exports.members_pdf', [
			'headings' => $headings,
			'data' => $data
		])->setPaper('a4', 'landscape');

		return $pdf->download('members.pdf');
	}


	public function exportMembersRequestPdf()
	{
		$export = new MembersExport('members_request');

		// Data ko map karke rows generate karenge
		$data = $export->collection()->map(function ($user) use ($export) {
			return $export->map($user);
		});

		$headings = $export->headings();

		$pdf = \PDF::loadView('admin.members.exports.members_request_pdf', [
			'headings' => $headings,
			'data' => $data
		])->setPaper('a4', 'landscape');

		return $pdf->download('membersRequest.pdf');
	}

	public function exportMembersReachoutPdf()
	{
		$data = (new MembersExport('members_reachout'))->collection();
		$headings = (new MembersExport('members_reachout'))->headings();

		$pdf =  Pdf::loadView('admin.members.exports.members_pdf', [
			'headings' => $headings,
			'data' => $data
		])->setPaper('a4', 'landscape'); // Horizontal

		return $pdf->download('membersReachout.pdf'); // sirf download ka naam
	}


	public function privateImage($path)
	{

		if (Str::startsWith($path, 'storage/')) {
			$path = substr($path, strlen('storage/'));
		}

		$disk = Storage::disk('private');
		if (!$disk->exists($path)) {
			abort(404);
		}
		$stream = $disk->readStream($path);
		$mime = $disk->mimeType($path);

		return response()->stream(function () use ($stream) {
			fpassthru($stream);
		}, 200, ['Content-Type' => $mime]);
	}

	public function member_detailsold(Request $request, $id)
	{
		$user = User::with([
			'Neighborhood.defaultNearbyNeighborhoods',
			'City',
			'approval',
			'nearbyNeighborhoods.neighborhood',
			'latestDevice' // Make sure neighborhood is included
		])->find($id);
		$awaitMessages = AwaitMsg::orderBy('created_at', 'desc')->get();
		// Debugging: Dump data and stop execution
		// dd($user->toArray()); 

		return view('admin.members.details_new', compact('user', 'awaitMessages'));
	}

	public function approval(Request $request, $id)
	{
		try {
			$user = User::find($id);

			if (!$user) {
				return redirect()->route('admin.members')->with('error', 'User not found.');
			}

			$neighbourhood_name = $user->neighborhood->name ?? 'not found';
			$action = $request->input('action'); // Get which button was clicked (approve/disapprove/await)

			$approved_user = Approval::where('user_id', $id)->first();
			$awaiting_user = Awaiting::where('user_id', $id)->first();
			// Get the authenticated admin ID
			$adminId = auth('admin')->id();
			// dd($admin_id);

			if ($action === 'approve') {
				$request->validate([
					'name'    => 'in:on',
					'dob'     => 'in:on',
					'address' => 'in:on',
					'remarks' => 'nullable|string',
				]);

				$name    = $request->input('name') === 'on' ? 1 : 0;
				$dob     = $request->input('dob') === 'on' ? 1 : 0;
				$address = $request->input('address') === 'on' ? 1 : 0;

				if ($approved_user) {
					return redirect()->route('admin.member_details', ['id' => $id])->with('error', 'User is already approved.');
				}

				if ($name && $dob && $address) {
					// If user was awaiting, remove them from Awaiting table
					if ($awaiting_user) {
						$awaiting_user->delete();
					}


					// FIXED: Create approval with verified_by field
					$approvalData = [
						'user_id' => $id,
						'name' => 1,
						'dob' => 1,
						'address' => 1,
						'verified_by' => $adminId,  // CORRECT FIELD NAME
					];

					// Add remarks only if provided
					if ($request->has('remarks') && !empty(trim($request->input('remarks')))) {
						$approvalData['remarks'] = trim($request->input('remarks'));
					}

					// Create approval record
					Approval::create($approvalData);

					// Update user verification status
					$user_approve = $user->update([
						'verified' => 1,
						'unverified' => 0,
						'hold_status' => 0
					]);

					if ($user_approve) {
						if ($user) {
							$welcomeMsg = $user->name . ' has joined ' . $neighbourhood_name;
							Welcome::create([
								'user_id' => $user->id,
								'welcome_msg' => $user->name . ' has joined ' . $neighbourhood_name,
							]);

							Notification::create([
								'transaction_id' => $user->id,
								'transaction_type' => 'User Approved',
								'user_id' => $user->id,
								'neighborhood_id' => $user->neighborhood_id,
								'title' => 'New Member',
								'message' => $welcomeMsg,
								'status' => 1,
							]);
						}

						$newStatus = [
							'verified' => $user->verified,       // ya $action ke hisaab se update karo
							'await_status' => $user->unverified,  // agar await button click hua
						];

						// Fire the broadcast event
						broadcast(new UserStatusUpdated($user->id, $newStatus));
					}

					// Get default neighborhood IDs
					$default_ids = [];
					if ($user->neighborhood && $user->neighborhood->defaultNearbyNeighborhoods) {
						$default_ids = $user->neighborhood->defaultNearbyNeighborhoods->pluck('default_nearby_neighborhood_id')->toArray();
					}

					$n_ids = $default_ids;

					// Assign nearby neighborhoods
					$existing_neighborhoods = NearbyNeighborhood::where('user_id', $id)->pluck('neighborhood_id')->toArray();
					$new_neighborhoods = array_diff($n_ids, $existing_neighborhoods);

					foreach ($new_neighborhoods as $neighborhood_id) {
						NearbyNeighborhood::create([
							'user_id' => $id,
							'neighborhood_id' => $neighborhood_id,
							'status' => 1,
						]);
					}

					// Send email
					$to = $user->email;
					$subject = 'Join neighbourhood accepted';
					$message = "
						<html>
							<head>
								<title>Welcome to Neighbrsnook</title>
							</head>
							<body>
								<p>Hi <strong>" . $user->name . "</strong>,</p>
								<p>Congratulations! Your request to join <strong>" . $neighbourhood_name . "</strong> has been accepted. You may now login and start using the app.</p>
								
							</body>
						</html>
						";
					try {
						$mail = new MailService();
						$mail->mail($to, $subject, $message);
					} catch (\Exception $e) {
						\Log::error('Approval email failed: ' . $e->getMessage());
					}

					// Send push notification
					if (!empty($user->firebase_token)) {
						// try {
						// 	$push = new PushNotiService();
						// 	$title = "Welcome to Neighbrsnook!";
						// 	$body  = "🚀 Congratulations! $user->name You are now a verified member of Neighbrsnook. Explore, connect, and engage with your neighbourhood like never before. Happy Neighbrsnooking! 🎊";
						// 	$push->send($user->firebase_token, $title, $body);
						// } catch (\Exception $e) {
						// 	\Log::error('Approval push notification failed: ' . $e->getMessage());
						// }
					}

					// Redirect to the stored return URL
					$returnUrl = session('members_return_url', route('admin.members_request'));
					return redirect($returnUrl)->with('success', 'User approved & new nearby neighborhoods assigned.');
				} else {
					return redirect()->route('admin.member_details', ['id' => $id])->with('error', 'User cannot be approved. All fields must be checked.');
				}
			} elseif ($action === 'await') {
				// Check for active reachout request - PREVENT AWAIT IF EXISTS
				if ($user->activeReachoutRequest) {
					return redirect()->back()->with('error', 'Cannot process await request. User has an active reachout request.');
				}

				// Remove existing awaiting record if exists
				if ($awaiting_user) {
					$awaiting_user->delete();
				}

				// Validate await request - IMPORTANT: Keep this EXACTLY like your working version
				$request->validate([
					'name'    => 'nullable|in:on',
					'dob'     => 'nullable|in:on',
					'address' => 'nullable|in:on',
					'custom_await_message' => 'required|string', // CHANGED FROM nullable to required
				]);

				$name    = $request->input('name') === 'on' ? 1 : 0;
				$dob     = $request->input('dob') === 'on' ? 1 : 0;
				$address = $request->input('address') === 'on' ? 1 : 0;



				// Count how many fields are checked - Using the same logic as your working code
				$onCount = 0;
				if ($name == 1) $onCount++;
				if ($dob == 1) $onCount++;
				if ($address == 1) $onCount++;

				// Await status ke liye exactly 1 field checked honi chahiye
				if ($onCount !== 1) {
					return redirect()->back()->with('error', 'Exactly one field must be checked to put user in Await status.');
				}

				// Get message - Use custom message as required field
				$customMessage = $request->input('custom_await_message');

				// Clean the message - remove any HTML tags for storage
				$cleanMessage = strip_tags($customMessage);

				$user->update([
					'hold_status' => 0
				]);



				// Move user to awaiting - Match your working code structure
				$awaitRecord = Awaiting::create([
					'user_id' => $id,
					'name' => $name,
					'dob' => $dob,
					'address' => $address,
					'await_msg_id' => null, // Keep as null like your working code
					'custom_msg' => $cleanMessage,
					'await_by' => $adminId,
				]);

				// Create await history
				AwaitHistory::create([
					'user_id' => $id,
					'awaited_by' => $adminId,
					'custom_msg' => $cleanMessage,
				]);

				// Update user status
				$save = $user->update(['unverified' => 1]);
							// dd($save);
				// Send email notification - Match your working code structure
				$to = $user->email;
				$subject = 'Awaiting Verification – NeighboursNook';

				$emailMessage = "
				<html>
					<head>
						<title>Awaiting Verification</title>
					</head>
					<body>
						<p>Hi <strong>" . $user->name . "</strong>,</p>
						<p><br>We are unable to approve your membership due to a mismatch in your documents:<br>{$cleanMessage}<br>";
				$emailMessage .= "</body></html>";

				try {
					$mail = new MailService();
					$mail->mail($to, $subject, $emailMessage);
				} catch (\Exception $e) {
					\Log::error('Await email sending failed: ' . $e->getMessage());
				}

				// Send push notification
				if (!empty($user->firebase_token)) {
					// try {
					// 	$push = new PushNotiService();
					// 	$title = "Incomplete Document!";
					// 	$body = "Hi " . $user->name . ", " . $cleanMessage;

					// 	$push->send($user->firebase_token, $title, $body);
					// 	\Log::info("FCM push sent to user {$user->id}");
					// } catch (\Exception $e) {
					// 	\Log::error("FCM push failed for user {$user->id}: " . $e->getMessage());
					// }
				}


				$newStatus = [
					'verified' => $user->verified,       // ya $action ke hisaab se update karo
					'await_status' => $user->unverified,  // agar await button click hua
				];

				// Fire the broadcast event
				broadcast(new UserStatusUpdated($user->id, $newStatus));

				// Remove approval if exists - Match your working code
				if ($approved_user) {
					$approved_user->delete();
					$user->update(['verified' => 0, 'unverified' => 1]);
				}

				// Redirect to the stored return URL
				$returnUrl = session('members_return_url', route('admin.members_request'));
				return redirect($returnUrl)->with('success', 'User is now in awaiting status with message sent.');
			} elseif ($action === 'disapprove') {
				if (!$approved_user) {
					return redirect()->route('admin.member_details', ['id' => $id])->with('error', 'User is not approved yet.');
				}

				// Remove from Approval table and mark as unverified
				$approved_user->delete();
				$user->update(['verified' => 0, 'unverified' => 0]);

				$name  = $user->name;
				$to = $user->email;
				$subject = "Request to join Neighbrsnook could not be approved";

				if (!empty($to)) {
					$message = "
							Hi {$name}, <br><br>
							Your documents do not match. Kindly furnish suitable ID/Address proof documents.<br>
							";

					try {
						$mail = new MailService();
						$mail->mail($to, $subject, $message);
					} catch (\Exception $e) {
						\Log::error('Disapprove email failed: ' . $e->getMessage());
					}
				}

				// Push notification
				if (!empty($user->firebase_token)) {
					// try {
					// 	$push = new PushNotiService();
					// 	$title = "Incomplete Document!, ⏳";
					// 	$body  = "Hi {$name}, Your documents do not match. Kindly furnish suitable ID/Address proof documents.";
					// 	$push->send($user->firebase_token, $title, $body);
					// } catch (\Exception $e) {
					// 	\Log::error('Disapprove push notification failed: ' . $e->getMessage());
					// }
				}

				return redirect()->route('admin.member_details', ['id' => $id])->with('error', 'User approval has been revoked.');
			} else {
				return redirect()->route('admin.member_details', ['id' => $id])->with('error', 'Invalid action.');
			}
		} catch (\Exception $e) {
			\Log::error('Approval process failed: ' . $e->getMessage());
			\Log::error('Stack trace: ' . $e->getTraceAsString());

			return redirect()->back()->with('error', 'An error occurred: ' . $e->getMessage());
		}
	}

	public function toggleRestrictedStatus(Request $request, $id)
	{
		// Simple working version without activity log
		try {
			// Find user
			$user = User::find($id);

			if (!$user) {
				return redirect()->route('admin.member_details', ['id' => $id])
					->with('error', 'User not found.');
			}

			// Ensure restricted column exists
			if (!isset($user->restricted)) {
				// Add default value if column doesn't exist (for testing)
				$user->restricted = 0;
			}

			// Toggle the value
			$user->restricted = $user->restricted == 1 ? 0 : 1;

			// Save
			if ($user->save()) {
				$status = $user->restricted == 1 ? 'inactive' : 'active';
				$action = $user->restricted == 1 ? 'deactivated' : 'activated';

				return redirect()->route('admin.member_details', ['id' => $id])
					->with('success', "User has been {$action} successfully.");
			} else {
				return redirect()->route('admin.member_details', ['id' => $id])
					->with('error', 'Failed to update user status.');
			}
		} catch (\Exception $e) {
			// Log the actual error
			error_log('Toggle Restricted Status Error: ' . $e->getMessage());

			return redirect()->route('admin.member_details', ['id' => $id])
				->with('error', 'An error occurred. Please check logs.');
		}
	}

	public function update_near_neighborhoods(Request $request, $id)
	{
		$validated = $request->validate([
			'neighborhood_status' => 'required|array',
			'neighborhood_status.*' => 'in:0,1', // Ensure values are either 0 or 1
		]);

		foreach ($validated['neighborhood_status'] as $neighborhoodId => $status) {
			NearbyNeighborhood::where('id', $neighborhoodId)
				->where('user_id', $id)
				->update(['status' => $status]);
		}

		return redirect()->route('admin.members')->with('success', 'Nearby neighborhoods updated successfully.');
	}

	public function map()
	{
		return view('admin.map.index');
	}


	public function indexRoles()
	{
		$roles = Role::all();
		return view('admin.admin.role.index', compact('roles'));
	}


	public function createRole()
	{
		$permissions = Permission::all();
		// dd($permissions);
		return view('admin.admin.role.create', compact('permissions'));
	}

	public function storeRole(Request $request)
	{
		$data = $request->validate([
			'name' => 'required|unique:roles,name',
			'description' => 'nullable',
			'permissions' => 'array',
		]);

		$role = Role::create([
			'name' => $data['name'],
			'description' => $data['description'] ?? null,
		]);
		foreach ($data['permissions'] as $permissionId) {
			RolePermission::create([
				'role_id' => $role->id,
				'permission_id' => $permissionId,
			]);
		}


		return redirect()->route('roles.index')->with('success', 'Role created successfully.');
	}


	public function editRole($id)
	{
		$role = Role::findOrFail($id);
		$permissions = Permission::all();


		$rolePermissions = $role->permissions->pluck('id')->toArray();
		// dd($rolePermissions);
		return view('admin.admin.role.edit', compact('role', 'permissions', 'rolePermissions'));
	}


	public function updateRole(Request $request, $id)
	{
		$role = Role::findOrFail($id);

		$data = $request->validate([
			'name' => 'required|unique:roles,name,' . $id,
			'description' => 'nullable',
			'permissions' => 'required|array',
			'permissions.*' => 'exists:permissions,id',
		]);

		$role->update([
			'name' => $data['name'],
			'description' => $data['description'] ?? null,
		]);

		// Sync permissions
		$role->permissions()->sync($data['permissions']);

		return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
	}


	// Delete role
	public function deleteRole($id)
	{
		Role::destroy($id);
		return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
	}


	public function indexPermissions()
	{
		$permissions = Permission::paginate(10);
		return view('admin.admin.permission.index', compact('permissions'));
	}

	// Show permission create form
	public function createPermission()
	{
		return view('admin.admin.permission.create');
	}

	// Store new permission

	public function storePermission(Request $request)
	{
		try {
			$data = $request->validate([
				'module_name' => 'required|unique:permissions',
				'label_name' => 'required|unique:permissions',
			]);

			$permission = Permission::create([
				'module_name' => $data['module_name'],
				'label_name' => $data['label_name'],
			]);
			return redirect()->route('permissions.index')->with('success', 'Permission created successfully.');
		} catch (\Exception $e) {
			return redirect()->route('permissions.index')->with('error', 'Error: ' . $e->getMessage());
		}
	}

	// Edit permission form
	public function editPermission($id)
	{
		$permission = Permission::findOrFail($id);
		return view('admin.admin.permission.edit', compact('permission'));
	}

	// Update permission
	public function updatePermission(Request $request, $id)
	{
		try {
			$permission = Permission::with('subPermissions')->findOrFail($id);

			$data = $request->validate([
				'module_name' => ['required', Rule::unique('permissions')->ignore($id)],
				'label_name' => ['required', Rule::unique('permissions')->ignore($id)],

			]);

			// Update module name
			$permission->update([

				'module_name' => $data['module_name'],
				'label_name' => $data['label_name'],

			]);




			return redirect()->route('permissions.index')->with('success', 'Permission updated successfully.');
		} catch (\Exception $e) {
			return redirect()->route('permissions.index')->with('error', 'Error: ' . $e->getMessage());
		}
	}


	// Delete permission
	public function deletePermission($id)
	{
		Permission::destroy($id);
		return redirect()->route('permissions.index')->with('success', 'Permission deleted successfully.');
	}

	public function userDeletionList(Request $request)
	{
		$search = $request->get('search');
		$users = UserDeletionRequest::with('user')
			->when($search, function ($query, $search) {
				$query->whereHas('user', function ($q) use ($search) {
					$q->where('name', 'like', "%{$search}%")
						->orWhere('email', 'like', "%{$search}%")
						->orWhere('phone_no', 'like', "%{$search}%");
				});
			})
			->latest()
			->paginate(10);

		if ($request->ajax()) {
			return view('admin.partials.user-deletions-list-table', compact('users'))->render();
		}

		return view('admin.members.user_deletions', compact('users'));
	}

	// 🔹 AJAX Partial
	public function userDeletionPartial(Request $request)
	{
		$users = UserDeletionRequest::with('user')->latest()->paginate(10);
		return view('admin.partials.user-deletions-list-table', compact('users'));
	}


	// 🔹 USER DEACTIVATIONS
	public function userDeactivationList(Request $request)
	{
		$search = $request->get('search');
		$users = UserDeactivation::with('user')
			->when($search, function ($query, $search) {
				$query->whereHas('user', function ($q) use ($search) {
					$q->where('name', 'like', "%{$search}%")
						->orWhere('email', 'like', "%{$search}%")
						->orWhere('phone_no', 'like', "%{$search}%");
				});
			})
			->latest()
			->paginate(10);

		if ($request->ajax()) {
			return view('admin.partials.user-deactivations-list-table', compact('users'))->render();
		}

		return view('admin.members.user_deactivations', compact('users'));
	}

	// 🔹 AJAX Partial
	public function userDeactivationPartial(Request $request)
	{
		$users = UserDeactivation::with('user')->latest()->paginate(10);
		return view('admin.partials.user-deactivations-list-table', compact('users'));
	}
	
	public function getAllCities()
    {
        try {
            $cities = \App\Models\City::where('status', 1)
                ->orderBy('name', 'asc')
                ->get(['id', 'name']);
            
            return response()->json($cities);
        } catch (\Exception $e) {
            \Log::error('Error loading cities: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getNeighborhoodsByCity($cityId)
    {
        try {
            $neighborhoods = \App\Models\Neighborhood::where('city_id', $cityId)
                ->where('status', 1)
                ->orderBy('name', 'asc')
                ->get(['id', 'name']);
            
            return response()->json($neighborhoods);
        } catch (\Exception $e) {
            \Log::error('Error loading neighborhoods: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
