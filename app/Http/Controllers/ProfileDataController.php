<?php

namespace App\Http\Controllers;

use App\Models\Interest;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use App\Exports\InterestExport;
use Barryvdh\DomPDF\Facade\Pdf;

class ProfileDataController extends Controller
{
    // INDEX + SEARCH + PAGINATION
    public function index(Request $request)
    {
        $query = Interest::with('admin');

        // Search
        if ($request->filled('query')) {
            $search = $request->query('query');

            $query->where(function ($q) use ($search) {
                $q->where('interest_name', 'like', '%' . $search . '%')
                  ->orWhere('status', 'like', '%' . $search . '%');
            });
        }

        $data = $query->paginate(10);

        if ($request->ajax()) {
            return view('admin.interests.partials.table', compact('data'))->render();
        }

        return view('admin.interests.index', compact('data'));
    }

    // EXPORT EXCEL
   public function exportExcel()
{
    $data = Interest::with(['admin'])
        ->orderBy('id', 'desc')
        ->get();

    return Excel::download(new InterestExport($data), 'interests_list.xlsx');
}

public function exportPdf()
{
    $data = Interest::with(['admin']) 
        ->orderBy('id', 'desc')
        ->get();

    $pdf = Pdf::loadView('admin.interests.pdf', compact('data'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('interests_list.pdf');
}

    // CREATE
    public function create()
    {
        return view('admin.interests.create');
    }

    // STORE
    public function store(Request $request)
{
    // Validation
    $request->validate([
        'interest_name' => 'required|string|max:255',
        'status' => 'nullable|in:0,1'
    ]);

    // Check admin login (important)
    $adminId = auth('admin')->id();

    // Insert Data
    $interest = Interest::create([
        'interest_name' => $request->interest_name,
        'status' => $request->status ?? 1,
        'admin_id' => $adminId ?? 1
    ]);

    if(!$interest) {
        return back()->with('error', 'Failed to create interest. Please try again.');
    }

    // dd($interest);

    return redirect()->route('admin.interests.index')
        ->with('success', 'Added Successfully');
}   

    // EDIT
    public function edit($id)
    {
        $interest = Interest::findOrFail($id);

        return view('admin.interests.edit', compact('interest'));
    }

    // UPDATE
    public function update(Request $request, $id)
{
    $request->validate([
        'interest_name' => 'required|string|max:255'
    ]);

    $interest = Interest::findOrFail($id);

    $interest->update([
        'interest_name' => $request->interest_name,
        'status' => $request->status ?? 1,
        'admin_id' => auth('admin')->id() ?? 1
    ]);

    return redirect()->route('admin.interests.index')
        ->with('success', 'Updated Successfully');
}

    // DELETE
    public function destroy($id)
    {
        $interest = Interest::where('id', $id)->first();
        if(!$interest){
            return back()->with('error', 'Interest not found!');
        }

        if($interest->users()->exists()) {
            return back()->with('error', 'Cannot delete interest with associated interested users');
        }
        // $interest = Interest::findOrFail($id);
        $interest->delete();

        return back()->with('success', 'Deleted Successfully');
    }
}