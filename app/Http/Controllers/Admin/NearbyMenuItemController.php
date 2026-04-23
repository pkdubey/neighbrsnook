<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessMenu;
use App\Models\NearbyBusinessMenuCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NearbyMenuItemController extends Controller
{
    /**
     * Display a listing of menu items for a business.
     */
    public function index($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItems = $business->menuItems()->with('category')->orderBy('sort_order')->get();
        
        if (request()->ajax()) {
            return response()->json($menuItems);
        }
        
        return view('admin.nearby.businesses.menu.items.index', compact('business', 'menuItems'));
    }

    /**
     * Show the form for creating a new menu item.
     */
    public function create($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $categories = $business->menuCategories()->active()->ordered()->get();
        
        return view('admin.nearby.businesses.menu.items.create', compact('business', 'categories'));
    }

    /**
     * Store a newly created menu item.
     */
    public function store(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'category_id' => 'nullable|exists:nearby_business_menu_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'currency' => 'nullable|string|size:3',
            'is_vegetarian' => 'nullable|boolean',
            'is_spicy' => 'nullable|boolean',
            'is_popular' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:0',
            'calories' => 'nullable|integer|min:0',
            'serving_size' => 'nullable|string|max:50',
            'menu_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'business_id' => $business->id,
                'category_id' => $request->category_id,
                'name' => $request->name,
                'description' => $request->description,
                'price' => $request->price,
                'discount_price' => $request->discount_price,
                'currency' => $request->currency ?? 'INR',
                'is_vegetarian' => $request->is_vegetarian ?? false,
                'is_spicy' => $request->is_spicy ?? false,
                'is_popular' => $request->is_popular ?? false,
                'preparation_time' => $request->preparation_time,
                'calories' => $request->calories,
                'serving_size' => $request->serving_size,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? true
            ];

            // Handle menu image upload
            if ($request->hasFile('menu_image')) {
                $path = $request->file('menu_image')->store('nearby/businesses/menu/items', 'public');
                $data['menu_image'] = $path;
            }

            $menuItem = NearbyBusinessMenu::create($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu item created successfully.',
                    'data' => $menuItem->load('category')
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu item created successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu item creation failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create menu item. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create menu item. Please try again.');
        }
    }

    /**
     * Display the specified menu item.
     */
    public function show($businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)
            ->with('category')
            ->findOrFail($itemId);
        
        if (request()->ajax()) {
            return response()->json($menuItem);
        }
        
        return view('admin.nearby.businesses.menu.items.show', compact('business', 'menuItem'));
    }

    /**
     * Show the form for editing the specified menu item.
     */
    public function edit($businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)->findOrFail($itemId);
        $categories = $business->menuCategories()->active()->ordered()->get();
        
        return view('admin.nearby.businesses.menu.items.edit', compact('business', 'menuItem', 'categories'));
    }

    /**
     * Update the specified menu item.
     */
    public function update(Request $request, $businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)->findOrFail($itemId);
        
        $request->validate([
            'category_id' => 'nullable|exists:nearby_business_menu_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'currency' => 'nullable|string|size:3',
            'is_vegetarian' => 'nullable|boolean',
            'is_spicy' => 'nullable|boolean',
            'is_popular' => 'nullable|boolean',
            'preparation_time' => 'nullable|integer|min:0',
            'calories' => 'nullable|integer|min:0',
            'serving_size' => 'nullable|string|max:50',
            'menu_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'category_id' => $request->category_id,
                'name' => $request->name,
                'description' => $request->description,
                'price' => $request->price,
                'discount_price' => $request->discount_price,
                'currency' => $request->currency ?? $menuItem->currency,
                'is_vegetarian' => $request->is_vegetarian ?? $menuItem->is_vegetarian,
                'is_spicy' => $request->is_spicy ?? $menuItem->is_spicy,
                'is_popular' => $request->is_popular ?? $menuItem->is_popular,
                'preparation_time' => $request->preparation_time,
                'calories' => $request->calories,
                'serving_size' => $request->serving_size,
                'sort_order' => $request->sort_order ?? $menuItem->sort_order,
                'status' => $request->status ?? $menuItem->status
            ];

            // Handle menu image upload
            if ($request->hasFile('menu_image')) {
                // Delete old image
                if ($menuItem->menu_image) {
                    Storage::disk('public')->delete($menuItem->menu_image);
                }
                $path = $request->file('menu_image')->store('nearby/businesses/menu/items', 'public');
                $data['menu_image'] = $path;
            }

            $menuItem->update($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu item updated successfully.',
                    'data' => $menuItem->load('category')
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu item updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu item update failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update menu item. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update menu item. Please try again.');
        }
    }

    /**
     * Remove the specified menu item.
     */
    public function destroy($businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)->findOrFail($itemId);
        
        DB::beginTransaction();
        
        try {
            // Delete image if exists
            if ($menuItem->menu_image) {
                Storage::disk('public')->delete($menuItem->menu_image);
            }

            $menuItem->delete();

            DB::commit();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Menu item deleted successfully.'
                ]);
            }

            return redirect()->route('nearby.businesses.menu', $business->id)
                ->with('success', 'Menu item deleted successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu item deletion failed: ' . $e->getMessage());
            
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete menu item. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Failed to delete menu item. ' . $e->getMessage());
        }
    }

    /**
     * Update the sort order of menu items.
     */
    public function updateOrder(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:nearby_business_menus,id',
            'items.*.sort_order' => 'required|integer|min:0',
            'items.*.category_id' => 'nullable|exists:nearby_business_menu_categories,id'
        ]);

        DB::beginTransaction();
        
        try {
            foreach ($request->items as $item) {
                $menuItem = NearbyBusinessMenu::where('business_id', $businessId)
                    ->findOrFail($item['id']);
                
                $updateData = ['sort_order' => $item['sort_order']];
                
                if (isset($item['category_id'])) {
                    $updateData['category_id'] = $item['category_id'];
                }
                
                $menuItem->update($updateData);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu items order updated successfully.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Menu items order update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update menu items order. ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle menu item status.
     */
    public function toggleStatus($businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)->findOrFail($itemId);
        
        $menuItem->status = !$menuItem->status;
        $menuItem->save();

        $status = $menuItem->status ? 'activated' : 'deactivated';

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Menu item {$status} successfully.",
                'status' => $menuItem->status
            ]);
        }

        return redirect()->back()->with('success', "Menu item {$status} successfully.");
    }

    /**
     * Toggle popular flag.
     */
    public function togglePopular($businessId, $itemId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $menuItem = NearbyBusinessMenu::where('business_id', $businessId)->findOrFail($itemId);
        
        $menuItem->is_popular = !$menuItem->is_popular;
        $menuItem->save();

        $status = $menuItem->is_popular ? 'marked as popular' : 'removed from popular';

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Menu item {$status} successfully.",
                'is_popular' => $menuItem->is_popular
            ]);
        }

        return redirect()->back()->with('success', "Menu item {$status} successfully.");
    }

    /**
     * Bulk update menu items.
     */
    public function bulkUpdate(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:nearby_business_menus,id',
            'items.*.price' => 'nullable|numeric|min:0',
            'items.*.discount_price' => 'nullable|numeric|min:0',
            'items.*.status' => 'nullable|boolean',
            'items.*.category_id' => 'nullable|exists:nearby_business_menu_categories,id'
        ]);

        DB::beginTransaction();
        
        try {
            foreach ($request->items as $item) {
                $menuItem = NearbyBusinessMenu::where('business_id', $businessId)
                    ->findOrFail($item['id']);
                
                $updateData = [];
                
                if (isset($item['price'])) {
                    $updateData['price'] = $item['price'];
                }
                
                if (isset($item['discount_price'])) {
                    $updateData['discount_price'] = $item['discount_price'];
                }
                
                if (isset($item['status'])) {
                    $updateData['status'] = $item['status'];
                }
                
                if (isset($item['category_id'])) {
                    $updateData['category_id'] = $item['category_id'];
                }
                
                if (!empty($updateData)) {
                    $menuItem->update($updateData);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu items updated successfully.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk menu items update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update menu items. ' . $e->getMessage()
            ], 500);
        }
    }
}