<?php

namespace App\Http\Controllers;

use App\Models\Business;

use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\Neighborhood;
use App\Models\NearbyNeighborhood;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use App\Models\AppSetting;

use App\Models\AppLimit;

class AppLimitController extends Controller
{

    public static function encryptdata($data)
    {
        try {
            $encryptedData = Crypt::encrypt(json_encode($data));
            return $encryptedData;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Encryption failed!'
            ], 500);
        }
    }

    public function Applimit(Request $request)
    {
        $data = AppLimit::get();
        if ($data) {
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'App Limit Fetched Succesfully',
                'data' => $data
            ];

            $datas = self::encryptdata($data);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'App Limit Fetched Succesfully',
                'data' => $datas
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'No Data Found',
            ], 404);
        }
    }

    public function AppSettings(Request $request)
    {
        $data = AppSetting::get();
        if ($data) {
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'App Settings Fetched Succesfully',
                'data' => $data
            ];

            $datas = self::encryptdata($data);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'App Settings Fetched Succesfully',
                'data' => $datas
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'No Data Found',
            ], 404);
        }
    }

    public function AppLimitView(Request $request)
    {
        $data = AppLimit::find(1);

        return view('admin.settings.AppLimits', compact('data'));
    }

    public function AppLimitUpdate(Request $request)
    {

        $data =  $request->validate([
            'post_image_limit' => 'required|int',
            'post_image_size_mb' => 'required|int',
            'post_video_limit' => 'required|int',
            'post_video_size_mb' => 'required|int',
            'event_image_limit' => 'required|int',
            'event_image_size_mb' => 'required|int',
            'business_image_limit' => 'required|int',
            'business_image_size_mb' => 'required|int',
            'business_doc_limit' => 'required|int',
            'business_doc_size_mb' => 'required|int',
            'business_video_limit' => 'required|int',
            'business_video_size_mb' => 'required|int',
            'auto_delete_notification_days' => 'required|int',
            'mpk_product_image_limit' => 'required|int',
            'mpk_product_image_size_mb' => 'required|int',
            'mpk_product_video_limit' => 'required|int',
            'mpk_product_video_size_mb' => 'required|int',
            'mpk_today_list_res_wall_limit' => 'required|int',
            'mpk_today_list_days_wall_limit' => 'required|int',
            'mpk_cat_list_res_wall_limit' => 'required|int',
            'mpk_allproduct_list_res_wall_limit' => 'required|int',
            'mpk_allproduct_list_days_wall_limit' => 'required|int',
            'mpk_wishlist_list_res_wall_limit' => 'required|int',
            'mpk_mylist_list_res_wall_limit' => 'required|int',
        ]);

        $applimit = AppLimit::find(1);

        $updated = $applimit->update($data);

        if ($updated) {
            return redirect()->route('App.Settings')->with('success',  "App Seetings Updated Succesfully");
        } else {
            return redirect()->route('App.Settings')->with('error',  "Error in updating App Settings");
        }
    }

    public function AppSettingView(Request $request)
    {
        $data = AppSetting::find(1);

        return view('admin.settings.AppSettings', compact('data'));
    }

    public function AppSettingUpdate(Request $request)
    {
        $validated = $request->validate([
            'max_file_upload_count' => 'required|int',
            'max_direct_messages' => 'required|int',
            'image_size_limit_mb' => 'required|int',
            'video_size_limit_mb' => 'required|int',
            'pdf_size_limit_mb' => 'required|int',
            'contact_email' => 'required|email',
            'facebook_url' => 'required|string|max:255',
            'twitter_url' => 'required|string|max:255',
            'instagram_url' => 'required|string|max:255',
            'website_url' => 'required|string|max:255',
            'cover_image_path' => 'nullable|image',
            'android_image_path' => 'nullable|image',
            'ios_image_path' => 'nullable|image'
        ]);

        $appsettings = AppSetting::find(1);

    
        $appsettings->fill($validated);


        if ($request->hasFile('cover_image_path')) {
            $path = $request->file('cover_image_path')->store('app_covers', 'public');
            $appsettings->cover_image_path = $path;
        }

        if ($request->hasFile('android_image_path')) {
            $path = $request->file('android_image_path')->store('app_covers', 'public');
            $appsettings->android_image_path = $path;
        }

        if ($request->hasFile('ios_image_path')) {
            $path = $request->file('ios_image_path')->store('app_covers', 'public');
            $appsettings->ios_image_path = $path;
        }

        $updated = $appsettings->save();

        if ($updated) {
            return redirect()->route('App.Settings')->with('success', "App Settings Updated Successfully");
        } else {
            return redirect()->route('App.Settings')->with('error', "Error in updating App Settings");
        }
    }
}
