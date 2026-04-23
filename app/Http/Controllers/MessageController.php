<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\WhatsappMessage;
use App\Models\WhatsappProduction;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Models\WhatsappProductionStatus;
use App\Models\WhatsappUser;
use App\Models\WhatsAppBlocked;

class MessageController extends Controller
{
    public function index()
    {
        return view('admin.wa_message.index');
    }

    public function message_operation(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('excel_file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $roughdata = $sheet->toArray();

        $datas = [];
        $errorList = [];  // Array for storing invalid numbers

        $num = count($roughdata);
        for ($i = 1; $i < $num; $i++) {
            $name = $roughdata[$i][0];
            $number = $roughdata[$i][1];

            // Check if the number is valid (10 digits)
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

        $sentList = [];

        foreach ($datas as $data) {
            $result = $this->sendWhatsAppMessage($data['name'], $data['number']);
            $sentList[] = $result;
        }

        $results = $sentList;

        foreach ($sentList as $item) {
            $phone = $item['response']['contacts'][0]['wa_id'] ?? null;
            $message_id = $item['response']['messages'][0]['id'] ?? null;
            $status = $item['response']['messages'][0]['message_status'] ?? null;

            $data = [
                'phone' => $phone,
                'message_id' => $message_id,
                'status' => $status,
                'type' => '2nd_step',
            ];

            // WhatsappMessage::create($data);
        }

        // return response()->json([
        //     'status' => true,
        //     'message' => 'Message processing complete.',
        //     'results' => $sentList,
        //     'errorlist' => $errorList,
        // ]);

        return view('admin.wa_message.status', compact('results', 'errorList'));
    }




    private function sendWhatsAppMessage($name, $number)
    {
        // $accessToken = 'EAATp9YsT5QwBO7xB7r1pKiXheLZB85daBqOV3BlHB3N7Prx6ZCtnu3ZCDB0gfSsJ5HJ0qY8ibfZAl3YgsTpQJmwfDl36uzF6R4A2qhn58Kv3bDykjc2PcGKK6H1JgvCXnkzCot3hKxuZCZBDqVXfKesQfEKf54G3LBthjfFqcSPKZAqCDNL2WhdKkX3XY3dUfcbIha6p5MJ9Q3gDB3l4mW1dpA7GMyZCurtwfZBYZD';

        $accessToken = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
        $phoneNumberId = '543346142206698';


        $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => '+' . preg_replace('/\D/', '', $number),
            "type" => "template",
            "template" => [
                "name" => "opted_msg_reg",
                "language" => [
                    "code" => "en"
                ],
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $name
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $headers = [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            \Log::error("WhatsApp send error for $name ($number): " . $err);
            return [
                'name' => $name,
                'number' => $number,
                'status' => 'failed',
                'error' => $err
            ];
        } else {
            \Log::info("WhatsApp message sent to $name ($number)");
            return [
                'name' => $name,
                'number' => $number,
                'status' => 'sent',
                'response' => json_decode($response, true)
            ];
        }
    }


    public function marketing()
    {
        return view('admin.wa_message.marketing');
    }

    public function market_operation(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('excel_file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $roughdata = $sheet->toArray();



        $datas = [];
        $errorList = [];  // Array for storing invalid numbers

        $num = count($roughdata);
        for ($i = 1; $i < $num; $i++) {
            $name = $roughdata[$i][0];
            $number = $roughdata[$i][1];

            // Check if the number is valid (10 digits)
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

        $sentList = [];

        foreach ($datas as $data) {
            $result = $this->marketingWhatsAppMessage($data['name'], $data['number']);
            $sentList[] = $result;
        }
        $results = $sentList;

        foreach ($sentList as $item) {
            $phone = $item['response']['contacts'][0]['wa_id'] ?? null;
            $message_id = $item['response']['messages'][0]['id'] ?? null;
            $status = $item['response']['messages'][0]['message_status'] ?? null;

            $data = [
                'phone' => $phone,
                'message_id' => $message_id,
                'status' => $status,
                'type' => 'marketing',
            ];

            WhatsappMessage::create($data);
        }


        // return response()->json([
        //     'status' => true,
        //     'message' => 'Message processing complete.',
        //     'results' => $sentList,
        //     'errorlist' => $errorList,
        // ]);

        return view('admin.wa_message.status', compact('results', 'errorList'));
    }

    private function marketingWhatsAppMessage($name, $number)
    {
        // $accessToken = 'EAATp9YsT5QwBO7xB7r1pKiXheLZB85daBqOV3BlHB3N7Prx6ZCtnu3ZCDB0gfSsJ5HJ0qY8ibfZAl3YgsTpQJmwfDl36uzF6R4A2qhn58Kv3bDykjc2PcGKK6H1JgvCXnkzCot3hKxuZCZBDqVXfKesQfEKf54G3LBthjfFqcSPKZAqCDNL2WhdKkX3XY3dUfcbIha6p5MJ9Q3gDB3l4mW1dpA7GMyZCurtwfZBYZD';

        $accessToken = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
        $phoneNumberId = '543346142206698';


        $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => '+' . preg_replace('/\D/', '', $number),
            "type" => "template",
            "template" => [
                "name" => "marketing_ver_14",
                "language" => [
                    "code" => "en"
                ],
                "components" => [
                    [
                        "type" => "header",
                        "parameters" => [
                            [
                                "type" => "image",
                                "image" => [
                                    "link" => "https://test.dev.neighbrsnook.com/image_mark_2.jpg"
                                ]
                            ]
                        ]
                    ],
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $name
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $headers = [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);


        if ($err) {
            \Log::error("WhatsApp send error for $name ($number): " . $err);
            return [
                'name' => $name,
                'number' => $number,
                'status' => 'failed',
                'error' => $err
            ];
        } else {
            \Log::info("WhatsApp message sent to $name ($number)");
            return [
                'name' => $name,
                'number' => $number,
                'status' => 'sent',
                'response' => json_decode($response, true)
            ];
        }
    }

    public function handle(Request $request)
    {
        if ($request->isMethod('get')) {
            $verifyToken = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';

            $mode = $request->input('hub_mode');
            $token = $request->input('hub_verify_token');
            $challenge = $request->input('hub_challenge');

            if ($mode && $token) {
                if ($mode === 'subscribe' && $token === $verifyToken) {
                    return response($challenge, 200);
                } else {
                    return response('Forbidden', 403);
                }
            }
        }

        if ($request->isMethod('post')) {
            $content = $request->getContent(); // Raw JSON
            $json = json_decode($content, true);



            Log::info('ALL REQUESTS', $request->all());
            Log::info('WhatsApp Webhook Raw:', ['raw' => $content]);
            Log::info('WhatsApp Webhook Decoded:', $json);



            foreach ($json['entry'] as $entry) {
                foreach ($entry['changes'] as $change) {
                    if (!empty($change['value']['statuses'])) {
                        foreach ($change['value']['statuses'] as $status) {

                            $wamid     = $status['id'] ?? null;
                            $phone     = $status['recipient_id'] ?? null;
                            $msgStatus = $status['status'] ?? null;

                            if (!$wamid || !$phone) {
                                continue;
                            }

                            // 🔹 Check if user exists in main users table
                            $user = \App\Models\User::where('phone_no', substr($phone, -10))->first();

                            if ($user) {
                                // 🔹 Production user

                                $whatsappUser = \App\Models\WhatsappUser::updateOrCreate(
                                    ['phone' => $phone],
                                    [
                                        'name' => $user->name ?? null,
                                        'createddate' => $user->created_at ?? null,
                                        'second_step_message_count' => $user->second_step_message_count ?? 0,
                                        'third_step_message_count' => $user->third_step_message_count ?? 0,
                                        'second_step_status' => $user->second_step_status ?? 0,
                                        'third_step_status' => $user->third_step_status ?? 0,
                                        'neighbourhood' => $user->neighborhood->name ?? null,
                                        'verified' => $user->verified ?? 0,
                                        'updated_at' => now(),
                                    ]
                                );

                                $production = \App\Models\WhatsappProduction::firstOrCreate(
                                    ['wamid' => $wamid],
                                    [
                                        'phone' => $phone,
                                        'failed_count' => 0,
                                        'user_id' => $whatsappUser->id,
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ]
                                );

                                // if ($msgStatus === 'failed') {
                                //     $production->increment('failed_count');
                                // }

                                if ($msgStatus === 'failed') {
                                    $errorCode = $status['errors'][0]['code'] ?? null;

                                    // Sirf REAL failures pe count badhao
                                    $hardFailCodes = [131026, 131047, 131051, 470, 100];

                                    if (in_array($errorCode, $hardFailCodes)) {
                                        $production->increment('failed_count');
                                    }
                                }


                                \App\Models\WhatsappProductionStatus::create([
                                    'production_id' => $production->id,
                                    'status' => $msgStatus,
                                    'raw_payload' => json_encode($status),
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            } else {
                                // 🔹 Non-registered user

                                $nonRegistered = \App\Models\WhatsappNonRegistered::firstOrCreate(
                                    ['phone' => $phone],
                                    [
                                        'wamid' => $wamid,
                                        'name' => null,
                                        'failed_count' => 0,
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ]
                                );

                                // if ($msgStatus === 'failed') {
                                //     $nonRegistered->increment('failed_count');
                                // }

                                if ($msgStatus === 'failed') {
                                    $errorCode = $status['errors'][0]['code'] ?? null;

                                    // Sirf REAL failures pe count badhao
                                    $hardFailCodes = [131026, 131047, 131051, 470, 100];

                                    if (in_array($errorCode, $hardFailCodes)) {
                                        $production->increment('failed_count');
                                    }
                                }


                                \App\Models\WhatsappNonRegisteredStatus::create([
                                    'non_registered_id' => $nonRegistered->id,
                                    'status' => $msgStatus,
                                    'raw_payload' => json_encode($status),
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }

            return response('EVENT_RECEIVED', 200);
        }
        return response('Invalid Request', 400);
    }







    public function message_status_mark()
    {
        $results = WhatsappMessage::where('type', 'marketing')->orderBy('id', 'desc')->paginate(20);
        return view('admin.wa_message.status_weh_mark', compact('results'));
    }

    public function message_status_2nd()
    {
        $results = WhatsappMessage::where('type', '2nd_step')->orderBy('id', 'desc')->paginate(20);
        return view('admin.wa_message.status_weh_2nd', compact('results'));
    }


    // public function message_status_pro(Request $request)
    // {
    //     $statusFilter = $request->get('status');
    //     $response = Http::get('https://neighbrsnook.com/admin/api/get_members');
    //     $members = $response->json()['data'];

    //     $results = WhatsappMessage::where('type', 'production')->orderBy('id', 'desc')->get();
    //     $fidata = [];

    //     foreach ($results as $message) {
    //         $matched = false;

    //         foreach ($members as $member) {
    //             $number = '91' . $member['phoneno'];

    //             if ($number === $message->phone) {
    //                 $fidata[] = [
    //                     'message_id' => $message->message_id,
    //                     'phone' => $message->phone,
    //                     'status' => $message->status,
    //                     'count' => $message->count,
    //                     'm_count' => $message->m_count,
    //                     'type' => $message->type,
    //                     'created_at' => $message->created_at,
    //                     'updated_at' => $message->updated_at,
    //                     'name' => trim($member['firstname'] . ' ' . $member['lastname']),
    //                     'user_created' => $member['createddate'] ?? null,
    //                 ];
    //                 $matched = true;
    //                 break; // mil gaya toh aage check karne ka koi matlab nahi
    //             }
    //         }

    //         if (!$matched) {
    //             // Not matched, show as "This is from development"
    //             $fidata[] = [
    //                 'message_id' => $message->message_id,
    //                 'phone' => $message->phone,
    //                 'status' => $message->status,
    //                 'count' => $message->count,
    //                 'type' => $message->type,
    //                 'created_at' => $message->created_at,
    //                 'updated_at' => $message->updated_at,
    //                 'm_count' => $message->m_count,
    //                 'name' => 'This is from development',
    //                 'user_created' => null,
    //             ];
    //         }
    //     }

    //     // Manual Pagination
    //     $page = $request->get('page', 1);
    //     $perPage = 20;
    //     $offset = ($page - 1) * $perPage;

    //     $paginated = new LengthAwarePaginator(
    //         array_slice($fidata, $offset, $perPage),
    //         count($fidata),
    //         $perPage,
    //         $page,
    //         ['path' => $request->url(), 'query' => $request->query()]
    //     );

    //     if ($statusFilter) {
    //         $fidata = array_filter($fidata, function ($item) use ($statusFilter) {
    //             return $item['status'] === $statusFilter;
    //         });
    //     }

    //     return view('admin.wa_message.status_weh_prodution', ['fidata' => $paginated]);
    // }





    public function WaFailedNumbers(Request $request)
    {
        $datas = WhatsappMessage::where('type', 'production')
            ->where('count', '>=', 3)
            ->get();


        $numbers = [];

        foreach ($datas as $data) {
            $phone = $data->phone;
            if (Str::startsWith($phone, '91')) {
                $phone = Str::substr($phone, 2); // Remove first 2 digits (91)
            }

            $numbers[] = $phone;
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'data' => $numbers
        ]);
    }

    public function verifyWebhook(Request $request)
    {
        // Yeh wahi token hona chahiye jo Meta me webhook setup me diya hai
        $verifyToken = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
        if ($request->isMethod('get')) {
            if (
                $request->has('hub_challenge') &&
                $request->has('hub_verify_token') &&
                $request->get('hub_verify_token') === $verifyToken
            ) {
                return response($request->get('hub_challenge'), 200);
            }
        }
        // Log the raw incoming request to check the payload
        Log::info('Received webhook data:', $request->all());

        return response('Invalid request', 400);
    }



    public function verifyhandel(Request $request)
    {
        $data = $request->all(); // This will capture all incoming webhook data

        // Check if 'statuses' exist
        if (!empty($data['entry'][0]['changes'][0]['value']['statuses'][0])) {

            $statusInfo = $data['entry'][0]['changes'][0]['value']['statuses'][0];

            $messageId = $statusInfo['id'] ?? 'N/A';
            $status = $statusInfo['status'] ?? 'N/A';
            $timestamp = $statusInfo['timestamp'] ?? 'N/A';
            $recipientId = $statusInfo['recipient_id'] ?? 'N/A';

            // Log the status information for debugging
            Log::info('WhatsApp Webhook Status Received:', [
                'message_id' => $messageId,
                'status' => $status,
                'timestamp' => $timestamp,
                'recipient_id' => $recipientId,
            ]);

            // Check if status is "delivered"
            if ($status == 'delivered') {
                // Update your database with the delivered status here
                // Example: updateMessageStatus($messageId, 'delivered');
            }

            return response()->json([
                'message' => 'Status Received Successfully',
                'data' => [
                    'message_id' => $messageId,
                    'status' => $status,
                    'timestamp' => \Carbon\Carbon::createFromTimestamp($timestamp)->toDateTimeString(),
                    'recipient_id' => $recipientId,
                ]
            ], 200);
        }

        // If no statuses found
        Log::warning('No status found in incoming webhook.');
        return response()->json(['message' => 'No status found'], 200);
    }






    public function whatsappproduction($json)
    {
        // 🔹 Step 1: Get Members API (production users ka data)
        $response = Http::get('https://dev.neighbrsnook.com/admin/api/get_members');
        $members = $response->json()['data'] ?? [];


        $memberMap = collect($members)->mapWithKeys(function ($m) {
            $phone = '91' . $m['phoneno'];
            return [$phone => $m];
        });

        foreach ($json['entry'] as $entry) {
            foreach ($entry['changes'] as $change) {
                if (!empty($change['value']['statuses'])) {
                    foreach ($change['value']['statuses'] as $status) {
                        $wamid = $status['id'];
                        $phone = $status['recipient_id'];
                        $msgStatus = $status['status'];


                        $type = isset($memberMap[$phone]) ? 'production' : 'development';


                        $userId = null;
                        if ($type === 'production') {
                            $member = $memberMap[$phone];

                            $user = \App\Models\WhatsappUser::updateOrCreate(
                                ['phone' => $phone],
                                [
                                    'name' => $member['name'] ?? null,
                                    'createddate' => $member['createddate'] ?? null,
                                    'second_step_message_count' => $member['second_step_message_count'] ?? 0,
                                    'third_step_message_count' => $member['third_step_message_count'] ?? 0,
                                    'second_step_status' => $member['second_step_status'] ?? 0,
                                    'third_step_status' => $member['third_step_status'] ?? 0,
                                    'updated_at' => now(),
                                ]
                            );
                            $userId = $user->id;

                            $production = \App\Models\WhatsappProduction::firstOrCreate(
                                ['wamid' => $wamid],
                                [
                                    'phone' => $phone,
                                    'failed_count' => 0,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                    'user_id' => $userId,
                                ]
                            );


                            if ($msgStatus === 'failed') {
                                $production->increment('failed_count');
                            }


                            WhatsappProductionStatus::create([
                                'production_id' => $production->id,
                                'status' => $msgStatus,
                                'raw_payload' => json_encode($status),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function whatsappStatus(Request $request)
    {
        // Base query with relations
        $query = WhatsappUser::with([
            'productions' => function ($q) {
                $q->whereHas('latestStatus')
                    ->with([
                        'latestStatus',
                        'statuses' => fn($q) => $q->orderBy('updated_at', 'desc')
                    ]);
            }
        ])->orderBy('updated_at', 'desc');


        //  dd($query->first());

        // Filter by status if selected
        if ($request->status) {
            $query->whereHas('productions.statuses', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        // $fidata = $query->paginate(10)->through(function ($user) {
        //     $user->productions->each(function ($production) {
        //         $production->latest_status_safe = $production->latestStatus->status ?? '-';
        //     });
        //     return $user;
        // });


        return view('admin.wa_message.whatsappStatusNew', compact(var_name: 'fidata'));
    }


    public function whats_app_exclusion()
    {
        $data = WhatsAppBlocked::latest()->get();
        return view('admin.wa_message.WhatsAppExclusion', compact('data'));
    }

    public function whats_app_exclusion_post(Request $request)
    {
        $request->validate([
            'number' => 'required|numeric|digits_between:10,15|unique:whats_app_blocked,number'
        ]);

        WhatsAppBlocked::create([
            'number' => $request->number
        ]);

        return redirect()->back()->with('success', 'Number saved into blocked list for WhatsApp.');
    }

    public function whats_app_exclusion_delete(Request $request)
    {
        $id = $request->id;

        $number = WhatsAppBlocked::find($id);

        if ($number) {
            $number->delete();
            return redirect()->back()->with('success', 'Number deleted from blocked list for WhatsApp.');
        }

        return redirect()->back()->with('error', 'Number does not exist in blocked list for WhatsApp.');
    }
}
