<?php

namespace App\Http\Controllers;

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogImage;
use App\Models\BlogPost;
use App\Models\BlogPostCategory;
use App\Models\BlogPostMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogAdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //   $blogs = BlogPost::with('images', 'meta')->paginate(10);
        $blogs = BlogPost::with('images', 'meta')
            ->orderBy('created_at', 'desc')
            ->paginate(10);


        return view('admin.blogs.index', compact('blogs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        $authors = BlogAuthor::all();
        $cats = BlogCategory::all();

        return view('admin.blogs.create', compact('authors', 'cats'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validation
        $validator = \Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:blog_posts,slug',
            'author_id' => 'required|exists:blog_authors,id',
            'status' => 'required|in:0,1',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:blog_categories,id',
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:20048',
            'seo_title' => 'required|string|max:255',
            'seo_description' => 'required|string|max:500',
            'seo_keywords' => 'required|string|max:255',
            'meta_keywords' => 'required|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:500',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string|max:500',
        ]);
        // dd($request->input('content'));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }



        $BlogPost = [
            'author_id' => $request->input('author_id'),
            'title' => $request->input('title'),
            'slug' => $request->input('slug'),
            'status' => $request->input('status'),
            'content' => $request->input('content'),

        ];

        $blogstore = BlogPost::create($BlogPost);

        if ($blogstore) {
            $BlogMeta = [
                'post_id' => $blogstore->id,

                'seo_title' => $request->input('seo_title'),
                'seo_description' => $request->input('seo_description'),
                'seo_keywords' => $request->input('seo_keywords'),
                'meta_keywords' => $request->input('meta_keywords'),
                'meta_description' => $request->input('meta_description'),
                'og_title' => $request->input('og_title'),
                'og_description' => $request->input('og_description'),
                'twitter_title' => $request->input('twitter_title'),
                'twitter_description' => $request->input('twitter_description'),
            ];

            $meta = BlogPostMeta::create($BlogMeta);

            $cats = $request->input('categories');

            foreach ($cats as $cat) {
                $blogcats = BlogPostCategory::create([
                    'post_id' => $blogstore->id,
                    'category_id' => $cat
                ]);
            }

            if ($request->hasFile('image')) {
                $file = $request->file('image');

                // Year / Month dynamic folder
                $year  = date('Y');
                $month = date('m');

                // Final path inside storage/app/public/
                $path = "blog/uploads/{$year}/{$month}";

                $filename = $request->slug . '.' . $file->getClientOriginalExtension();

                // Store file in storage/app/public/blog/{year}/{month}/
                $image =    $file->storeAs($path, $filename, 'public');

                // dd($image_url);

                // Save relative path in DB
                $final_image_path = "uploads/{$year}/{$month}/" . $filename;

                $blogimage = BlogImage::create([
                    'post_id' => $blogstore->id,
                    'image_url' => $final_image_path
                ]);
            }

            return redirect()->route('blog.panel.index')->with('Success', 'Blog Created Succesfully');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Blog $blog)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BlogPost $blog_panel)
    {
        // Eager load relationships
        $blog_panel->load('author', 'categories', 'images', 'meta');

        // Categories and authors for select options
        $cats = BlogCategory::all();
        $authors = BlogAuthor::all();

        // Pass to view, use $blog in view if you like
        return view('admin.blogs.edit', [
            'blog' => $blog_panel,
            'cats' => $cats,
            'authors' => $authors
        ]);
    }




    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, BlogPost $blog_panel)
    {
        // Validation
        $validator = \Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:blog_posts,slug,' . $blog_panel->id,
            'author_id' => 'required|exists:blog_authors,id',
            'status' => 'required|in:0,1',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:blog_categories,id',
            'content' => 'required|string',
            'image.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:20048',
            'seo_title' => 'required|string|max:255',
            'seo_description' => 'required|string|max:500',
            'seo_keywords' => 'required|string|max:255',
            'meta_keywords' => 'required|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:500',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        // Update blog
        $blog_panel->update([
            'author_id' => $request->input('author_id'),
            'title' => $request->input('title'),
            'slug' => $request->input('slug'),
            'status' => $request->input('status'),
            'content' => $request->input('content'),
        ]);

        $blog_panel->meta()->updateOrCreate(
            ['post_id' => $blog_panel->id],
            [
                'seo_title' => $request->input('seo_title'),
                'seo_description' => $request->input('seo_description'),
                'seo_keywords' => $request->input('seo_keywords'),
                'meta_keywords' => $request->input('meta_keywords'),
                'meta_description' => $request->input('meta_description'),
                'og_title' => $request->input('og_title'),
                'og_description' => $request->input('og_description'),
                'twitter_title' => $request->input('twitter_title'),
                'twitter_description' => $request->input('twitter_description'),
            ]
        );


        // Sync categories
        $blog_panel->categories()->sync($request->input('categories'));

        // Handle images
        if ($request->hasFile('image')) {
            // 1️⃣ Purani images delete karo
            foreach ($blog_panel->images as $img) {
                // Storage se delete
                if (Storage::disk('public')->exists($img->image_url)) {
                    Storage::disk('public')->delete($img->image_url);
                }
                // DB se delete
                $img->delete();
            }

            // 2️⃣ Nayi images upload karo
            foreach ($request->file('image') as $file) {
                $year  = date('Y');
                $month = date('m');
                $path = "blog/uploads/{$year}/{$month}";
                $filename = $blog_panel->slug . '-' . time() . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs($path, $filename, 'public');

                BlogImage::create([
                    'post_id' => $blog_panel->id,
                    'image_url' => "uploads/{$year}/{$month}/" . $filename,
                ]);
            }
        }


        return redirect()->route('blog.panel.index')->with('Success', 'Blog Updated Successfully');
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(\App\Models\BlogPost $blog_panel)
    {
        // delete image if exists
        if ($blog_panel->image && file_exists(public_path($blog_panel->image))) {
            unlink(public_path($blog_panel->image));
        }

        // detach categories
        $blog_panel->categories()->detach();

        // delete blog
        $blog_panel->delete();

        return redirect()->back()->with('success', 'Blog deleted successfully!');
    }
}
