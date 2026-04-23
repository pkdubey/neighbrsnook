<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserFlowLog;

class UserLogController extends Controller
{
    public function index($id){
   
  
         $datas = UserFlowLog::where('user_id', $id)->with('user')->get();
            //     foreach($datas as $data){
            // dd($data->api_name);
            //     }
        return view('admin.logData.index', compact('datas'));
    }
    
}
