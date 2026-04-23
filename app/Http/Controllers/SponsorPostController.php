<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

use App\Models\Country;
use App\Models\State;
use App\Models\City;

use App\Models\Neighborhood;
use App\Models\SponsorPost;
use App\Models\SponsorPostClick;
use App\Models\SponsorPostView;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; // Ensure Log is imported
use Illuminate\Support\Facades\DB;

class SponsorPostController extends Controller
{
    public function index()
    {
        $sponsorPosts = SponsorPost::with(['neighborhoods', 'cities', 'states', 'countries', 'clicks', 'views'])->get();
        return view('admin.sponsor_posts.index', compact('sponsorPosts'));
    }

    public function getStates(Request $request)
    {
        $countryIds = $request->country_ids ?? [];
        $states = State::whereIn('country_id', $countryIds)
            ->orderBy('name')  // Add this line
            ->pluck('name', 'id');
        return response()->json($states);
    }

    public function getCities(Request $request)
    {
        $stateIds = $request->state_ids ?? [];
        $cities = City::whereIn('state_id', $stateIds)
            ->orderBy('name')  // Add this line
            ->pluck('name', 'id');
        return response()->json($cities);
    }

    public function getNeighborhoods(Request $request)
    {
        $query = Neighborhood::query();

        if ($request->has('city_ids')) {
            $query->whereIn('city_id', $request->city_ids);
        } elseif ($request->has('state_ids')) {
            $query->whereIn('state_id', $request->state_ids);
        } elseif ($request->has('country_ids')) {
            $query->whereIn('country_id', $request->country_ids);
        }

        $data = $query->orderBy('name')  // Add this line
            ->pluck('name', 'id');
        return response()->json($data);
    }
    public function create()
    {
        $neighborhoods = Neighborhood::all();
        $cities = City::all();
        $states = State::all();
        $countries = Country::all();

        return view('admin.sponsor_posts.create', compact('neighborhoods', 'cities', 'states', 'countries'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'caption' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'company_name' => 'required|string|max:255',
            'url' => 'nullable|url',
            'external_link' => 'nullable|url',
            'playstore_url' => 'nullable|url',
            'description' => 'nullable|string',
            'pincode' => 'nullable|string|max:10',
            'email' => 'nullable|email',
            'location' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'sales_team' => 'nullable|string|max:255',
            'service_type' => 'nullable|string|max:255',
            'prof_positions' => 'nullable|string|max:255',
            'logo_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'click_limit' => 'nullable|integer|min:0',
        ]);

        $data = $request->all();
        $user = Auth::guard('admin')->user();
        $id = $user->id;
        $data['user_id'] = $id;
        $data['created_by'] = $id;
        // dd($id);

        // Handle logo uploads
        if ($request->hasFile('logo_image')) {
            $data['logo_image'] = $request->file('logo_image')->store('sponsor_logos', 'public');
        }

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('sponsor_logos', 'public');
        }

        $sponsorPost = SponsorPost::create($data);

        // Attach multiple locations
        $sponsorPost->neighborhoods()->sync($request->neighborhood_ids ?? []);
        $sponsorPost->cities()->sync($request->city_ids ?? []);
        $sponsorPost->states()->sync($request->state_ids ?? []);
        $sponsorPost->countries()->sync($request->country_ids ?? []);

        return redirect()->route('admin.sponsor-posts.index')->with('success', 'Sponsor post created successfully.');
    }

    public function edit($id)
    {
        $sponsorPost = SponsorPost::with(['countries', 'states', 'cities', 'neighborhoods'])->findOrFail($id);
        $neighborhoods = Neighborhood::all();
        $cities = City::all();
        $states = State::all();
        $countries = Country::all();

        return view('admin.sponsor_posts.edit', compact('sponsorPost', 'neighborhoods', 'cities', 'states', 'countries'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'caption' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'company_name' => 'required|string|max:255',
            'url' => 'nullable|url',
            'external_link' => 'nullable|url',
            'playstore_url' => 'nullable|url',
            'description' => 'nullable|string',
            'pincode' => 'nullable|string|max:10',
            'email' => 'nullable|email',
            'location' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'sales_team' => 'nullable|string|max:255',
            'service_type' => 'nullable|string|max:255',
            'prof_positions' => 'nullable|string|max:255',
            'logo_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'click_limit' => 'nullable|integer|min:0',
        ]);

        $sponsorPost = SponsorPost::findOrFail($id);
        $data = $request->except(['logo_image', 'cover_image']);

        // Upload new images if provided
        if ($request->hasFile('logo_image')) {
            $data['logo_image'] = $request->file('logo_image')->store('sponsor_logos', 'public');
        }
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('sponsor_logos', 'public');
        }

        $sponsorPost->update($data);

        // Sync locations
        $sponsorPost->neighborhoods()->sync($request->neighborhood_ids ?? []);
        $sponsorPost->cities()->sync($request->city_ids ?? []);
        $sponsorPost->states()->sync($request->state_ids ?? []);
        $sponsorPost->countries()->sync($request->country_ids ?? []);

        return redirect()->route('admin.sponsor-posts.index')->with('success', 'Sponsor post updated successfully.');
    }

    public function click($id)
    {
        $userId = Auth::id();
        SponsorPostClick::create([
            'sponsor_post_id' => $id,
            'user_id' => $userId
        ]);

        $this->deactivateSponsorPostsIfLimitReached();
    }

    private function deactivateSponsorPostsIfLimitReached()
    {
        DB::update("
            UPDATE sponsor_posts
            JOIN (
                SELECT sponsor_post_id, COUNT(id) AS total_clicks
                FROM sponsor_post_clicks
                GROUP BY sponsor_post_id
            ) AS click_data ON click_data.sponsor_post_id = sponsor_posts.id
            SET sponsor_posts.status = 0
            WHERE click_data.total_clicks >= sponsor_posts.click_limit
            AND sponsor_posts.click_limit > 0
            AND sponsor_posts.status != 0
        ");
    }

    public function destroy($id)
    {
        $sponsorPost = SponsorPost::findOrFail($id);

        // Detach many-to-many relationships
        $sponsorPost->neighborhoods()->detach();
        $sponsorPost->countries()->detach();
        $sponsorPost->states()->detach();
        $sponsorPost->cities()->detach();

        // Delete related clicks & views if you want:
        SponsorPostClick::where('sponsor_post_id', $id)->delete();
        SponsorPostView::where('sponsor_post_id', $id)->delete();

        // Delete the sponsor post itself
        $sponsorPost->delete();

        return redirect()->route('admin.sponsor-posts.index')->with('success', 'Sponsor post deleted successfully.');
    }

    public function toggleStatus($id)
    {
        $sponsorPost = SponsorPost::findOrFail($id);
        $sponsorPost->status = !$sponsorPost->status;
        $sponsorPost->save();

        return redirect()->back()->with('success', 'Sponsor post status updated successfully.');
    }
}
