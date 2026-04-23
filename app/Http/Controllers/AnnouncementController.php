<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Neighborhood;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\AnnouncementCountry;
use App\Models\AnnouncementState;
use App\Models\AnnouncementCity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::with('neighborhoods', 'createdBy')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.announcements.index', compact('announcements'));
    }

    public function getStates(Request $request)
    {
        $countryIds = $request->country_ids ?? [];
        $states = State::whereIn('country_id', $countryIds)
            ->orderBy('name')
            ->pluck('name', 'id');
        return response()->json($states);
    }

    public function getCities(Request $request)
    {
        $stateIds = $request->state_ids ?? [];
        $cities = City::whereIn('state_id', $stateIds)
            ->orderBy('name')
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

        $data = $query->orderBy('name')->pluck('name', 'id');
        return response()->json($data);
    }

    public function create()
    {
        $countries = Country::orderBy('name')->get();
        $neighborhoods = Neighborhood::where('status', 1)->get();
        return view('admin.announcements.create', compact('countries', 'neighborhoods'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'     => 'required|string|max:255',
            'message'   => 'required',
            'status'    => 'required|boolean',
            'cover_img' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $coverImagePath = null;
        if ($request->hasFile('cover_img')) {
            $coverImagePath = $request->file('cover_img')->store('announcement_images', 'public');
        }

        $announcement = Announcement::create([
            'title'      => $request->title,
            'links'      => $request->links,
            'message'    => $request->message,
            'cover_img'  => $coverImagePath,
            'status'     => $request->status,
            'start_date' => $request->start_date,
            'end_date'   => $request->end_date,
            'created_by' => Auth::guard('admin')->id(),
        ]);

        // Attach countries
        if ($request->countries) {
            $announcementCountryData = collect($request->countries)->map(function ($countryId) use ($announcement) {
                return [
                    'announcement_id' => $announcement->id,
                    'country_id'       => $countryId,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ];
            })->toArray();

            AnnouncementCountry::insert($announcementCountryData);
        }

        // Attach states
        if ($request->states) {
            $announcementStateData = collect($request->states)->map(function ($stateId) use ($announcement) {
                return [
                    'announcement_id' => $announcement->id,
                    'state_id'        => $stateId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            })->toArray();

            AnnouncementState::insert($announcementStateData);
        }

        // Attach cities
        if ($request->cities) {
            $announcementCityData = collect($request->cities)->map(function ($cityId) use ($announcement) {
                return [
                    'announcement_id' => $announcement->id,
                    'city_id'         => $cityId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            })->toArray();

            AnnouncementCity::insert($announcementCityData);
        }

        // Attach neighborhoods
        $neighborhoods = collect();
        if ($request->neighborhoods) {
            $neighborhoods = collect($request->neighborhoods);
        } elseif ($request->cities) {
            $neighborhoods = Neighborhood::whereIn('city_id', $request->cities)->pluck('id');
        } elseif ($request->states) {
            $neighborhoods = Neighborhood::whereIn('state_id', $request->states)->pluck('id');
        } elseif ($request->countries) {
            $neighborhoods = Neighborhood::whereIn('country_id', $request->countries)->pluck('id');
        }

        if ($neighborhoods->count() > 0) {
            $announcement->neighborhoods()->attach($neighborhoods);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Announcement created successfully.');
    }

    public function edit(Request $request, $id)
	{
		$announcement = Announcement::with('neighborhoods')->findOrFail($id);

		$countries = Country::orderBy('name')->get();
		$neighborhoods = Neighborhood::where('status', 1)->get();

		// Get selected IDs
		$selectedCountryIds = AnnouncementCountry::where('announcement_id', $id)->pluck('country_id')->toArray();
		$selectedStateIds   = AnnouncementState::where('announcement_id', $id)->pluck('state_id')->toArray();
		$selectedCityIds    = AnnouncementCity::where('announcement_id', $id)->pluck('city_id')->toArray();
		$selectedNeighborhoodIds = $announcement->neighborhoods->pluck('id')->toArray();

		// Load states for selected countries
		$states = [];
		if (!empty($selectedCountryIds)) {
			$states = State::whereIn('country_id', $selectedCountryIds)
						->orderBy('name')
						->get();
		}

		// Load cities for selected states
		$cities = [];
		if (!empty($selectedStateIds)) {
			$cities = City::whereIn('state_id', $selectedStateIds)
						->orderBy('name')
						->get();
		}

		return view('admin.announcements.edit', compact(
			'announcement',
			'countries',
			'states',
			'cities',
			'neighborhoods',
			'selectedCountryIds',
			'selectedStateIds',
			'selectedCityIds',
			'selectedNeighborhoodIds'
		));
	}

    public function update(Request $request, $id)
	{
		$request->validate([
			'title'        => 'required|string|max:255',
			'message'      => 'required',
			'status'       => 'required|boolean',
			'neighborhoods'=> 'required|array',
		]);

		$announcement = Announcement::findOrFail($id);

		// Handle new cover image upload if present
		if ($request->hasFile('cover_img')) {
			$coverImagePath = $request->file('cover_img')->store('announcement_images', 'public');
			$announcement->cover_img = $coverImagePath;
		}

		$announcement->update([
			'title'      => $request->title,
			'links'      => $request->links,
			'message'    => $request->message,
			'status'     => $request->status,
			'start_date' => $request->start_date,
			'end_date'   => $request->end_date,
			'updated_by' => Auth::guard('admin')->id(),
		]);

		// Delete old relations
		AnnouncementCountry::where('announcement_id', $id)->delete();
		AnnouncementState::where('announcement_id', $id)->delete();
		AnnouncementCity::where('announcement_id', $id)->delete();

		// Attach new countries
		if ($request->countries) {
			$countryData = collect($request->countries)->map(function ($countryId) use ($announcement) {
				return [
					'announcement_id' => $announcement->id,
					'country_id'      => $countryId,
					'created_at'      => now(),
					'updated_at'      => now(),
				];
			})->toArray();
			AnnouncementCountry::insert($countryData);
		}

		// Attach new states
		if ($request->states) {
			$stateData = collect($request->states)->map(function ($stateId) use ($announcement) {
				return [
					'announcement_id' => $announcement->id,
					'state_id'        => $stateId,
					'created_at'      => now(),
					'updated_at'      => now(),
				];
			})->toArray();
			AnnouncementState::insert($stateData);
		}

		// Attach new cities
		if ($request->cities) {
			$cityData = collect($request->cities)->map(function ($cityId) use ($announcement) {
				return [
					'announcement_id' => $announcement->id,
					'city_id'         => $cityId,
					'created_at'      => now(),
					'updated_at'      => now(),
				];
			})->toArray();
			AnnouncementCity::insert($cityData);
		}

		// Sync neighborhoods
		$announcement->neighborhoods()->sync($request->neighborhoods);

		return redirect()->route('admin.announcements.index')->with('success', 'Announcement updated successfully.');
	}

    public function destroy($id)
	{
		$announcement = Announcement::findOrFail($id);

		$announcement->neighborhoods()->detach();
		AnnouncementCountry::where('announcement_id', $id)->delete();
		AnnouncementState::where('announcement_id', $id)->delete();
		AnnouncementCity::where('announcement_id', $id)->delete();

		$announcement->delete();

		return redirect()->route('admin.announcements.index')->with('success', 'Announcement deleted successfully.');
	}

    public function toggleStatus($id)
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->status = !$announcement->status;
        $announcement->save();

        return redirect()->back()->with('success', 'Announcement status updated successfully.');
    }
}
