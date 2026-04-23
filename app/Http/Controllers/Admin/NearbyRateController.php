<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class NearbyRateController extends Controller
{
    /**
     * Display a listing of rates for a business.
     */
    public function index($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rates = $business->rates()->orderBy('sort_order')->get();
        
        if (request()->ajax()) {
            return response()->json($rates);
        }
        
        return view('admin.nearby.businesses.rates.index', compact('business', 'rates'));
    }

    /**
     * Show the form for creating a new rate.
     */
    public function create($businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        return view('admin.nearby.businesses.rates.create', compact('business'));
    }

    /**
     * Store a newly created rate.
     */
    public function store(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'rate_type' => 'required|in:hourly,daily,weekly,monthly,fixed,custom',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'min_duration' => 'nullable|integer|min:1',
            'max_duration' => 'nullable|integer|min:1|gte:min_duration',
            'is_negotiable' => 'nullable|boolean',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'service_fee' => 'nullable|numeric|min:0',
            'additional_terms' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'business_id' => $business->id,
                'rate_type' => $request->rate_type,
                'name' => $request->name,
                'description' => $request->description,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'INR',
                'min_duration' => $request->min_duration,
                'max_duration' => $request->max_duration,
                'is_negotiable' => $request->is_negotiable ?? false,
                'tax_percentage' => $request->tax_percentage ?? 0,
                'service_fee' => $request->service_fee ?? 0,
                'additional_terms' => $request->additional_terms,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? true
            ];

            $rate = NearbyBusinessRate::create($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rate created successfully.',
                    'data' => $rate
                ]);
            }

            return redirect()->route('nearby.businesses.rates', $business->id)
                ->with('success', 'Rate created successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rate creation failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create rate. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create rate. Please try again.');
        }
    }

    /**
     * Display the specified rate.
     */
    public function show($businessId, $rateId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rate = NearbyBusinessRate::where('business_id', $businessId)->findOrFail($rateId);
        
        if (request()->ajax()) {
            return response()->json($rate);
        }
        
        return view('admin.nearby.businesses.rates.show', compact('business', 'rate'));
    }

    /**
     * Show the form for editing the specified rate.
     */
    public function edit($businessId, $rateId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rate = NearbyBusinessRate::where('business_id', $businessId)->findOrFail($rateId);
        
        return view('admin.nearby.businesses.rates.edit', compact('business', 'rate'));
    }

    /**
     * Update the specified rate.
     */
    public function update(Request $request, $businessId, $rateId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rate = NearbyBusinessRate::where('business_id', $businessId)->findOrFail($rateId);
        
        $request->validate([
            'rate_type' => 'required|in:hourly,daily,weekly,monthly,fixed,custom',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'min_duration' => 'nullable|integer|min:1',
            'max_duration' => 'nullable|integer|min:1|gte:min_duration',
            'is_negotiable' => 'nullable|boolean',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'service_fee' => 'nullable|numeric|min:0',
            'additional_terms' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        
        try {
            $data = [
                'rate_type' => $request->rate_type,
                'name' => $request->name,
                'description' => $request->description,
                'amount' => $request->amount,
                'currency' => $request->currency ?? $rate->currency,
                'min_duration' => $request->min_duration,
                'max_duration' => $request->max_duration,
                'is_negotiable' => $request->is_negotiable ?? $rate->is_negotiable,
                'tax_percentage' => $request->tax_percentage ?? $rate->tax_percentage,
                'service_fee' => $request->service_fee ?? $rate->service_fee,
                'additional_terms' => $request->additional_terms,
                'sort_order' => $request->sort_order ?? $rate->sort_order,
                'status' => $request->status ?? $rate->status
            ];

            $rate->update($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rate updated successfully.',
                    'data' => $rate->fresh()
                ]);
            }

            return redirect()->route('nearby.businesses.rates', $business->id)
                ->with('success', 'Rate updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rate update failed: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update rate. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update rate. Please try again.');
        }
    }

    /**
     * Remove the specified rate.
     */
    public function destroy($businessId, $rateId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rate = NearbyBusinessRate::where('business_id', $businessId)->findOrFail($rateId);
        
        DB::beginTransaction();
        
        try {
            $rate->delete();

            DB::commit();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rate deleted successfully.'
                ]);
            }

            return redirect()->route('nearby.businesses.rates', $business->id)
                ->with('success', 'Rate deleted successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rate deletion failed: ' . $e->getMessage());
            
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete rate. ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Failed to delete rate. ' . $e->getMessage());
        }
    }

    /**
     * Update the sort order of rates.
     */
    public function updateOrder(Request $request, $businessId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        
        $request->validate([
            'rates' => 'required|array',
            'rates.*.id' => 'required|exists:nearby_business_rates,id',
            'rates.*.sort_order' => 'required|integer|min:0'
        ]);

        DB::beginTransaction();
        
        try {
            foreach ($request->rates as $item) {
                $rate = NearbyBusinessRate::where('business_id', $businessId)
                    ->findOrFail($item['id']);
                $rate->update(['sort_order' => $item['sort_order']]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Rates order updated successfully.'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rates order update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update rates order. ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle rate status.
     */
    public function toggleStatus($businessId, $rateId)
    {
        $business = NearbyBusiness::findOrFail($businessId);
        $rate = NearbyBusinessRate::where('business_id', $businessId)->findOrFail($rateId);
        
        $rate->status = !$rate->status;
        $rate->save();

        $status = $rate->status ? 'activated' : 'deactivated';

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Rate {$status} successfully.",
                'status' => $rate->status
            ]);
        }

        return redirect()->back()->with('success', "Rate {$status} successfully.");
    }
}