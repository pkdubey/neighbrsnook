<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use App\Models\Neighborhood;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\DefaultNearbyNeighborhood;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\NeighborhoodExport;
use Barryvdh\DomPDF\Facade\Pdf;

class NeighController extends Controller
{
    public function index(Request $request)
	{
		$search = $request->input('search');

		$neighborhoods = Neighborhood::with(['city','state','country','verifiedUsers'])
			->when($search, function($q) use ($search) {
				$q->where(function($query) use ($search) {
					$like = '%' . $search . '%';
					$query->where('name', 'LIKE', $like)
						  ->orWhere('area', 'LIKE', $like)
						  ->orWhere('pincode', 'LIKE', $like)
						  ->orWhere(function($q2) use ($like) {
							  $q2->whereHas('city')
								 ->whereHas('city', function($cityQuery) use ($like) {
									 $cityQuery->where('name', 'LIKE', $like);
								 });
						  })
						  ->orWhere(function($q2) use ($like) {
							  $q2->whereHas('state')
								 ->whereHas('state', function($stateQuery) use ($like) {
									 $stateQuery->where('name', 'LIKE', $like);
								 });
						  })
						  ->orWhere(function($q2) use ($like) {
							  $q2->whereHas('country')
								 ->whereHas('country', function($countryQuery) use ($like) {
									 $countryQuery->where('name', 'LIKE', $like);
								 });
						  });
				});
			})
			->orderBy('updated_at','desc')
			->paginate(20)
			->appends(['search' => $search]); // This is important!

		if ($request->ajax()) {
			return view('admin.partials.neighbourhood-table',compact('neighborhoods'))->render();
		}

		return view('admin.neighbourhood.index',compact('neighborhoods'));
	}
	
    public function exportNeighborhoodExcel()
    {
        return Excel::download(new NeighborhoodExport(), 'neighborhoods.xlsx');
    }

    public function exportNeighborhoodPdf()
    {
        $data = (new NeighborhoodExport())->collection();
        $headings = (new NeighborhoodExport())->headings();

        $pdf = Pdf::loadView('admin.neighbourhood.exports.neighborhoods_pdf', [
            'headings' => $headings,
            'data' => $data
        ])->setPaper('a4', 'landscape');

        return $pdf->download('neighborhoods.pdf');
    }


    public function create(Request $request)
    {
        $countries = Country::all();
        return view('admin.neighbourhood.create', compact('countries'));
    }

    public function getstates($id)
    {
        $states = State::where('country_id', $id)->select('id', 'name')->orderBy('name', 'asc')->get(); // Select correct columns
        return response()->json($states);
		
    }

    public function getcity($id)
    {
        $cities = City::where('state_id', $id)->select('id', 'name')->orderBy('name', 'asc')->get(); // Select correct columns
        return response()->json($cities);
    }


    public function searchPlace(Request $request)
    {
        $query = $request->input('query');

        if (!$query) {
            return response()->json(['error' => 'Query is required'], 400);
        }

        $apiKey = "AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I";
        $url = 'https://places.googleapis.com/v1/places:searchText';

        $postData = json_encode([
            'textQuery' => $query
        ]);

        $headers = [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $apiKey,
            // Use the field paths as provided by the docs
            'X-Goog-FieldMask: places.displayName,places.formattedAddress,places.location'
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            return response()->json(['error' => $error], 500);
        }

        $data = json_decode($response, true);
        // dd($data);
        if (isset($data['places'])) {
            $places = array_map(function ($place) {
                return [
                    // Adjust mapping based on response structure.
                    'name' => $place['displayName']['text'] ?? '',
                    'formattedAddress' => $place['formattedAddress'] ?? '',
                    'latitude' => $place['location']['latitude'] ?? '',
                    'longitude' => $place['location']['longitude'] ?? ''
                ];
            }, $data['places']);

            return response()->json(['places' => $places]);
        }

        return response()->json(['places' => []]);
    }

    public function getPlaces(Request $request)
    {
        $query = $request->input('query');
        $apiKey = "AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I";

        if (!$query) {
            return response()->json(['places' => []]);
        }

        $url = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input=" . urlencode($query) . "&key=" . $apiKey;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        $places = [];
        if (!empty($data['predictions'])) {
            foreach ($data['predictions'] as $prediction) {
                $places[] = [
                    'name' => $prediction['description'],
                    'place_id' => $prediction['place_id']
                ];
            }
        }

        return response()->json(['places' => $places]);
    }

