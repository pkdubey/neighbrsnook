<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbySubcategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = NearbyBusinessSubcategory::with(['category', 'creator']);
        
        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('category', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $subcategories = $query->latest()->paginate(15);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        
        if ($request->ajax()) {
            return view('admin.nearby.partials.subcategories-table', compact('subcategories'))->render();
        }
        
        return view('admin.nearby.subcategories.index', compact('subcategories', 'categories'));
    }

    public function create(Request $request)
    {
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $selectedCategory = $request->get('category_id');
        
        return view('admin.nearby.subcategories.create', compact('categories', 'selectedCategory'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:nearby_business_categories,id',
            'name' => 'required|string|max:255|unique:nearby_business_subcategories,name',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'synonyms' => 'nullable|string',
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean'
        ]);

        $data = [
            'category_id' => $request->category_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'status' => $request->boolean('status', true),
            'created_by' => Auth::guard('admin')->id()
        ];

        // Process synonyms
        if ($request->filled('synonyms')) {
            $synonyms = array_map('trim', explode(',', $request->synonyms));
            $data['synonyms'] = json_encode($synonyms);
        }

        // Upload icon
        if ($request->hasFile('icon')) {
            $path = $request->file('icon')->store('nearby/subcategories', 'public');
            $data['icon'] = $path;
        }

        $subcategory = NearbyBusinessSubcategory::create($data);

        return redirect()->route('nearby.subcategories.index')
            ->with('success', 'Subcategory created successfully.');
    }

    public function edit($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        
        return view('admin.nearby.subcategories.edit', compact('subcategory', 'categories'));
    }

   public function update(Request $request, $id)
	{
		$subcategory = NearbyBusinessSubcategory::findOrFail($id);

		$request->validate([
			'category_id' => 'required|exists:nearby_business_categories,id',
			'name' => [
				'required',
				'string',
				'max:255',
				Rule::unique('nearby_business_subcategories')->ignore($id)
			],
			'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
			'synonyms' => 'nullable|string',
			'description' => 'nullable|string|max:1000',
			'status' => 'boolean'
		]);

		$data = [
			'category_id' => $request->category_id,
			'name' => $request->name,
			'slug' => Str::slug($request->name),
			'description' => $request->description,
			'status' => $request->boolean('status', true),
			'updated_by' => Auth::guard('admin')->id()
		];

		// Process synonyms - assign as array, NOT json_encode
		if ($request->filled('synonyms')) {
			$synonyms = array_map('trim', explode(',', $request->synonyms));
			$data['synonyms'] = $synonyms; // Let the cast handle JSON conversion
		} else {
			$data['synonyms'] = null;
		}

		// Upload new icon
		if ($request->hasFile('icon')) {
			// Delete old icon
			if ($subcategory->icon) {
				Storage::disk('public')->delete($subcategory->icon);
			}
			$path = $request->file('icon')->store('nearby/subcategories', 'public');
			$data['icon'] = $path;
		}

		$subcategory->update($data);

		return redirect()->route('nearby.subcategories.index')
			->with('success', 'Subcategory updated successfully.');
	}

    public function destroy($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        
        // Check if subcategory has businesses
        if ($subcategory->businesses()->exists()) {
            return redirect()->back()->with('error', 
                'Cannot delete subcategory with associated businesses.');
        }
        
        // Delete icon
        if ($subcategory->icon) {
            Storage::disk('public')->delete($subcategory->icon);
        }
        
        $subcategory->delete();
        
        return redirect()->route('nearby.subcategories.index')
            ->with('success', 'Subcategory deleted successfully.');
    }

    public function toggleStatus($id)
    {
        $subcategory = NearbyBusinessSubcategory::findOrFail($id);
        $subcategory->status = !$subcategory->status;
        $subcategory->updated_by = Auth::guard('admin')->id();
        $subcategory->save();
        
        $status = $subcategory->status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Subcategory {$status} successfully.");
    }

    public function getByCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:nearby_business_categories,id'
        ]);
        
        $subcategories = NearbyBusinessSubcategory::where('category_id', $request->category_id)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);
        
        return response()->json($subcategories);
    }
}