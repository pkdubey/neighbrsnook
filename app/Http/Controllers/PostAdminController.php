<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Exports\PostExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class PostAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->input('query');

        $posts = Post::with(['user', 'interactions.user', 'comments.user', 'images', 'videos'])
            ->when($query, function ($q) use ($query) {
                $q->where('message', 'LIKE', '%' . $query . '%'); // Search for words inside post message
            })
            ->orderBy('id', 'desc')
            ->paginate(20);

        if ($request->ajax()) {
            return view('admin.partials.post-list-table', compact('posts'))->render();
        }

        return view('admin.Post.index', compact('posts'));
    }

    public function getpostsDetails($id)
    {
        $post = Post::with(['user', 'interactions.user', 'comments.user', 'images', 'videos'])
            ->findOrFail($id);

        return view('admin.Post.details', compact('post'));
    }

    public function post_inactive($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return redirect()->back()->with('error', 'Post not found.');
        }

        if ($post->status == 1) {
            $post->status = 0;
            $post->save();

            return redirect()->back()->with('success', 'Post is successfully inactive.');
        }

        return redirect()->back()->with('info', 'Post is already inactive.');
    }

    public function exportExcel()
    {
        $posts = Post::with(['user', 'interactions', 'comments', 'images', 'videos'])
            ->orderBy('id', 'desc')
            ->get();

        return Excel::download(new PostExport($posts), 'posts_list.xlsx');
    }

    public function exportPDF()
    {
        $posts = Post::with(['user', 'interactions', 'comments', 'images', 'videos'])
            ->orderBy('id', 'desc')
            ->get();

        $pdf = Pdf::loadView('admin.Post.pdf', compact('posts'))->setPaper('a4', 'landscape');
        return $pdf->download('posts_list.pdf');
    }

    public function post_active($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return redirect()->back()->with('error', 'Post not found.');
        }

        if ($post->status == 0) {
            $post->status = 1;
            $post->save();

            return redirect()->back()->with('success', 'Post is successfully active.');
        }

        return redirect()->back()->with('info', 'Post is already active.');
    }

    public function postview()
    {
        $datas = PostType::paginate(10);

        return view('admin.categories.post.index', compact('datas'));
    }

    public function postcatedit($id)
    {
        $data = PostType::find($id);
        return view('admin.categories.post.edit', compact('data'));
    }

    public function postupdate(Request $request)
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
            return redirect()->back()->with('error', 'Post type not found.');
        }

        $postType = PostType::findOrFail($id);
        $postType->title = $request->input('title');
        $postType->status = $request->input('status');
        $postType->save();

        return redirect()->route('categories.post.index')->with('success', 'Post type updated successfully.');
    }

    public function postcatcreate()
    {
        return view('admin.categories.post.create');
    }

    public function postcatstore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'status' => 'required|in:0,1',
        ]);

        $id =  auth('admin')->id(); // 👈 Admin ID set ki

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors());
        }

        $postType = new PostType();
        $postType->title = $request->input('title');
        $postType->status = $request->input('status');
        $postType->created_by = $id;
        $postType->save();

        return redirect()->route('categories.post.index')->with('success', 'Post type created successfully.');
    }

    public function postcatdelete($id)
    {
        $postType = PostType::find($id);


        if (!$postType) {
            return redirect()->back()->with('error', 'Post type not found.');
        }


        if ($postType->posts()->exists()) {
            return redirect()->back()->with('error', 'Post exist with this category');
        }


        $postType->delete();

        return redirect()->route('categories.post.index')->with('success', 'Post type deleted successfully.');
    }
}
