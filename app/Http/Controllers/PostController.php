<?php

namespace App\Http\Controllers;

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
use App\Models\Post;
use App\Models\PostImage;
use App\Models\PostVideo;
use App\Models\PostInteraction;
use App\Models\PostType;
use App\Models\Comment;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use App\Models\Neighborhood;
use App\Models\NearbyNeighborhood;
use App\Models\PostEmoji;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Models\PostFavorite;
use App\Models\CommentLike;
use App\Traits\NotificationTrait;
use App\Models\PostReport;
use Illuminate\Support\Facades\Log;
use App\Models\AppLimit;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\ReportCategory;


class PostController extends Controller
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
                'error' => 'Encryption failed!',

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

    public function index(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'post_type_id' => 'required|exists:post_types,id',
            'message' => 'required|string',
            'media.*' => 'nullable|file', // Mixed media (image or video)
            'post_id' => 'nullable|exists:posts,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $images = [];
        $videos = [];

        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $mime = $file->getMimeType();

                if (str_starts_with($mime, 'image/')) {
                    // Handle image
                    $image_url = $file->store('user_postdata/post_images/' . $user->id, 'public');
                    $image_size = $file->getSize();

                    $images[] = [
                        'image_url' => $image_url,
                        'image_size' => $image_size,
                    ];
                } elseif (str_starts_with($mime, 'video/')) {
                    // Handle video
                    $video_url = $file->store('user_postdata/post_videos/' . $user->id, 'public');
                    $video_size = $file->getSize();

                    $videos[] = [
                        'video_url' => $video_url,
                        'video_size' => $video_size,
                    ];
                }
            }
        }

        dd($images);

        if ($request->post_id) {

            $post = Post::find($request->post_id);

            if ($post->user_id != $user->id) {
                return response()->json([
                    'status' => false,
                    'code'   => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }


            if ($request->hasFile('media')) {


                $oldImages = PostImage::where('post_id', $post->id)->get();
                foreach ($oldImages as $old) {
                    if (file_exists(public_path('uploads/posts/' . $old->image_url))) {
                        unlink(public_path('uploads/posts/' . $old->image_url));
                    }
                    $old->delete();
                }


                $oldVideos = PostVideo::where('post_id', $post->id)->get();
                foreach ($oldVideos as $old) {
                    if (file_exists(public_path('uploads/posts/' . $old->video_url))) {
                        unlink(public_path('uploads/posts/' . $old->video_url));
                    }
                    $old->delete();
                }
            }

            // 📝 Post update
            $post->post_type_id = $request->post_type_id;
            $post->message      = $request->message;
            $post->save();


            foreach ($images as $image) {
                PostImage::create([
                    'post_id'    => $post->id,
                    'image_url'  => $image['image_url'],
                    'image_size' => $image['image_size'],
                ]);
            }

            foreach ($videos as $video) {
                PostVideo::create([
                    'post_id'    => $post->id,
                    'video_url'  => $video['video_url'],
                    'video_size' => $video['video_size'],
                ]);
            }

            return response()->json([
                'status' => true,
                'code' => 201,
                'message' => 'Post Updated Successfully'
            ], 201);
        }

        $post_data = [
            'user_id' => $user->id,
            'post_type_id' => $request->input('post_type_id'),
            'neighborhood_id' => $user->neighborhood_id,
            'message' => $request->input('message'),
        ];

        // dd($post_data);
        $posted = Post::create($post_data);

        if ($posted) {
            $post_id = $posted->id;

            $this->createAreaBasedNotifications($posted, 'Post created in $neighborhood');

            foreach ($images as $image) {
                PostImage::create([
                    'post_id' => $post_id,
                    'image_url' => $image['image_url'],
                    'image_size' => $image['image_size'],

                ]);
            }

            foreach ($videos as $video) {
                PostVideo::create([
                    'post_id' => $post_id,
                    'video_url' => $video['video_url'],
                    'video_size' => $video['video_size'],
                ]);
            }
            return response()->json([
                'status' => true,
                'code' => 201,
                'message' => 'Posted Successfully'
            ], 201);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Post could not be created',

            ], 500);
        }
    }

    public function getPostById(Request $request)
    {
        $postId = $request->input('id');
        $user = Auth::user();
        $host = request()->getSchemeAndHttpHost();
        $authUserId = $user->id;

        $post = Post::with([
            'user',
            'comments',
            'postType',
            'images',
            'videos',
            'interactions',
            'favorites',
            'neighborhood',
            'emojis'
        ])
            ->where('id', $postId)
            ->first();

        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Post not found'
            ], 404);
        }

        $postImages = [];

        if ($post->images && $post->images->count() > 0) {
            foreach ($post->images as $image) {
                $postImages[] = [
                    'img' => $host . '/storage/' . ltrim($image->image_url, '/'),
                ];
            }
        }

        if ($post->videos && $post->videos->count() > 0) {
            foreach ($post->videos as $video) {
                $postImages[] = [
                    'video' => $host . '/storage/' . ltrim($video->video_url, '/'),
                ];
            }
        }

        $authemojistatus = PostEmoji::where('user_id', $authUserId)
            ->where('post_id', $post->id)
            ->first();

        $authlikestatus = PostInteraction::where('user_id', $authUserId)
            ->where('post_id', $post->id)
            ->exists();

        $postFavorite = PostFavorite::where('user_id', $authUserId)
            ->where('post_id', $post->id)
            ->exists();

        $formattedPost = [
            'id' => $post->id,
            'user_id' => $post->user_id,
            'neighborhood_id' => $post->neighborhood->name ?? null,
            'description' => $post->message,
            'created_at' => datetime_to_elapsed($post->created_at),
            'updated_at' => datetime_to_elapsed($post->updated_at),
            'user_full_name' => $post->user->name ?: $post->user->first_name . ' ' . $post->user->last_name,
            'userpic' => $post->user && $post->user->userpic ? $host . '/storage/' . ltrim($post->user->userpic, '/') : null,
            'post_type' => $post->postType->title ?? null,
            'post_type_id' => $post->postType->id ?? null,
            'media' => $postImages,
            'status' => $post->status,
            'auth_like' => $authlikestatus,
            'auth_favorites' => $postFavorite,
            'auth_emoji' => $authemojistatus ? true : false,
            'auth_emoji_code' => $authemojistatus->emoji_type ?? '',
            'totallike' => count($post->interactions),
            "total_emojis" =>  count($post->emojis),
            "totcomment" => count($post->comments),
        ];

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'posts' => collect([$formattedPost]),
            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => self::encryptdata($r_data)
        ], 200);
    }

    public function updatePost(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'post_id' => 'required|exists:posts,id',
            'post_type_id' => 'required|exists:post_types,id',
            'message' => 'required|string',
            'retain_image_ids' => 'nullable|array',
            'retain_video_ids' => 'nullable|array',
            'images.*' => 'nullable|image',
            'videos.*' => 'nullable|mimes:mp4,mov,avi,mkv'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $post = Post::where('id', $request->post_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post not found or unauthorized',
            ], 404);
        }

        // Update post details
        $post->update([
            'post_type_id' => $request->post_type_id,
            'message' => $request->message,
        ]);

        // ========== IMAGE HANDLING ==========
        $retainImageIds = $request->retain_image_ids ?? [];
        PostImage::where('post_id', $post->id)
            ->whereNotIn('id', $retainImageIds)
            ->delete();

        // Upload new images
        if ($request->hasFile('images')) {
            $images = [];
            foreach ($request->file('images') as $image) {
                $image_url = $image->store('user_postdata/post_images/' . $user->id, 'public');
                $image_size = $image->getSize();
                $images[] = [
                    'post_id' => $post->id,
                    'image_url' => $image_url,
                    'image_size' => $image_size,
                ];
            }
            PostImage::insert($images);
        }

        // ========== VIDEO HANDLING ==========
        $retainVideoIds = $request->retain_video_ids ?? [];
        PostVideo::where('post_id', $post->id)
            ->whereNotIn('id', $retainVideoIds)
            ->delete();

        // Upload new videos
        if ($request->hasFile('videos')) {
            $videos = [];
            foreach ($request->file('videos') as $video) {
                $video_url = $video->store('user_postdata/post_videos/' . $user->id, 'public');
                $video_size = $video->getSize();
                $videos[] = [
                    'post_id' => $post->id,
                    'video_url' => $video_url,
                    'video_size' => $video_size,
                ];
            }
            PostVideo::insert($videos);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Post updated successfully',
        ], 200);
    }



    public function post_type()
    {
        $user = Auth::user();
        $postTypes = PostType::where('status', 1)
            ->orderByRaw("CASE WHEN id = 1 THEN 0 ELSE 1 END ASC") // id = 1 always top
            ->orderBy('title', 'asc') // remaining alphabetical
            ->get();

        $limit = AppLimit::find(1);   // Model

        if ($limit) {
            // Convert collection to array
            $postTypeData = $postTypes->toArray();

            // Create flat array and include post_types inside
            $responseData = [
                'post_image_limit' => $limit->post_image_limit,
                'post_image_size_mb' => $limit->post_image_size_mb,
                'post_video_limit' => $limit->post_video_limit,
                'post_video_size_mb' => $limit->post_video_size_mb,
                'post_types' => $postTypeData, // post types as array list
            ];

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
                'message' => 'Success',
                'data' => $data,
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'AppLimit not found',
            ], 404);
        }
    }


    public function post_fetch(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'post_type' => 'required|in:user,neighbourhood,other',
            'neighbr_id' => 'nullable',
            'page' => 'nullable|integer|min:1',
            'other_user_id' => 'nullable|integer|min:1'
        ]);
        $host = request()->getSchemeAndHttpHost();
        $id = $user->id;

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $other_user_id = $request->input('other_user_id');



        $type = $request->input('post_type');
        $perPage = 20;

        $posts = collect();
        $countPost = 0;
        if ($type === 'user') {
            $query = Post::where('user_id', $user->id)
                ->with(['user', 'comments', 'postType', 'images', 'videos', 'interactions', 'favorites', 'neighborhood', 'emojis'])
                ->orderBy('updated_at', 'desc');

            $countPost = $query->count();
            $posts = $query->paginate($perPage);
        } else if ($type === 'other') {
            $o_exists = User::find($other_user_id);
            if (!$o_exists) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'User Not Exist',
                ], 404);
            }
            $query = Post::where('user_id', $other_user_id)
                ->with(['user', 'comments', 'postType', 'images', 'videos', 'interactions', 'favorites', 'neighborhood', 'emojis'])
                ->orderBy('updated_at', 'desc');

            $countPost = $query->count();
            $posts = $query->paginate($perPage);
        } else if ($type === 'neighbourhood') {
            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
            $nearbyNeighborhoodIds[] = $user->neighborhood_id;

            $reportedPostIds = PostReport::where('admin_status', 1)
                ->whereNotNull('post_id')
                ->pluck('post_id')
                ->toArray();
            if ($request->filled('neighbr_id')) {
                // Agar input me neighbr_id diya gaya hai to wahi lo
                $query = Post::where('neighborhood_id', $request->neighbr_id);
            } else {
                $query = Post::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
                    ->whereNotIn('id', $reportedPostIds)
                    ->with(['user', 'comments', 'postType', 'images', 'videos', 'interactions', 'favorites', 'neighborhood', 'emojis'])
                    ->orderBy('updated_at', 'desc');
            }


            $countPost = $query->count();
            $posts = $query->paginate($perPage);
        }

        $formattedPosts = $posts->map(function ($post) use ($host, $id, $user) {
            $postImages = [];

            // Add all images
            if ($post->images && $post->images->count() > 0) {
                foreach ($post->images as $image) {
                    $postImages[] = [
                        'img' => $host . '/storage/' . ltrim($image->image_url, '/'),
                    ];
                }
            }


            // Add all videos
            if ($post->videos && $post->videos->count() > 0) {
                foreach ($post->videos as $video) {
                    $postImages[] = [
                        'video' => $host . '/storage/' . ltrim($video->video_url, '/'),
                    ];
                }
            }

            $authemojistatus = PostEmoji::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();
            // dd($authemojistatus);

            $authlikestatus = PostInteraction::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();

            $authemoji = PostEmoji::where('user_id', $id)
                ->where('post_id', $post->id)
                ->first();

            if ($authemoji) {
                $emojicode = $authemoji->emoji_type;
            } else {
                $emojicode = '';
            }


            $postFavorite = PostFavorite::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();

            return [
                'id' => $post->id,
                'user_id' => $post->user_id,
                'neighborhood_id' => $post->neighborhood->name,
                'description' => $post->message,
                'created_at' => datetime_to_elapsed($post->created_at),
                'updated_at' => datetime_to_elapsed($post->updated_at),
                'user_full_name' => $post->user
                    ? ($post->user->name ?: trim($post->user->first_name . ' ' . $post->user->last_name))
                    : null,

                'userpic' => $post->user && $post->user->userpic ? $host . '/storage/' . ltrim($post->user->userpic, '/') : null,
                'post_type' => $post->postType->title,
                'media' => $postImages,
                'status' => $post->status,
                'auth_like' => $authlikestatus,
                'auth_favorites' => $postFavorite,
                'auth_emoji' => $authemojistatus,
                'auth_emoji_code' => $emojicode,
                'totallike' => count($post->interactions),
                "total_emojis" =>  count($post->emojis),
                "totcomment" => count($post->comments),
            ];
        });


        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => [
                "verified_status" => $user->verified,
                'post_count' => $countPost,
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
                'posts' =>  $formattedPosts,
            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => self::encryptdata($r_data),
        ], 200);
    }


    public function post_delete(Request $request)
    {
        $request->validate([
            'post_id' => 'required|exists:posts,id',
        ]);
        $user = Auth::user();
        $p_id = $request->input('post_id');
        $post = Post::where('user_id', $user->id)
            ->where('id', $p_id)
            ->first();

        if ($post->user_id !== $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Post is Not of this User',

            ], 403);
        }

        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post Not Found',

            ], 404);
        }

        if ($post->status == 1) {
            $post->status = 0;
            $post->save();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Post Deactivated Succesfully',
            ], 200);
        } else {
            $post->status = 1;
            $post->save();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Post Activated Succesfully',
            ], 200);
        }
    }


    // public function post_like(Request $request, $p_id)
    // {
    //     $user = Auth::User();
    //     $u_id = $user->id;
    //     $post = Post::find($p_id);

    //     if (!$post) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 404,
    //             'error' => 'Post not Found',

    //         ], 404);
    //     }

    //     $alreadyLiked = PostInteraction::where('user_id', $u_id)
    //         ->where('post_id', $p_id)
    //         ->exists();

    //     if ($alreadyLiked) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'error' => 'You have already liked this post',

    //         ], 400);
    //     }

    //     $like = [
    //         'user_id' => $u_id,
    //         'post_id' => $p_id,
    //     ];
    //     $success = PostInteraction::create($like);

    //     if ($success) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Post Like Done Succesfully'
    //         ]);
    //     }
    // }

    // public function post_unlike(Request $request, $pi_id)
    // {
    //     $user = Auth::User();
    //     $id = $user->id;
    //     $posinte = PostInteraction::where('id', $pi_id)
    //         ->where('user_id', $id)
    //         ->firstOrFail();

    //     if (!$posinte) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 404,
    //             'error' => 'The Post Dosent have the interaction',

    //         ], 404);
    //     } else if ($posinte->like_status == 1) {
    //         $posinte->like_status = 0;
    //         $posinte->save();
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'The Post Dislike Succesfully'
    //         ], 200);
    //     } else {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'error' => 'The Post Already in Dislike',

    //         ], 200);
    //     }
    // }




    public function post_comment(Request $request)
    {
        $user = Auth::user();
        $parentId = $request->input('parent_id');
        // if (!is_numeric($parentId)) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 400,
        //         'error' => 'Invalid parent_id format. Must be an integer.',
        //     ], 400);
        // }
        // Validate input
        $request->validate([
            'post_id' => 'required|exists:posts,id',
            'message' => 'required|string',
            'parent_id' => 'nullable|exists:comments,id', // For nested comments
        ]);

        $p_id = $request->input('post_id');
        $post = Post::find($p_id);


        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post not found',

            ], 404);
        }

        if ($post->status == 1) {



            if ($parentId) {

                $checkParent = Comment::where('id', $parentId)
                    ->where('post_id', $p_id)
                    ->exists();

                if (!$checkParent) {
                    return response()->json([
                        'status' => false,
                        'code' => 422,
                        'error' => 'Invalid parent comment for this post.',
                    ], 422);
                }
            }

            // Create comment
            $comment = Comment::create([
                'post_id' => $p_id,
                'user_id' => $user->id,
                'parent_id' => $request->input('parent_id'), // For nested comments
                'message' => $request->input('message'),
            ]);

            $this->createAreaBasedNotifications($comment, 'Comment on Post');

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Comment added successfully',
                'data' => $comment,
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post is not active',

            ], 404);
        }
    }

    public function delete_post(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'post_id' => 'required|integer',
        ]);

        $post = Post::where('id', $request->post_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post not found or not authorized',
            ], 404);
        }

        // Delete all related children
        $post->comments()->delete();        // all comments
        $post->images()->delete();          // post images
        $post->videos()->delete();          // post videos
        $post->interactions()->delete();    // likes/interactions
        $post->favorites()->delete();       // favorites
        $post->emojis()->delete();          // emojis

        $post->delete(); // finally delete the post

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Post and related data deleted successfully.',
        ], 200);
    }


    public function post_comment_delete(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'comment_id' => 'required|integer',
        ]);

        $comment_id = $request->input('comment_id');

        $comment = Comment::where('id', $comment_id)
            ->where('user_id', $user->id) // Ensure the user owns the comment
            ->first();

        if (!$comment) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Comment not found or you are not authorized to delete it',
            ], 404);
        }

        // Delete the comment and its nested replies using recursive deletion
        $this->deleteCommentWithChildren($comment);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Comment deleted successfully',
        ], 200);
    }


    // Recursive deletion method
    private function deleteCommentWithChildren($comment)
    {
        $children = Comment::where('parent_id', $comment->id)->get();

        foreach ($children as $child) {
            $this->deleteCommentWithChildren($child);
        }

        $comment->delete();
    }

    // public function post_favorite(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'p_id' => 'required|exists:posts,id',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => $validator->errors()->first()], 422);
    //     }

    //     $user = Auth::user();
    //     $postId = $request->input('p_id');

    //     // Check if already favorited
    //     $exists = PostFavorite::where('post_id', $postId)->where('user_id', $user->id)->exists();
    //     if ($exists) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Post is already in favorites.'
    //         ], 200);
    //     }

    //     $store = PostFavorite::create([
    //         'post_id' => $postId,
    //         'user_id' => $user->id
    //     ]);

    //     if ($store) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Post added to favorites.'
    //         ], 200);
    //     }

    //     return response()->json([
    //         'status' => false,
    //         'code' => 500,
    //         'error' => 'Failed to add post to favorites.',

    //     ], 500);
    // }

    // public function post_unfavorite(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'p_id' => 'required|exists:posts,id',
    //     ]);


    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'message' => 'Validation failed',
    //             'error' => $validator->errors()->first(),

    //         ], 400);
    //     }

    //     $user = Auth::user();
    //     $postId = $request->input('p_id');

    //     $deleted = PostFavorite::where('post_id', $postId)
    //         ->where('user_id', $user->id)
    //         ->delete();

    //     if ($deleted) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Post removed from favorites'
    //         ], 200);
    //     }

    //     return response()->json([
    //         'status' => false,
    //         'code' => 404,
    //         'error' => 'Post not found in favorites.',

    //     ], 404);
    // }----

    public function toggle_post_favorite(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'p_id' => 'required|exists:posts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $user = Auth::user();
        $postId = $request->input('p_id');

        $favorite = PostFavorite::where('post_id', $postId)
            ->where('user_id', $user->id)
            ->first();

        if ($favorite) {
            // Unfavorite the post
            $favorite->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Post removed from favorites',
                'post_auth_favorite' => false,
            ], 200);
        } else {
            // Favorite the post
            $created = PostFavorite::create([
                'post_id' => $postId,
                'user_id' => $user->id,
            ]);

            if ($created) {
                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Post added to favorites',
                    'post_auth_favorite' => true,
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'error' => 'Failed to add post to favorites.',
                ], 500);
            }
        }
    }


    public function post_favorite_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'post_id' => 'required|exists:posts,id',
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
        $post_id = $request->input('post_id');

        // Fetch favorites for the given post_id and user
        $favorites = PostFavorite::where('post_id', $post_id)
            ->where('user_id', $user->id)
            ->with(['post', 'user.neighborhood', 'post.postType', 'post.images'])
            ->get();

        $datas = [];

        foreach ($favorites as $fav) {
            $post = $fav->post;

            $datas = [
                'Favorite' => [
                    'id' => $fav->id,
                    'post_id' => $fav->post_id,
                    'user_id' => $fav->user_id,
                    'created_at' => datetime_to_elapsed($fav->created_at),
                    'updated_at' => datetime_to_elapsed($fav->updated_at),
                ],
                'post' => [
                    'caption' => $post->caption,
                    'post_type' => optional($post->postType)->name,
                    'created_at' => datetime_to_elapsed($post->created_at),
                ],
                'user' => [
                    'user_id' => $fav->user->id,
                    'full_name' => $fav->user
                        ? ($fav->user->name ?: trim($fav->user->first_name . ' ' . $fav->user->last_name))
                        : null,
                    'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                    'neighborhood_name' => optional($fav->user->neighborhood)->name,
                ],
            ];
        }

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $datas,
        ];

        $enc_data = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data,
        ], 200);
    }




    public function post_like_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'post_id' => 'required|integer|exists:posts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $post_id = $request->post_id;
        $host = request()->getSchemeAndHttpHost();

        $likes = PostInteraction::where('post_id', $post_id)
            ->with('user.neighborhood')
            ->get()
            ->map(function ($like) use ($host) {
                return [
                    'user_id' => $like->user->id,
                    'user_full_name' =>  $like->user
                        ? ($like->user->name ?: trim($like->user->first_name . ' ' . $like->user->last_name))
                        : null,
                    'userpic' => $like->user->userpic ? $host . '/storage/' . ltrim($like->user->userpic, '/') : null,
                    'neighborhood_name' => optional($like->user->neighborhood)->name,
                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $likes,
        ];

        $encrypted = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Likes fetched successfully',
            'data' => $encrypted,
        ]);
    }

    private function flattenReplies($comments)
    {
        $flat = collect();

        foreach ($comments as $comment) {
            $flat->push($comment);

            if ($comment->children && $comment->children->count() > 0) {
                $flat = $flat->merge($this->flattenReplies($comment->children));
            }
        }

        return $flat;
    }


    public function post_comment_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'post_id' => 'required|integer|exists:posts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $post_id = $request->post_id;
        $host = request()->getSchemeAndHttpHost();

        $user = Auth::user();
        $authUserId = $user->id;

        $comments = Comment::where('post_id', $post_id)
            ->whereNull('parent_id')
            ->with([
                'user.neighborhood',
                'likes',
                'children.user.neighborhood',
                'children.likes',
                'children.children' // recursion
            ])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($comment) use ($host, $authUserId) {

                // 🔥 unlimited level flatten
                $flatReplies = $this->flattenReplies($comment->children);

                return [
                    'post_id' => $comment->post_id,
                    'comment_id' => $comment->id,
                    'message' => $comment->message,
                    'user_id' => $comment->user->id,
                    'user_full_name' => $comment->user
                        ? ($comment->user->name ?: trim($comment->user->first_name . ' ' . $comment->user->last_name))
                        : null,
                    'userpic' => $comment->user->userpic
                        ? $host . '/storage/' . ltrim($comment->user->userpic, '/')
                        : null,
                    'neighborhood_name' => optional($comment->user->neighborhood)->name,
                    'created_at' => datetime_to_elapsed($comment->created_at),
                    'like_count' => $comment->likes->count(),
                    'comment_count' => $flatReplies->count(),
                    'auth_liked' => $comment->likes->where('user_id', $authUserId)->count() > 0,

                    // 🔽 ALL LEVEL REPLIES FLAT
                    'replies' => $flatReplies->map(function ($reply) use ($host, $authUserId, $comment) {

                        $parentUser = optional($reply->parent)->user;

                        return [
                            'post_id' => $comment->post_id,
                            'comment_id' => $reply->id,
                            'parent_id' => $reply->parent_id,

                            // ✅ REAL parent comment user name
                            'parent_comment_user_id' => optional($parentUser)->id,
                            'parent_comment_user_full_name' => $parentUser
                                ? ($parentUser->name ?: trim($parentUser->first_name . ' ' . $parentUser->last_name))
                                : null,

                            'message' => $reply->message,
                            'user_id' => $reply->user->id,
                            'user_full_name' => $reply->user
                                ? ($reply->user->name ?: trim($reply->user->first_name . ' ' . $reply->user->last_name))
                                : null,
                            'userpic' => $reply->user->userpic
                                ? $host . '/storage/' . ltrim($reply->user->userpic, '/')
                                : null,
                            'neighborhood_name' => optional($reply->user->neighborhood)->name,
                            'created_at' => datetime_to_elapsed($reply->created_at),
                            'like_count' => $reply->likes->count(),
                            'auth_liked' => $reply->likes->where('user_id', $authUserId)->count() > 0,
                        ];
                    }),

                ];
            });

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $comments,
        ];

        $encrypted = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Comments fetched successfully',
            'data' => $encrypted,
        ]);
    }


    public function post_comment_fetchold(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'post_id' => 'required|integer|exists:posts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $post_id = $request->post_id;
        $host = request()->getSchemeAndHttpHost();

        $user = Auth::user();
        $id = $user->id;

        $comments = Comment::where('post_id', $post_id)
            ->whereNull('parent_id')
            ->with(['user.neighborhood', 'children.user.neighborhood'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($comment) use ($host, $id) {
                $flatReplies = $comment->children->flatMap(function ($child) use ($host, $id) {
                    $childReplies = $child->children; // subcomment2 level
                    return collect([$child])->merge($childReplies);
                });

                return [
                    'post_id' => $comment->post_id,
                    'comment_id' => $comment->id,
                    'message' => $comment->message,
                    'user_id' => $comment->user->id,
                    'user_full_name' => $comment->user
                        ? ($comment->user->name ?: trim($comment->user->first_name . ' ' . $comment->user->last_name))
                        : null,
                    'userpic' => $comment->user->userpic ? $host . '/storage/' . ltrim($comment->user->userpic, '/') : null,
                    'neighborhood_name' => optional($comment->user->neighborhood)->name,
                    'created_at' => datetime_to_elapsed($comment->created_at),
                    'like_count' => $comment->likes->count(),
                    'comment_count' => $flatReplies->count(),
                    'auth_liked' => $comment->likes->where('user_id', $id)->count() > 0,
                    'replies' => $flatReplies->map(function ($reply) use ($host, $id, $comment, $flatReplies): array {
                        return [
                            'comment_id' => $reply->id,
                            'message' => $reply->message,
                            'user_id' => $reply->user->id,
                            'user_full_name' => $reply->user
                                ? ($reply->user->name ?: trim($reply->user->first_name . ' ' . $reply->user->last_name))
                                : null,
                            'userpic' => $reply->user->userpic ? $host . '/storage/' . ltrim($reply->user->userpic, '/') : null,

                            // 🧠 Parent comment info
                            'parent_comment_user_id' => $comment->user->id,
                            'parent_comment_user_full_name' => $comment->user
                                ? ($comment->user->name ?: trim($comment->user->first_name . ' ' . $comment->user->last_name))
                                : null,
                            'parent_comment_count' => $flatReplies->count(),
                            'post_id' => $comment->post_id,

                            'neighborhood_name' => optional($reply->user->neighborhood)->name,
                            'created_at' => datetime_to_elapsed($reply->created_at),
                            'like_count' => $reply->likes->count(),
                            'auth_liked' => $reply->likes->where('user_id', $id)->count() > 0,
                        ];
                    }),

                ];
            });


        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $comments,
        ];

        $encrypted = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Comments fetched successfully',
            'data' => $encrypted,
        ]);
    }

    public function comment_like_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'comment_id' => 'required|integer|exists:comments,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $comment_id = $request->comment_id;
        $host = request()->getSchemeAndHttpHost();

        $comment = Comment::with(['likes.user.neighborhood'])->find($comment_id);

        if (!$comment) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Comment not found',
            ]);
        }

        $likeUsers = $comment->likes->map(function ($like) use ($host) {
            return [
                'user_id'          => $like->user->id,
                'name'   => $like->user
                    ? ($like->user->name ?: trim($like->user->first_name . ' ' . $like->user->last_name))
                    : null,
                'userpic'          => $like->user->userpic ? $host . '/storage/' . ltrim($like->user->userpic, '/') : null,
                "neighborhood_id" => 43,
                'neighborhood_name' => optional($like->user->neighborhood)->name,
            ];
        });

        // $data = [
        //     'comment_id'   => $comment->id,
        //     'comment_text' => $comment->message,

        //     'liked_users'  => $likeUsers,
        // ];

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'total_likes'  => $comment->likes->count(),
            'data' =>  $likeUsers,
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Comment likes fetched successfully',
            'data' => self::encryptdata($response),
        ]);
    }



    public function toggle_comment_like(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'comment_id' => 'required|exists:comments,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user_id = auth()->id();
        $comment_id = $request->comment_id;

        $like = CommentLike::where('user_id', $user_id)
            ->where('comment_id', $comment_id)
            ->first();


        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            CommentLike::create([
                'user_id' => $user_id,
                'comment_id' => $comment_id,
            ]);
            $liked = true;
        }

        // Get updated like count
        $likeCount = CommentLike::where('comment_id', $comment_id)->count();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $liked ? 'Comment liked' : 'Comment unliked',
            'auth_liked' => $liked,
            'like_count' => $likeCount,
        ]);
    }


    // public function post_emoji(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'p_id' => 'required|exists:posts,id',
    //         'emoji_type' => 'required|string|max:255',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'message' => 'Validation Failed',
    //             'errors' => $validator->errors()->first()
    //         ], 422);
    //     }

    //     $user = Auth::user();
    //     $postId = $request->input('p_id');
    //     $emoji = $request->input('emoji_type');

    //     // Check if already added same emoji
    //     $exists = PostEmoji::where('post_id', $postId)
    //         ->where('user_id', $user->id)
    //         ->where('emoji_type', $emoji)
    //         ->exists();

    //     if ($exists) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Emoji already added.'
    //         ], 200);
    //     }

    //     PostEmoji::create([
    //         'post_id' => $postId,
    //         'user_id' => $user->id,
    //         'emoji_type' => $emoji
    //     ]);

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'Emoji added to post.'
    //     ], 200);
    // }

    // public function post_unemoji(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'p_id' => 'required|exists:posts,id',
    //         // 'emoji_type' => 'required|string|max:255',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'message' => 'Validation Failed',
    //             'errors' => $validator->errors()->first()
    //         ], 422);
    //     }

    //     $user = Auth::user();
    //     $postId = $request->input('p_id');
    //     $emoji = $request->input('emoji_type');

    //     $deleted = PostEmoji::where('post_id', $postId)
    //         ->where('user_id', $user->id)
    //         ->delete();

    //     if ($deleted) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Emoji removed from post.'
    //         ], 200);
    //     }

    //     return response()->json([
    //         'status' => false,
    //         'code' => 404,
    //         'message' => 'Emoji not found.'
    //     ], 404);
    // }

    public function toggle_post_reaction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'p_id' => 'required|exists:posts,id',
            'emoji_type' => 'nullable|string|max:255',
            'like_status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => $validator->errors()->first()
            ], 422);
        }

        $user = Auth::user();
        $postId = $request->input('p_id');
        $emojiType = $request->input('emoji_type');
        $likeStatus = (int)$request->input('like_status'); // 0 or 1

        $post = Post::find($postId);

        if (!$post) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Post not found'
            ], 404);
        }

        $existingEmoji = PostEmoji::where('post_id', $postId)
            ->where('user_id', $user->id)
            ->first();

        $existingLike = PostInteraction::where('post_id', $postId)
            ->where('user_id', $user->id)
            ->first();

        if ($likeStatus === 0) {
            // Remove both like and emoji if exists
            if ($existingLike) $existingLike->delete();
            if ($existingEmoji) $existingEmoji->delete();
        } else {
            // like_status = 1 (like is active)

            // Update or create like
            if ($existingLike) {
                // update like_status if needed
                $existingLike->like_status = 1;
                $existingLike->save();
                $this->createAreaBasedNotifications($existingLike, templateTitle: 'Post Likes');
            } else {
                $PostInteraction = PostInteraction::create([
                    'post_id' => $postId,
                    'user_id' => $user->id,
                    'like_status' => 1
                ]);

                $this->createAreaBasedNotifications($PostInteraction, templateTitle: 'Post Likes');
            }

            // Handle emoji if provided
            if ($emojiType) {
                if ($existingEmoji) {
                    // If same emoji, no change
                    if ($existingEmoji->emoji_type !== $emojiType) {
                        $existingEmoji->emoji_type = $emojiType;
                        $existingEmoji->save();
                    }
                } else {
                    $PostInteractionEmoji = PostEmoji::create([
                        'post_id' => $postId,
                        'user_id' => $user->id,
                        'emoji_type' => $emojiType,
                    ]);
                    $this->createAreaBasedNotifications($PostInteractionEmoji, 'Post Likes');
                }
            } else {
                // No emoji provided, so remove any existing emoji
                if ($existingEmoji) $existingEmoji->delete();
            }
        }

        // Prepare response data

        // Total likes count for this post (only those with like_status=1)
        $totalLikes = PostInteraction::where('post_id', $postId)
            ->where('like_status', 1)
            ->count();

        // User's current like status boolean
        $userLikeStatus = PostInteraction::where('post_id', $postId)
            ->where('user_id', $user->id)
            ->where('like_status', 1)
            ->exists();

        // User's emoji if any
        $userEmoji = PostEmoji::where('post_id', $postId)
            ->where('user_id', $user->id)
            ->value('emoji_type');

        $responseData = [
            'total_likes' => $totalLikes,
            'like_status' => $userLikeStatus,
        ];

        if ($userEmoji) {
            $responseData['emoji_type'] = $userEmoji;
        } else {
            $responseData['emoji_type'] = '';
        }

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Reaction updated successfully.',
            'data' => $responseData,
        ];

        // Encrypt response data - assuming self::encrypted() is available
        $encryptedData = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Reaction updated successfully.',
            'data' => $encryptedData,
        ]);
    }

    public function post_emoji_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'p_id' => 'required|exists:posts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation Failed',
                'errors' => $validator->errors()->first()
            ], 422);
        }

        $postId = $request->input('p_id');
        $host = request()->getSchemeAndHttpHost(); // Adjust if needed

        $user = Auth::user();

        $user_id = $user->id;

        $totalLikes = PostInteraction::where('post_id', $postId)
            ->where('like_status', 1)
            ->count();


        $likes = PostInteraction::with(['user.neighborhood'])
            ->where('post_id', $postId)
            ->where('like_status', 1)
            ->get();

        $emojiMap = PostEmoji::where('post_id', $postId)
            ->get()
            ->keyBy('user_id');
        $auth_like = false;
        foreach ($likes as $like) {
            if ($like->user_id ==  $user_id) {
                $auth_like = true;
            }
        }


        $likeData = $likes->map(function ($like) use ($emojiMap, $host) {
            $user = $like->user;

            return [
                'user_id' => $user->id,
                'name' => $user->name ?: (trim($user->first_name . ' ' . $user->last_name)),
                'neighborhood_id' => $user->neighborhood->id ?? 0,
                'neighborhood_name' => $user->neighborhood->name ?? '',
                'userpic' => $user->userpic ? $host . '/storage/' . $user->userpic : '',
                'emoji_code' => $emojiMap[$user->id]->emoji_type ?? ''
            ];
        });



        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Reaction fetched',
            'total_likes' => $totalLikes,
            'auth_like' =>  $auth_like,
            'data' => $likeData
        ];

        $encrypted = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Reaction fetched',
            'data' => $encrypted
        ], 200);
    }

    public function report_cat_fetch(Request $request)
    {
        $user = Auth::user();
        // Fetch only active & not deleted categories
        $categories = ReportCategory::where('is_delete', 0)
            ->select('id', 'name')
            ->get();

        // Encrypt


        $enc_data = [
            'status' => true,
            'code'   => 200,
            'data'   => $categories,
        ];
        $encrypted = self::encryptdata($enc_data);

        return response()->json([
            'status' => true,
            'code'   => 200,
            'data'   => $encrypted,
        ], 200);
    }

    public function reportAny(Request $request)
    {
        $user = Auth::user();

        // Map type → table name
        $typeTableMap = [
            'post' => 'posts',
            'business' => 'businesses',
            'poll' => 'polls',
            'event' => 'events',
            'product' => 'marketplace_products',
            'group' => 'groups'
        ];

        // Base validation (type + id + category + message)
        $request->validate([
            'type' => 'required|string|in:post,business,poll,event,product,group',
            'report_id' => 'required|integer',
            'r_cat_id' => 'required|exists:report_category,id',
            'message' => 'required|string'
        ]);

        // Now apply dynamic exists check for the selected type
        $table = $typeTableMap[$request->type];

        $request->validate([
            'report_id' => "required|exists:{$table},id"
        ]);

        // Map type → column name
        $typeColumnMap = [
            'post' => 'post_id',
            'business' => 'business_id',
            'poll' => 'poll_id',
            'event' => 'event_id',
            'product' => 'product_id',
            'group' => 'group_id'
        ];

        $column = $typeColumnMap[$request->type];

        // Check duplicate
        $already = PostReport::where('user_id', $user->id)
            ->where($column, $request->report_id)
            ->exists();

        if ($already) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'You have already reported this item.',
            ], 409);
        }

        // Create report
        PostReport::create([
            $column => $request->report_id,
            'user_id' => $user->id,
            'report_cat_id' => $request->r_cat_id,
            'message' => $request->message
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Report submitted successfully.',
        ]);
    }



    // public function reportAny(Request $request)
    // {
    //     $user = Auth::user();

    //     // At least one ID must be present
    //     $request->validate([
    //         'post_id' => 'nullable|exists:posts,id',
    //         'business_id' => 'nullable|exists:businesses,id',
    //         'poll_id' => 'nullable|exists:polls,id',
    //         'event_id' => 'nullable|exists:events,id',
    //         'product_id' => 'nullable|exists:marketplace_products,id',
    //         'group_id' => 'nullable|exists:groups,id',
    //         'r_cat_id' => 'required|exists:report_category,id',
    //         'message' => 'required|string'
    //     ]);

    //     if (
    //         !$request->post_id &&
    //         !$request->business_id &&
    //         !$request->poll_id &&
    //         !$request->event_id &&
    //         !$request->product_id &&
    //         !$request->group_id
    //     ) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'error' => 'At least one reportable ID must be provided.',
    //         ], 422);
    //     }

    //     // Check for duplicate report
    //     $alreadyReported = PostReport::where('user_id', $user->id)
    //         ->when($request->post_id, fn($q) => $q->where('post_id', $request->post_id))
    //         ->when($request->business_id, fn($q) => $q->where('business_id', $request->business_id))
    //         ->when($request->poll_id, fn($q) => $q->where('poll_id', $request->poll_id))
    //         ->when($request->event_id, fn($q) => $q->where('event_id', $request->event_id))
    //         ->when($request->product_id, fn($q) => $q->where('product_id', $request->product_id))
    //         ->when($request->group_id, fn($q) => $q->where('group_id', $request->group_id))
    //         ->exists();

    //     if ($alreadyReported) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 409,
    //             'error' => 'You have already reported this item.',
    //         ], 409);
    //     }

    //     // Create the report
    //     PostReport::create([
    //         'post_id' => $request->post_id,
    //         'business_id' => $request->business_id,
    //         'poll_id' => $request->poll_id,
    //         'event_id' => $request->event_id,
    //         'product_id' => $request->product_id,
    //         'group_id' => $request->group_id,
    //         'user_id' => $user->id,
    //         'report_cat_id' => $request->r_cat_id,
    //         'message' => $request->message
    //     ]);

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'Report submitted successfully.',
    //     ]);
    // }
}
