<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyDocumentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NearbyDocumentTypeController extends Controller
{
    public function index()
    {
        $documentTypes = NearbyDocumentType::orderBy('sort_order')->paginate(15);
        return view('admin.nearby.document-types.index', compact('documentTypes'));
    }

    public function create()
    {
        return view('admin.nearby.document-types.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'is_mandatory' => 'boolean',
            'status' => 'boolean',
            'sort_order' => 'nullable|integer'
        ]);

        NearbyDocumentType::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'is_mandatory' => $request->boolean('is_mandatory'),
            'status' => $request->boolean('status', true),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => Auth::guard('admin')->id()
        ]);

        return redirect()->route('nearby.document-types.index')
            ->with('success', 'Document type created successfully.');
    }

    public function edit($id)
    {
        $documentType = NearbyDocumentType::findOrFail($id);
        return view('admin.nearby.document-types.edit', compact('documentType'));
    }

    public function update(Request $request, $id)
    {
        $documentType = NearbyDocumentType::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'is_mandatory' => 'boolean',
            'status' => 'boolean',
            'sort_order' => 'nullable|integer'
        ]);

        $documentType->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'is_mandatory' => $request->boolean('is_mandatory'),
            'status' => $request->boolean('status', true),
            'sort_order' => $request->sort_order ?? 0
        ]);

        return redirect()->route('nearby.document-types.index')
            ->with('success', 'Document type updated successfully.');
    }

    public function destroy($id)
    {
        $documentType = NearbyDocumentType::findOrFail($id);
        $documentType->delete();

        return redirect()->route('nearby.document-types.index')
            ->with('success', 'Document type deleted successfully.');
    }
}
