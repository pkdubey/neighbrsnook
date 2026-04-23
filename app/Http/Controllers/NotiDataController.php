<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\FirebaseData;
use Illuminate\Support\Facades\DB;


class NotiDataController extends Controller
{
    // public function indexoldi()
    // {
    //     $noti = FirebaseData::select('user_id', \DB::raw('COUNT(*) as total'))
    //         ->groupBy('user_id')
    //         ->get();

    //     dd($noti);
    // }

    //    public function index()
    // {
    //     $noti = FirebaseData::with('user')
    //             ->orderBy('created_at', 'desc')
    //           ->paginate(15);

    //     // dd($noti);
    //     return view('admin.notidata.index', compact('noti'));
    // }

                        public function index()
            {
                $noti = User::with(['Neighborhood', 'latestfirebaseData'])
                    ->withCount('firebaseData')
                    ->has('firebaseData')
                    ->withMax('firebaseData', 'created_at')
                    ->orderByDesc('firebase_data_max_created_at')
                    ->paginate(12);

                return view('admin.notidata.index', compact('noti'));
            }


            public function userNotifications($user_id)
            {
                $noti = FirebaseData::with(['user.Neighborhood'])
                    ->where('user_id', $user_id)
                    ->orderByDesc('created_at')
                    ->paginate(20);

                return view('admin.notidata.user_detail', compact('noti'));
            }

}