    public function getnearybydata(Request $request)
    {
        $radius = $request->input('radius');

        $lat =  $request->input('lat');
        $long =  $request->input('long');

        $latDiff = $radius / 111;
        $longDiff = $radius / (111 * cos(deg2rad($lat))); //Haversine / great-circle distance formula

        $neighborhoods = Neighborhood::selectRaw("
            *, 
            (6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + 
                sin(radians(?)) * sin(radians(latitude))
            )) AS distance
        ", [$lat, $long, $lat])
            ->whereBetween('latitude', [$lat - $latDiff, $lat + $latDiff])
            ->whereBetween('longitude', [$long - $longDiff, $long + $longDiff])
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->get();
        $data = [];
        foreach ($neighborhoods as $neigh) {
			
			$status=$neigh->status==0?"Inactive":"Active";
			// Get verified and unverified user counts
			$verifiedCount = $neigh->users()->where('verified', 1)->count();
			$unverifiedCount = $neigh->users()->where('verified', 0)->count();
            $color = sprintf("#%02x%02x%02x", rand(0, 255), rand(0, 255), rand(0, 255));
            $data[] = [
                'nearbyid' => $neigh->id,
                'lat' => (float) $neigh->latitude, // Float me cast karo
                'lng' => (float) $neigh->longitude,
                'radius' => (float) $neigh->primary_radius * 1000, // Float me cast karo
                'color' => sprintf("#%02x%02x%02x", rand(0, 255), rand(0, 255), rand(0, 255)),
                'name' => $neigh->name,
                'location' => $neigh->geo_address,
                'distance' => (6371 * acos(
                    cos(deg2rad($lat)) * cos(deg2rad($neigh->latitude)) *
                        cos(deg2rad($neigh->longitude) - deg2rad($long)) +
                        sin(deg2rad($lat)) * sin(deg2rad($neigh->latitude))
                )),
				'verified_members_count' => $verifiedCount,
				'unverified_members_count' => $unverifiedCount,
                'members_count' => optional($neigh->users)->count() ?? 0,
				'status' => $status,

            ];
        }
        // dd($data);
        return response()->json($data);
    }

