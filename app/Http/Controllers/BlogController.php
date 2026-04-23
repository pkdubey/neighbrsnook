<?php

namespace App\Http\Controllers;

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogImage;
use App\Models\BlogPost;
use App\Models\BlogPostCategory;
use App\Models\BlogPostMeta;


class BlogController extends Controller
{

    public function home()
    {
        // Latest blog posts, paginate 6 per page, with images
        $blogs = BlogPost::with('images') // relationship
            ->where('status', 1)
            ->orderBy('created_at', 'desc')
            ->paginate(6);

        return view('blog.blog', compact('blogs'));
    }


        public function single($slug)
        {
            $blog = BlogPost::where('slug', $slug)
                ->with('images', 'categories', 'author', 'meta')
                ->firstOrFail();

            $meta = $blog->meta;
            // Only get categories for sidebar
            $categories = BlogCategory::withCount('posts')->get(); // ← BlogCategory here
            // dd($categories);
            return view('blog.single', compact('blog', 'categories', 'meta'));
        }

    public function category($id)
    {
        $category = BlogCategory::findOrFail($id);

        $blogs = BlogPost::whereHas('categories', function ($q) use ($id) {
            $q->where('category_id', $id); // correct pivot column
        })
                        ->where('status', 1)
            ->with('images')
            ->paginate(6);

        // for sidebar
        $categories = BlogCategory::withCount('posts')->get();

        return view('blog.blog', compact('category', 'blogs', 'categories'));
    }
}
