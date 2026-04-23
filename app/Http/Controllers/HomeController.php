<?php

namespace App\Http\Controllers;


use App\Models\BlogPost;
class HomeController extends Controller
{

public function home()
{
    // Latest 6 blog posts based on created_at
    $latestBlogs = BlogPost::where('status', 1)
                            ->orderBy('created_at', 'DESC')
                            ->take(6)
                            ->get();

    return view('home', compact('latestBlogs'));
}



       public function privacy(){
        return view('privacy-policy');
    }

    public function terms(){
        return view('terms-conditions');
    }
   
      public function delete(){
        return view('delete-account');
    }

       public function contact(){
        return view('contact');
    }
}