    public function getnearybydataupdate(Request $request)
	{
		$radius = $request->input('radius');
		$lat = $request->input('lat');
		$long = $request->input('long');
		$neighborhood_id = $request->input('neighborhood_id');

		$latDiff = $radius / 111;
		$longDiff = $radius / (111 * cos(deg2rad($lat)));

		$neighborhoods = Neighborhood::selectRaw("
			*, 
			(6371 * acos(
				cos(radians(?)) * cos(radians(latitude)) * 
				cos(radians(longitude) - radians(?)) + 
				sin(radians(?)) * sin(radians(latitude))
			)) AS distance
		", [$lat, $long, $lat])
			->whereBetween('latitude', [$lat - $latDiff, $lat + $latDiff])
			->whereBetween('longitude', [$long - $longDiff, $long + $longDiff])
			->when($neighborhood_id, function ($query, $neighborhood_id) {
				return $query->where('id', '!=', $neighborhood_id); // ✅ Exclude current neighborhood
			})
			->having('distance', '<=', $radius)
			->orderBy('distance')
			->get();

		$existingIds = [];
		if ($neighborhood_id) {
			$neighborhood = Neighborhood::find($neighborhood_id);
			if ($neighborhood) {
				$existingIds = $neighborhood
					->defaultNearbyNeighborhoods()
					->pluck('default_nearby_neighborhood_id')
					->toArray();
			}
		}

		$data = [];
		foreach ($neighborhoods as $neigh) {
			$status = $neigh->status == 0 ? "Inactive" : "Active";
			// Get verified and unverified user counts
			$verifiedCount = $neigh->users()->where('verified', 1)->count();
			$unverifiedCount = $neigh->users()->where('verified', 0)->count();
			$data[] = [
				'nearbyid' => $neigh->id,
				'lat' => (float) $neigh->latitude,
				'lng' => (float) $neigh->longitude,
				'radius' => (float) $neigh->primary_radius * 1000,
				'color' => sprintf("#%02x%02x%02x", rand(0, 255), rand(0, 255), rand(0, 255)),
				'name' => $neigh->name,
				'location' => $neigh->geo_address,
				'distance' => (6371 * acos(
					cos(deg2rad($lat)) * cos(deg2rad($neigh->latitude)) *
					cos(deg2rad($neigh->longitude) - deg2rad($long)) +
					sin(deg2rad($lat)) * sin(deg2rad($neigh->latitude))
				)),
				'verified_members_count' => $verifiedCount,
				'unverified_members_count' => $unverifiedCount,
				'members_count' => optional($neigh->users)->count() ?? 0,
				'status' => $status,
				'is_selected' => in_array($neigh->id, $existingIds),
			];
		}

		return response()->json($data);
	}

    public function getnearybydatarough(Request $request)
    {
        $radius = $request->input('radius');

        $lat =  $request->input('lat');
        $long =  $request->input('long');

        $datas = ["lat" =>  $lat, "long" =>  $long];

        $data = [
            [
                'lat' => 28.571000,
                'lng' => 77.312000,
                'radius' => 300,
                'color' => '#FF5733'
            ],
            [
                'lat' => 28.572000,
                'lng' => 77.313000,
                'radius' => 500,
                'color' => '#33FF57'
            ],
            [
                'lat' => 28.573000,
                'lng' => 77.314000,
                'radius' => 700,
                'color' => '#3357FF'
            ]
        ];


        $lati_1 = 28.571000;
        $longi_1 =  77.312000;

        $lati_2 = 28.573000;
        $longi_2 =  77.314000;

        $radians = (3.14 / 180);

        $lati_1 = $lati_1 * $radians;
        $longi_1 = $longi_1 * $radians;
        $lati_2 = $lati_2 * $radians;
        $longi_2 = $longi_2 * $radians;

        $difflat = ($lati_2 - $lati_1);
        $difflong = ($longi_2 -  $longi_1);

        // now applying the formula 

        $sin = sin($difflat / 2);
        $sin_square_tetha = pow($sin, 2);

        $sin_lamda = sin($difflong / 2);
        $sin_square_tetha_lamda = pow($sin_lamda, 2);

        $cos_tetha_1 = cos($lati_1);
        $cos_tetha_2 = cos($lati_2);

        $a = ($sin_square_tetha + $cos_tetha_1 * $cos_tetha_2 * $sin_square_tetha_lamda);


        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = 6371 * $c;


        return response()->json($distance);
    }

    public function store(Request $request)
	{
		try {
			// Your code here
			$request->validate([
			'country' => 'required|integer',
			'state' => 'required|integer',
			'city' => 'required|integer',
			'pincode' => 'required|string|max:10',
			'geo_addr' => 'required|string',
			'nbd_name' => 'required|string|max:255',
			'nbd_desc' => 'nullable|string',
			'geo_lati' => 'required|numeric',
			'geo_longi' => 'required|numeric',
			'ndb_radius' => 'required|numeric|min:0',
			'radius' => 'required|numeric|min:0',
			'coverimage' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // max 2 MB
		]);
		
		// Duplicate check (case-insensitive for name)
		$exists = Neighborhood::where('country_id', $request->country)
			->where('state_id', $request->state)
			->where('city_id', $request->city)
			->where('pincode', $request->pincode)
			->whereRaw('LOWER(name) = ?', [strtolower($request->nbd_name)])
			->exists();

		if ($exists) {
			return redirect()->back()->withInput()->with([
				'status' => false,
				'message' => 'Neighbourhood already exists with the same Name, City, State, Country, and Pincode!',
			]);
		}

		// Neighbourhood Insert
		$neighbourhood = Neighborhood::create([
			'country_id' => $request->country,
			'state_id' => $request->state,
			'city_id' => $request->city,
			'pincode' => $request->pincode,
			'geo_address' => $request->geo_addr,
			'name' => $request->nbd_name,
			'description' => $request->nbd_desc,
			'latitude' => $request->geo_lati,
			'longitude' => $request->geo_longi,
			'primary_radius' => $request->ndb_radius,
			'secondary_radius' => $request->radius,
			'area' => $request->nbd_name,
			'status' => 1,
			'created_by' => Auth::guard('admin')->id(),
		]);

		// File Upload (Agar file mili to)
		if ($request->hasFile('coverimage')) {
			$file = $request->file('coverimage');

			if (in_array($file->getClientOriginalExtension(), ['jpg', 'jpeg', 'png'])) {
				// File ko direct store karo
				$path = $file->store('public/neighbourhood_cover_images');

				// Database ke andar path update karo
				$neighbourhood->update([
					'cover_image' => str_replace('public/', 'storage/', $path),
				]);
			}
		}

		// Handle checkbox data - only save CHECKED neighborhoods (selected = 1)
		$selectedNearbyIds = [];
		if ($request->has('table_data')) {
			foreach ($request->table_data as $id => $data) {
				// Only create records for neighborhoods that are actually checked (selected = 1)
				if (isset($data['selected']) && $data['selected'] == '1') {
					$selectedNearbyIds[] = (int)$id;
					
					DefaultNearbyNeighborhood::create([
						'neighborhood_id' => $neighbourhood->id,
						'default_nearby_neighborhood_id' => $id,
					]);
					
					// Bidirectional: Add current neighborhood to the selected neighborhood's nearby list
					$exists = DefaultNearbyNeighborhood::where('neighborhood_id', $id)
						->where('default_nearby_neighborhood_id', $neighbourhood->id)
						->exists();
						
					if (!$exists) {
						DefaultNearbyNeighborhood::create([
							'neighborhood_id' => $id,
							'default_nearby_neighborhood_id' => $neighbourhood->id,
						]);
					}
					
					// Update users in the selected neighborhood to include new neighborhood
					$usersInSelectedNeighborhood = User::where('neighborhood_id', $id)->get();
					foreach ($usersInSelectedNeighborhood as $user) {
						$nearbyExists = NearbyNeighborhood::where('user_id', $user->id)
							->where('neighborhood_id', $neighbourhood->id)
							->exists();
							
						if (!$nearbyExists) {
							NearbyNeighborhood::create([
								'user_id' => $user->id,
								'neighborhood_id' => $neighbourhood->id,
								'status' => true,
							]);
						}
					}
				}
			}
		}
		
		// Update users in the new neighborhood to include selected nearby neighborhoods
		if (!empty($selectedNearbyIds)) {
			$usersInNewNeighborhood = User::where('neighborhood_id', $neighbourhood->id)->get();
			foreach ($usersInNewNeighborhood as $user) {
				foreach ($selectedNearbyIds as $nearbyId) {
					$nearbyExists = NearbyNeighborhood::where('user_id', $user->id)
						->where('neighborhood_id', $nearbyId)
						->exists();
						
					if (!$nearbyExists) {
						NearbyNeighborhood::create([
							'user_id' => $user->id,
							'neighborhood_id' => $nearbyId,
							'status' => true,
						]);
					}
				}
			}
		}

		// Success Response
		return redirect()->route('neighborhood.index')->with([
			'status' => true,
			'message' => 'Neighbourhood created successfully!',
		]);
		} catch (\Exception $e) {
			\Log::error('Neighborhood store error: ' . $e->getMessage());
			\Log::error($e->getTraceAsString());
			return redirect()->back()->withInput()->with([
				'error' => 'An error occurred: ' . $e->getMessage()
			]);
		}		
	}
	
    public function delete(Request $request, $id)
    {
        $neighbourhood = Neighborhood::where('id', $id)->first();

        if (!$neighbourhood) {
            return back()->with('error', 'Neighborhood not found.');
        }

        // Check if users are associated with this neighborhood
        if ($neighbourhood->users()->exists()) {
            return back()->with('error', 'Cannot delete neighborhood. Users are already associated with this neighborhood.');
        }

        // Delete related DefaultNearbyNeighborhoods and NearbyNeighborhoods
        DefaultNearbyNeighborhood::where('neighborhood_id', $id)->delete();
        NearbyNeighborhood::where('neighborhood_id', $id)->delete();

        // Delete the neighborhood
        $neighbourhood->delete();

        return back()->with('success', 'Neighborhood deleted successfully.');
    }





    //  Updation of Neighbourhood Started

    public function updateView(Request $request, $id)
    {
        $neighbourhood = Neighborhood::with(['state', 'defaultNearbyNeighborhoods'])->find($id);

        $countries = Country::all();
        // dd($neighbourhood);
        return view('admin.neighbourhood.update', compact('neighbourhood', 'countries'));
    }

    public function updateStore(Request $request)
	{
		try {
			$request->validate([
				'id' => 'required|integer|exists:neighborhoods,id',
				'country' => 'required|integer',
				'state' => 'required|integer',
				'city' => 'required|integer',
				'pincode' => 'required|string|max:10',
				'geo_addr' => 'required|string',
				'nbd_name' => 'required|string|max:255',
				'nbd_desc' => 'sometimes|nullable|string',
				'geo_lati' => 'required|numeric',
				'geo_longi' => 'required|numeric',
				'ndb_radius' => 'required|numeric|min:0',
				'radius' => 'required|numeric|min:0',
				'coverimage' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
			]);
		} catch (\Illuminate\Validation\ValidationException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Validation failed!',
				'errors' => $e->errors(),
			], 422);
		}

