<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use App\Models\WhatsappNonRegistered;
use App\Models\WhatsappNonRegisteredStatus;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\NonRegExport;

class ImportWhatsappLogController extends Controller
{


    public function index(Request $request)
    {
        $statusFilter = $request->get('status');

        $fidata = WhatsappNonRegistered::with('latestStatus')
            ->when($statusFilter, function ($query) use ($statusFilter) {
                $query->whereHas('latestStatus', function ($q) use ($statusFilter) {
                    $q->where('status', $statusFilter);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(50)
            ->appends($request->all()); // ✅ Preserve filter params

        return view('admin.wa_message.non_registereds', compact('fidata'));
    }

public function exportUsers(Request $request)
{
    $statusFilter = $request->get('status');

    $fidata = WhatsappNonRegistered::with('latestStatus')
        ->when($statusFilter, function ($query) use ($statusFilter) {
            $query->whereHas('latestStatus', function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            });
        })
        ->orderBy('created_at', 'desc')
        ->get(); // Collection for Excel

    return Excel::download(new NonRegExport($fidata), 'members_potential.xlsx');
}

    // public function importFromLog()
    // {
    //     try {
    //         // 🔹 Step 1: Get all production users (registered)
    //         $response = Http::get('https://neighbrsnook.com/admin/api/get_members');
    //         $members = $response->json()['data'] ?? [];

    //         $memberMap = collect($members)->mapWithKeys(function ($m) {
    //             $phone = '91' . $m['phoneno'];
    //             return [$phone => true];
    //         });

    //         // 🔹 Step 2: Read laravel log
    //         $logPath = storage_path('logs/laravel.log');
    //         if (!File::exists($logPath)) {
    //             return response()->json(['error' => 'Log file not found'], 404);
    //         }

    //         $contents = File::get($logPath);
    //         preg_match_all('/WhatsApp Webhook Decoded: (.+)/', $contents, $matches);

    //         $imported = 0;
    //         $skipped = 0;
    //         $updated = 0;

    //         foreach ($matches[1] as $jsonString) {
    //             $json = json_decode($jsonString, true);
    //             if (!isset($json['entry'][0]['changes'][0]['value']['statuses'])) {
    //                 continue;
    //             }

    //             foreach ($json['entry'][0]['changes'][0]['value']['statuses'] as $status) {
    //                 $phone = $status['recipient_id'] ?? null;
    //                 $wamid = $status['id'] ?? null;
    //                 $msgStatus = $status['status'] ?? null;

    //                 // ✅ Skip registered (production) users
    //                 if (isset($memberMap[$phone])) {
    //                     $skipped++;
    //                     continue;
    //                 }

    //                 if ($phone && $wamid) {
    //                     // ✅ Check if already exists (based on phone)
    //                     $nonReg = WhatsappNonRegistered::where('phone', $phone)->first();

    //                     if (!$nonReg) {
    //                         // Create new non-registered record
    //                         $nonReg = WhatsappNonRegistered::create([
    //                             'phone' => $phone,
    //                             'name' => null, // WhatsApp doesn't provide name
    //                             'wamid' => $wamid,
    //                             'failed_count' => ($msgStatus === 'failed') ? 1 : 0,
    //                             'created_at' => now(),
    //                             'updated_at' => now(),
    //                         ]);
    //                         $imported++;
    //                     } else {
    //                         // If record exists, update its wamid (if different)
    //                         if ($nonReg->wamid !== $wamid) {
    //                             $nonReg->update(['wamid' => $wamid]);
    //                         }

    //                         // If message failed, increase failed_count
    //                         if ($msgStatus === 'failed') {
    //                             $nonReg->increment('failed_count');
    //                         }

    //                         $updated++;
    //                     }

    //                     // ✅ Always insert a status record (linked)
    //                     WhatsappNonRegisteredStatus::create([
    //                         'non_registered_id' => $nonReg->id,
    //                         'status' => $msgStatus,
    //                         'raw_payload' => json_encode($status),
    //                         'created_at' => now(),
    //                         'updated_at' => now(),
    //                     ]);
    //                 }
    //             }
    //         }

    //         return response()->json([
    //             'message' => 'Import completed successfully',
    //             'imported_new' => $imported,
    //             'updated_existing' => $updated,
    //             'skipped_registered_users' => $skipped,
    //         ], 200);

    //     } catch (\Exception $e) {
    //         Log::error('Error importing WhatsApp logs: ' . $e->getMessage());
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }
}
