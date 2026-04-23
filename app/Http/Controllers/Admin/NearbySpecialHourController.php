<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessSpecialHour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class NearbySpecialHourController extends Controller
{
    /**
     * Display a listing of special hours for a business.
     */
    public function index($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $specialHours = $business->specialHours()->orderBy('date')->get();
        
        if (request()->ajax()) {
            return response()->json($specialHours);
        }
        
        return view('admin.nearby.businesses.hours.special.index', compact('business', 'specialHours'));
    }

    /**
     * Show the form for creating a new special hour.
     */
    public function create($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        return view('admin.nearby.businesses.hours.special.create', compact('business'));
    }

    /**
     * Store a newly created special hour.
     */
    public function store(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'date' => [
                'required',
                'date',
                Rule::unique('nearby_business_special_hours')->where(function ($query) use ($business) {
                    return $query->where('business_id', $business->id);
                })
            ],
            'is_closed' => 'nullable|boolean',
            'open_time' => 'nullable|required_if:is_closed,0|date_format:H:i',
            'close_time' => 'nullable|required_with:open_time|date_format:H:i|after:open_time',
            'reason' => 'nullable|string|max:255'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'business_id' => $business->id,
                'date' => $request->date,
                'is_closed' => $request->is_closed ?? false,
                'open_time' => $request->open_time,
                'close_time' => $request->close_time,
                'reason' => $request->reason
            ];

            // If closed, clear time fields
            if ($request->is_closed) {
                $data['open_time'] = null;
                $data['close_time'] = null;
            }

            $specialHour = NearbyBusinessSpecialHour::create($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Special hour created successfully.',
                    'data' => $specialHour
                ]);
            }

            return redirect()->route('nearby.businesses.hours', $business->id)
                ->with('success', 'Special hour created successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Special hour creation failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create special hour. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create special hour. Please try again.');
        }
    }

    /**
     * Display the specified special hour.
     */
    public function show($businessId, $specialHourId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $specialHour = NearbyBusinessSpecialHour::where('business_id', $businessId)->findOrFail($specialHourId);
        
        if (request()->ajax()) {
            return response()->json($specialHour);
        }
        
        return view('admin.nearby.businesses.hours.special.show', compact('business', 'specialHour'));
    }

    /**
     * Show the form for editing the specified special hour.
     */
    public function edit($businessId, $specialHourId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $specialHour = NearbyBusinessSpecialHour::where('business_id', $businessId)->findOrFail($specialHourId);
        
        return view('admin.nearby.businesses.hours.special.edit', compact('business', 'specialHour'));
    }

    /**
     * Update the specified special hour.
     */
    public function update(Request $request, $businessId, $specialHourId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $specialHour = NearbyBusinessSpecialHour::where('business_id', $businessId)->findOrFail($specialHourId);
        
        $request->validate([
            'date' => [
                'required',
                'date',
                Rule::unique('nearby_business_special_hours')->where(function ($query) use ($business) {
                    return $query->where('business_id', $business->id);
                })->ignore($specialHourId)
            ],
            'is_closed' => 'nullable|boolean',
            'open_time' => 'nullable|required_if:is_closed,0|date_format:H:i',
            'close_time' => 'nullable|required_with:open_time|date_format:H:i|after:open_time',
            'reason' => 'nullable|string|max:255'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'date' => $request->date,
                'is_closed' => $request->is_closed ?? $specialHour->is_closed,
                'open_time' => $request->open_time,
                'close_time' => $request->close_time,
                'reason' => $request->reason
            ];

            // If closed, clear time fields
            if ($request->is_closed) {
                $data['open_time'] = null;
                $data['close_time'] = null;
            }

            $specialHour->update($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Special hour updated successfully.',
                    'data' => $specialHour->fresh()
                ]);
            }

            return redirect()->route('nearby.businesses.hours', $business->id)
                ->with('success', 'Special hour updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Special hour update failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update special hour. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update special hour. Please try again.');
        }
    }

    /**
     * Remove the specified special hour.
     */
    public function destroy($businessId, $specialHourId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $specialHour = NearbyBusinessSpecialHour::where('business_id', $businessId)->findOrFail($specialHourId);
        
        DB::beginTransaction();
        
        try {
            $specialHour->delete();

            DB::commit();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Special hour deleted successfully.'
                ]);
            }

            return redirect()->route('nearby.businesses.hours', $business->id)
                ->with('success', 'Special hour deleted successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Special hour deletion failed: ' . $e->getMessage());
            
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete special hour. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Failed to delete special hour. ' . $e->getMessage());
        }
    }

    /**
     * Get special hours for a date range.
     */
    public function getByDateRange(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $specialHours = $business->specialHours()
            ->whereBetween('date', [$request->start_date, $request->end_date])
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $specialHours
        ]);
    }

    /**
     * Check if a date has special hours.
     */
    public function checkDate($businessId, $date)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $specialHour = $business->specialHours()
            ->whereDate('date', $date)
            ->first();

        return response()->json([
            'success' => true,
            'has_special' => !is_null($specialHour),
            'data' => $specialHour
        ]);
    }

    /**
     * Bulk create special hours for multiple dates.
     */
    public function bulkStore(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'dates' => 'required|array',
            'dates.*' => 'required|date',
            'is_closed' => 'nullable|boolean',
            'open_time' => 'nullable|required_if:is_closed,0|date_format:H:i',
            'close_time' => 'nullable|required_with:open_time|date_format:H:i|after:open_time',
            'reason' => 'nullable|string|max:255'
        ]);

        DB::beginTransaction();
        
        try {
            $created = [];
            $skipped = [];

            foreach ($request->dates as $date) {
                // Check if special hour already exists for this date
                $exists = $business->specialHours()
                    ->whereDate('date', $date)
                    ->exists();

                if (!$exists) {
                    $data = [
                        'business_id' => $business->id,
                        'date' => $date,
                        'is_closed' => $request->is_closed ?? false,
                        'open_time' => $request->open_time,
                        'close_time' => $request->close_time,
                        'reason' => $request->reason
                    ];

                    if ($request->is_closed) {
                        $data['open_time'] = null;
                        $data['close_time'] = null;
                    }

                    $specialHour = NearbyBusinessSpecialHour::create($data);
                    $created[] = $specialHour;
                } else {
                    $skipped[] = $date;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($created) . ' special hours created. ' . count($skipped) . ' dates skipped (already exist).',
                'data' => [
                    'created' => $created,
                    'skipped' => $skipped
                ]
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk special hours creation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create special hours. ' . $e->getMessage()
            ], 500);
        }
    }
}