		$neighbourhood = Neighborhood::find($request->id);

		// Store old nearby neighborhoods before update (for bidirectional sync)
		$oldNearbyIds = $neighbourhood->defaultNearbyNeighborhoods()
			->pluck('default_nearby_neighborhood_id')
			->toArray();

		// Build update data array
		$updateData = [
			'country_id' => $request->country,
			'state_id' => $request->state,
			'city_id' => $request->city,
			'pincode' => $request->pincode,
			'geo_address' => $request->geo_addr,
			'name' => $request->nbd_name,
			'latitude' => $request->geo_lati,
			'longitude' => $request->geo_longi,
			'primary_radius' => $request->ndb_radius,
			'secondary_radius' => $request->radius,
			'area' => $request->nbd_name,
			'status' => 1,
			'updated_by' => Auth::guard('admin')->id(),
		];

		// Only add description if field exists in input to avoid null-overwrite
		if ($request->has('nbd_desc')) {
			$updateData['description'] = $request->nbd_desc ?? $neighbourhood->description;
		}

		// Update the neighborhood with the complete data
		$neighbourhood->update($updateData);

		if ($request->hasFile('coverimage')) {
			$file = $request->file('coverimage');

			if (in_array($file->getClientOriginalExtension(), ['jpg', 'jpeg', 'png'])) {
				// Old image ko delete karo
				if ($neighbourhood->cover_image) {
					$oldPath = str_replace('storage/', 'public/', $neighbourhood->cover_image);
					$oldPath = str_replace('public/', '', $oldPath); // Fix delete path
					\Storage::delete($oldPath);
				}
				$path = $file->store('neighbourhood_cover_images', 'public');
				$neighbourhood->update([
					'cover_image' => 'storage/' . $path,
				]);
			}
		}

