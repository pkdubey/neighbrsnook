<?php

namespace App\Http\Controllers;

use App\Models\Reason;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use App\Exports\ReasonExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class ReasonController extends Controller

{
    // INDEX + SEARCH + PAGINATION
    public function index(Request $request)
    {
        $query = Reason::with('admin');

        // Search
        if ($request->filled('query')) {
            $search = $request->query('query');

            $query->where(function ($q) use ($search) {
                $q->where('reason_name', 'like', '%' . $search . '%')
                  ->orWhere('status', 'like', '%' . $search . '%');
            });
        }

        $data = $query->paginate(10);

        if ($request->ajax()) {
            return view('admin.reasons.partials.table', compact('data'))->render();
        }

        return view('admin.reasons.index', compact('data'));
    }

    // EXPORT EXCEL
   public function exportExcel()
{
    $data = Reason::with(['admin'])
        ->orderBy('id', 'desc')
        ->get();

    return Excel::download(new ReasonExport($data), 'reasons_list.xlsx');
}

public function exportPdf()
{
    $data = Reason::with(['admin']) 
        ->orderBy('id', 'desc')
        ->get();

    $pdf = Pdf::loadView('admin.reasons.pdf', compact('data'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('reasons_list.pdf');
}

    // CREATE
    public function create()
    {
        return view('admin.reasons.create');
    }

    // STORE
    public function store(Request $request)
{
    // Validation
    $request->validate([
        'reason_name' => 'required|string|max:255',
        'status' => 'nullable|in:0,1'
    ]);

    // Check admin login (important)
    $adminId = auth('admin')->id();

    // Insert Data
    $reason = Reason::create([
        'reason_name' => $request->reason_name,
        'status' => $request->status ?? 1,
        'admin_id' => $adminId ?? 1
    ]);

    if(!$reason) {
        return back()->with('error', 'Failed to create reason. Please try again.');
    }

    // dd($reason);

    return redirect()->route('reason.index')
        ->with('success', 'Added Successfully');
}   

    // EDIT
    public function edit($id)
    {
        $reason = Reason::findOrFail($id);

        return view('admin.reasons.edit', compact('reason'));
    }

    // UPDATE
   public function update(Request $request, $id)
{
    $request->validate([
        'reason_name' => 'required|string|max:255' // ✅ fixed
    ]);

    $reason = Reason::findOrFail($id);

    $reason->update([
        'reason_name' => $request->reason_name,
        'status' => $request->status ?? 1,
        'admin_id' => auth('admin')->id() ?? 1
    ]);

    return redirect()->route('reason.index')
        ->with('success', 'Updated Successfully');
}

    // DELETE
    public function destroy($id)
{
    $reason = Reason::where('id', $id)->first();

        if(!$reason){
            return back()->with('error', 'Reason not found!');
        }

        if($reason->users()->exists()) {
            return back()->with('error', 'Cannot delete reason with associated users');
        }

    // Delete record
    $reason->delete();

    return back()->with('success', 'Deleted Successfully');
}
}