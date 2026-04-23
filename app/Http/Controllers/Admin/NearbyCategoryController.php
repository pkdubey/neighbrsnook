<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusinessCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbyCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = NearbyBusinessCategory::with(['creator', 'subcategories']);
        
        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        $categories = $query->latest()->paginate(15);
        
        if ($request->ajax()) {
            return view('admin.nearby.partials.categories-table', compact('categories'))->render();
        }
        
        return view('admin.nearby.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.nearby.categories.create');
    }

    public function store(Request $request)
	{
		$request->validate([
			'name' => 'required|string|max:255|unique:nearby_business_categories,name',
			'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
			'synonyms' => 'nullable|string',
			'description' => 'nullable|string|max:1000',
			'status' => 'boolean'
		]);

		$data = [
			'name' => $request->name,
			'slug' => Str::slug($request->name),
			'description' => $request->description,
			'status' => $request->boolean('status', true),
			'created_by' => Auth::guard('admin')->id()
		];

		// Process synonyms - assign as array, NOT json_encode
		if ($request->filled('synonyms')) {
			$synonyms = array_map('trim', explode(',', $request->synonyms));
			$data['synonyms'] = $synonyms; // Let the cast handle JSON conversion
		}

		// Upload icon
		if ($request->hasFile('icon')) {
			$path = $request->file('icon')->store('nearby/categories', 'public');
			$data['icon'] = $path;
		}

		$category = NearbyBusinessCategory::create($data);

		return redirect()->route('nearby.categories.index')
			->with('success', 'Category created successfully.');
	}

    public function edit($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        return view('admin.nearby.categories.edit', compact('category'));
    }

    public function update(Request $request, $id)
	{
		$category = NearbyBusinessCategory::findOrFail($id);

		$request->validate([
			'name' => [
				'required',
				'string',
				'max:255',
				Rule::unique('nearby_business_categories')->ignore($id)
			],
			'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
			'synonyms' => 'nullable|string',
			'description' => 'nullable|string|max:1000',
			'status' => 'boolean'
		]);

		$data = [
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
			if ($category->icon) {
				Storage::disk('public')->delete($category->icon);
			}
			$path = $request->file('icon')->store('nearby/categories', 'public');
			$data['icon'] = $path;
		}

		$category->update($data);

		return redirect()->route('nearby.categories.index')
			->with('success', 'Category updated successfully.');
	}

    public function destroy($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        
        // Check if category has subcategories
        if ($category->subcategories()->exists()) {
            return response()->json(['success' => false, 'message' => 'Cannot delete category with associated subcategories.'], 400);
        }
        
        // Check if category has businesses
        if ($category->businesses()->exists()) {
            return response()->json(['success' => false, 'message' => 'Cannot delete category with associated businesses.'], 400);
        }
        
        // Delete icon
        if ($category->icon) {
            Storage::disk('public')->delete($category->icon);
        }
        
        $category->delete();
        
        return response()->json(['success' => true, 'message' => 'Category deleted successfully.']);
    }

    public function toggleStatus($id)
    {
        $category = NearbyBusinessCategory::findOrFail($id);
        $category->status = !$category->status;
        $category->updated_by = Auth::guard('admin')->id();
        $category->save();
        
        $status = $category->status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Category {$status} successfully.");
    }
}