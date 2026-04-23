<?php


namespace App\Http\Controllers;

use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\Profession;
use App\Models\Reason;
use App\Models\Interest;
use App\Models\UserProfession;
use App\Models\UserReason;
use App\Models\UserInterest;
use App\Models\Neighborhood;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; // Ensure Log is imported
use App\Models\Business;
use App\Models\BusinessWeeklyOff;
use App\Models\BusinessRating;
use App\Models\BusinessReview;
use App\Models\Admin;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use App\Models\DefaultNearbyNeighborhood;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Maatwebsite\Excel\Facades\Excel;
use App\Traits\NotificationTrait;
use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\BusinessCategory;
use App\Exports\BusinessExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\EmailNotification;
use App\Traits\EmailNotificationTrait;
use App\Jobs\SendTransactionNotiJob;

class BusinessAdminController extends Controller
{
    use NotificationTrait, EmailNotificationTrait;

    public function index(Request $request)
    {
        $query = $request->input('query');

        $datas = Business::with(['user', 'category', 'neighborhood', 'city', 'state', 'country', 'weeklyOffs', 'media', 'documents'])
            ->where('status', 1)
            ->when($query, function ($q) use ($query) {
                $q->where(function ($searchQ) use ($query) {
                    $searchQ->where('name', 'LIKE', '%' . $query . '%')
                        ->orWhereHas('neighborhood', function ($nQuery) use ($query) {
                            $nQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('user', function ($userQuery) use ($query) {
                            $userQuery->where(function ($u) use ($query) {
                                $u->where('name', 'LIKE', '%' . $query . '%')
                                    ->orWhere('first_name', 'LIKE', '%' . $query . '%')
                                    ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                            });
                        })
                        ->orWhereHas('city', function ($cityQuery) use ($query) {
                            $cityQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('state', function ($stateQuery) use ($query) {
                            $stateQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('country', function ($countryQuery) use ($query) {
                            $countryQuery->where('name', 'LIKE', '%' . $query . '%');
                        });
                });
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        // Pre-calculate both image and document stats for all businesses
        foreach ($datas as $business) {
            $business->file_stats = $this->calculateFileStats($business);
        }

        if ($request->ajax()) {
            return view('admin.partials.business-list', compact('datas'))->render();
        }

        return view('admin.business.index', compact('datas'));
    }

    public function member_request(Request $request)
    {
        $query = $request->input('query');

        $datas = Business::with(['user', 'category', 'neighborhood', 'city', 'state', 'country', 'weeklyOffs'])
            ->where('status', 0)
            ->when($query, function ($q) use ($query) {
                $q->where(function ($searchQ) use ($query) {
                    $searchQ->where('name', 'LIKE', '%' . $query . '%')
                        ->orWhereHas('neighborhood', function ($nQuery) use ($query) {
                            $nQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('user', function ($userQuery) use ($query) {
                            $userQuery->where('name', 'LIKE', '%' . $query . '%');
                            $userQuery->where('first_name', 'LIKE', '%' . $query . '%');
                            $userQuery->where('last_name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('city', function ($cityQuery) use ($query) {
                            $cityQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('state', function ($stateQuery) use ($query) {
                            $stateQuery->where('name', 'LIKE', '%' . $query . '%');
                        })
                        ->orWhereHas('country', function ($countryQuery) use ($query) {
                            $countryQuery->where('name', 'LIKE', '%' . $query . '%');
                        });
                });
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        // Pre-calculate both image and document stats for all businesses
        foreach ($datas as $business) {
            $business->file_stats = $this->calculateFileStats($business);
        }

        if ($request->ajax()) {
            return view('admin.partials.business-list', compact('datas'))->render();
        }

        return view('admin.business.request', compact('datas'));
    }

    private function calculateFileStats($business)
    {
        $cacheKey = "business_file_stats_{$business->id}_{$business->updated_at->timestamp}";

        return cache()->remember($cacheKey, 3600, function () use ($business) {
            // Calculate Image Stats
            $images = $business->media->where('type', 'image');
            $imageCount = $images->count();
            $imageTotalSize = 0;

            if ($imageCount > 0) {
                foreach ($images as $img) {
                    $path = storage_path('app/public/' . $img->media_url);
                    if (file_exists($path)) {
                        $imageTotalSize += filesize($path);
                    }
                }
            }

            // Calculate Document Stats
            $documents = $business->documents;
            $documentCount = $documents->count();
            $documentTotalSize = 0;

            if ($documentCount > 0) {
                foreach ($documents as $doc) {
                    $path = storage_path('app/public/' . $doc->doc);
                    if (file_exists($path)) {
                        $documentTotalSize += filesize($path);
                    }
                }
            }

            return [
                'images' => [
                    'count' => $imageCount,
                    'size_mb' => $imageTotalSize ? round($imageTotalSize / 1048576, 2) : 0
                ],
                'documents' => [
                    'count' => $documentCount,
                    'size_mb' => $documentTotalSize ? round($documentTotalSize / 1048576, 2) : 0
                ]
            ];
        });
    }

    public function exportExcel()
    {
        $datas = Business::with(['user', 'category', 'neighborhood', 'city', 'weeklyOffs'])
            ->where('status', 1) // ya request ke hisab se
            ->get();

        return Excel::download(new BusinessExport($datas), 'business_list.xlsx');
    }

    public function exportPDF()
    {
        $datas = Business::with([
            'user',
            'category',
            'neighborhood',
            'city',
            'weeklyOffs',
            'media',
            'documents',
        ])
            ->where('status', 1)
            ->get();

        // Calculate file stats for each business
        foreach ($datas as $business) {
            $business->file_stats = $this->calculateFileStats($business);
        }

        $pdf = PDF::loadView('admin.business.pdf', compact('datas'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('business_list.pdf');
    }


    public function exportExcelrequest()
    {
        $datas = Business::with(['user', 'category', 'neighborhood', 'city', 'weeklyOffs'])
            ->where('status', 0) // ya request ke hisab se
            ->get();

        return Excel::download(new BusinessExport($datas), 'business_list_request.xlsx');
    }

    public function exportPDFrequest()
    {
        $datas = Business::with(['user', 'category', 'neighborhood', 'city', 'weeklyOffs'])
            ->where('status', 0)
            ->get();

        // Calculate file stats for each business
        foreach ($datas as $business) {
            $business->file_stats = $this->calculateFileStats($business);
        }

        $pdf = PDF::loadView('admin.business.pdf', compact('datas'))->setPaper('a4', 'landscape');
        return $pdf->download('business_list_request.pdf');
    }

    public function view(Request $request, $id)
    {
        $business = Business::with(['user', 'category', 'neighborhood', 'city', 'weeklyOffs'])
            ->where('id', $id)->firstOrFail();;
        return view('admin.business.view', compact('business'));
    }

    public function active(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "id" => 'required|exists:businesses,id',
            "remark" => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $id = $request->input('id');
        $remark = $request->input('remark', null);
        $buz = Business::with('user.neighborhood', 'user.nearbyNeighborhoods')->find($id);

        $buz->update([
            'status' => 1,
            'approved_by' => auth('admin')->user()->id,         // currently logged-in admin
            'approved_on' => now(),
            'remark' => $remark,
        ]);

        // Inject user manually into the notification logic
        $this->createBusinessNotificationFromAdmin($buz);
        if ($buz->updated_status == true) {
            $this->createEmailBasedNotifications($buz, "Business Updated");
        } else {
            $this->createEmailBasedNotifications($buz, "Business Approved");
        }



        $this->createEmailBasedNotifications($buz, "Business Created");

        $this->createBusinessNotificationFromAdminForall($buz);

        return redirect()->back()->with('success', 'Business Approved Successfully');
    }

    public function createBusinessNotificationFromAdminForall($business)
    {
        $user = $business->user;

        if (!$user || !$user->neighborhood_id) {
            return;
        }

        if ($business->updated_status == true) {
            $template = NotificationTemplate::where('status', 1)
                ->where('title', 'Business Updated in $neighborhood')
                ->first();

            $business->updated_status = 0;
            $business->save();
        } else {
            $template = NotificationTemplate::where('status', 1)
                ->where('title', 'Business created in $neighborhood')
                ->first();
        }

        if (!$template) {
            return;
        }

        $replacements = [
            '$user_name' => $user->name?: 'Someone',
            '$neighborhood' => $user->neighborhood->name ?? '',
            '$business_name' => $business->business_name ?? '',
            '$username' => $user->name?: 'Someone',
        ];

        $parsedMessage = $template->message;
        $parsedTitle = $template->title;

        foreach ($replacements as $key => $val) {
            $parsedMessage = str_replace($key, $val, $parsedMessage);
            $parsedTitle = str_replace($key, $val, $parsedTitle);
        }

        $nearbyNeighborhoodIds = $user->nearbyNeighborhoods
            ->pluck('neighborhood_id')
            ->unique()
            ->toArray();

        $nearbyNeighborhoodIds[] = $user->neighborhood_id;

        $userIds = User::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
            ->where('id', '!=', $user->id)
            ->pluck('id')
            ->toArray();

        foreach ($userIds as $uid) {

            // ✅ DB Notification
            $noti = Notification::create([
                'transaction_id' => $business->id,
                'transaction_type' => 'Business',
                'user_id' => $uid,
                'neighborhood_id' => $user->neighborhood_id,
                'title' => $parsedTitle,
                'message' => $parsedMessage,
            ]);

            // 🔥 PUSH Notification
            $userModel = User::select('id', 'firebase_token')
                ->where('id', $uid)
                ->first();

            if ($userModel && !empty($userModel->firebase_token)) {

                \Log::info('Before dispatch (Business Approved Push)', [
                    'user_id' => $uid,
                    'token' => $userModel->firebase_token,
                ]);

                SendTransactionNotiJob::dispatch(
                    $userModel->firebase_token,
                    $parsedTitle,
                    $business->id,
                    $noti->id,
                    'Business',
                    $parsedMessage,
                    $uid,
                    $user->id ?? 0,
                    $user->name,
                    $user->userpic ? url('/storage/' . ltrim($user->userpic, '/')) : ''
                )->delay(now()->addSeconds(15));

                \Log::info('After dispatch (Business Approved Push)', [
                    'user_id' => $uid,
                ]);
            }
        }
    }



    public function createBusinessNotificationFromAdmin($business)
    {
        $user = $business->user;

        if (!$user || !$user->neighborhood_id) {
            return;
        }

        $template = NotificationTemplate::where('status', 1)
            ->where('title', 'Business Page Approved')
            ->first();

        if (!$template) {
            return;
        }

        $replacements = [
            '$user_name' => $user->name?: 'Someone',
            '$neighborhood' => $user->neighborhood->name ?? '',
            '$business_name' => $business->business_name ?? '',
            '$username' => $user->name?: 'Someone',
        ];

        $parsedMessage = $template->message;
        $parsedTitle = $template->title;

        foreach ($replacements as $key => $val) {
            $parsedMessage = str_replace($key, $val, $parsedMessage);
            $parsedTitle = str_replace($key, $val, $parsedTitle);
        }

        // ✅ DB Notification
        $noti = Notification::create([
            'transaction_id' => $business->id,
            'transaction_type' => 'Business',
            'user_id' => $user->id,
            'neighborhood_id' => $user->neighborhood_id,
            'title' => $parsedTitle,
            'message' => $parsedMessage,
        ]);

        // 🔥 PUSH Notification
        if (!empty($user->firebase_token)) {
            \Log::info('Before dispatch (Business Owner Approved Push)', [
                'user_id' => $user->id,
                'token' => $user->firebase_token,
            ]);

            SendTransactionNotiJob::dispatch(
                $user->firebase_token,
                $parsedTitle,
                $business->id,
                $noti->id,
                'Business',
                $parsedMessage,
                $user->id,
                $user->name,
                0,
                '',
                ''
            )->delay(now()->addSeconds(15));

            \Log::info('After dispatch (Business Owner Approved Push)', [
                'user_id' => $user->id,
            ]);
        }
    }

    
    // public function createBusinessNotificationFromAdminForallold($business)
    // {
    //     $user = $business->user;

    //     $neighborhoodId = $user->neighborhood_id;
    //     if (!$user || !$user->neighborhood_id) {
    //         return;
    //     }
    //     if ($business->updated_status == true) {

    //         $template = NotificationTemplate::where('status', 1)
    //             ->where('title', 'Business Updated in $neighborhood')
    //             ->first();
    //         $business->updated_status = 0;
    //         $business->save();
    //     } else {
    //         $template = NotificationTemplate::where('status', 1)
    //             ->where('title', 'Business created in $neighborhood')
    //             ->first();
    //     }


    //     if (!$template) {
    //         return;
    //     }

    //     $replacements = [
    //         '$user_name' => $user->name ?? 'Someone',
    //         '$neighborhood' => $user->neighborhood->name ?? '',
    //         '$business_name' => $business->business_name ?? '',
    //         '$username' => $user->name ?? 'Someone',
    //     ];

    //     $parsedMessage = $template->message;
    //     $parsedTitle = $template->title;

    //     $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
    //     $nearbyNeighborhoodIds[] = $user->neighborhood_id;
    //     $nearbyNeighborhoodIds[] = $neighborhoodId;

    //     $userIds = User::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
    //         ->where('id', '!=', $user->id)
    //         ->pluck('id')
    //         ->toArray();

    //     foreach ($replacements as $key => $val) {
    //         $parsedMessage = str_replace($key, $val, $parsedMessage);
    //         $parsedTitle = str_replace($key, $val, $parsedTitle);
    //     }

    //     foreach ($userIds as $uid) {
    //         Notification::create([
    //             'transaction_id' => $business->id,
    //             'transaction_type' => 'Business',
    //             'user_id' => $uid,
    //             'neighborhood_id' => $user->neighborhood_id,
    //             'title' => $parsedTitle,
    //             'message' => $parsedMessage,
    //         ]);
    //     }

    //     $userModel = User::select('id', 'firebase_token', 'neighborhood_id')
    //         ->where('id', $uid)
    //         ->whereIn('neighborhood_id', $nearbyNeighborhoodIds)
    //         ->first();

    //     if ($userModel && !empty($userModel->firebase_token)) {
    //         \Log::info('Before dispatch (Business Approved Push)', [
    //             'user_id' => $uid,
    //             'token' => $userModel->firebase_token,
    //         ]);

    //         SendTransactionNotiJob::dispatch(
    //             $userModel->firebase_token,
    //             $parsedTitle,
    //             $business->id,
    //             $noti->id,
    //             'Business',
    //             $parsedMessage,
    //             $uid,
    //             $user->id ?? 0,
    //             $user->name ?? '',
    //             $user->userpic ? url('/storage/' . ltrim($user->userpic, '/')) : ''
    //         )->delay(now()->addSeconds(15)); // API slow na ho isliye

    //         \Log::info('After dispatch (Business Approved Push)', [
    //             'user_id' => $uid,
    //         ]);
    //     }
    // }


    // public function createBusinessNotificationFromAdminsss($business)
    // {
    //     $user = $business->user;

    //     if (!$user || !$user->neighborhood_id) {
    //         return;
    //     }

    //     $template = NotificationTemplate::where('status', 1)
    //         ->where('title', 'Business Page Approved')
    //         ->first();

    //     if (!$template) {
    //         return;
    //     }

    //     $replacements = [
    //         '$user_name' => $user->first_name . ' ' . $user->last_name ?? 'Someone',
    //         '$neighborhood' => $user->neighborhood->name ?? '',
    //         '$business_name' => $business->business_name ?? '',
    //         '$username' => $user->first_name . ' ' . $user->last_name ?? 'Someone',
    //     ];

    //     $parsedMessage = $template->message;
    //     $parsedTitle = $template->title;

    //     foreach ($replacements as $key => $val) {
    //         $parsedMessage = str_replace($key, $val, $parsedMessage);
    //         $parsedTitle = str_replace($key, $val, $parsedTitle);
    //     }

    //     // ✅ Send notification only to business owner
    //     Notification::create([
    //         'transaction_id' => $business->id,
    //         'transaction_type' => 'Business',
    //         'user_id' => $user->id,
    //         'neighborhood_id' => $user->neighborhood_id,
    //         'title' => $parsedTitle,
    //         'message' => $parsedMessage,
    //     ]);

    //     // 🔥 PUSH Notification (owner)
    //     $userModel = User::select('id', 'firebase_token')
    //         ->where('id', $user->id)
    //         ->first();

    //     if ($userModel && !empty($userModel->firebase_token)) {
    //         \Log::info('Before dispatch (Business Owner Approved Push)', [
    //             'user_id' => $user->id,
    //             'token' => $userModel->firebase_token,
    //         ]);

    //         SendTransactionNotiJob::dispatch(
    //             $userModel->firebase_token,
    //             $parsedTitle,
    //             $business->id,
    //             $noti->id,
    //             'Business',
    //             $parsedMessage,
    //             $user->id,
    //             0,
    //             '',
    //             ''
    //         )->delay(now()->addSeconds(15));

    //         \Log::info('After dispatch (Business Owner Approved Push)', [
    //             'user_id' => $user->id,
    //         ]);
    //     }
    // }

    public function inactive(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        // dd($admin);
        $validator = Validator::make($request->all(), [
            "id" => 'required|exists:businesses,id',
            "remarks" => 'required|string|max:400'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $id = $request->input('id');
        $buz = Business::find($id);

        $buz->update([
            'status' => 0,
            'remark' => $request->input('remarks'),
            'approved_by' => $admin->id,
        ]);

        return redirect()->back()->with('success', 'Business Deactivated Successfully');
    }

    public function reject(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        // dd($admin);
        $validator = Validator::make($request->all(), [
            "id" => 'required|exists:businesses,id',
            "remarks" => 'required|string|max:400'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $id = $request->input('id');
        $buz = Business::find($id);

        $buz->update([
            'rejected' => 1,
            'remark' => $request->input('remarks'),
            'approved_by' => $admin->id,
        ]);

        $this->createBusinessNotificationFromAdminrejected($buz);

        return redirect()->back()->with('success', 'Business Rejected Succesfully Successfully');
    }

    public function createBusinessNotificationFromAdminrejected($business)
    {
        $user = $business->user;

        if (!$user || !$user->neighborhood_id) {
            return;
        }

        $template = NotificationTemplate::where('status', 1)
            ->where('title', 'Business page not approved')
            ->first();

        if (!$template) {
            return;
        }

        $replacements = [
            '$user_name' => $user->first_name . ' ' . $user->last_name ?? 'Someone',
            '$neighborhood' => $user->neighborhood->name ?? '',
            '$business_name' => $business->business_name ?? '',
            '$username' => $user->first_name . ' ' . $user->last_name ?? 'Someone',
        ];

        $parsedMessage = $template->message;
        $parsedTitle = $template->title;

        foreach ($replacements as $key => $val) {
            $parsedMessage = str_replace($key, $val, $parsedMessage);
            $parsedTitle = str_replace($key, $val, $parsedTitle);
        }

        // ✅ Send notification only to business owner
        Notification::create([
            'transaction_id' => $business->id,
            'transaction_type' => 'Business',
            'user_id' => $user->id,
            'neighborhood_id' => $user->neighborhood_id,
            'title' => $parsedTitle,
            'message' => $parsedMessage,
        ]);
    }

    public function bizcatview()
    {
        $datas = BusinessCategory::paginate(10);

        return view('admin.categories.business.index', compact('datas'));
    }
    public function bizcatedit($id)
    {
        $data = BusinessCategory::find($id);
        return view('admin.categories.business.edit', compact('data'));
    }

    public function bizcatdelete($id)
    {
        $data = BusinessCategory::find($id);
        if (!$data) {
            return redirect()->back()->with('error', 'Business Category not found.');
        }

        if ($data->businesses()->exists()) {
            return redirect()->back()->with('error', 'Business exist with this category');
        }
        $data->delete();
        return redirect()->back()->with('success', 'Business Category deleted successfully.');
    }

    public function bizcatupdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'title' => 'required',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $id = $request->input('id');
        if (!$id) {
            return redirect()->back()->with('error', 'Business Category not found.');
        }

        $businessCategory = BusinessCategory::findOrFail($id);
        $businessCategory->title = $request->input('title');
        $businessCategory->status = $request->input('status');
        $businessCategory->save();

        return redirect()->route('categories.business.index')->with('success', 'Business Category updated successfully.');
    }

    public function bizcatcreate()
    {
        return view('admin.categories.business.create');
    }

    public function bizcatstore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $businessCategory = new BusinessCategory();
        $businessCategory->title = $request->input('title');
        $businessCategory->status = $request->input('status');
        $businessCategory->created_by = Auth::guard('admin')->user()->id;
        $businessCategory->module = 'Business';
        $businessCategory->save();

        return redirect()->route('categories.business.index')->with('success', 'Business Category created successfully.');
    }
}