		// Get selected IDs from request
		$selectedIds = [];
		if ($request->has('table_data')) {
			foreach ($request->table_data as $id => $data) {
				if ($data['selected'] == 1) {
					$selectedIds[] = (int)$id;
				}
			}
		}

		// 1. First, update the current neighborhood's nearby list
		DefaultNearbyNeighborhood::where('neighborhood_id', $neighbourhood->id)->delete();
		
		foreach ($selectedIds as $nearbyId) {
			DefaultNearbyNeighborhood::create([
				'neighborhood_id' => $neighbourhood->id,
				'default_nearby_neighborhood_id' => $nearbyId,
			]);
		}

		// 2. Bidirectional sync - update other neighborhoods' nearby lists
		$oldNearbyIds = collect($oldNearbyIds);
		$newNearbyIds = collect($selectedIds);
		
		// Neighborhoods that were ADDED to nearby list
		$addedNearbyIds = $newNearbyIds->diff($oldNearbyIds);
		
		// Neighborhoods that were REMOVED from nearby list  
		$removedNearbyIds = $oldNearbyIds->diff($newNearbyIds);

		// For ADDED neighborhoods: Add current neighborhood to their nearby list
		foreach ($addedNearbyIds as $addedId) {
			// Check if relationship doesn't already exist
			$exists = DefaultNearbyNeighborhood::where('neighborhood_id', $addedId)
				->where('default_nearby_neighborhood_id', $neighbourhood->id)
				->exists();
				
			if (!$exists) {
				DefaultNearbyNeighborhood::create([
					'neighborhood_id' => $addedId,
					'default_nearby_neighborhood_id' => $neighbourhood->id,
				]);
			}
		}

		// For REMOVED neighborhoods: Remove current neighborhood from their nearby list
		foreach ($removedNearbyIds as $removedId) {
			DefaultNearbyNeighborhood::where('neighborhood_id', $removedId)
				->where('default_nearby_neighborhood_id', $neighbourhood->id)
				->delete();
		}

		// 3. Update ALL affected neighborhoods' users (both current and bidirectional neighborhoods)
		$allAffectedNeighborhoodIds = collect([$neighbourhood->id])
			->merge($newNearbyIds)
			->merge($oldNearbyIds)
			->unique()
			->filter()
			->values();

		foreach ($allAffectedNeighborhoodIds as $affectedNeighborhoodId) {
			$affectedNeighborhood = Neighborhood::find($affectedNeighborhoodId);
			if (!$affectedNeighborhood) continue;

			// Get the final default-nearby IDs for this affected neighborhood
			$defaultNearbyIds = $affectedNeighborhood->defaultNearbyNeighborhoods()
				->pluck('default_nearby_neighborhood_id')
				->filter()
				->unique()
				->values();

			// Load all users who belong to this affected neighborhood
			$users = $affectedNeighborhood->users()->select('id')->get();

			// For each user, sync NearbyNeighborhood rows to match defaults
			foreach ($users as $user) {
				// Fetch current nearby entries for the user
				$current = $user->nearbyNeighborhoods()
					->pluck('neighborhood_id')
					->toArray();

				$toAttach = collect($defaultNearbyIds)->diff($current)->values();
				$toDetach = collect($current)->diff($defaultNearbyIds)->values();

				// Create missing rows (status true by default)
				foreach ($toAttach as $nid) {
					// Check if relationship doesn't already exist
					$exists = $user->nearbyNeighborhoods()
						->where('neighborhood_id', $nid)
						->exists();
						
					if (!$exists) {
						$user->nearbyNeighborhoods()->create([
							'neighborhood_id' => $nid,
							'status' => true,
						]);
					}
				}

				// Delete rows no longer in defaults
				if ($toDetach->isNotEmpty()) {
					$user->nearbyNeighborhoods()
						->whereIn('neighborhood_id', $toDetach)
						->delete();
				}
			}
		}

