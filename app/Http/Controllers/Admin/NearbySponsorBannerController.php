<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbySponsorBanner;
use App\Models\NearbySponsorBannerImage;
use App\Models\NearbyBusiness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class NearbySponsorBannerController extends Controller
{
    public function index()
    {
        $banners = NearbySponsorBanner::with(['business', 'images'])
            ->latest()
            ->paginate(15);
        
        return view('admin.nearby.sponsor-banners.index', compact('banners'));
    }

    public function create()
    {
        $businesses = NearbyBusiness::where('status', 1)->orderBy('name')->get();
        return view('admin.nearby.sponsor-banners.create', compact('businesses'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'business_id' => 'required|exists:nearby_businesses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'priority' => 'nullable|integer',
            'status' => 'boolean',
            'images.*' => 'required|image|mimes:jpeg,png,jpg|max:5120'
        ]);

        DB::beginTransaction();
        try {
            $banner = NearbySponsorBanner::create([
                'business_id' => $request->business_id,
                'title' => $request->title,
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'priority' => $request->priority ?? 0,
                'status' => $request->status ?? 1
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('nearby/sponsor-banners', 'public');
                    
                    NearbySponsorBannerImage::create([
                        'banner_id' => $banner->id,
                        'image_path' => $path,
                        'sort_order' => $index,
                        'is_primary' => $index === 0
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('nearby.sponsor-banners.index')
                ->with('success', 'Sponsor banner created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()
                ->with('error', 'Failed to create sponsor banner.');
        }
    }

    public function edit($id)
    {
        $banner = NearbySponsorBanner::with('images')->findOrFail($id);
        $businesses = NearbyBusiness::where('status', 1)->orderBy('name')->get();
        return view('admin.nearby.sponsor-banners.edit', compact('banner', 'businesses'));
    }

    public function update(Request $request, $id)
    {
        $banner = NearbySponsorBanner::findOrFail($id);
        
        $request->validate([
            'business_id' => 'required|exists:nearby_businesses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'priority' => 'nullable|integer',
            'status' => 'boolean',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'delete_images' => 'nullable|array'
        ]);

        DB::beginTransaction();
        try {
            $banner->update([
                'business_id' => $request->business_id,
                'title' => $request->title,
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'priority' => $request->priority ?? 0,
                'status' => $request->status ?? 1
            ]);

            if ($request->filled('delete_images')) {
                foreach ($request->delete_images as $imageId) {
                    $image = NearbySponsorBannerImage::find($imageId);
                    if ($image && $image->banner_id == $banner->id) {
                        Storage::disk('public')->delete($image->image_path);
                        $image->delete();
                    }
                }
            }

            if ($request->hasFile('images')) {
                $nextSortOrder = $banner->images()->max('sort_order') + 1;
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('nearby/sponsor-banners', 'public');
                    
                    NearbySponsorBannerImage::create([
                        'banner_id' => $banner->id,
                        'image_path' => $path,
                        'sort_order' => $nextSortOrder + $index,
                        'is_primary' => false
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('nearby.sponsor-banners.index')
                ->with('success', 'Sponsor banner updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()
                ->with('error', 'Failed to update sponsor banner.');
        }
    }

    public function destroy($id)
    {
        $banner = NearbySponsorBanner::findOrFail($id);
        
        DB::beginTransaction();
        try {
            foreach ($banner->images as $image) {
                Storage::disk('public')->delete($image->image_path);
                $image->delete();
            }
            
            $banner->delete();
            
            DB::commit();
            return redirect()->route('nearby.sponsor-banners.index')
                ->with('success', 'Sponsor banner deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete sponsor banner.');
        }
    }

    public function toggleStatus($id)
    {
        $banner = NearbySponsorBanner::findOrFail($id);
        $banner->status = !$banner->status;
        $banner->save();
        
        return redirect()->back()
            ->with('success', 'Banner status updated successfully.');
    }

    public function deleteImage($id)
    {
        $image = NearbySponsorBannerImage::findOrFail($id);
        $bannerId = $image->banner_id;
        
        Storage::disk('public')->delete($image->image_path);
        $image->delete();
        
        return redirect()->route('nearby.sponsor-banners.edit', $bannerId)
            ->with('success', 'Image deleted successfully.');
    }
}
