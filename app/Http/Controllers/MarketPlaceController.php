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
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Geometry\Rectangle;
use Intervention\Image\Geometry\Point;
use Intervention\Image\Geometry\Line;
use Intervention\Image\Modifiers\DrawRectangleModifier;
use Intervention\Image\Modifiers\DrawLineModifier;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductImage;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceWishlist;
use Carbon\Carbon;
use App\Models\MarketplaceProductChat;
use App\Models\PostReport;
use App\Models\AppLimit;
use App\Traits\NotificationTrait;
use Illuminate\Support\Facades\DB;

use App\Exports\ProductExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class MarketPlaceController extends Controller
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

    public function FetchMarketPlaceCategory(Request $request)
    {
        $user = Auth::user();

        // 1. Marketplace categories
      $categories = MarketplaceCategory::orderByRaw("CASE WHEN id = 28 THEN 1 ELSE 0 END ASC")
    ->orderBy('name', 'asc')
    ->get()
    ->map(function ($cat) {
        $cat->image = $cat->image
            ? url('storage/' . $cat->image)
            : null;
        return $cat;
    });


        // 2. AppLimit MPK fields only
        $appLimit = AppLimit::first([
            'mpk_product_image_limit',
            'mpk_product_image_size_mb',
            'mpk_product_video_limit',
            'mpk_product_video_size_mb',
            'mpk_today_list_res_wall_limit',
            'mpk_today_list_days_wall_limit',
            'mpk_cat_list_res_wall_limit',
            'mpk_allproduct_list_res_wall_limit',
            'mpk_allproduct_list_days_wall_limit',
            'mpk_wishlist_list_res_wall_limit',
            'mpk_mylist_list_res_wall_limit',
        ]);

        // 3. Final combined data
        $responseData = [
            'categories' => $categories,
            'marketplace_limits' => $appLimit,
        ];

        $enc = self::encryptdata($responseData);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $enc,
        ], 200);
    }

    public function storeProduct(Request $request)
    {
        $user = Auth::user();
        $id = $request->input('id');

        $validator = Validator::make($request->all(), [
            'id' => 'nullable|exists:marketplace_products,id',
            'p_title' => 'required|string|max:191',
            'p_description' => 'required|string|max:191',
            'p_quantity' => 'required|integer|min:1',
            'sale_type' => 'required|in:Sell,Donate',
            'sale_price' => 'required|numeric|min:0',
            'brand_name' => 'nullable|string|max:191',
            'cat_id' => 'required|exists:marketplace_categories,id',
            'media.*' => 'nullable|file|mimes:jpeg,jpg,png,mp4,mov,avi,wmv,flv', // max 10MB
            'images.*' => 'nullable|image',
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

        $productData = [
            'user_id' => $user->id,
            'neighborhood_id' => $user->neighborhood_id,
            'p_title' => $request->p_title,
            'p_description' => $request->p_description,
            'p_quantity' => $request->p_quantity,
            'sale_type' => $request->sale_type,
            'sale_price' => $request->sale_price,
            'brand_name' => $request->brand_name,
            'cat_id' => $request->cat_id,
        ];

        if ($id) {
            $product = MarketplaceProduct::find($id);

            if (!$product) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'message' => 'Product not found',
                ], 404);
            }

            if ($product->user_id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'message' => 'Unauthorized',
                ], 403);
            }

            $product->update($productData);
            $msg = 'Marketplace product updated successfully';
        } else {
            $product = MarketplaceProduct::create($productData);
            $this->createAreaBasedNotifications($product, 'Product added in $neighborhood');
            $msg = 'Marketplace product added successfully';
        }


        if ($request->hasFile('media')) {
            // Remove old images if updating
            if ($id) {
                MarketplaceProductImage::where('product_id', $product->id)->delete();
            }

            foreach ($request->file('media') as $file) {
                // Detect file extension
                $extension = strtolower($file->getClientOriginalExtension());
                // Determine type based on extension
                $type = in_array($extension, ['mp4', 'mov', 'avi', 'wmv', 'flv']) ? 'video' : 'image';
                $image_path = $file->store('/marketplace/product_files/' . $user->id, 'public');
                MarketplaceProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $image_path,
                    'type' => $type
                ]);
            }
        }
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $msg,
        ], 200);
    }

    public function updateProduct(Request $request,)
    {
        $id = $request->input('p_id');
        $user = Auth::user();
        $product = MarketplaceProduct::where('id', $id)->where('user_id', $user->id)->first();

        if (!$product) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Product not found or unauthorized',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'p_title' => 'nullable|string|max:191',
            'p_description' => 'nullable|string|max:191',
            'p_quantity' => 'nullable|integer|min:1',
            'sale_type' => 'required|in:sell,donate',
            'sale_price' => 'nullable|numeric|min:0',
            'brand_name' => 'nullable|string|max:191',
            'cat_id' => 'nullable|exists:marketplace_categories,id',
            'images.*' => 'nullable|image',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $product->update($request->only([
            'p_title',
            'p_description',
            'p_quantity',
            'sale_type',
            'sale_price',
            'brand_name',
            'cat_id'
        ]));

        if ($request->hasFile('images')) {
            // Optionally delete old images if needed
            // MarketplaceProductImage::where('product_id', $product->id)->delete();
            foreach ($request->file('images') as $image) {
                $image_path = $image->store('user_postdata/marketplace/product_images/' . $user->id, 'public');
                MarketplaceProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $image_path,
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Marketplace product updated successfully'
        ]);
    }

    public function ProductById(Request $request)
    {
        $user = Auth::user();
        $host = request()->getSchemeAndHttpHost();

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:marketplace_products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $product_id = $request->input('product_id');

        

        $data = MarketplaceProduct::with(['user', 'neighborhood', 'category', 'images', 'wishlist', 'chats'])
            ->where('id', $product_id)
            ->first();

        $read = $data->chats;

        $read_count = $data->chats
            ->where('read_status', 0)
            ->pluck('buyer_id')
            ->where('buyer_id', $user->id)
            ->count();


        if (!$data) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Product not found',
            ], 404);
        }

        // Process main product images
        $media = [];
        foreach ($data->images as $image) {
            if ($image->type == 'image') {
                $media[] = [
                    'img' => $host . '/storage/' . ltrim($image->image_path, '/'),
                ];
            } else if ($image->type == 'video') {
                $media[] = [
                    "video" =>  $host . '/storage/' . ltrim($image->image_path, '/'),
                ];
            }
        }

        // Wishlist count
        $wishcount = $data->wishlist->count();

        // Check if auth user has wishlisted this product
        $auth_wishlist_status = $data->wishlist()->where('user_id', $user->id)->exists();

        // Similar product price range
        $priceMin = $data->sale_price - 100;
        $priceMax = $data->sale_price + 100;


         $nearbyNeighborhoodIds = $user->nearbyNeighborhoods ? $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray() : [];
            if ($user->neighborhood_id) {
                $nearbyNeighborhoodIds[] = $user->neighborhood_id;
            }
        $similarproducts = MarketplaceProduct::with(['user', 'neighborhood', 'category', 'images', 'wishlist'])
            ->whereIn('neighborhood_id', $nearbyNeighborhoodIds)
            ->where('brand_name', $data->brand_name)
            ->where('sale_type', $data->sale_type)
            ->whereBetween('sale_price', [$priceMin, $priceMax])
            ->where('id', '!=', $product_id)
            ->get();

        $similar_products_arr = [];

        foreach ($similarproducts as $product) {
            // Process product images
            $product_media = [];
            foreach ($product->images as $img) {

                if ($img->type == 'image') {
                    $product_media[] = $host . '/storage/' . ltrim($img->image_path, '/');
                }
            }

            $image_singel = $product_media[0] ?? '';


            // Process user image
            $userpic = null;
            if (!empty($product->user->userpic)) {
                $userpic = $host . '/storage/' . ltrim($product->user->userpic, '/');
            }

            $similar_products_arr[] = [
                'id' => $product->id,
                'user_id' => $product->user_id,
                'username' => $product->user->name,
                'userpic' => $userpic,
                'neighborhood_id' => $product->neighborhood_id,
                'neighborhood_name' => $product->neighborhood->name ?? '',
                'p_title' => $product->p_title,
                'p_description' => $product->p_description,
                'p_quantity' => $product->p_quantity,
                'sale_type' => $product->sale_type,
                'sale_price' => $product->sale_price,
                'brand_name' => $product->brand_name,
                'cat_id' => $product->cat_id,
                'p_status' => $product->p_status,
                'sale_status' => $product->sale_status,
                'wishlist_count' => $product->wishlist->count(),
                'auth_wishlist_status' => $product->wishlist()->where('user_id', $user->id)->exists(),
                'image' =>  $image_singel ?? " ",
                'created_at' => datetime_to_elapsed($product->created_at),
                'updated_at' => datetime_to_elapsed($product->updated_at),

            ];
        }

        // Final main product data
        $productdetail = [
            'id' => $data->id,
            'user_id' => $data->user_id,
            'username' => $data->user->name ?: $data->user->first_name . ' ' . $data->user->last_name,
            'userpic' => $host . '/storage/' . ltrim($data->user->userpic, '/') ?? null,
            'neighborhood_id' => $data->neighborhood_id,
            'neighborhood_name' => $data->neighborhood->name ?? '',
            'p_title' => $data->p_title,
            'p_description' => $data->p_description,
            'p_quantity' => $data->p_quantity,
            'sale_type' => $data->sale_type,
            'sale_price' => $data->sale_price,
            'brand_name' => $data->brand_name,
            'cat_id' => $data->cat_id,
            'cat_name' => $data->category->name,
            'p_status' => $data->p_status,
            'sale_status' => $data->sale_status,
            'read_count' =>  $read_count,
            'wishlist_count' => $wishcount,
            'auth_wishlist_status' => $auth_wishlist_status,
            'media' => $media,
            'created_at' => datetime_to_elapsed($data->created_at),
            'updated_at' => datetime_to_elapsed($data->updated_at),

        ];

        $final_data = [
            'productdetail' => $productdetail,
            'Similar_Products' => $similar_products_arr,
        ];

        $data_res = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'verified' => $user->verified,
            'data' => $final_data,
        ];

        $encryptedData = self::encryptdata($data_res);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $encryptedData,
        ], 200);
    }

    public function delete_product(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:marketplace_products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $product_id = $request->input('product_id');

        $data = MarketplaceProduct::with(['images', 'wishlist', 'chats', 'postReports'])
            ->where('id', $product_id)
            ->first();

        if (!$data) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Product not found',
            ], 404);
        }

        // 🛡️ Check if the user owns the product
        if ($data->user_id != $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => 'Unauthorized: You do not own this product.',
            ], 403);
        }

        // ✅ Delete image files from storage
        foreach ($data->images as $image) {
            if (!empty($image->image_path) && Storage::disk('public')->exists($image->image_path)) {
                Storage::disk('public')->delete($image->image_path);
            }
        }

        // ✅ Delete related models
        $data->images()->delete();
        $data->wishlist()->delete();
        $data->chats()->delete();


        // ✅ Finally delete the product itself
        if ($data->delete()) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Product and related data deleted successfully.',
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Failed to delete product.',
            ], 500);
        }
    }

    public function myAllProducts(Request $request)
    {
        $user = Auth::user();
        $host = request()->getSchemeAndHttpHost();

        $anotherUserId = $request->input('user_id');
        $targetUserId = $user->id;

        if ($anotherUserId && intval($anotherUserId) !== $user->id) {
            $targetUser = User::find(intval($anotherUserId));
            if ($targetUser) {
                $targetUserId = $targetUser->id;
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'message' => 'User not found',
                ], 404);
            }
        }

        // ⭐ Same as business_fetch()
        $perPage = 20;
        $page = $request->get('page', 1);

        $productsPaginated = MarketplaceProduct::with(['user', 'category', 'images', 'wishlist', 'neighborhood'])
            ->where('user_id', $targetUserId)
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        // ⭐ Map only items (same style as business_fetch())
        $formattedProducts = $productsPaginated->map(function ($product) use ($host, $user) {

            $product_image = null;
            foreach ($product->images as $img) {
                if ($img->type == 'image') {
                    $product_image = $host . '/storage/' . ltrim($img->image_path, '/');
                    break;
                }
            }

            return [
                'id' => $product->id,
                'p_title' => $product->p_title ?? '',
                'p_description' => $product->p_description ?? '',
                'p_quantity' => $product->p_quantity ?? 0,
                'sale_type' => $product->sale_type ?? '',
                'sale_status' => $product->sale_status ?? 0,
                'sale_price' => $product->sale_price ?? 0,
                'brand_name' => $product->brand_name ?? '',
                'seller_name' => optional($product->user)->name ?: (optional($product->user)->first_name . ' ' . optional($product->user)->last_name),
                'cat_id' => $product->cat_id ?? null,
                'cat_name' => optional($product->category)->name ?? '',
                'p_images' => $product_image,
                'p_status' => $product->p_status ?? 0,
                'neighborhood_id' => $product->neighborhood_id ?? null,
                'neighborhood_name' => optional($product->neighborhood)->name ?? '',
                'wishlist_status' => $product->wishlist ? $product->wishlist->contains('user_id', $user->id) : false,
                'created_time' => optional($product->created_at)->diffForHumans(),
                'updated_time' => optional($product->updated_at)->diffForHumans(),
            ];
        });

        // ⭐ Final response EXACT like business_fetch()
        $enc = [
            'status' => true,
            'code' => 200,
            'message' => 'Marketplace products fetched successfully',
            'verified' => $user->verified,
            'data' => [
                'products_count' => $productsPaginated->total(),
                'products' => $formattedProducts,
                'current_page' => $productsPaginated->currentPage(),
                'last_page' => $productsPaginated->lastPage(),
                'per_page' => $productsPaginated->perPage(),
                'total' => $productsPaginated->total(),
            ],
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Marketplace products fetched successfully',
            'data' => self::encryptdata($enc),
        ], 200);
    }


    public function toggleProductStatus(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:marketplace_products,id',
        ]);

        $user = Auth::user();

        $product = MarketplaceProduct::where('id', $request->product_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$product) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Product not found or not owned by user.',
            ], 404);
        }

        $newStatus = $product->p_status ? 0 : 1;

        $product->update([
            'p_status' => $newStatus
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Product status updated successfully.',
            'product_id' => $product->id,
            'new_status' => $product->p_status ? 'active' : 'inactive',
        ]);
    }

    public function toggleWishlist(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:marketplace_products,id',
        ]);

        $user = Auth::user();

        $wishlist = MarketplaceWishlist::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($wishlist) {
            // Remove from wishlist
            $wishlist->delete();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Product removed from wishlist',
                'wishlist_status' => 'removed'
            ]);
        } else {
            // Add to wishlist
            MarketplaceWishlist::create([
                'user_id' => $user->id,
                'product_id' => $request->product_id,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Product added to wishlist',
                'wishlist_status' => 'added'
            ]);
        }
    }

    public function FetchWishlist(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                "data" => [
                    'status' => false,
                    'code' => 401,
                    'message' => 'Unauthorized'
                ]
            ], 401);
        }

        $host = request()->getSchemeAndHttpHost();

        $wishlist = MarketplaceWishlist::with([
            'product.user',
            'product.neighborhood',
            'product.category',
            'product.images',
            'product.chats',
            'product.wishlist'
        ])
            ->where('user_id', $user->id)
            ->get()
            ->pluck('product')
            ->filter();

        // if ($wishlist->isEmpty()) {
        //     return response()->json([
        //         "data" => [
        //             'status' => false,
        //             'code' => 404,
        //             'message' => 'No Wishlist Data Found',
        //             'verified' => (bool)($user->verified ?? false),
        //             'data' => ["Auth_Wishlist" => []]
        //         ]
        //     ], 404);
        // }

        $formatProduct = function ($item) use ($host, $user) {
            $imagePath = null;
            if ($item->images) {
                foreach ($item->images as $img) {
                    if ($img->type === 'image') {
                        $imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
                        break;
                    }
                }
            }
            $sellerName = '';
            if ($item->user) {
                $sellerName = $item->user->name
                    ?: trim(($item->user->first_name ?? '') . ' ' . ($item->user->last_name ?? ''));
            }

            return [
                'id' => $item->id,
                'p_title' => $item->p_title ?? '',
                'p_description' => $item->p_description ?? '',
                'p_quantity' => $item->p_quantity ?? 0,
                'sale_type' => $item->sale_type ?? '',
                'sale_status' => (bool)$item->sale_status ?? false,
                'sale_price' => (string)($item->sale_price ?? 0),
                'brand_name' => $item->brand_name ?? '',
                'seller_name' => $sellerName,
                'cat_id' => $item->cat_id ?? null,
                'cat_name' => optional($item->category)->name ?? '',
                'p_images' => $imagePath,
                'p_status' => (bool)($item->p_status ?? false),
                'neighborhood_id' => $item->neighborhood_id ?? null,
                'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                'wishlist_status' => true,
                'created_time' => optional($item->created_at)->diffForHumans() ?? '',
                'updated_time' => optional($item->updated_at)->diffForHumans() ?? '',
            ];
        };

        $wishlistFormatted = $wishlist->map($formatProduct)->values();

        // Desired nested format
        $plainResponse = [
            'status' => true,
            'code' => 200,
            'message' => 'Wishlist Data Fetched Successfully',
            'verified' => (bool)$user->verified,
            'data' => [
                'Auth_Wishlist' => $wishlistFormatted->toArray()
            ]
        ];

        try {
            $encryptedData = self::encryptdata(json_decode(json_encode($plainResponse), true));
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                "data" => $encryptedData
            ]);
        } catch (\Exception $e) {
            \Log::error('Encryption failed: ' . $e->getMessage());
            return response()->json([
                "data" => [
                    'status' => false,
                    'code' => 500,
                    'message' => 'Data processing error',
                    'error' => env('APP_DEBUG') ? $e->getMessage() : null
                ]
            ], 500);
        }
    }

    public function toggleSellStatus(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer',
        ]);

        $user = Auth::user();
        $product = MarketplaceProduct::where('id', $request->product_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$product) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Product not found or not owned by user.',
            ], 404);
        }

        $product->sale_status = $product->sale_status ? 0 : 1;
        $product->save();

        return response()->json([
            'status' => true,
            'message' => 'Product sale status updated successfully.',
            'product_id' => $product->id,
            'new_status' => $product->sale_status,
        ]);
    }

    public function createChat(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'product_id' => 'required|exists:marketplace_products,id',
            'message' => 'required|string',
        ];

        if ($user->role == 'seller') {
            $rules['buyer_id'] = 'required|exists:users,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $product = MarketplaceProduct::find($request->product_id);
        $sellerId = $product->user_id;
        $authId = $user->id;

        $sent_by = ($authId === $sellerId) ? 'seller' : 'buyer';

        if ($sent_by === 'seller') {
            $buyerId = $request->input('buyer_id');
            $lastChat = MarketplaceProductChat::where('product_id', $product->id)
                ->where('buyer_id', $buyerId)
                ->latest()
                ->first();

            if (!$lastChat) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'No existing chat found. Buyer must start the chat first.'
                ], 400);
            }
        } else {
            $buyerId = $authId;
        }

        $chat = MarketplaceProductChat::create([
            'product_id' => $product->id,
            'seller_id' => $sellerId,
            'buyer_id' => $buyerId,
            'message' => $request->message,
            'sent_by' => $sent_by,
        ]);

        $title = $sent_by === 'buyer'
            ? 'Market Message'
            : 'Reply received for your product inquiry in $neighborhood';

        $this->createAreaBasedNotifications($chat, $title);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Message sent successfully',
        ], 200);
    }


    public function getChat(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'product_id'    => 'required|exists:marketplace_products,id',
            'other_user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code'   => 400,
                'error'  => $validator->errors()->first()
            ], 400);
        }

        $otherUserId = $request->input('other_user_id');

        $host = $request->getSchemeAndHttpHost();

        $chats = MarketplaceProductChat::with(['buyer:id,first_name,last_name,name,userpic', 'seller:id,first_name,last_name,name,userpic'])
            ->where('product_id', $request->product_id)
            ->where(function ($query) use ($user, $otherUserId) {
                $query->where(function ($q) use ($user, $otherUserId) {

                    $q->where('buyer_id', $user->id)
                        ->where('seller_id', $otherUserId);
                })->orWhere(function ($q) use ($user, $otherUserId) {

                    $q->where('seller_id', $user->id)
                        ->where('buyer_id', $otherUserId);
                });
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($chat) use ($host, $user) {

                $sender = ($chat->sent_by === 'buyer') ? $chat->buyer : $chat->seller;
                $receiver = ($chat->sent_by === 'buyer') ? $chat->seller : $chat->buyer;

                $sender_id = $sender ? $sender->id : null;
                $receiver_id = $receiver ? $receiver->id : null;

                $sender_name = $sender
                    ? ($sender->name ? $sender->name : trim(($sender->first_name ?? '') . ' ' . ($sender->last_name ?? '')))
                    : '';

                $receiver_name = $receiver
                    ? ($receiver->name ? $receiver->name : trim(($receiver->first_name ?? '') . ' ' . ($receiver->last_name ?? '')))
                    : '';

                $sender_pic = null;
                if ($sender && $sender->userpic) {
                    $picPath = ltrim($sender->userpic, '/');
                    $sender_pic = $host . '/storage/' . $picPath;
                }

                $sent_by = (($chat->sent_by === 'buyer' && $chat->buyer_id == $user->id) ||
                    ($chat->sent_by === 'seller' && $chat->seller_id == $user->id))
                    ? 'sender' : 'receiver';

                return [
                    'chat_id'      => $chat->id,
                    'sent_by'      => $sent_by,
                    'sender_id'    => $sender_id,
                    'receiver_id'  => $receiver_id,
                    'sender_name'  => $sender_name,
                    'receiver_name' => $receiver_name,
                    'sender_pic'   => $sender_pic,
                    'message'      => $chat->message,
                    'read_status' => $chat->read_status,
                    'created_at'   => datetime_to_elapsed($chat->created_at),
                    'updated_at'   => datetime_to_elapsed($chat->updated_at),
                ];
            });

        $data = [
            'status'  => true,
            'code'    => 200,
            'message' => 'Chat list fetched successfully',
            'data'    => $chats,
        ];

        $data = self::encryptdata($data);

        return response()->json([
            'status'  => true,
            'code'    => 200,
            'message' => 'Chat list fetched successfully',
            'data'    => $data,
        ], 200);
    }

    public function sellerChatList(Request $request)
    {
        $seller = Auth::user();

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:marketplace_products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => $validator->errors()->first()
            ], 400);
        }

        $productId = $request->input('product_id');
        $host = $request->getSchemeAndHttpHost();

        $isProductOwned = MarketplaceProduct::where('id', $productId)
            ->where('user_id', $seller->id)
            ->exists();
        if (!$isProductOwned) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Unauthorized to view chats for this product'
            ], 403);
        }

        $chats = MarketplaceProductChat::with([
            'buyer:id,first_name,last_name,name,userpic,neighborhood_id',
            'buyer.Neighborhood',
            'product:id,p_title',
        ])
            ->where('product_id', $productId)
            ->where('seller_id', $seller->id)
            ->orderBy('created_at', 'desc')
            ->get()

            ->groupBy('buyer_id')
            ->map(function ($buyerChats, $buyerId) use ($host, $seller) {
                $latest = $buyerChats->first();

                $buyer = $latest->buyer;
                $buyerUserId = $buyer?->id;
                $buyerName = $buyer?->name ?: trim(($buyer?->first_name ?? '') . ' ' . ($buyer?->last_name ?? ''));
                $buyerPic = $buyer?->userpic ? $host . '/storage/' . ltrim($buyer->userpic, '/') : null;
                $neighborhoodName = $buyer?->Neighborhood?->name ?? '';

                $blockStatus = 0;
                if ($seller && $buyer) {
                    $blockStatus = $seller->hasBlocked($buyer) || $seller->isBlockedBy($buyer) ? true : false;
                }

                $unreadCount = MarketplaceProductChat::where('product_id', $latest->product_id)
                    ->where('buyer_id', $buyerUserId)
                    ->where('seller_id', $seller->id)
                    ->where('sent_by', 'buyer') // unread messages sent by buyer
                    ->where('read_status', false)
                    ->count();

                return [
                    'buyer_id' => $buyerUserId,
                    'buyer_name' => $buyerName,
                    'buyer_pic' => $buyerPic,
                    'product_id' => $latest->product_id,
                    'product_title' => optional($latest->product)->p_title,
                    'last_message' => $latest->message,
                    'sent_by' => $latest->sent_by,
                    'created_at' => datetime_to_elapsed($latest->created_at),
                    'neighborhood_name' => $neighborhoodName,
                    'block_status' => $blockStatus,
                    'read_status' => (bool)$latest->read_status,
                    'read_count' => $unreadCount,
                ];
            })->values();

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'Chat list fetched successfully',
            'data' => $chats,
        ];

        $encryptedData = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Chat list fetched successfully',
            'data' => $encryptedData,
        ], 200);
    }

    public function markChatAsReadold(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'product_id'     => 'required|exists:marketplace_products,id',
            'other_user_id'  => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $productId = $request->input('product_id');
        $otherUserId = $request->input('other_user_id');
        $userId = $user->id;

        $updatedCount = MarketplaceProductChat::where('product_id', $productId)
            ->where('read_status', 0)
            ->where(function ($query) use ($userId, $otherUserId) {

                $query->where(function ($q) use ($userId, $otherUserId) {
                    $q->where('sent_by', 'buyer')
                        ->where('buyer_id', $otherUserId)
                        ->where('seller_id', $userId);
                })
                    ->orWhere(function ($q) use ($userId, $otherUserId) {
                        $q->where('sent_by', 'seller')
                            ->where('seller_id', $otherUserId)
                            ->where('buyer_id', $userId);
                    });
            })
            ->update(['read_status' => 1]);

        if ($updatedCount === 0) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'No unread messages found to mark as read',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => "$updatedCount messages marked as read",
        ], 200);
    }

    public function markChatAsRead(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'product_id'     => 'required|exists:marketplace_products,id',
            'other_user_id'  => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $productId = $request->input('product_id');
        $otherUserId = $request->input('other_user_id');
        $userId = $user->id;

        // Find any chat entry to detect roles
        $sampleChat = MarketplaceProductChat::where('product_id', $productId)
            ->where(function ($q) use ($userId, $otherUserId) {
                $q->where(function ($x) use ($userId, $otherUserId) {
                    $x->where('buyer_id', $userId)->where('seller_id', $otherUserId);
                })->orWhere(function ($x) use ($userId, $otherUserId) {
                    $x->where('seller_id', $userId)->where('buyer_id', $otherUserId);
                });
            })
            ->first();

        if (!$sampleChat) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'No chat found between these users for this product',
            ], 404);
        }

        // Determine if current user is buyer or seller
        $isBuyer = ($sampleChat->buyer_id == $userId);

        // ✅ Now mark unread messages that were sent by the OTHER user
        $updatedCount = MarketplaceProductChat::where('product_id', $productId)
            ->where('read_status', 0)
            ->where(function ($q) use ($isBuyer, $userId, $otherUserId) {
                if ($isBuyer) {
                    // Current user is buyer → mark seller’s messages as read
                    $q->where('sent_by', 'seller')
                        ->where('seller_id', $otherUserId)
                        ->where('buyer_id', $userId);
                } else {
                    // Current user is seller → mark buyer’s messages as read
                    $q->where('sent_by', 'buyer')
                        ->where('buyer_id', $otherUserId)
                        ->where('seller_id', $userId);
                }
            })
            ->update(['read_status' => 1]);

        if ($updatedCount === 0) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'No unread messages found to mark as read',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => "$updatedCount messages marked as read",
        ], 200);
    }


    public function ProductHomePageWall(Request $request)
    {
        try {
            $user = Auth::user();


            if (!$user) {
                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $validator = Validator::make($request->all(), [
                'page' => 'nullable|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'Validation failed',
                    'error' => $validator->errors()->first(),
                ], 400);
            }

            $host = request()->getSchemeAndHttpHost();
            $userId = $user->id;


            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods ? $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray() : [];
            if ($user->neighborhood_id) {
                $nearbyNeighborhoodIds[] = $user->neighborhood_id;
            }


            $todayStart = now()->startOfDay();
            $todayEnd = now()->endOfDay();
            $sevenDaysAgo = now()->subDays(7)->startOfDay();


            $reportedProductIds = PostReport::where('admin_status', 1)
                ->whereNotNull('product_id')
                ->pluck('product_id')
                ->toArray();


            $formatProduct = function ($item) use ($host, $userId) {
                $imagePath = null;


                foreach ($item->images as $img) {
                    if ($img->type === 'image') {
                        $imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
                        break;
                    }
                }

                return [
                    'id' => $item->id,
                    'p_title' => $item->p_title ?? '',
                    'p_description' => $item->p_description ?? '',
                    'p_quantity' => $item->p_quantity ?? 0,
                    'sale_type' => $item->sale_type ?? '',
                    'sale_status' => $item->sale_status ?? 0,
                    'sale_price' => $item->sale_price ?? 0,
                    'brand_name' => $item->brand_name ?? '',
                    'seller_name' => optional($item->user)->name ?: optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? '',
                    'cat_id' => $item->cat_id ?? null,
                    'cat_name' => optional($item->category)->name ?? '',
                    'p_images' => $imagePath,
                    'p_status' => $item->p_status ?? 0,
                    'neighborhood_id' => $item->neighborhood_id ?? null,
                    'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                    'wishlist_status' => $item->wishlist ? $item->wishlist->contains('user_id', $userId) : false,
                    'created_time' => datetime_to_elapsed($item->created_at) ?? '',
                    'updated_time' => datetime_to_elapsed($item->updated_at) ?? '',
                ];
            };


            $todayProductsQuery = MarketplaceProduct::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
                // ->whereBetween('created_at', [$todayStart, $todayEnd])
                 ->whereBetween('updated_at', [$sevenDaysAgo, now()])
                ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
                ->whereNotIn('id', $reportedProductIds)
                ->where('p_status', 1)
                ->orderBy('updated_at', 'desc')
                ->limit(5)
                ->get();


            $categories = MarketplaceCategory::where('status', 1)
                ->limit(5)
                ->get();


            $allRecentProducts = MarketplaceProduct::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
             ->where('updated_at', '<', now()->subDays(7))
                ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
                ->whereNotIn('id', $reportedProductIds)
                ->where('p_status', 1)
                ->orderBy('updated_at', 'desc')
                ->limit(5)
                ->get();

            // Format collections
            $formattedTodayProducts = $todayProductsQuery->map($formatProduct);

            $formattedCategories = $categories->map(function ($cat) use ($host) {
                return [
                    'id' => $cat->id,
                    'cat_title' => $cat->name ?? '',
                    'cat_description' => $cat->name ?? '',
                    'cat_status' => $cat->status ?? 0,
                    'cat_image' => $host . '/storage/' . $cat->image ?? '',
                    'created_at' => datetime_to_elapsed($cat->created_at) ?? '',
                    'updated_at' => datetime_to_elapsed($cat->updated_at) ?? '',
                ];
            });

            $formattedAllProducts = $allRecentProducts->map($formatProduct);

            // Wishlist items
            $wishlistProducts = MarketplaceWishlist::with([
                'product.user',
                'product.neighborhood',
                'product.category',
                'product.images',
                'product.chats',
                'product.wishlist'
            ])
                ->where('user_id', $userId)
                ->get()
                ->pluck('product')
                ->filter();

            $wishlistItems = $wishlistProducts->map($formatProduct)->values();

            // Auth user's products
            $authproducts = MarketplaceProduct::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
                // ->whereBetween('updated_at', [$sevenDaysAgo, now()])
                ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
                ->where('p_status', 1)
                ->where('user_id', $userId)
                ->orderBy('updated_at', 'desc')
                ->limit(5)
                ->get();

            $formattedAuthProducts = $authproducts->map($formatProduct);

            $responseData = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified' => $user->verified,
                'data' => [
                    'today_list' => $formattedTodayProducts->toArray(),
                    'categories' => $formattedCategories->toArray(),
                    'all_products_list' => $formattedAllProducts->toArray(),
                    'Auth_Wishlist' => $wishlistItems->toArray(),
                    'Auth_Products' => $formattedAuthProducts->toArray(),
                ]
            ];

            try {
                // Convert all collections to arrays explicitly
                $dataToEncrypt = json_decode(json_encode($responseData), true);

                $encryptedData = self::encryptdata($dataToEncrypt);

                if (is_array($encryptedData)) {
                    return response()->json($encryptedData);
                } else {
                    return response()->json([
                        'status' => true,
                        'code' => 200,
                        'message' => 'success',
                        'data' => $encryptedData
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error('Encryption failed: ' . $e->getMessage());
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'message' => 'Data processing error',
                    'error' => env('APP_DEBUG') ? $e->getMessage() : null
                ], 500);
            }
        } catch (\Exception $e) {
            \Log::error('ProductHomePageWall error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Server error',
                'error' => env('APP_DEBUG') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function TodayProductList(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $host = request()->getSchemeAndHttpHost();
        $id = $user->id;

        $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
        $nearbyNeighborhoodIds[] = $user->neighborhood_id;


        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $sevenDaysAgo = now()->subDays(7)->startOfDay();



        $todayStartCopy = (clone $todayStart)->subSecond();

        $reported = PostReport::where('admin_status', 1)->get();
        $reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();


        $todayProductsQuery = MarketplaceProduct::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
            ->whereNotIn('id', $reportedProductIds)
            ->orderBy('updated_at', 'desc')
            ->where('p_status', 1)
            ->limit(5)
            ->get();



        $formatProduct = function ($item) use ($host, $id) {
            $imagePath = '';

            foreach ($item->images as $img) {
                if ($img->type === 'image') {
                    $imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
                    break;
                }
            }
            return [
                'id' => $item->id,
                'p_title' => $item->p_title,
                'p_description' => $item->p_description,
                'p_quantity' => $item->p_quantity,
                'sale_type' => $item->sale_type,
                'sale_status' => $item->sale_status,
                'sale_price' => $item->sale_price,
                'brand_name' => $item->brand_name,
                'seller_name' =>  optional($item->user)->name ?: optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? '',
                'cat_id' => $item->cat_id,
                'cat_name' => optional($item->category)->name ?? '',
                'p_images' => $imagePath  ?? '',
                'p_status' => $item->p_status,
                'neighborhood_id' => $item->neighborhood_id,
                // 'created_by' => $item->user->first_name,
                'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                'wishlist_status' => $item->wishlist->contains('user_id', $id),
                'created_time' => $item->created_at->diffForHumans(),
                'updated_time' => $item->updated_at->diffForHumans(),
            ];
        };

        $formattedTodayProducts = $todayProductsQuery->map($formatProduct);

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'verified' => $user->verified,
            'data' => [
                "today_list" => $formattedTodayProducts,
            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($data)
        ]);
    }

    public function ProductHomePageRedirect(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'neighborhood_id' => 'nullable|integer|exists:neighborhoods,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $host = request()->getSchemeAndHttpHost();
        $id = $user->id;

        $perPage = 10;
        $page = $request->input('page', 1);


        $neighborhoodId = $request->input('neighborhood_id');
        if ($neighborhoodId) {

            $neighborhoodIds = [intval($neighborhoodId)];
        } else {

            $neighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();

            if ($user->neighborhood_id) {
                $neighborhoodIds[] = $user->neighborhood_id;
            }

            $neighborhoodIds = array_unique($neighborhoodIds);
        }


        $reported = PostReport::where('admin_status', 1)->get();
        $reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();

        $AllProductsQuery = MarketplaceProduct::whereIn('neighborhood_id', $neighborhoodIds)
            ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
            ->whereNotIn('id', $reportedProductIds)
            ->where('p_status', 1)
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $formatProduct = function ($item) use ($host, $id) {

            $imagePath = '';

            foreach ($item->images as $img) {
                if ($img->type === 'image') {
                    $imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
                    break;
                }
            }
            return [
                'id' => $item->id,
                'p_title' => $item->p_title,
                'p_description' => $item->p_description,
                'p_quantity' => $item->p_quantity,
                'sale_type' => $item->sale_type,
                'sale_status' => $item->sale_status,
                'sale_price' => $item->sale_price,
                'brand_name' => $item->brand_name,
                'seller_name' => optional($item->user)->name ?: optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? '',
                'cat_id' => $item->cat_id,
                'cat_name' => optional($item->category)->name ?? '',
                'p_images' => $imagePath,
                'p_status' => $item->p_status,
                'neighborhood_id' => $item->neighborhood_id,
                'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                'wishlist_status' => $item->wishlist->contains('user_id', $id),
                'created_time' => $item->created_at->diffForHumans(),
                'updated_time' => $item->updated_at->diffForHumans(),
            ];
        };

        $formattedProducts = $AllProductsQuery->getCollection()->map($formatProduct)->values();

        // Replace collection with formatted data
        $AllProductsQuery->setCollection($formattedProducts);

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'verified' => $user->verified,
            'data' => [
                'all_products_list' => $AllProductsQuery, // includes pagination meta
            ],
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($data),
        ]);
    }

    public function SearchProducts(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;
        $host = request()->getSchemeAndHttpHost();

        $validator = Validator::make($request->all(), [
            'search_query' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $reported = PostReport::where('admin_status', 1)->get();
        $reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();

        $query = MarketplaceProduct::with(['user', 'neighborhood', 'category', 'images', 'wishlist'])
            ->whereNotIn('id', $reportedProductIds)
            ->where('p_status', 1);

        // 🔍 Unified Search Logic
        if ($request->filled('search_query')) {
            $search = $request->search_query;

            $query->where(function ($q) use ($search) {
                $q->where('p_title', 'LIKE', "%{$search}%")
                    ->orWhere('sale_type', 'LIKE', "%{$search}%")
                    ->orWhere('sale_price', 'LIKE', "%{$search}%")
                    ->orWhere('brand_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('neighborhood', function ($n) use ($search) {
                        $n->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($c) use ($search) {
                        $c->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $products = $query->orderBy('updated_at', 'desc')->get();

        $formatProduct = function ($item) use ($host, $id) {
            $imagePath = '';
            foreach ($item->images as $img) {
                if ($img->type === 'image') {
                    $imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
                    break;
                }
            }

            return [
                'id' => $item->id,
                'p_title' => $item->p_title,
                'p_description' => $item->p_description,
                'p_quantity' => $item->p_quantity,
                'sale_type' => $item->sale_type,
                'sale_status' => $item->sale_status,
                'sale_price' => $item->sale_price,
                'brand_name' => $item->brand_name,
                'seller_name' => optional($item->user)->name ?: (optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? ''),
                'cat_id' => $item->cat_id,
                'cat_name' => optional($item->category)->name ?? '',
                'p_images' => $imagePath,
                'p_status' => $item->p_status,
                'neighborhood_id' => $item->neighborhood_id,
                'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                'wishlist_status' => $item->wishlist->contains('user_id', $id),
                'created_time' => $item->created_at->diffForHumans(),
                'updated_time' => $item->updated_at->diffForHumans(),
            ];
        };

        $formattedProducts = $products->map($formatProduct);

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Search results',
            'data' => $formattedProducts,
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Search success',
            'data' => self::encryptdata($data)
        ]);
    }


    public function SearchFilter(Request $request)
	{
		$user = Auth::user();
		$id = $user->id;
		$host = request()->getSchemeAndHttpHost();
		$request->validate([
			'cat_id' => 'required|int'
		]);

		$cat_id = $request->input('cat_id');

		$exists = MarketplaceCategory::where('id', $cat_id)->exists();
		if (!$exists) {
			return response()->json([
				'status' => false,
				'code' => 404,
				'error' => 'category not found',
			]);
		}

		$reported = PostReport::where('admin_status', 1)->get();
		$reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();

		// Get user's primary neighborhood ID
		$userNeighborhoodId = $user->neighborhood_id;
		
		// Get user's nearby neighborhoods IDs
		$nearbyNeighborhoodIds = $user->nearbyNeighborhoods()
			->where('status', 1)
			->pluck('neighborhood_id')
			->toArray();
		
		// Combine primary neighborhood with nearby neighborhoods
		$allowedNeighborhoodIds = array_merge([$userNeighborhoodId], $nearbyNeighborhoodIds);
		$allowedNeighborhoodIds = array_filter($allowedNeighborhoodIds); // Remove null values
		$allowedNeighborhoodIds = array_unique($allowedNeighborhoodIds); // Remove duplicates
		
		// If user has no neighborhood at all, fetch all products (fallback)
		if (empty($allowedNeighborhoodIds) || !$userNeighborhoodId) {
			$products = MarketplaceProduct::where('cat_id', $cat_id)
				->with(['user', 'neighborhood', 'category', 'images', 'wishlist'])
				->whereNotIn('id', $reportedProductIds)
				->where('p_status', 1);
		} else {
			// Filter by allowed neighborhoods
			$products = MarketplaceProduct::where('cat_id', $cat_id)
				->with(['user', 'neighborhood', 'category', 'images', 'wishlist'])
				->whereNotIn('id', $reportedProductIds)
				->where('p_status', 1)
				->whereIn('neighborhood_id', $allowedNeighborhoodIds);
		}

		$products = $products->orderBy('updated_at', 'desc')->get();

		// Debug info (optional - remove in production)
		if (env('APP_DEBUG', false)) {
			\Log::info('SearchFilter - User Neighborhood Info', [
				'user_id' => $user->id,
				'primary_neighborhood' => $userNeighborhoodId,
				'nearby_neighborhoods' => $nearbyNeighborhoodIds,
				'allowed_neighborhoods' => $allowedNeighborhoodIds,
				'product_count' => $products->count()
			]);
		}

		$formatProduct = $products->map(function ($item) use ($host, $id) {
			$imagePath = '';

			foreach ($item->images as $img) {
				if ($img->type === 'image') {
					$imagePath = $host . '/storage/' . ltrim($img->image_path, '/');
					break;
				}
			}
			return [
				'id' => $item->id,
				'p_title' => $item->p_title,
				'p_description' => $item->p_description,
				'p_quantity' => $item->p_quantity,
				'sale_type' => $item->sale_type,
				'sale_status' => $item->sale_status,
				'sale_price' => $item->sale_price,
				'brand_name' => $item->brand_name,
				'seller_name' => optional($item->user)->name ?: optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? '',
				'cat_id' => $item->cat_id,
				'cat_name' => optional($item->category)->name ?? '',
				'p_images' => $imagePath,
				'p_status' => $item->p_status,
				'neighborhood_id' => $item->neighborhood_id,
				'neighborhood_name' => optional($item->neighborhood)->name ?? '',
				'wishlist_status' => $item->wishlist->contains('user_id', $id),
				'created_time' => $item->created_at->diffForHumans(),
				'updated_time' => $item->updated_at->diffForHumans(),
				// Add distance info if needed
				'distance_info' => 'local', // You can calculate actual distance if needed
			];
		});

		$enc_pro = [
			'status' => true,
			'code' => 200,
			'message' => 'success',
			'verified' => $user->verified,
			'data' => [
				'filter_data' => $formatProduct,
				'neighborhood_info' => [ // Optional: include neighborhood info in response
					'primary_neighborhood_id' => $userNeighborhoodId,
					'allowed_neighborhoods_count' => count($allowedNeighborhoodIds)
				]
			]
		];

		$data = self::encryptdata($enc_pro);

		return response()->json([
			'status' => true,
			'code' => 200,
			'message' => 'success',
			'data' => $data
		]);
	}

    public function marketadmincatindex()
    {
        $categories = MarketplaceCategory::with('products')->latest()->paginate(10);

        return view('admin.marketplace.category.index', compact('categories'));
    }

    public function form($id = null)
    {
        $category = $id ? MarketplaceCategory::findOrFail($id) : null;
        return view('admin.marketplace.category.form', compact('category'));
    }

    public function save(Request $request, $id = null)
    {
        $rules = [
            'name' => 'required|string|max:191',
            'description' => 'required|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];

        $data = $request->validate($rules);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('marketplace_category', 'public');
            $data['image'] = $path;
        }

        $data['created_by'] = Auth::guard('admin')->id();
        $data['status'] = $request->input('status', 1);

        MarketplaceCategory::updateOrCreate(['id' => $id], $data);

        return redirect()->route('admin.marketplace.category.index')
            ->with('success', 'Category saved successfully.');
    }

    public function delete($id)
    {
        $category = MarketplaceCategory::findOrFail($id);

        // Optionally delete image also
        if ($category->image && \Storage::disk('public')->exists($category->image)) {
            \Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return redirect()->back()->with('success', 'Category deleted successfully.');
    }

    public function adminIndex(Request $request)
    {
        $query = $request->input('query');

        $products = MarketplaceProduct::with(['neighborhood', 'category', 'images', 'user'])
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    // Product Title
                    $sub->where('p_title', 'LIKE', '%' . $query . '%')

                        // Product ID (agar number hai)
                        ->orWhere(function ($qq) use ($query) {
                            if (is_numeric($query)) {
                                $qq->where('id', $query);
                            }
                        })

                        // Sale Type
                        ->orWhere('sale_type', 'LIKE', '%' . $query . '%')

                        // Category
                        ->orWhereHas('category', function ($cq) use ($query) {
                            $cq->where('name', 'LIKE', '%' . $query . '%');
                        })

                        // Neighborhood
                        ->orWhereHas('neighborhood', function ($nq) use ($query) {
                            $nq->where('name', 'LIKE', '%' . $query . '%');
                        })

                        // User (Seller)
                        ->orWhereHas('user', function ($uq) use ($query) {
                            $uq->where('first_name', 'LIKE', '%' . $query . '%')
                                ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                        });
                });
            })
            ->latest()
            ->paginate(20);

        // AJAX request ke liye partial return
        if ($request->ajax()) {
            return view('admin.partials.product-list-table', compact('products'))->render();
        }

        // Normal view
        return view('admin.marketplace.products.index', compact('products'));
    }


    public function exportExcel()
    {
        $products = MarketplaceProduct::with([
            'neighborhood',
            'category',
            'images',
            'user'
        ])->orderBy('id', 'desc')
            ->get();

        return Excel::download(new ProductExport($products), 'products_list.xlsx');
    }

    public function exportPDF()
    {
        $products = MarketplaceProduct::with([
            'neighborhood',
            'category',
            'images',
            'user'
        ])->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.marketplace.products.pdf', compact('products'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('products_list.pdf');
    }

    public function productview(Request $request, $id)
    {
        $product = MarketplaceProduct::with(['neighborhood', 'category', 'images', 'user'])
            ->find($id);

        return view('admin.marketplace.products.view', compact('product'));
    }

    public function deleteproduct(Request $request, $id)
    {
        $product = MarketplaceProduct::with('images')->find($id);

        if ($product) {
            foreach ($product->images as $img) {
                $images = MarketplaceProductImage::find($img->id);
                $images->delete();
            }
            $product->delete();
            return redirect()->route('admin.marketplace.products.index')->with('success', 'Product is Deleted Successfully');
        } else {
            return redirect()->route('admin.marketplace.products.index')->with('error', 'No Product Found');
        }
    }
}
