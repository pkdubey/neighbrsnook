<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Jobs\DussehraWishJob;
use Illuminate\Support\Facades\Http;
use App\Models\WhatsappPotentialUser;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Jobs\DiwaliVerifiedWishJob;
use App\Jobs\DiwaliUnVerifiedWishJob;
use App\Jobs\GoverdanPotentialWishJob;


class QuesController extends Controller
{

    // public function diwaliverfied(Request $request)
    // {

    //      $response = Http::get('https://neighbrsnook.com/admin/api/verfied_user');

    //     if ($response->successful()) {
    //         $datas = $response->json('data'); // API se aaya data
    //     }


       
    //     //  dd($datas);
    //     foreach ($datas as $data) {
    //         DiwaliVerifiedWishJob::dispatch($data);
    //     }

    //     return response()->json([
    //         'status' => 'Job dispatched successfully!',
    //         'count' => count($datas)

    //     ]);
    // }

    // public function diwaliunverfied(Request $request)
    // {

    //     $response = Http::get('https://neighbrsnook.com/admin/api/unverfied_user');

    //     if ($response->successful()) {
    //         $datas = $response->json('data'); // API se aaya data
    //     }


    //     // $datas = [
    //     //     ["name" => "Navi", "phoneno" => "9798545850"],
    //     // ];
    //     //  dd($datas);
    //     foreach ($datas as $data) {
    //         DiwaliUnVerifiedWishJob::dispatch($data);
    //     }

    //     return response()->json([
    //         'status' => 'Job dispatched successfully!',
    //         'count' => count($datas)

    //     ]);
    // }

    public function festive()
    {
        return view('admin.wa_message.festive');
    }


    public function festive_operation(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('excel_file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $roughdata = $sheet->toArray();

        $datas = [];
        $errorList = [];

        $num = count($roughdata);
        for ($i = 1; $i < $num; $i++) {
            $name = trim($roughdata[$i][0]);
            $number = trim($roughdata[$i][1]);

            // ✅ Validate 10-digit number
            if (preg_match('/^\d{10}$/', $number)) {
                $datas[] = [
                    'name' => $name,
                    'number' => $number,
                ];
            } else {
                $errorList[] = [
                    'name' => $name,
                    'number' => $number,
                    'error' => 'Invalid number (must be 10 digits)',
                ];
            }
        }

        // dd($datas);

        // ✅ Dispatch each valid user to the WhatsApp job
        foreach ($datas as $data) {
            dispatch(new GoverdanPotentialWishJob([
                'name' => $data['name'],
                'phoneno' => $data['number'],
            ]));
        }

        // ✅ Redirect back with success message
        $msg = '🎉 Diwali wish jobs dispatched successfully! ' . count($datas) . ' valid numbers processed.';

        if (count($errorList) > 0) {
            $msg .= ' ' . count($errorList) . ' invalid numbers skipped.';
        }

        return redirect()->back()->with('success', $msg);
    }




    // public function whatsapp()
    // {
    //     $accessToken = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
    //     $phoneNumberId = '543346142206698';

    //     $datas = [
    //         ["name" => "Navi", "phoneno" => "9798545850"],
    //         // ["name" => "Uplai Patnaik", "phoneno" => "9940640675"],
    //         // ["name" => "Pallavi Kanungo", "phoneno" => "9810398783"]
    //     ];

    //     $results = []; // <-- Collect all responses here

    //     foreach ($datas as $data) {
    //         $name = $data['name'];
    //         $number = $data['phoneno'];

    //         $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

    //         // wishes_diwali_potential_4

    //         // wishes_diwali_unverified

    //         // wishes_diwali_verified

    //         $payload = [
    //             "messaging_product" => "whatsapp",
    //             "to" => '+' . preg_replace('/\D/', '', $number),
    //             "type" => "template",
    //             "template" => [
    //                 "name" => "wishes_diwali_potential_4",
    //                 "language" => [
    //                     "code" => "en"
    //                 ],
    //                 "components" => [
    //                     [
    //                         "type" => "body",
    //                         "parameters" => [
    //                             [
    //                                 "type" => "text",
    //                                 "text" => $name
    //                             ]
    //                         ]
    //                     ]
    //                 ]
    //             ]
    //         ];

    //         $headers = [
    //             "Authorization: Bearer $accessToken",
    //             "Content-Type: application/json"
    //         ];

    //         $ch = curl_init($url);
    //         curl_setopt($ch, CURLOPT_POST, 1);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    //         $response = curl_exec($ch);
    //         $err = curl_error($ch);
    //         curl_close($ch);

    //         if ($err) {
    //             \Log::error("WhatsApp send error for $name ($number): " . $err);
    //             $results[] = [
    //                 'name' => $name,
    //                 'number' => $number,
    //                 'status' => 'failed',
    //                 'error' => $err
    //             ];
    //         } else {
    //             \Log::info("WhatsApp message sent to $name ($number)");
    //             $results[] = [
    //                 'name' => $name,
    //                 'number' => $number,
    //                 'status' => 'sent',
    //                 'response' => json_decode($response, true)
    //             ];
    //         }
    //     }

    //     // Return all message responses together
    //     return response()->json([
    //         'status' => true,
    //         'total' => count($results),
    //         'results' => $results
    //     ]);
    // }




    // public function numbersfilter(Request $request)
    // {
    //     // 1️⃣ Get numbers from production API
    //     $response = Http::get('https://neighbrsnook.com/admin/api/get_members_numbers');

    //     if (!$response->successful()) {
    //         return response()->json(['error' => 'Failed to fetch data from production API'], 500);
    //     }

    //     $productionData = $response->json('data'); // e.g. [['phone_number' => '9810205836'], ...]

    //     // Extract just phone numbers from production data
    //     $productionNumbers = collect($productionData)->pluck('phoneno')->map('trim')->toArray();

    //     // 2️⃣ Get potential user numbers from DB
    //     $dbNumbers = WhatsappPotentialUser::pluck('phone_number')->map('trim')->toArray();

    //     // 3️⃣ Compare
    //     $matched = array_intersect($dbNumbers, $productionNumbers); // both have same numbers
    //     $unmatched = array_diff($dbNumbers, $productionNumbers);   // only in DB

    //     // 4️⃣ Format response
    //     return response()->json([
    //         'matched' => array_values($matched),
    //         'unmatched' => array_values($unmatched),
    //         'total_db_numbers' => count($dbNumbers),
    //         'total_production_numbers' => count($productionNumbers),
    //         'total_matched' => count($matched),
    //         'total_unmatched' => count($unmatched),
    //     ]);
    // }
}
