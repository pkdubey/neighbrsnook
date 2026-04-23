<?php

namespace App\Http\Controllers;

use App\Models\Profession;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use App\Exports\ProfessionExport;
use Barryvdh\DomPDF\Facade\Pdf;

class professionController extends Controller
{
    // INDEX + SEARCH + PAGINATION
    public function index(Request $request)
    {
        $query = Profession::with('admin');

        // Search
        if ($request->filled('query')) {
            $search = $request->query('query');

            $query->where(function ($q) use ($search) {
                $q->where('profession_name', 'like', '%' . $search . '%')
                  ->orWhere('status', 'like', '%' . $search . '%');
            });
        }

        $data = $query->paginate(10);

        if ($request->ajax()) {
            return view('admin.professions.partials.table', compact('data'))->render();
        }

        return view('admin.professions.index', compact('data'));
    }

    // EXPORT EXCEL
   public function exportExcel()
{
    $data = Profession::with(['admin'])
        ->orderBy('id', 'desc')
        ->get();

    return Excel::download(new ProfessionExport($data), 'professions_list.xlsx');
}

public function exportPdf()
{
    $data = Profession::with(['admin']) 
        ->orderBy('id', 'desc')
        ->get();

    $pdf = Pdf::loadView('admin.professions.pdf', compact('data'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('professions_list.pdf');
}

    // CREATE
    public function create()
    {
        return view('admin.professions.create');
    }

    // STORE
    public function store(Request $request)
{
    // Validation
    $request->validate([
        'profession_name' => 'required|string|max:255',
        'status' => 'nullable|in:0,1'
    ]);

    // Check admin login (important)
    $adminId = auth('admin')->id();

    // Insert Data
    $profession = Profession::create([
        'profession_name' => $request->profession_name,
        'status' => $request->status ?? 1,
        'admin_id' => $adminId ?? 1
    ]);

    if(!$profession) {
        return back()->with('error', 'Failed to create profession. Please try again.');
    }

    // dd($profession);

    return redirect()->route('profession.index')
        ->with('success', 'Added Successfully');
}   

    // EDIT
    public function edit($id)
    {
        $profession = Profession::findOrFail($id);

        return view('admin.professions.edit', compact('profession'));
    }

    // UPDATE
    public function update(Request $request, $id)
{
    $request->validate([
        'profession_name' => 'required|string|max:255'
    ]);

    $profession = Profession::findOrFail($id);

    $profession->update([
        'profession_name' => $request->profession_name,
        'status' => $request->status ?? 1,
        'admin_id' => auth('admin')->id() ?? 1
    ]);

    return redirect()->route('profession.index')
        ->with('success', 'Updated Successfully');
}

    // DELETE
    public function destroy($id)
    {
        $profession = Profession::where('id', $id)->first();

        if(!$profession){
            return back()->with('error', 'Profession not found!');
        }

        if($profession->users()->exists()) {
            return back()->with('error', 'Cannot delete profession with associated users');
        }
        // $profession = Profession::findOrFail($id);
        $profession->delete();

        return back()->with('success', 'Deleted Successfully');
    }
}