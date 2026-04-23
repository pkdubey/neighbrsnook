<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\Neighborhood;
use App\Models\User;
use App\Models\Notification;
use App\Services\MailService;
use App\Services\PushNotiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class NearbyBusinessApprovalController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = NearbyBusiness::with(['user', 'neighborhood.city', 'category', 'subcategory', 'documents'])
                ->where('status', 0)
                ->where('rejected', 0)
                ->whereIn('created_by_type', ['user', 'admin']); // Updated this line
            
            // Filter by city
            if ($request->filled('city_id')) {
                $query->whereHas('neighborhood', function($q) use ($request) {
                    $q->where('city_id', $request->city_id);
                });
            }
            
            // Filter by neighborhood
            if ($request->filled('neighborhood_id')) {
                $query->where('neighborhood_id', $request->neighborhood_id);
            }
            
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
                      ->orWhereHas('user', function($uq) use ($search) {
                          $uq->where('name', 'like', "%{$search}%");
                      });
                });
            }
            
            $businesses = $query->latest()->paginate(15);
            $categories = NearbyBusinessCategory::where('status', 1)->get();
            
            // Get cities where state's country_id = 100
            $cities = \App\Models\City::where('status', 1)
                ->whereHas('state', function($q) {
                    $q->where('country_id', 100);
                })
                ->orderBy('name')
                ->get();
            
            // Get neighborhoods where country_id = 100
            $neighborhoods = Neighborhood::where('status', 1)
                ->where('country_id', 100)
                ->orderBy('name')
                ->get();
            
            if ($request->ajax()) {
                return view('admin.nearby.partials.approvals-table', compact('businesses'))->render();
            }
            
            return view('admin.nearby.approvals.index', compact('businesses', 'categories', 'cities', 'neighborhoods'));
        } catch (\Exception $e) {
            \Log::error('Nearby approvals index error: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json(['error' => 'Failed to load approvals'], 500);
            }
            
            return back()->with('error', 'Failed to load approvals: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $business = NearbyBusiness::with([
            'user', 
            'neighborhood', 
            'category', 
            'subcategory',
            'galleryImages',
            'documents',
            'offers'
        ])->findOrFail($id);
        
        return view('admin.nearby.approvals.show', compact('business'));
    }

    public function approve(Request $request, $id)
    {
        try {
            $business = NearbyBusiness::findOrFail($id);
            
            if ($business->status == 1) {
                return redirect()->back()->with('error', 'Business is already approved.');
            }
            
            $business->update([
                'status' => 1,
                'rejected' => 0,
                'approved_at' => now(),
                'approved_by' => Auth::guard('admin')->id()
            ]);
            
            // Send notification to business owner only if user exists
            // if ($business->user_id) {
            //     $this->sendApprovalNotification($business);
            // }
            
            // Send push notification to neighborhood members
            // $this->sendBusinessApprovedPush($business);
            
            return redirect()->route('nearby.approvals.index')
                ->with('success', 'Business approved successfully.');
        } catch (\Exception $e) {
            Log::error('Business approval error: ' . $e->getMessage(), [
                'business_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()->with('error', 'Failed to approve business: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        try {
            $request->validate([
                'rejection_reason' => 'required|string|max:1000'
            ]);
            
            $business = NearbyBusiness::findOrFail($id);
            
            $business->update([
                'status' => 0,
                'rejected' => 1,
                'rejection_reason' => $request->rejection_reason,
                'approved_at' => null,
                'approved_by' => null
            ]);
            
            // Send rejection notification to business owner only if user exists
            // if ($business->user_id) {
            //     $this->sendRejectionNotification($business, $request->rejection_reason);
            // }
            
            return redirect()->route('nearby.approvals.index')
                ->with('success', 'Business rejected successfully.');
        } catch (\Exception $e) {
            Log::error('Business rejection error: ' . $e->getMessage(), [
                'business_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()->with('error', 'Failed to reject business: ' . $e->getMessage());
        }
    }

    public function bulkApprove(Request $request)
    {
        $request->validate([
            'business_ids' => 'required|array',
            'business_ids.*' => 'exists:nearby_businesses,id'
        ]);
        
        $count = NearbyBusiness::whereIn('id', $request->business_ids)
            ->where('status', 0)
            ->where('rejected', 0)
            ->update([
                'status' => 1,
                'rejected' => 0,
                'approved_at' => now(),
                'approved_by' => Auth::guard('admin')->id()
            ]);
        
        // Send notifications
        foreach ($request->business_ids as $id) {
            $business = NearbyBusiness::find($id);
            if ($business && $business->status == 1) {
                $this->sendApprovalNotification($business);
            }
        }
        
        return redirect()->back()->with('success', "{$count} businesses approved successfully.");
    }

    private function sendApprovalNotification($business)
    {
        $user = $business->user;
        
        if (!$user) {
            return;
        }
        
        $subject = 'Your Business has been Approved!';
        $message = "
            <html>
                <head><title>Business Approved</title></head>
                <body>
                    <p>Hi <strong>{$user->name}</strong>,</p>
                    <p>Congratulations! 🎉 Your business <strong>{$business->name}</strong> has been approved and is now live on Neighbrsnook.</p>
                    <p>Your business will be visible to all members in {$business->neighborhood?->name} and nearby neighborhoods.</p>
                    <p>You can now:</p>
                    <ul>
                        <li>Add offers and deals</li>
                        <li>Respond to customer reviews</li>
                        <li>Update your business information</li>
                    </ul>
                    <p>– The NeighboursNook Team</p>
                </body>
            </html>
        ";
        
        try {
            $mailService = new MailService();
            $mailService->mail($user->email, $subject, $message);
        } catch (\Exception $e) {
            Log::error('Approval email failed: ' . $e->getMessage());
        }
        
        // Push notification
        if (!empty($user->firebase_token)) {
            try {
                $pushService = new PushNotiService();
                $title = "Your Business is Live! 🎉";
                $body = "Congratulations! Your business {$business->name} has been approved on Neighbrsnook.";
                $pushService->send($user->firebase_token, $title, $body, [
                    'type' => 'business_approved',
                    'business_id' => $business->id
                ]);
            } catch (\Exception $e) {
                Log::error('Approval push failed: ' . $e->getMessage());
            }
        }
    }

    private function sendRejectionNotification($business, $reason)
    {
        $user = $business->user;
        
        if (!$user) {
            return;
        }
        
        $subject = 'Update on Your Business Submission';
        $message = "
            <html>
                <head><title>Business Submission Update</title></head>
                <body>
                    <p>Hi <strong>{$user->name}</strong>,</p>
                    <p>Thank you for submitting your business <strong>{$business->name}</strong> to Neighbrsnook.</p>
                    <p>After reviewing your submission, we were unable to approve it at this time for the following reason:</p>
                    <p><em>{$reason}</em></p>
                    <p>You can update your business information and resubmit for approval.</p>
                    <p>If you have any questions, please contact our support team.</p>
                    <p>– The NeighboursNook Team</p>
                </body>
            </html>
        ";
        
        try {
            $mailService = new MailService();
            $mailService->mail($user->email, $subject, $message);
        } catch (\Exception $e) {
            Log::error('Rejection email failed: ' . $e->getMessage());
        }
        
        // Push notification
        if (!empty($user->firebase_token)) {
            try {
                $pushService = new PushNotiService();
                $title = "Business Submission Update";
                $body = "Your business submission needs attention. Check your email for details.";
                $pushService->send($user->firebase_token, $title, $body, [
                    'type' => 'business_rejected',
                    'business_id' => $business->id
                ]);
            } catch (\Exception $e) {
                Log::error('Rejection push failed: ' . $e->getMessage());
            }
        }
    }

    private function sendBusinessApprovedPush($business)
    {
        try {
            if (!$business->neighborhood_id) {
                return;
            }
            
            // Get all users in the neighborhood
            $users = User::where('neighborhood_id', $business->neighborhood_id)
                ->whereNotNull('firebase_token')
                ->get();
            
            if ($users->isEmpty()) {
                return;
            }
            
            $title = "New Business in Your Neighborhood! 🏪";
            $body = "{$business->name} is now open in {$business->neighborhood?->name}. Check them out!";
            
            foreach ($users as $user) {
                try {
                    // Create notification in database using existing notifications table
                    Notification::create([
                        'transaction_id' => $business->id,
                        'transaction_type' => 'business_approved',
                        'user_id' => $user->id,
                        'neighborhood_id' => $business->neighborhood_id,
                        'title' => $title,
                        'message' => $body,
                        'status' => 1
                    ]);
                    
                    // Send push notification
                    if (!empty($user->firebase_token)) {
                        $pushService = new PushNotiService();
                        $pushService->send($user->firebase_token, $title, $body, [
                            'type' => 'business_approved',
                            'business_id' => $business->id
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Push notification failed for user: ' . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error('sendBusinessApprovedPush error: ' . $e->getMessage());
        }
    }
	
	public function bulkReject(Request $request)
{
    try {
        \Log::info('Bulk reject started', [
            'request_data' => $request->all(),
            'admin_id' => Auth::guard('admin')->id()
        ]);
        
        $request->validate([
            'business_ids' => 'required|array',
            'business_ids.*' => 'exists:nearby_businesses,id',
            'rejection_reason' => 'required|string|max:1000'
        ]);
        
        \Log::info('Validation passed', ['ids' => $request->business_ids]);
        
        $count = NearbyBusiness::whereIn('id', $request->business_ids)
            ->where('status', 0)
            ->update([
                'rejected' => 1,
                'rejection_reason' => $request->rejection_reason,
                'approved_at' => null,
                'approved_by' => null
            ]);
        
        \Log::info('Businesses updated', ['count' => $count]);
        
        // Send rejection notifications
        foreach ($request->business_ids as $id) {
            $business = NearbyBusiness::find($id);
            if ($business) {
                $this->sendRejectionNotification($business, $request->rejection_reason);
            }
        }
        
        \Log::info('Bulk reject completed successfully');
        
        return response()->json(['success' => true, 'count' => $count]);
        
    } catch (\Illuminate\Validation\ValidationException $e) {
        \Log::error('Validation failed', ['errors' => $e->errors()]);
        return response()->json(['error' => 'Validation failed', 'details' => $e->errors()], 422);
        
    } catch (\Exception $e) {
        \Log::error('Bulk reject error', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'error' => 'Server error: ' . $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ], 500);
    }
}
}