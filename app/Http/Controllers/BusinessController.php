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
use App\Models\Admin;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessWeeklyOff;
use App\Models\BusinessRating;
use App\Models\BusinessReview;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Models\BusinessMedia;
use App\Models\BusinessDocument;
use App\Models\BusinessFavourite;
use App\Traits\NotificationTrait;
use App\Models\PostReport;
use App\Models\AppLimit;
use Illuminate\Validation\Rule;
use App\Models\Approval;
use App\Jobs\SendRegistrationMailJob;

class BusinessController extends Controller
{
    use NotificationTrait;
    public static function encryptdata($data)
    {
        try {
            $encryptedData = Crypt::encrypt(json_encode($data));
            return $encryptedData;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Encryption failed!'
            ], 500);
        }
    }

    private function convertModelNullsToEmpty($data)
    {
        if ($data instanceof Collection) {
            return $data->map(fn($item) => $this->convertModelNullsToEmpty($item));
        }

        if (is_array($data)) {
            return collect($data)->map(fn($item) => $this->convertModelNullsToEmpty($item));
        }

        if ($data instanceof Model) {
            // Convert nulls in attributes
            foreach ($data->getAttributes() as $key => $value) {
                if (is_null($value)) {
                    $data->setAttribute($key, '');
                }
            }

            // Convert nulls in loaded relationships
            foreach ($data->getRelations() as $relation => $relatedData) {
                $data->setRelation($relation, $this->convertModelNullsToEmpty($relatedData));
            }

            return $data;
        }

        return $data;
    }

    public function BusinessCat(Request $request)
    {
        $user = Auth::user();
        $user = Auth::user();

        $cat = BusinessCategory::orderByRaw("CASE WHEN id = 5 THEN 1 ELSE 0 END ASC")
            ->orderBy('title', 'asc')
            ->get();

        $limit = AppLimit::find(1);

        // Prepare response data
        $responseData = [
            'business_image_limit'     => $limit->business_image_limit ?? 0,
            'business_image_size_mb'  => $limit->business_image_size_mb ?? 0,
            'business_doc_limit'      => $limit->business_doc_limit ?? 0,
            'business_doc_size_mb'    => $limit->business_doc_size_mb ?? 0,
            'business_video_limit'    => $limit->business_video_limit ?? 0,
            'business_video_size_mb'  => $limit->business_video_size_mb ?? 0,
            'categories'              => $cat->toArray(),
        ];

        // Encrypt + return
        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $responseData,
        ];

        $data = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $data,
        ], 200);
    }

    public function BusinessStore(Request $request)
    {
        $id = $request->input('id');

        $validator = Validator::make($request->all(), [
            'id' => 'nullable|exists:businesses,id',
            'name' => 'required|string|max:255',
            'tag_line' => 'nullable|string|max:255',
            'category_id' => 'required|exists:business_categories,id',
            'description' => 'required|string',
            'from_time' => 'required',
            'to_time' => 'required',
            'doc_type' => 'nullable|string|max:50',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'pincode' => 'required|string|max:10',
            'website' => 'nullable',
            'email' => 'nullable|email',
            'mobile' => 'nullable|digits_between:8,15',
            'telephone' => 'nullable|string|max:20',
            'media' => 'nullable|array',
            'media.*' => 'file',
            'doc' => 'nullable|array',
            'doc.*' => 'file|mimes:pdf,jpg,jpeg,png',
        ]);

        $request->validate([
            'weekly_off' => 'required|array|min:0|max:7',
            'weekly_off.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Open All Days',
        ]);

        // Custom validation for media files
        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $allowed = ['jpg', 'jpeg', 'png', 'mp4', 'avi', 'mov'];
                // $maxSize = 1000000 * 1024; // 10 MB in bytes

                if (!in_array($ext, $allowed)) {
                    return response()->json([
                        'status' => false,
                        'code' => 400,
                        'error' => "Media file type .$ext is not allowed",
                    ], 400);
                }

                // if ($file->getSize() > $maxSize) {
                // return response()->json([
                // 'status' => false,
                // 'code' => 400,
                // 'error' => "Media file exceeds the maximum allowed size of 10 MB",
                // ], 400);
                // }
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $validated = $validator->validated();

        $existing = Business::where('name', $validated['name']);

        if ($id) {
            $existing->where('id', '!=', $id);
        }


        $user = Auth::user();

        $finalData = array_merge($validated, [
            'user_id' => $user->id,
            'neighborhood_id' => $user->neighborhood_id,
            'country_id' => $user->country_id,
            'state_id' => $user->state_id,
            'city_id' => $user->city_id,
        ]);


        if ($id) {
            $business = Business::find($id);

            if (!$business) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Business not found',
                ], 404);
            }

            if ($business->user_id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'error' => 'Unauthorized access',
                ], 403);
            }


            BusinessWeeklyOff::where('business_id', $business->id)->delete();


            $oldMedia = BusinessMedia::where('biz_id', $business->id)->get();
            foreach ($oldMedia as $media) {
                \Storage::disk('public')->delete($media->media_url); // delete file from storage
                $media->delete(); // delete DB row
            }


            $oldDocs = BusinessDocument::where('biz_id', $business->id)->get();
            foreach ($oldDocs as $doc) {
                \Storage::disk('public')->delete($doc->doc); // delete file
                $doc->delete(); // delete DB row
            }
            $finalData = array_merge($finalData, [
                'updated_status' => 1,
                'status' => 0,
            ]);
            // dd($finalData);


            $biz = $business->update($finalData);

            
            // Admin emails
           $adminUsers = Admin::where('role_id', 1)->get();

            $cityname_user = $user->city->name ?? '';
            $cityPart = !empty($cityname_user) ? " " . $cityname_user : "";

            if ($adminUsers->count() > 0) {

                $fullName = trim($user->name);
                $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';
                $businessName = $business->name ?? 'Business';

                $adminMessage = "Business <b>{$businessName}</b> has been updated by {$fullName} <br><br>
                                in {$neighborhoodName} Neighborhood.<br>
                                Kindly review the updated details and approve if required.<br>";

                $subject = 'Business Update Approval Request for Neighbrsnook in' . $cityPart;

                foreach ($adminUsers->pluck('email') as $adminEmail) {
                    SendRegistrationMailJob::dispatch($adminEmail, $subject, $adminMessage);
                }
            }

            $msg = 'Business Updated Successfully';
        } else {

            if ($existing->exists()) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'error' => 'The name has already been taken.',
                ], 400);
            }
            $business = Business::create($finalData);

            $msg = 'Business Created Successfully';


            // Admin emails
          $adminUsers = Admin::where('role_id', 1)->get();

            $cityname_user = $user->city->name;
            $cityPart = !empty($cityname_user) ? " " . $cityname_user : "";

            if ($adminUsers->count() > 0) {

                $fullName = trim($user->name);
                $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';
                $businessName = $business->name ?? 'New Business';

                $adminMessage = "New business <b>{$businessName}</b> has been created by {$fullName} <br><br>
                                in {$neighborhoodName} Neighborhood.<br>
                                Kindly review and approve the business listing.<br>";

                $subject = 'New Business Approval Request for Neighbrsnook in' . $cityPart;

                foreach ($adminUsers->pluck('email') as $adminEmail) {
                    SendRegistrationMailJob::dispatch($adminEmail, $subject, $adminMessage);
                }
            }
        }

        foreach ($request->weekly_off as $day) {
            BusinessWeeklyOff::create([
                'business_id' => $business->id,
                'day_of_week' => $day,
            ]);
        }

        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $type = in_array($ext, ['jpg', 'jpeg', 'png']) ? 'image' : 'video';
                $path = $file->store("business/{$type}s", 'public');

                BusinessMedia::create([
                    'biz_id' => $business->id,
                    'media_url' => $path,
                    'type' => $type,
                ]);
            }
        }

        if ($request->hasFile('doc')) {
            foreach ($request->file('doc') as $document) {
                $path = $document->store('business/documents', 'public');
                BusinessDocument::create([
                    'biz_id' => $business->id,
                    'doc' => $path,
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $msg,
        ]);
    }


    public function business_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'busi_type' => 'required|in:user_busi,neigh_busi,other',
            'neighbr_id' => 'nullable',
            'other_user_id' => 'nullable'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors(),
            ], 400);
        }

        $user = Auth::user();
        $type = $request->input('busi_type');

        $perPage = 20; // or get from request if you want dynamic pagination
        $page = $request->get('page', 1);

        $other_user_id = $request->input('other_user_id');

        $query = Business::query()
            ->with([
                'user',
                'reviews',
                'ratings',
                'category',
                'neighborhood',
                'weeklyOffs',
                'city',
                'state',
                'country',
                'media',
                'documents'
            ]);

        if ($type == 'user_busi') {
            $query->where('user_id', $user->id);
        } elseif ($type == 'other') {
            $o_exists = User::find($other_user_id);
            if (!$o_exists) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'User Not Exist',
                ], 404);
            }
            $query->where('user_id', $other_user_id);
            $query->where('status', 1);
            $query->where('active_status', 1);
        } elseif ($type == 'neigh_busi') {
            $reported = PostReport::where('admin_status', 1)->get();
            $reportedBusinessIds = $reported->whereNotNull('business_id')->pluck('business_id')->toArray();
            // dd($reported);
            $query->where('status', 1)->where('rejected', 0);
            $query->whereNotIn('id', $reportedBusinessIds);
            if ($request->input('neighbr_id') == '') {
                $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
                $nearbyNeighborhoodIds[] = $user->neighborhood_id;
                // dd($nearbyNeighborhoodIds);
                $query->whereIn('neighborhood_id', $nearbyNeighborhoodIds);
                $query->where('status', 1);
                $query->where('active_status', 1);
            } else {
                $query->where('neighborhood_id', $request->input('neighbr_id'));
                $query->where('status', 1);
                $query->where('active_status', 1);
            }
        }

        $query->orderBy('created_at', 'desc');
        $busi = $query->paginate($perPage, ['*'], 'page', $page);
        // dd($busi);
        $id = $user->id;
        $host = request()->getSchemeAndHttpHost();

        $formattedBusinesses = $busi->map(function ($biz) use ($host, $id) {
            $media = [];


            $media = [];

            if ($biz->media && $biz->media->count() > 0) {
                foreach ($biz->media as $m) {
                    if ($m->type === 'image') {
                        $media[] = [
                            'img' => $host . '/storage/' . ltrim($m->media_url, '/'),
                        ];
                    } elseif ($m->type === 'video') {
                        $media[] = [
                            'video' => $host . '/storage/' . ltrim($m->media_url, '/'),
                        ];
                    }
                }
            }
            $bizFavorite = BusinessFavourite::where('user_id', $id)
                ->where('business_id', $biz->id)
                ->exists();

            return [
                'id' => $biz->id,
                'type' => 'Business',
                'user_id' => $biz->user_id,
                'neighborhood_id' => $biz->neighborhood_id,
                'neighborhood_name' => $biz->neighborhood->name,
                'business_title' => $biz->name,
                'business_tagline' => $biz->tag_line,
                'business_description' => $biz->description,
                'business_created_at' => datetime_to_elapsed($biz->created_at),
                'business_updated_at' => datetime_to_elapsed($biz->updated_at),
                'username' => $biz->user ? $biz->user->name ?: $biz->user->first_name . ' ' . $biz->user->last_name : null,
                'userpic' => $biz->user && $biz->user->userpic ? $host . '/storage/' . ltrim($biz->user->userpic, '/') : null,
                'business_status' => $biz->status,
                'business_rejected' => $biz->rejected,
                'business_media' => $media,
                'business_category' => $biz->category->title,
                'business_auth_favorites' => $bizFavorite,
                'business_rating_average' => $biz->ratings->avg('rating_value') ?? 0.0,
                'business_reviews_count' => count($biz->reviews),
                'created_at' => $biz->created_at,
            ];
        });

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => [
                'business_count' => $busi->total(),
                'business' =>  $formattedBusinesses,
                'current_page' => $busi->currentPage(),
                'last_page' => $busi->lastPage(),
                'per_page' => $busi->perPage(),
                'total' => $busi->total(),
            ]
        ];

        $r_data = self::encryptdata($r_data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' =>  $r_data
        ], 200);
    }


    public function business_fetch_by_id(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $business = Business::with([
            'user',
            'reviews',
            'ratings',
            'category',
            'neighborhood',
            'weeklyOffs',
            'city',
            'state',
            'country',
            'media',
            'documents'
        ])->find($request->id);

        if (!$business) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Business not found',
            ], 404);
        }

        $host = request()->getSchemeAndHttpHost();

        // Format media URLs
        $media = [];
        if ($business->media && $business->media->count() > 0) {
            foreach ($business->media as $m) {
                $media[] = [
                    'media_url' => $host . '/storage/' . ltrim($m->media_url, '/'),
                    'type' => $m->type,
                ];
            }
        }



        $media = [];

        if ($business->media && $business->media->count() > 0) {
            foreach ($business->media as $m) {
                if ($m->type === 'image') {
                    $media[] = [
                        'img' => $host . '/storage/' . ltrim($m->media_url, '/'),
                    ];
                } elseif ($m->type === 'video') {
                    $media[] = [
                        'video' => $host . '/storage/' . ltrim($m->media_url, '/'),
                    ];
                }
            }
        }

        $user = Auth::user();
        $bizFavorite = BusinessFavourite::where('user_id', $user->id)
            ->where('business_id', $business->id)
            ->exists();

        $formattedBusiness = [
            "id" => $business->id,
            "business_name" => $business->name,
            "tagline" => $business->tag_line,
            "description" => $business->description,
            "neighborhood" => $business->neighborhood->name ?? null,
            "userid" =>  $business->user_id,
            "userpic" => $business->user && $business->user->userpic ? $host . '/storage/' . ltrim($business->user->userpic, '/') : null,
            "username" => $business->user ?  $business->user->name ?: $business->user->first_name . ' ' . $business->user->last_name : null,
            "web" => $business->website ?? '',
            "weekly_off" => optional($business->weeklyOffs)->pluck('day_of_week')->implode(', '), // array to comma string
            "doctype" => $business->doc_type ?? '',
            "document" => collect($business->documents)->map(function ($doc) use ($host) {
                return [
                    "doc_url" => $host . '/storage/' . ltrim($doc->doc, '/'),
                    "type" => $doc->type ?? '',
                ];
            })->values(),
            "opentime" => date("g:i A", strtotime($business->from_time)) . ' to ' . date("g:i A", strtotime($business->to_time)),

            "mobile" => $business->mobile,
            "bisaddress" => implode(', ', array_filter([
                $business->address_line1,
                $business->address_line2,
                $business->city->name ?? '',
                $business->state->name ?? '',
                $business->country->name ?? '',
                $business->pincode
            ])),
            "email" => $business->email,
            "telephone" => $business->telephone,
            "fromtime" => $business->from_time,
            "totime" => $business->to_time,
            "add1" => $business->address_line1,
            "add2" => $business->address_line2,
            "city_id" => $business->city->name ?? '',
            "city" => $business->city->name ?? '',
            "state_id" => $business->state_id,
            "state" => $business->state->name ?? '',
            "country_id" => $business->country_id,
            "country" => $business->country->name ?? '',
            "pincode" => $business->pincode,
            "category" => $business->category->title ?? '',
            "catid" => $business->category_id,
            "businessstatus" =>  $business->status,
            "businessrejected" =>  $business->rejected,
            'business_rating_average' => $business->ratings->avg('rating_value') ?? 0.0,
            'business_reviews_count' => count($business->reviews),
            "auth_favorite" => $bizFavorite,
            "media" =>  $media,
            "created_date" => datetime_to_elapsed($business->created_at),
        ];

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Business fetched successfully',
            'data' => $formattedBusiness
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($r_data)
        ], 200);
    }




    public function BusinessUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:businesses,id',
            'name' => 'sometimes|string|max:255' . $request->id,
            'tag_line' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|exists:business_categories,id',
            'description' => 'sometimes|string',
            'from_time' => 'sometimes',
            'to_time' => 'sometimes',
            'doc_type' => 'sometimes|string|max:50',
            'address_line1' => 'sometimes|string|max:255',
            'address_line2' => 'sometimes|string|max:255',
            'pincode' => 'sometimes|string|max:10',
            'website' => 'nullable|url',
            'email' => 'sometimes|email',
            'mobile' => 'sometimes|digits_between:8,15',
            'telephone' => 'nullable|string|max:20',
            'weekly_off' => 'sometimes|array|min:0|max:7',
            'weekly_off.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png',
            'videos.*' => 'nullable|file|mimes:mp4,avi,mov',
            'doc.*' => 'nullable|file|mimes:pdf,jpg,jpeg',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $validated = $validator->validated();
        $user = Auth::user();

        $business = Business::find($request->id);
        if (!$business) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Business not found',
            ], 404);
        }

        // Update basic fields
        $business->update(array_merge($validated, [
            'user_id' => $user->id,
            'neighborhood_id' => $user->neighborhood_id,
            'country_id' => $user->country_id,
            'state_id' => $user->state_id,
            'city_id' => $user->city_id,
        ]));

        // $this->createAreaBasedNotifications($business, 'Business Updated in $neighborhood');

        if ($request->has('weekly_off')) {
            BusinessWeeklyOff::where('business_id', $business->id)->delete();
            foreach ($request->weekly_off as $day) {
                BusinessWeeklyOff::create([
                    'business_id' => $business->id,
                    'day_of_week' => $day,
                ]);
            }
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                $img_path = $img->store('business/media', 'public');
                BusinessMedia::create([
                    'biz_id' => $business->id,
                    'media_url' => $img_path,
                    'type' => 'image',
                ]);
            }
        }

        if ($request->hasFile('videos')) {
            foreach ($request->file('videos') as $vid) {
                $vid_path = $vid->store('business/media', 'public');
                BusinessMedia::create([
                    'biz_id' => $business->id,
                    'media_url' => $vid_path,
                    'type' => 'video',
                ]);
            }
        }

        if ($request->hasFile('doc')) {
            foreach ($request->file('doc') as $doc) {
                $doc_path = $doc->store('business/documents', 'public');
                BusinessDocument::create([
                    'biz_id' => $business->id,
                    'doc' => $doc_path,
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Business updated successfully',
        ], 200);
    }



    public function BusinessRating(Request $request)
    {
        $user = Auth::user();
        $neighbour_id = $user->neighborhood_id;

        $validator = Validator::make($request->all(), [
            'b_id' => 'required|exists:businesses,id',
            'rating_value' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors(),

            ], 400);
        }

        $validated = $validator->validated();
        $extraData = [
            'business_id' =>  $request->input('b_id'),
            'user_id' => $user->id,
            'neighborhood_id' => $neighbour_id
        ];

        $data = array_merge($validated, $extraData);

        $br = BusinessRating::create($data);

        $this->createAreaBasedNotifications($br, 'Business Rating');

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Rating Created Successfully'
        ], 200);
    }

    public function BusinessRatingDetails(Request $request)
    {
        $b_id = $request->input('b_id');
        $user = Auth::user();

        $host = request()->getSchemeAndHttpHost();
        $data = BusinessRating::where('business_id', $b_id)->get();

        // if ($data->isEmpty()) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 404,
        //         'error' => "No ratings for that listing",

        //     ], 404);
        // }

        $formattedData = $data->map(function ($rating) use ($host) {
            $user = $rating->user;
            return [
                'id' => $rating->id,
                'business_id' => $rating->business_id,
                'rating' => $rating->rating_value,
                'created_at' => datetime_to_elapsed($rating->created_at),
                'updated_at' => datetime_to_elapsed($rating->updated_at),

                'user_id' => $user ? $user->id : null,
                'user_full_name' => $user ? $user->name ?: trim($user->first_name . ' ' . $user->last_name) : null,
                'userpic' => ($user && $user->userpic) ? $host . '/storage/' . ltrim($user->userpic, '/') : null,
                'neighborhood_name' => ($user && $user->neighborhood) ? $user->neighborhood->name : null,
            ];
        });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $formattedData
        ];

        $enc_data = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data
        ], 200);
    }

    public function BusinessReview(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'b_id' => 'required|exists:businesses,id',
            'review' => 'required|string|max:700',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors(),
            ], 400);
        }

        $data = [];
        $user_id = $user->id;
        $neighborhood_id = $user->neighborhood_id;

        $data = [
            'business_id' => $request->input('b_id'),
            'user_id' => $user_id,
            'review' => $request->input('review'),
            'neighborhood_id' => $neighborhood_id,
        ];

        $review = BusinessReview::create($data);

        $this->createAreaBasedNotifications($review, 'Business Review');

        if ($review) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Review Created Successfully'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Review Not Created',
            ], 403);
        }
    }

    public function business_review_delete(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'br_id' => 'required|integer',
        ]);

        $review_data = BusinessReview::where('id', $request->input('br_id'))
            ->where('user_id', $user->id)
            ->first();

        if ($review_data) {
            $review_data->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Review Deleted Successfully',
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'You are not authorised for the operation or the review doesn\'t exist',
            ], 404);
        }
    }


    public function BusinessReviewDetails(Request $request)
    {
        $b_id = $request->input('b_id');
        $user = Auth::user();
        $host = request()->getSchemeAndHttpHost();
        $data = BusinessReview::where('business_id', $b_id)
            ->orderBy('created_at', 'desc')
            ->get();
        // if ($data->isEmpty()) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 404,
        //         'error' => "No ratings for that listing",

        //     ], 404);
        // }

        $formattedData = $data->map(function ($rating) use ($host) {
            $user = $rating->user;
            return [
                'id' => $rating->id,
                'business_id' => $rating->business_id,
                'review' => $rating->review,
                'created_at' => datetime_to_elapsed($rating->created_at),
                'updated_at' => datetime_to_elapsed($rating->updated_at),

                'user_id' => $user ? $user->id : null,
                'user_full_name' => $user ? $user->name ?: trim($user->first_name . ' ' . $user->last_name) : null,
                'userpic' => ($user && $user->userpic) ? $host . '/storage/' . ltrim($user->userpic, '/') : null,
                'neighborhood_name' => ($user && $user->neighborhood) ? $user->neighborhood->name : null,
            ];
        });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $formattedData
        ];

        $enc_data = self::encryptdata($response);
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data
        ], 200);
    }


    public function biz_status(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
            'action' => 'required|in:Activate,Deactivate'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors(),

            ], 400);
        }

        $action = $request->input('action');
        $biz_id = $request->input('biz_id');


        $biz = Business::where('id', $biz_id)
            ->where('user_id', $user->id)
            ->firstOrFail();


        if ($action == 'Activate') {

            $biz->update(['status' => 1]);


            $biz->reviews()->update(['status' => 1]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Business and its reviews have been activated successfully.'
            ]);
        } elseif ($action == 'Deactivate') {

            $biz->update(['status' => 0]);


            $biz->reviews()->update(['status' => 0]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Business and its reviews have been deactivated successfully.'
            ]);
        }
    }


    public function business_delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors(),

            ], 400);
        }

        $id = $request->input('biz_id');


        $business = Business::with(['reviews', 'ratings', 'weeklyOffs'])->find($id);

        if ($business) {
            // Pehle related data delete kar
            $business->reviews()->delete();
            $business->ratings()->delete();
            $business->weeklyOffs()->delete();

            // Ab business ko delete kar
            $del = $business->delete();
            $this->createAreaBasedNotifications($business, 'Business Delete');
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Business and its reviews, ratings, weekly offs have been permanently deleted successfully.'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Problem in deleting Business ID',
            ]);
        }
    }

    public function BusinessFavouriteAdd(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),

            ], 400);
        }

        $user = Auth::user();
        $biz_id = $request->input('biz_id');
        $id = $user->id;


        $store = BusinessFavourite::create([
            'business_id' => $biz_id,
            'user_id' => $id,
        ]);

        if ($store) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Business Favourite Stored Successfully",
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => "Failed to store business favourite due to server error",
            ], 500); // Use 500 for unexpected server failures
        }
    }

    public function BusinessFavouriteRemove(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $biz_id = $request->input('biz_id');
        $id = $user->id;


        $bizfav = BusinessFavourite::where('business_id', $biz_id)
            ->where('user_id', $id)->first();

        if ($bizfav) {
            $bizfav->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Business Favourite Removed Successfully",
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => "This business is not in your favourites",
            ], 404);
        }
    }

    public function BusinessFavouriteToggele(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $biz_id = $request->input('biz_id');
        $id = $user->id;

        $biz_fav = BusinessFavourite::where('business_id', $biz_id)
            ->where('user_id', $id)
            ->exists();

        if ($biz_fav) {
            $biz_fav_del = BusinessFavourite::where('business_id', $biz_id)
                ->where('user_id', $id)
                ->first();
            $biz_fav_del->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Business Favourite Removed Successfully",
                'biz_auth_favorite' => false,
            ], 200);
        } else {
            $biz_fav = BusinessFavourite::create([
                'business_id' => $biz_id,
                'user_id' => $id,
            ]);


            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Business Favourite Stored Successfully",
                'biz_auth_favorite' => true,
            ], 200);
        }
    }

    public function BusinessFavouriteFetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'biz_id' => 'required|exists:businesses,id',
        ]);
        $host = request()->getSchemeAndHttpHost();
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $biz_id = $request->input('biz_id');
        $id = $user->id;

        $favs = BusinessFavourite::where('business_id', $biz_id)
            ->with('business', 'user')
            ->get();
        $datas = [];
        foreach ($favs as $fav) {
            $datas = [
                'Faviourate' => [
                    "id"  => $fav->id,
                    "business_id"  => $fav->business_id,
                    "user_id"  => $fav->user_id,
                    'created_at' => datetime_to_elapsed($fav->created_at),
                    'updated_at' => datetime_to_elapsed($fav->updated_at),
                ],
                'user' => [
                    'user_id' => $fav->user->id,
                    'full_name' => $fav->user->name ?: $fav->user->first_name . ' ' . $fav->user->last_name,
                    'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                    'neighborhood_name' => optional($fav->user->neighborhood)->name,
                ],
            ];
        }
        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $datas
        ];
        $enc_data = self::encryptdata($response);
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data
        ], 200);
    }

    public function UserActiveInactiveToggle(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'biz_id' => 'required|integer'
        ]);

        $biz_id = $request->input('biz_id');
        $biz = Business::find($biz_id);

        // First check if business exists
        if (!$biz) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Business not found'
            ], 404);
        }

        // Then check if the business belongs to the logged-in user
        if ($biz->user_id != $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => 'Unauthorized access to this business'
            ], 403);
        }

        // Toggle logic
        $biz->active_status = $biz->active_status == 1 ? 0 : 1;
        $biz->save();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $biz->active_status == 1 ? 'Business is now Active' : 'Business is now Inactive'
        ], 200);
    }
}
