<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessMenuCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NearbyMenuCategoryController extends Controller
{
    /**
     * Display a listing of menu categories for a business.
     */
    public function index($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $categories = $business->menuCategories()->with('menuItems')->orderBy('sort_order')->get();
        
        if (request()->ajax()) {
            return response()->json($categories);
        }
        
        return view('admin.nearby.businesses.menu.categories.index', compact('business', 'categories'));
    }

    /**
     * Show the form for creating a new menu category.
     */
    public function create($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        return view('admin.nearby.businesses.menu.categories.create', compact('business'));
    }

    /**
     * Store a newly created menu category.
     */
    public function store(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'business_id' => $business->id,
                'name' => $request->name,
                'description' => $request->description,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? true
            ];

            // Handle icon upload
            if ($request->hasFile('icon')) {
                $path = $request->file('icon')->store('nearby/businesses/menu/categories', 'public');
                $data['icon'] = $path;
            }

            $category = NearbyBusinessMenuCategory::create($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu category created successfully.',
                    'data' => $category->load('menuItems')
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu category created successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu category creation failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create menu category. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create menu category. Please try again.');
        }
    }

    /**
     * Display the specified menu category.
     */
    public function show($businessId, $categoryId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $category = NearbyBusinessMenuCategory::where('business_id', $businessId)
            ->with('menuItems')
            ->findOrFail($categoryId);
        
        if (request()->ajax()) {
            return response()->json($category);
        }
        
        return view('admin.nearby.businesses.menu.categories.show', compact('business', 'category'));
    }

    /**
     * Show the form for editing the specified menu category.
     */
    public function edit($businessId, $categoryId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $category = NearbyBusinessMenuCategory::where('business_id', $businessId)->findOrFail($categoryId);
        
        return view('admin.nearby.businesses.menu.categories.edit', compact('business', 'category'));
    }

    /**
     * Update the specified menu category.
     */
    public function update(Request $request, $businessId, $categoryId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $category = NearbyBusinessMenuCategory::where('business_id', $businessId)->findOrFail($categoryId);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'name' => $request->name,
                'description' => $request->description,
                'sort_order' => $request->sort_order ?? $category->sort_order,
                'status' => $request->status ?? $category->status
            ];

            // Handle icon upload
            if ($request->hasFile('icon')) {
                // Delete old icon
                if ($category->icon) {
                    Storage::disk('public')->delete($category->icon);
                }
                $path = $request->file('icon')->store('nearby/businesses/menu/categories', 'public');
                $data['icon'] = $path;
            }

            $category->update($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu category updated successfully.',
                    'data' => $category->load('menuItems')
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu category updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu category update failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update menu category. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update menu category. Please try again.');
        }
    }

    /**
     * Remove the specified menu category.
     */
    public function destroy($businessId, $categoryId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $category = NearbyBusinessMenuCategory::where('business_id', $businessId)->findOrFail($categoryId);
        
        DB::beginTransaction();
        
        try {
            // Check if category has menu items
            if ($category->menuItems()->count() > 0) {
                throw new \Exception('Cannot delete category with existing menu items. Please delete or move the menu items first.');
            }

            // Delete icon if exists
            if ($category->icon) {
                Storage::disk('public')->delete($category->icon);
            }

            $category->delete();

            DB::commit();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu category deleted successfully.'
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu category deleted successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu category deletion failed: ' . $e->getMessage());
            
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete menu category. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Failed to delete menu category. ' . $e->getMessage());
        }
    }

    /**
     * Update the sort order of menu categories.
     */
    public function updateOrder(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'categories' => 'required|array',
            'categories.*.id' => 'required|exists:nearby_business_menu_categories,id',
            'categories.*.sort_order' => 'required|integer|min:0'
        ]);

        DB::beginTransaction();
        
        try {
            foreach ($request->categories as $item) {
                $category = NearbyBusinessMenuCategory::where('business_id', $businessId)
                    ->findOrFail($item['id']);
                $category->update(['sort_order' => $item['sort_order']]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu categories order updated successfully.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu categories order update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update menu categories order. ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle category status.
     */
    public function toggleStatus($businessId, $categoryId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $category = NearbyBusinessMenuCategory::where('business_id', $businessId)->findOrFail($categoryId);
        
        $category->status = !$category->status;
        $category->save();

        $status = $category->status ? 'activated' : 'deactivated';

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Menu category {$status} successfully.",
                'status' => $category->status
            ]);
        }

        return redirect()->back()->with('success', "Menu category {$status} successfully.");
    }
}