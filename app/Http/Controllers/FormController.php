<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;   // ✔ Correct
use App\Models\ContactMessage;
use App\Models\DeleteAccountRequest;

class FormController extends Controller
{
    public function storeContact(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'required|string|max:20',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        ContactMessage::create($request->all());

        return back()->with('success', 'Your message has been sent!');
    }

    public function storeDelete(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'required|string|max:20',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        DeleteAccountRequest::create($request->all());

        return back()->with('success', 'Your delete request was submitted successfully.');
    }
}