		// Success Response
		return redirect()->route('neighborhood.index')->with([
			'status' => true,
			'message' => 'Neighbourhood updated successfully!'
		]);
	}
	
    public function auto_form()
    {
        return view('admin.neighbourhood.auto');
    }

    public function auto_store(Request $request)
    {
        $request->validate([
            'neighbourhood_name' => 'required',
        ]);

        $neigh_name = $request->input('neighbourhood_name');

        $apiKey = "AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I";
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://places.googleapis.com/v1/places:searchText",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Goog-Api-Key: ' . $apiKey,
                // 'X-Goog-FieldMask: places.displayName,places.formattedAddress,places.addressComponents,places.location,places.id'
                'X-Goog-FieldMask: places.displayName,places.formattedAddress,places.addressComponents.longText,places.addressComponents.shortText,places.addressComponents.types,places.location,places.id'

            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                "textQuery" => $neigh_name,
            ]),
        ]);

        $response = curl_exec($curl);
        curl_close($curl);

        $places = json_decode($response, true);

        if (!isset($places['places'][0])) {
            return response()->json(['error' => 'No place found!'], 404);
        }

        $place = $places['places'][0];
        // dd($place);
        $addressComponents = $place['addressComponents'];
        $data = [
            'name' => $place['displayName']['text'] ?? null,
            'description' => $neigh_name,
            'cover_image' => null,
            'latitude' => $place['location']['latitude'] ?? null,
            'longitude' => $place['location']['longitude'] ?? null,
            'geo_address' => $place['formattedAddress'] ?? null,
            'area' => null,
            'city_id' => null,
            'state_id' => null,
            'country_id' => null,
            'pincode' => null,
            'primary_radius' => 1,
            'secondary_radius' => 0,
            'status' => 0,
        ];

        foreach ($addressComponents as $component) {
            if (in_array('sublocality_level_1', $component['types'])) {
                $data['area'] = $component['longText'];
            } elseif (in_array('locality', $component['types'])) {
                $cityName = trim(strtolower($component['longText']));
                $data['city_id'] = City::whereRaw('LOWER(name) = ?', [$cityName])->value('id') ?? null;
            } elseif (in_array('administrative_area_level_1', $component['types'])) {
                $stateName = trim(strtolower($component['longText']));
                $data['state_id'] = State::whereRaw('LOWER(name) = ?', [$stateName])->value('id') ?? null;
            } elseif (in_array('country', $component['types'])) {
                $countryName = trim(strtolower($component['longText']));
                $data['country_id'] = Country::whereRaw('LOWER(name) = ?', [$countryName])->value('id') ?? null;
            } elseif (in_array('postal_code', $component['types'])) {
                $data['pincode'] = $component['longText'];
            }
        }
        // dd($data);
        $insert = Neighborhood::create($data);

        // if($insert){
        //     return response()->json(['message' => 'data inserted succesfully']);
        // }

        if ($insert) {
            return redirect()->route('neighborhood.edit', ['id' => $insert->id]);
        }
    }

    public function auto_store_excel(Request $request)
    {
        try {
            $request->validate([
                'excel_file' => 'required|file|mimes:xlsx,xls,csv',
            ]);

            $file = $request->file('excel_file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $roughdata = $sheet->toArray();
            
            // Store column info for display
            $columnInfo = [];
            if (!empty($roughdata[0])) {
                foreach ($roughdata[0] as $index => $columnName) {
                    $columnInfo[] = [
                        'column_letter' => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1),
                        'column_index' => $index,
                        'column_name' => $columnName ?? 'N/A'
                    ];
                }
            }
            
            $inserted_data = [];
            $failed_data = [];
            $num = count($roughdata);
            
            if ($num <= 1) {
                return redirect()->route('auto.form')
                    ->with('excel_columns', $columnInfo)
                    ->with('error', 'No data rows found in the Excel file. Please check your file format.');
            }
            
            // Process each row starting from row 2 (index 1)
            for ($i = 1; $i < $num; $i++) {
                $row = $roughdata[$i];
                
                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }
                
                // Map Excel columns to database fields
                // Expected columns: name, description, latitude, longitude, geo_address, area, city_id, state_id, country_id, pincode, primary_radius, secondary_radius
                $neighborhoodData = [
                    'name' => !empty($row[0]) ? trim($row[0]) : null,
                    'description' => !empty($row[1]) ? trim($row[1]) : null,
                    'cover_image' => null,
                    'latitude' => !empty($row[2]) ? floatval($row[2]) : null,
                    'longitude' => !empty($row[3]) ? floatval($row[3]) : null,
                    'geo_address' => !empty($row[4]) ? trim($row[4]) : null,
                    'area' => !empty($row[5]) ? trim($row[5]) : null,
                    'city_id' => !empty($row[6]) ? intval($row[6]) : null,
                    'state_id' => !empty($row[7]) ? intval($row[7]) : null,
                    'country_id' => !empty($row[8]) ? intval($row[8]) : null,
                    'pincode' => !empty($row[9]) ? trim($row[9]) : null,
                    'primary_radius' => !empty($row[10]) ? floatval($row[10]) : 1,
                    'secondary_radius' => !empty($row[11]) ? floatval($row[11]) : 0,
                    'status' => 0,
                ];
                
                // Validate required fields
                if (empty($neighborhoodData['name'])) {
                    $failed_data[] = [
                        'neighborhood_name' => 'Row ' . ($i + 1),
                        'reason' => 'Name is required'
                    ];
                    continue;
                }
                
                try {
                    $insert = Neighborhood::create($neighborhoodData);
                    
                    if ($insert) {
                        $inserted_data[] = [$insert->name => route('neighborhood.edit', $insert->id)];
                    } else {
                        $failed_data[] = [
                            'neighborhood_name' => $neighborhoodData['name'],
                            'reason' => 'Database insertion failed'
                        ];
                    }
                } catch (\Exception $e) {
                    $failed_data[] = [
                        'neighborhood_name' => $neighborhoodData['name'],
                        'reason' => 'Database error: ' . $e->getMessage()
                    ];
                }
            }
            
            if (empty($inserted_data) && empty($failed_data)) {
                return redirect()->route('auto.form')
                    ->with('excel_columns', $columnInfo)
                    ->with('error', 'No valid data found in Excel file.');
            }
            
            return redirect()->route('auto.form')
                ->with('excel_columns', $columnInfo)
                ->with('success', count($inserted_data) . ' neighborhoods created successfully!')
                ->with('failed_data', $failed_data)
                ->with('inserted_data', $inserted_data);
                
        } catch (\Exception $e) {
            Log::error('Excel upload error: ' . $e->getMessage());
            return redirect()->route('auto.form')
                ->with('error', 'Error processing Excel file: ' . $e->getMessage());
        }
    }
	
	public function indexNeighSearch()
    {
        return view('admin.neighbourhood.search');
    }
	
	public function searchNeighborhood(Request $request)
	{
		$term        = trim((string) urldecode($request->input('searchTextField', '')));
		$type        = $request->input('type');
		$verified    = filter_var($request->input('verified', ''), FILTER_VALIDATE_BOOLEAN);
		$unverified  = filter_var($request->input('unverified', ''), FILTER_VALIDATE_BOOLEAN);
		$centerLat   = $request->filled('lat') ? (float) $request->input('lat') : null;
		$centerLng   = $request->filled('lng') ? (float) $request->input('lng') : null;
		$radiusKm    = (float) $request->input('radius_km', 0);

		// UPDATED: Load nearby neighborhoods with member counts using relations
		$query = Neighborhood::query()
			->with([
				'city:id,name',
				'state:id,name',
				'country:id,name',
				'defaultNearbyNeighborhoods.defaultNearby' => function($q) {
					$q->select('id', 'name', 'latitude', 'longitude', 'primary_radius', 'secondary_radius', 'geo_address')
					  ->withCount('users as member_count'); // Automatically loads total member count
				}
			])
			->where('status', true);

		// Text search
		if ($term !== '') {
			$query->where(function ($q) use ($term, $type) {
				$like = '%' . $term . '%';
				$q->where('name', 'like', $like)
				  ->orWhere('area', 'like', $like)
				  ->orWhere('geo_address', 'like', $like)
				  ->orWhere('pincode', 'like', $like);
				$q->orWhereHas('city', function ($qc) use ($like) {
					$qc->where('name', 'like', $like);
				})->orWhereHas('state', function ($qs) use ($like) {
					$qs->where('name', 'like', $like);
				})->orWhereHas('country', function ($qn) use ($like) {
					$qn->where('name', 'like', $like);
				});                
			});
		}

		// Nearby filter
		if ($centerLat !== null && $centerLng !== null && $radiusKm > 0) {
			$query->select('neighborhoods.*')->selectRaw(
				'(6371 * acos( cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)) )) as distance_km',
				[$centerLat, $centerLng, $centerLat]
			)->having('distance_km', '<=', $radiusKm)
			  ->orderBy('distance_km');
		} else {
			$query->orderBy('name');
		}

		// Member count for main neighborhoods (with filters if applied)
		$query->withCount(['users as member_count' => function ($uq) use ($verified, $unverified) {
			if ($verified && !$unverified) {
				$uq->where('verified', 1);
			} elseif ($unverified && !$verified) {
				$uq->where('unverified', 1);
			}
		}]);

		$neighborhoods = $query->get();

		// Users filter
		$users = collect();
		if (($verified || $unverified) && $neighborhoods->isNotEmpty()) {
			$userQuery = User::query()
				->select('id', 'first_name as firstname', 'last_name as lastname', 'latitude', 'longitude', 'verified', 'unverified', 'neighborhood_id', 'pincode')
				->whereNotNull('latitude')
				->whereNotNull('longitude')
				->where('latitude', '!=', 0)
				->where('longitude', '!=', 0);

			if ($verified && !$unverified) {
				$userQuery->where('verified', 1);
			} elseif ($unverified && !$verified) {
				$userQuery->where('unverified', 1);
			}

			$nbdIds    = $neighborhoods->pluck('id')->filter()->values();
			$pincodes  = $neighborhoods->pluck('pincode')->filter()->unique()->values();

			$userQuery->where(function ($uq) use ($nbdIds, $pincodes) {
				if ($nbdIds->isNotEmpty()) {
					$uq->orWhereIn('neighborhood_id', $nbdIds);
				}
				if ($pincodes->isNotEmpty()) {
					$uq->orWhereIn('pincode', $pincodes);
				}
			});

			$users = $userQuery->get();
		}

		if ($neighborhoods->isNotEmpty() || $users->isNotEmpty()) {
			return response()->json([
				'status' => 'success',
				'data'   => $neighborhoods,
				'users'  => $users,
				'debug'  => [
					'user_count' => $users->count(),
					'verified_count' => $users->where('verified', 1)->count(),
					'unverified_count' => $users->where('unverified', 1)->count(),
					'search_term' => $term,
					'filters' => ['verified' => $verified, 'unverified' => $unverified]
				]
			]);
		}

		return response()->json([
			'status'  => 'failure',
			'message' => 'No Data Found',
		]);
	}
	
	
	/**
	 * Deactivate a neighborhood if no users exist
	 */
	public function deactivate(Request $request, $id)
	{
		try {
			// Find the neighborhood
			$neighborhood = Neighborhood::findOrFail($id);
			
			// Check if any users exist in this neighborhood
			$userCount = User::where('neighborhood_id', $id)->count();
			
			if ($userCount > 0) {
				return back()->with('error', "Cannot deactivate neighborhood. There are {$userCount} user(s) associated with this neighborhood.");
			}
			
			// Check if any users have this neighborhood in their nearby neighborhoods
			$nearbyUserCount = NearbyNeighborhood::where('neighborhood_id', $id)->count();
				
			if ($nearbyUserCount > 0) {
				return back()->with('error', "Cannot deactivate neighborhood. This neighborhood is used as a nearby neighborhood for {$nearbyUserCount} user(s).");
			}
			
			// Also check in default_nearby_neighborhoods table
			// Check what column name is actually used in this table
			$defaultNearbyCount = DefaultNearbyNeighborhood::where('neighborhood_id', $id)->count();
				
			if ($defaultNearbyCount > 0) {
				return back()->with('error', "Cannot deactivate neighborhood. This neighborhood is used as a default nearby neighborhood for {$defaultNearbyCount} neighborhood(s).");
			}
			
			// Deactivate the neighborhood (set status to 0)
			$neighborhood->status = 0;
			$neighborhood->save();
			
			return back()->with('success', 'Neighborhood deactivated successfully.');
			
		} catch (\Exception $e) {
			return back()->with('error', 'Error deactivating neighborhood: ' . $e->getMessage());
		}
	}
}
