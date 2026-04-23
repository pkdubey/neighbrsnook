<?php

// app/Http/Controllers/Admin/PostReportController.php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PostReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PostReportController extends Controller
{
    public function index()
    {
        $reports = PostReport::with(['business', 'poll', 'event', 'product', 'group', 'user', 'approvedBy'])
            ->latest()
            ->get();

        return view('admin.settings.reports.post_reports', compact('reports'));
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:0,1',
            'admin_remarks' => 'nullable|string|max:500',
        ]);

        $report = PostReport::with('user')->findOrFail($id);

        $report->admin_status = $request->status == 1 ? 1 : 0;
        $report->admin_reject_status = $request->status == 0 ? 1 : 0;

        // 🔥 REMARKS BOTH CASES
        $report->admin_remarks = $request->admin_remarks;

        $report->approved_by = Auth::guard('admin')->id();

        if ($request->status == 1) {
            $report->process_at = now();
            $report->reject_at = null;
        } else {
            $report->reject_at = now();
            $report->process_at = null;
        }

        $report->save();

        /* -------------------------
       📧 SEND MAIL TO USER
    --------------------------*/
        if ($report->user && $report->user->email) {

            $statusText = $request->status == 1 ? 'Approved' : 'Rejected';
            $remarks = $request->admin_remarks ?? 'No additional remarks';

            $subject = "Neighbrsnook – Report {$statusText}";
            $message = "
            Dear {$report->user->name},<br><br>
            Your reported content has been <strong>{$statusText}</strong>.<br><br>
            <strong>Admin Remarks:</strong><br>
            {$remarks}<br><br>
          
        ";

            try {
                (new \App\Services\MailService())->mail(
                    $report->user->email,
                    $subject,
                    $message
                );
            } catch (\Exception $e) {
                \Log::error('Report mail error: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Report processed successfully.');
    }
}
