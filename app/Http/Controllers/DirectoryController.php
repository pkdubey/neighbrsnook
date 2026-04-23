<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Directory;
use Illuminate\Support\Facades\DB;
use App\Models\DirectoryNeighborhood;
use Illuminate\Http\Request;
use App\Models\Neighborhood;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage as StorageBase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Intervention\Image\Facades\Image;
use App\Models\DirectoryCategory;
use App\Models\NearbyNeighborhood;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExportDirectories;
use PDF;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\DefaultNearbyNeighborhood;

class DirectoryController extends Controller
{

    public static function encryptdata($data)
    {
        try {
            $encryptedData = Crypt::encrypt(json_encode($data));
            return $encryptedData;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Encryption failed!'
            ], 500);
        }
    }

    public function index()
    {
        $user = Auth::user();
        $nid  = $user->neighborhood_id;


        $defaultNearbyNids = DefaultNearbyNeighborhood::where('neighborhood_id', $nid)
            ->pluck('default_nearby_neighborhood_id') // ✅ correct column
            ->toArray();

        // dd($defaultNearbyNids);


        $allNeighborhoodIds = array_values(array_unique(
            array_merge([$nid], $defaultNearbyNids)
        ));

        // dd($allNeighborhoodIds);


        $directories = Directory::whereHas('neighborhoods', function ($q) use ($allNeighborhoodIds) {
            $q->whereIn('neighborhood_id', $allNeighborhoodIds);
        })
            ->with(['category', 'neighborhoods', 'cities'])
            ->get()
             ->unique('id');

        $grouped = $directories->groupBy(function ($item) {
            return $item->category->title ?? 'Unknown';
        });

        $data = [];

        foreach ($grouped as $categoryName => $dirs) {
            foreach ($dirs as $dir) {
                $data[] = [
                    'id'            => $dir->id,
                    'category'      => $categoryName,
                    'name'          => $dir->name,
                    'contact_one'   => $dir->contact_one,
                    'contact_two'   => $dir->contact_two,
                    'lat'           => $dir->lat,
                    'longt'         => $dir->longt,
                    'city'          => optional($dir->cities)->name,
                    'address'       => $dir->address,
                    'website_links' => $dir->website_links,
                ];
            }
        }

        $message = empty($data)
            ? 'Directory list is empty.'
            : 'Directory list fetched successfully.';


        $wrappedData = self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => $message,
            'neighbourhood_name' => $user->neighborhood->name ?? null,
            'data' => $data,
        ]);


        return response()->json([
            'status'  => true,
            'code'    => 200,
            'message' => $message,
            'data'    => $wrappedData,
        ]);
    }


    public function index_old()
    {

        $user = Auth::user();
        $id = $user->id;
        $nid = $user->neighborhood_id;

        $nearby = DefaultNearbyNeighborhood::where('neighborhood_id', $nid)
            ->pluck('neighborhood_id')
            ->get();
        $nearby_nids = [];
        foreach ($nearby as $nby) {
            $nearby_nids[] = $nby->neighborhood_id;
        }


        $directories = Directory::whereHas('neighborhoods', function ($query) use ($nid) {
            $query->where('neighborhood_id', $nid);
        })->with(['category', 'neighborhoods', 'cities'])->get();

        if ($directories->isEmpty() && !empty($nearby_nids)) {
            $directories = Directory::whereHas('neighborhoods', function ($query) use ($nearby_nids) {
                $query->whereIn('neighborhood_id', $nearby_nids);
            })->with(['category', 'neighborhoods', 'cities'])->get();
        }

        // if ($directories->isEmpty()) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 200,
        //         'message' => 'We are Coming Soon',
        //     ]);
        // }
        $grouped = $directories->groupBy(function ($item) {
            return $item->category->title ?? 'Unknown';
        });

        $data = [];

        foreach ($grouped as $categoryName => $dirs) {
            foreach ($dirs as $dir) {
                $data[] = [
                    'id' => $dir->id,
                    'category' => $categoryName,
                    'name' => $dir->name,
                    'contact_one' => $dir->contact_one,
                    'contact_two' => $dir->contact_two,
                    'lat' => $dir->lat,
                    'longt' => $dir->longt,
                    'city' => optional($dir->cities)->name,
                    'address' => $dir->address,
                    // 'pincode' => $dir->pincode,
                    'website_links' => $dir->website_links,
                ];
            }
        }

        $isEmpty = empty($data);

        $message = $isEmpty
            ? 'Directory list is empty.'
            : 'Directory list fetched successfully.';

        $wrappedData = self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => $message,
            'neighbourhood_name' => $user->neighborhood->name ?? null,
            'data' => $data,
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $message,
            'data' => $wrappedData,
        ]);
    }

    // Dummy encryptdata function, replace with your real encryption logic


    // Admin View: Directory List Page
    public function adminIndex(Request $request)
    {
        $query = $request->input('query');

        $directories = Directory::with(['category', 'neighborhoods'])
            ->when($query, function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                    ->orWhereHas('category', function ($cq) use ($query) {
                        $cq->where('title', 'LIKE', "%{$query}%");
                    })
                    ->orWhereHas('neighborhoods', function ($nq) use ($query) {
                        $nq->where('name', 'LIKE', "%{$query}%");
                    })
                    ->orWhere('contact_one', 'LIKE', "%{$query}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        if ($request->ajax()) {
            return view('admin.partials.directory-list-table', compact('directories'))->render();
        }

        return view('admin.directory.index', compact('directories'));
    }

    public function exportExcel()
    {
        $directories = Directory::with(['category', 'neighborhoods'])
            ->orderBy('id', 'desc')
            ->get();

        return Excel::download(new ExportDirectories($directories), 'directories_list.xlsx');
    }

    public function exportPDF()
    {
        $directories = Directory::with(['category', 'neighborhoods'])
            ->orderBy('id', 'desc')
            ->get();

        $pdf = Pdf::loadView('admin.directory.pdf', compact('directories'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('directories_list.pdf');
    }

    // Admin View: Create Form
    public function create()
    {
        $categories = DirectoryCategory::where('status', 1)->get();
        $neighborhoods = Neighborhood::where('status', 1)->get();
        $countries = Country::all();

        return view('admin.directory.create', compact('categories', 'neighborhoods', 'countries'));
    }
    public function getNeighborhoodsByCity($cityId)
    {
        return Neighborhood::where('city_id', $cityId)
            ->where('status', 1)
            ->select('id', 'name')
            ->get();
    }

    // Store Directory (Admin Form Submission)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'contact_one' => 'required|string|max:20',
            'category_id' => 'required|exists:directory_categories,id',
            'neighborhoods' => 'required|array',
            'neighborhoods.*' => 'exists:neighborhoods,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $request->only([
            'category_id',
            'name',
            'contact_one',
            'contact_two',
            'lat',
            'longt',
            'city',
            'address',
            'pincode',
            'website_links',
        ]);

        $data['created_by'] = auth('admin')->id(); // 👈 Admin ID set ki


        $directory = Directory::create($data);

        $directory->neighborhoods()->sync($request->neighborhoods);

        return redirect()->route('admin.directory.index')->with('success', 'Directory created successfully.');
    }


    // Update Directory Form
    public function edit($id)
    {
        $directory = Directory::with('neighborhoods', 'cities.state.country')->findOrFail($id);
        $categories = DirectoryCategory::where('status', 1)->get();
        $countries = Country::all();

        return view('admin.directory.edit', compact('directory', 'categories', 'countries'));
    }


    // Update Directory Save
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'contact_one' => 'required|string|max:20',
            'category_id' => 'required|exists:directory_categories,id',
            'neighborhoods' => 'required|array',
            'neighborhoods.*' => 'exists:neighborhoods,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $directory = Directory::findOrFail($id);

        $data = $request->only([
            'category_id',
            'name',
            'contact_one',
            'contact_two',
            'lat',
            'longt',
            'city',
            'address',
            'pincode',
            'website_links',
        ]);

        $data['updated_by'] = auth('admin')->id(); // 👈 Admin ki ID yaha set kar

        $directory->update($data);

        $directory->neighborhoods()->sync($request->neighborhoods);

        return redirect()->route('admin.directory.index')->with('success', 'Directory updated successfully.');
    }

    // Directory Categories CRUD
    public function categoriesIndex()
    {
        $categories = DirectoryCategory::all();
        return view('admin.directory.categories.index', compact('categories'));
    }

    public function categoriesForm($id = null)
    {
        $category = $id ? DirectoryCategory::findOrFail($id) : null;
        return view('admin.directory.categories.form', compact('category'));
    }

    public function categoriesSave(Request $request)
    {
        $rules = [
            'title' => 'required|string|max:255',
            'typeimage' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = [
            'title' => $request->title,
            'status' => $request->status ?? 1,
            'createdon' => now(),
            'createby' => auth('admin')->id(), // 👈 Admin guard se ID li
        ];

        if ($request->hasFile('typeimage')) {
            $file = $request->file('typeimage');
            $filename = 'category_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('directory_categories', $filename, 'public');
            $data['typeimage'] = $path;
        }

        DirectoryCategory::updateOrCreate(
            ['id' => $request->id],
            $data
        );

        return redirect()->route('admin.directory.categories.index')->with('success', 'Category saved successfully.');
    }

    public function destroy($id)
    {
        $directory = Directory::findOrFail($id);
        $directory->neighborhoods()->detach(); // Optional: remove relationships
        $directory->delete();

        return redirect()->route('admin.directory.index')->with('success', 'Directory deleted successfully.');
    }

    public function categoriesDelete($id)
    {
        $category = DirectoryCategory::findOrFail($id);
        $category->delete();

        return redirect()->route('admin.directory.categories.index')->with('success', 'Category deleted successfully.');
    }
}
