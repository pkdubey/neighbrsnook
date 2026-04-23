<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegistrationMessageController extends Controller
{
    public function index(Request $request)
    {
        $query = "SELECT rm.*, 
                  c.name as created_by_name, 
                  u.name as updated_by_name 
                  FROM registration_messages rm
                  LEFT JOIN admins c ON rm.created_by = c.id
                  LEFT JOIN admins u ON rm.updated_by = u.id";
        
        $where = [];
        $params = [];
        
        if ($request->filled('search')) {
            $where[] = "(rm.title LIKE ? OR rm.message LIKE ?)";
            $params[] = "%{$request->search}%";
            $params[] = "%{$request->search}%";
        }
        
        if ($request->filled('status')) {
            $where[] = "rm.status = ?";
            $params[] = $request->status;
        }
        
        if (!empty($where)) {
            $query .= " WHERE " . implode(" AND ", $where);
        }
        
        $query .= " ORDER BY rm.id DESC";
        
        $messages = DB::select($query, $params);
        
        if ($request->ajax()) {
            return response()->json(['messages' => $messages]);
        }
        
        return view('admin.registration-messages.index', compact('messages'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'status' => 'boolean'
        ]);

        DB::insert(
            "INSERT INTO registration_messages (title, message, status, created_by, created_at) VALUES (?, ?, ?, ?, NOW())",
            [$request->title, $request->message, $request->boolean('status', true), Auth::guard('admin')->id()]
        );

        return response()->json(['success' => true, 'message' => 'Message created successfully']);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'status' => 'boolean'
        ]);

        DB::update(
            "UPDATE registration_messages SET title = ?, message = ?, status = ?, updated_by = ?, updated_at = NOW() WHERE id = ?",
            [$request->title, $request->message, $request->boolean('status', true), Auth::guard('admin')->id(), $id]
        );

        return response()->json(['success' => true, 'message' => 'Message updated successfully']);
    }

    public function destroy($id)
    {
        DB::delete("DELETE FROM registration_messages WHERE id = ?", [$id]);
        return response()->json(['success' => true, 'message' => 'Message deleted successfully']);
    }
}
