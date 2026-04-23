<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ProductionDataController extends Controller
{

    public function mergingdata()
    {
        // $users = User::with('receivedDirectMessages')->get();
        // foreach($users as $user){
        //     dd($user->receivedDirectMessages);

        // }


        $members = User::with('latestDevice')->get();


        // dd($members);

        return $members;
    }




    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $userFilter = $request->input('user_filter', 'all');
        $ageFilter = $request->input('age_filter', 'all');
        $genderFilter = $request->input('genderFilter', 'all');
        $reg_time_range = $request->input('reg_time_range', 'all');
        $reg_time_range_up = $request->input('reg_time_range_up', 'all');
        $deviceFilter = $request->input('deviceFilter', 'all');



        // $response = Http::get('https://neighbrsnook.com/admin/api/get_members_all');
        // $members = $response->json()['data'];
        $members = User::with('latestDevice')->get();

        $filtered = [];
        $verified = $awaited = $step2Complete = $usersWithDocs = 0;
        $pending = 0;
        $rejected = 0;
        $hold = 0;

        $data_awaited = [];
        $data_verified = [];
        $pending_2nd_done = 0;
        $data_users_uncomplete = [];
        $docStats = ['aadhar' => 0, 'passport' => 0, 'voterid' => 0, 'driving_license' => 0, 'rent_docs' => 0, 'electricity_bill' => 0];
        $genderCount = ['male' => 0, 'female' => 0, 'trans' => 0, 'unknown' => 0];

        $deviceCount = ['android' => 0, 'ios' => 0];

        $ageGroups = [
            'Below 20' => 0,
            '20-30' => 0,
            '30-40' => 0,
            '40-50' => 0,
            '50-60' => 0,
            '60-70' => 0,
            '70-80' => 0,
            '80-90' => 0
        ];

        $allTimeData = $allTimeDataup = [];
        for ($x = 0; $x < 24; $x++) {
            $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
            $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
            $key = "time_range_{$startStr}_{$endStr}";
            $allTimeData[$key] = [];
            $allTimeDataup[$key] = [];
        }

        foreach ($members as $item) {
            if ((int)$item->state_id !== 8) continue;
            $createdDate = Carbon::parse($item->created_at);
            $hour = (float) $createdDate->format('G.i');
            $created = $createdDate->format('Y-m-d');
            $createdDateOnly = $createdDate->copy()->startOfDay();

            $updateDate = Carbon::parse($item->updated_at);
            $hourup = null;
            $matchedRangeup = null;

            // ✅ Only process updated time slot if different
            if (!$createdDate->isSameAs('Y-m-d H:i', $updateDate)) {
                $hourup = (float) $updateDate->format('G.i');
                for ($x = 0; $x < 24; $x++) {
                    if ($this->inRange($hourup, $x, $x + 1)) {
                        $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
                        $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
                        $matchedRangeup = "time_range_{$startStr}_{$endStr}";
                        break;
                    }
                }
            }

            if (!empty($startDate) && $createdDateOnly->lt(Carbon::parse($startDate)->startOfDay())) continue;
            if (!empty($endDate) && $createdDateOnly->gt(Carbon::parse($endDate)->endOfDay())) continue;

            $matchedRange = null;
            for ($x = 0; $x < 24; $x++) {
                if ($this->inRange($hour, $x, $x + 1)) {
                    $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
                    $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
                    $matchedRange = "time_range_{$startStr}_{$endStr}";
                    break;
                }
            }

            // ✅ Time slot filter check
            if (!empty($reg_time_range) && $reg_time_range !== 'all' && $matchedRange !== $reg_time_range) continue;
            if (!empty($reg_time_range_up) && $reg_time_range_up !== 'all' && $matchedRangeup !== $reg_time_range_up) continue;

            // ✅ Gender filter
            // $genderVal = isset($item->gender) ? (int) $item->gender : 0;
            $genderVal =  $item->gender;
            // dd($genderVal);
            if ($genderFilter !== 'all' && $genderVal !== $genderFilter) {
                if (($genderFilter === 'male' && $genderVal !== 'male') ||
                    ($genderFilter === 'female' && $genderVal !== 'female') ||
                    ($genderFilter === 'trans' && $genderVal !== 'trans')
                ) {
                    continue;
                }
            }
            $deval = $item->latestDevice->device_platform ?? 'N/A';
            // dd($deval);


            if ($deviceFilter !== 'all' && $deval !== $deviceFilter) {
                if (($deviceFilter === 'android' && $deval !== 'android') ||
                    ($deviceFilter === 'ios' && $deval !== 'ios')
                ) {
                    continue;
                }
            }

            // ✅ Age filter
            $age = !empty($item->dob) ? Carbon::parse($item->dob)->age : null;
            // dd($age);
            if ($ageFilter !== 'all' && !is_null($age)) {
                if (
                    ($ageFilter == 'below_20' && $age > 20) ||
                    ($ageFilter == '20_30' && ($age < 21 || $age > 30)) ||
                    ($ageFilter == '30_40' && ($age < 31 || $age > 40)) ||
                    ($ageFilter == '40_50' && ($age < 41 || $age > 50)) ||
                    ($ageFilter == '50_60' && ($age < 51 || $age > 60)) ||
                    ($ageFilter == '60_70' && ($age < 61 || $age > 70)) ||
                    ($ageFilter == '70_80' && ($age < 71 || $age > 80)) ||
                    ($ageFilter == '80_90' && ($age < 81 || $age > 90))
                ) continue;
            }

            // ✅ Step 2 Check
            if ($item->second_step == 1) {
                $isStep2Complete = true;
            }
            // ✅ User filter
            if ($userFilter === 'verified' && (int)$item->verified !== 1) continue;
            if ($userFilter === 'awaited' && (int)$item->unverified !== 1) continue;
            if ($userFilter === 'pending' && !((int)$item->unverified === 0 && (int)$item->verified === 0)) continue;
            if ($userFilter === 'rejected' && (int)$item->rejected  !== 1) continue;
            if ($userFilter === 'hold' && (int)$item->hold_status !== 1) continue;
            if ($userFilter === 'step2' && !$isStep2Complete) continue;

            if ($matchedRange) $allTimeData[$matchedRange][] = $hour;
            if ($matchedRangeup && $hourup !== null) $allTimeDataup[$matchedRangeup][] = $hourup;

            switch ($genderVal) {
                case "male":
                    $genderCount['male']++;
                    break;
                case "female":
                    $genderCount['female']++;
                    break;
                case "other":
                    $genderCount['trans']++;
                    break;
                default:
                    $genderCount['unknown']++;
            }

            switch ($deval) {
                case 'android':
                    $deviceCount['android']++;
                    break;
                case 'ios':
                    $deviceCount['ios']++;
                    break;
            }
            // dd($deval);

            if (!is_null($age)) {
                if ($age <= 20) $ageGroups['Below 20']++;
                elseif ($age <= 30) $ageGroups['20-30']++;
                elseif ($age <= 40) $ageGroups['30-40']++;
                elseif ($age <= 50) $ageGroups['40-50']++;
                elseif ($age <= 60) $ageGroups['50-60']++;
                elseif ($age <= 70) $ageGroups['60-70']++;
                elseif ($age <= 80) $ageGroups['70-80']++;
                elseif ($age <= 90) $ageGroups['80-90']++;
            }


            if ((int)$item->verified === 1) $verified++;
            if ((int)$item->unverified === 1) $awaited++;
            if ((int)$item->unverified !== 1 && (int)$item->verified !== 1) $pending++;
            if ((int)$item->rejected === 1) $rejected++;
            if ((int)$item->hold_status === 1) $hold++;
            if ((int)$isStep2Complete) $step2Complete++;

            // dd((int)$item->hold_status === 1);

            $cityMap = \App\Models\City::pluck('name', 'id')->toArray();

            $created = Carbon::parse($item->first_step_at);
            $updated = Carbon::parse($item->second_step_at);
            $diffInMinutes = $created->diffInMinutes($updated);
            $second_step_diff = $diffInMinutes > 0
                ? floor($diffInMinutes / 60) . ' hr ' . ($diffInMinutes % 60) . ' min'
                : 'N/A';

            if ((int)$item->unverified === 0 && (int)$item->verified === 0 && $isStep2Complete) {
                $pending_2nd_done++;
            }





            if ($item->unverified == 1) {
                $data_awaited[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_date)->format('H')
                ];

                // dd($data_awaited);
            }

            if ($item->verified == 1) {
                $data_verified[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_at)->format('H')
                ];
            }

            if ($item->verified == 0 && $item->unverified == 0 && !$step2Complete) {
                $data_users_uncomplete[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_at)->format('H')
                ];
            }

            $filtered[] = [
                'sl_no' => count($filtered) + 1,
                'user_name' => $item->name,
                'verified' => $item->verified,
                'await_status' => $item->unverified,
                'pending' => $pending,
                'rejected' => $rejected,
                'hold' => $hold,
                'created_at' => $item->created_at,
                'gender' => $item->gender,
                'state_id' => $item->state_id,
                'city_id' => $cityMap[$item->city_id] ?? 'N/A',
                'secodn_step_diff' => $second_step_diff,
                'step_2_complete' => $isStep2Complete,
                'device' => $deval,
                'pending_2nd_done' => $pending_2nd_done,
                'data_awaited' => $data_awaited,
                'data_verified' => $data_verified,
                'data_users_uncomplete' => $data_users_uncomplete,
                'doc' => [
                    'aadhar' => $item->aadhar,
                    'passport' => $item->passport,
                    'voterid' => $item->voter_id,
                    'driving_license' => $item->driving_license,
                    'rent_docs' => $item->rent_docs,
                    'electricity_bill' => $item->electricity_bill
                ],
            ];
        }

        // ✅ Document Count
        foreach ($filtered as $user) {
            foreach ($user['doc'] as $key => $docVal) {

                if (empty($docVal)) continue;

                // If JSON string
                if (is_string($docVal)) {
                    $decoded = json_decode($docVal, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $docVal = $decoded;
                    }
                }

                // Count if array
                if (is_array($docVal) && count($docVal) > 0) {
                    $docStats[$key]++;
                }

                // OR if it's single file string
                elseif (is_string($docVal) && trim($docVal) !== '') {
                    $docStats[$key]++;
                }
            }
        }


        // ✅ Users With At Least One Document
        $usersWithDocs = array_reduce($filtered, function ($carry, $user) {

            foreach ($user['doc'] as $doc) {

                if (empty($doc)) continue;

                // Handle JSON string
                if (is_string($doc)) {
                    $decoded = json_decode($doc, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $doc = $decoded;
                    }
                }

                if (
                    (is_array($doc) && count($doc) > 0) ||
                    (is_string($doc) && trim($doc) !== '')
                ) {
                    return $carry + 1; // user has at least 1 doc
                }
            }

            return $carry;
        }, 0);
        //  $grouped = collect($data_awaited);
        // dd($data_awaited);

        $grouped = collect($data_awaited)
            ->groupBy(function ($item) {
                // dd($item['user']);
                return ($item['created_date']); // 00,01,02
                // dd($time);
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });

        // dd($grouped);

        // slot wise 0 se 23 tak ensure karna
        $hourlySlots = [];
        for ($i = 0; $i < 24; $i++) {
            $hourlySlots[$i] = [
                'hour' => $i,
                'count' => $grouped->firstWhere('hour', str_pad($i, 2, '0', STR_PAD_LEFT))['count'] ?? 0,
            ];
        }

        // dd($hourlySlots);

        $grouped_verified = collect($data_verified)
            ->groupBy(function ($item) {
                return $item['created_date']; // 00,01,02
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });
        // dd($grouped_verified);
        // slot wise 0 se 23 tak ensure karna
        $hourlySlotsverfied = [];
        for ($i = 0; $i < 24; $i++) {
            $startStr = str_pad($i, 2, '0', STR_PAD_LEFT);
            $endStr   = str_pad($i + 1, 2, '0', STR_PAD_LEFT);

            $key = "time_range_{$startStr}_{$endStr}";

            $hourlySlotsverfied[$key] = [
                'hour'  => $startStr,
                'count' => $grouped_verified->firstWhere('hour', $startStr)['count'] ?? 0,
            ];
        }

        $grouped_uncomplete = collect($data_users_uncomplete)
            ->groupBy(function ($item) {
                return $item['created_date']; // 00,01,02
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });
        // dd($item['created_date']);
        // slot wise 0 se 23 tak ensure karna
        $hourlySlotsuncomplete = [];
        for ($i = 0; $i < 24; $i++) {
            $startStr = str_pad($i, 2, '0', STR_PAD_LEFT);
            $endStr   = str_pad($i + 1, 2, '0', STR_PAD_LEFT);

            $key = "time_range_{$startStr}_{$endStr}";

            $hourlySlotsuncomplete[$key] = [
                'hour'  => $startStr,
                'count' => $grouped_uncomplete->firstWhere('hour', $startStr)['count'] ?? 0,
            ];
        }



        $totalUsers = count($filtered);
        // dd($totalUsers);
        $documentPercentage = $totalUsers > 0 ? round(($usersWithDocs / $totalUsers) * 100, 2) : 0;
        // dd($documentPercentage);

        $page = request()->get('page', 1);
        $perPage = 20;

        $filteredCollection = collect($filtered)->sortByDesc(function ($item) {
            return strtotime($item['created_at']);
        })->values();

        $paginatedData = new LengthAwarePaginator(
            $filteredCollection->forPage($page, $perPage)->values(),
            $filteredCollection->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query()
            ]
        );

        // dd($deviceCount);
        return view('admin.production.UserData', [
            'filtered_users' => $paginatedData,
            'doc_stats' => $docStats,
            'gender_breakdown' => $genderCount,
            'step2_completed' => $step2Complete,
            'device_count' => $deviceCount,
            'document_upload_percentage' => $documentPercentage,
            'verified_users' => $verified,
            'awaited_users' => $awaited,
            'pending' => $pending,
            'rejected' => $rejected,
            'hold' => $hold,
            'age_count' => $ageGroups,
            'time_range_data' => $allTimeData,
            'second_step_time_range_data' => $allTimeDataup,
            'pending_2nd_done' => $pending_2nd_done,
            'data_awaited_slots' => $hourlySlots,
            'data_verified' => $hourlySlotsverfied,
            'hourlySlotsuncomplete' => $hourlySlotsuncomplete,
            'filter' => [
                'start' => $startDate,
                'end' => $endDate,
                'user_filter' => $userFilter,
                'age_filter' => $ageFilter,
                'genderFilter' => $genderFilter,
                'reg_time_range' => $reg_time_range,
                'deviceFilter' => $deviceFilter
            ]
        ]);
    }


    public function inRange($value, $start, $end)
    {
        return ($value >= $start && $value < $end);
    }

    // $cityMap = \App\Models\City::pluck('name', 'id')->toArray();
    public function alluserdata(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $userFilter = $request->input('user_filter', 'all');
        $ageFilter = $request->input('age_filter', 'all');
        $genderFilter = $request->input('genderFilter', 'all');
        $deviceFilter = $request->input('deviceFilter', 'all');
        $reg_time_range = $request->input('reg_time_range', 'all');
        $reg_time_range_up = $request->input('reg_time_range_up', 'all');

        // dd($deviceFilter);

        // $response = Http::get('https://neighbrsnook.com/admin/api/get_members_all');
        // $members = $response->json()['data'];

        $members = $this->mergingdata();
        // $members = $members->json()['data'];
        // dd($members['device_data']);

        // dd(count($members));

       

        $filtered = [];
        $verified = $awaited = $step2Complete = $usersWithDocs = 0;
        $pending = 0;
        $rejected = 0;
        $hold = 0;


         $data_verified = [];
        $data_awaited = [];
        $pending_2nd_done = 0;
        $data_users_uncomplete = [];
        $docStats = ['aadhar' => 0, 'passport' => 0, 'voterid' => 0, 'driving_license' => 0, 'rent_docs' => 0, 'electricity_bill' => 0];
        $genderCount = ['male' => 0, 'female' => 0, 'trans' => 0, 'unknown' => 0];
        $deviceCount = ['android' => 0, 'ios' => 0];

        $aadhar = 0;

        $ageGroups = [
            'Below 20' => 0,
            '20-30' => 0,
            '30-40' => 0,
            '40-50' => 0,
            '50-60' => 0,
            '60-70' => 0,
            '70-80' => 0,
            '80-90' => 0
        ];

        $allTimeData = $allTimeDataup = [];
        for ($x = 0; $x < 24; $x++) {
            $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
            $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
            $key = "time_range_{$startStr}_{$endStr}";
            $allTimeData[$key] = [];
            $allTimeDataup[$key] = [];
        }
        $memeberscount = 0;
        foreach ($members as $item) {


            // if ((int)$item->city_id == 54 || (int)$item->city_id == 64) {
            //     continue;
            // }


            $createdDate = Carbon::parse($item->created_at);
            $hour = (float) $createdDate->format('G.i');
            $created = $createdDate->format('Y-m-d');
            $createdDateOnly = $createdDate->copy()->startOfDay();

            $updateDate = Carbon::parse($item->updated_at);
            $hourup = null;
            $matchedRangeup = null;

            // ✅ Only process updated time slot if different
            if (!$createdDate->isSameAs('Y-m-d H:i', $updateDate)) {
                $hourup = (float) $updateDate->format('G.i');
                for ($x = 0; $x < 24; $x++) {
                    if ($this->inRange($hourup, $x, $x + 1)) {
                        $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
                        $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
                        $matchedRangeup = "time_range_{$startStr}_{$endStr}";
                        break;
                    }
                }
            }

            if (!empty($startDate) && $createdDateOnly->lt(Carbon::parse($startDate)->startOfDay())) continue;
            if (!empty($endDate) && $createdDateOnly->gt(Carbon::parse($endDate)->endOfDay())) continue;

            $matchedRange = null;
            for ($x = 0; $x < 24; $x++) {
                if ($this->inRange($hour, $x, $x + 1)) {
                    $startStr = str_pad($x, 2, '0', STR_PAD_LEFT);
                    $endStr = str_pad($x + 1, 2, '0', STR_PAD_LEFT);
                    $matchedRange = "time_range_{$startStr}_{$endStr}";
                    break;
                }
            }

            // ✅ Time slot filter check
            if (!empty($reg_time_range) && $reg_time_range !== 'all' && $matchedRange !== $reg_time_range) continue;
            if (!empty($reg_time_range_up) && $reg_time_range_up !== 'all' && $matchedRangeup !== $reg_time_range_up) continue;

            // ✅ Gender filter
            $genderVal =  $item->gender;
                if ($genderFilter !== 'all' && $genderVal !== $genderFilter) {

                if (($genderFilter === 'male' && $genderVal !== 'male') ||
                    ($genderFilter === 'female' && $genderVal !== 'female') ||
                    ($genderFilter === 'trans' && $genderVal !== 'trans')
                ) {
                    continue;
                }
            }
            // dd($item->latestDevice->device_platform);
            $deval = $item->latestDevice->device_platform ?? 'N/A';
            // dd($deval);

            if ($deviceFilter !== 'all' && $deval !== $deviceFilter) {
                if (($deviceFilter === 'android' && $deval !== 'android') ||
                    ($deviceFilter === 'ios' && $deval !== 'ios')
                ) {
                    continue;
                }
            }

            // ✅ Age filter
            $age = !empty($item->dob) ? Carbon::parse($item->dob)->age : null;
            if ($ageFilter !== 'all' && !is_null($age)) {
                if (
                    ($ageFilter == 'below_20' && $age > 20) ||
                    ($ageFilter == '20_30' && ($age < 21 || $age > 30)) ||
                    ($ageFilter == '30_40' && ($age < 31 || $age > 40)) ||
                    ($ageFilter == '40_50' && ($age < 41 || $age > 50)) ||
                    ($ageFilter == '50_60' && ($age < 51 || $age > 60)) ||
                    ($ageFilter == '60_70' && ($age < 61 || $age > 70)) ||
                    ($ageFilter == '70_80' && ($age < 71 || $age > 80)) ||
                    ($ageFilter == '80_90' && ($age < 81 || $age > 90))
                ) continue;
            }

            // ✅ Step 2 Check
            // $isStep2Complete = (
            //     (
            //         $item->neighborhood_id !== null &&
            //         $item->country_id   !== null &&
            //         $item->state_id     !== null &&
            //         $item->city_id    !== null &&
            //         $item->pincode    !== null &&
            //         $item->gender      !== null
            //     )
            //     || !empty($item->aadhar)
            //     || !empty($item->voter_id)
            //     || !empty($item->driving_license)
            //     || !empty($item->rent_docs)
            //     || !empty($item->electricity_bill)
            // );
            $isStep2Complete = false;

            // if ($item->second_step == 1) {
            //     $isStep2Complete = true;
            // }
            $isStep2Complete = ($item->second_step == 1);
            // dd($isStep2Complete);


            // if ($userFilter === 'verified' && $item->verified != 1) continue;
            // if ($userFilter === 'awaited' && $item->unverified != 1) continue;
            // if ($userFilter === 'pending' && !($item->verified == 0 && $item->unverified == 0)) continue;
            // if ($userFilter === 'rejected' && $item->rejected != 1) continue;
            // if ($userFilter === 'hold' && $item->hold_status != 1) continue;
            // if ($userFilter === 'step2' && !$isStep2Complete) continue;

            // ✅ User filter
            if ($userFilter === 'verified' && (int)$item->verified !== 1) continue;
            if ($userFilter === 'awaited' && (int)$item->unverified !== 1) continue;
            if ($userFilter === 'pending' && !((int)$item->unverified === 0 && (int)$item->verified === 0)) continue;
            if ($userFilter === 'rejected' && (int)$item->rejected  !== 1) continue;
            if ($userFilter === 'hold' && (int)$item->hold_status  !== 1) continue;
            if ($userFilter === 'step2' && !$isStep2Complete) continue;
            if ($matchedRange) $allTimeData[$matchedRange][] = $hour;
            if ($matchedRangeup && $hourup !== null) $allTimeDataup[$matchedRangeup][] = $hourup;



            // $genderCount[$item->gender] = ($genderCount[$item->gender] ?? 0) + 1;
            switch ($genderVal) {

                case 'male':
                    $genderCount['male']++;
                    break;
                case 'female':
                    $genderCount['female']++;
                    break;
                case 'other':
                    $genderCount['trans']++;
                    break;
                default:
                    $genderCount['unknown']++;
            }


            switch ($deval) {
                case 'android':
                    $deviceCount['android']++;
                    break;
                case 'ios':
                    $deviceCount['ios']++;
                    break;
            }

            if (!is_null($age)) {
                if ($age <= 20) $ageGroups['Below 20']++;
                elseif ($age <= 30) $ageGroups['20-30']++;
                elseif ($age <= 40) $ageGroups['30-40']++;
                elseif ($age <= 50) $ageGroups['40-50']++;
                elseif ($age <= 60) $ageGroups['50-60']++;
                elseif ($age <= 70) $ageGroups['60-70']++;
                elseif ($age <= 80) $ageGroups['70-80']++;
                elseif ($age <= 90) $ageGroups['80-90']++;
            }


            if ((int)$item->verified === 1) $verified++;
            if ((int)$item->unverified === 1) $awaited++;
            if ((int)$item->unverified !== 1 && (int)$item->verified !== 1) $pending++;
            if ((int)$item->rejected === 1) $rejected++;
            if ((int)$item->hold_status === 1) $hold++;
            if ($isStep2Complete) $step2Complete++;




            $cityMap = \App\Models\City::pluck('name', 'id')->toArray();

            $created = Carbon::parse($item->created_at);
            $updated = Carbon::parse($item->updated_at);
            $diffInMinutes = $created->diffInMinutes($updated);
            $second_step_diff = $diffInMinutes == 0 ? 'N/A' : floor($diffInMinutes / 60) . ' hr ' . ($diffInMinutes % 60) . ' min';
            // dd($second_step_diff);

            // if (((int)$item['await_status'] !== 1 && (int)$item['verified'] !== 1) && $isStep2Complete) {
            //     $pending_2nd_done++;
            // }
            if ($item->aadhar != null) {
                $aadhar++;
            }

            if ((int)$item->unverified === 0 && (int)$item->verified === 0 && $isStep2Complete) {
                $pending_2nd_done++;
            }


            if ($item->unverified == 1) {
                $data_awaited[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_at)->format('H')
                ];
            }

            if ($item->verified == 1) {
                $data_verified[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_at)->format('H')
                ];
            }

            if (!$isStep2Complete) {
                // if ($item->verified == 0 && $item->unverified == 0 && !$isStep2Complete){
                $data_users_uncomplete[] = [
                    'user' => $item->name,
                    'created_date' => \Carbon\Carbon::parse($item->created_at)->format('H')
                ];
            }

            $filtered[] = [
                'sl_no' => count($filtered) + 1,
                'user_name' => $item->name,
                'verified' => $item->verified,
                'await_status' => $item->unverified,
                'pending' => $pending,
                'pending_2nd_done' => $pending_2nd_done,
                'rejected' => $rejected,
                'hold' => $hold,
                'created_at' => $item->created_at,
                'gender' => $item->gender,
                'state_id' => $item->state_id,
                'city_id' => $cityMap[$item->city_id] ?? 'N/A',
                'secodn_step_diff' => $second_step_diff,
                'step_2_complete' => $isStep2Complete,
                'device' => $deval,
                'data_awaited' => $data_awaited,
                'data_verified' => $data_verified,
                'data_users_uncomplete' => $data_users_uncomplete,
                'doc' => [
                    'aadhar' => $item->aadhar,
                    'passport' => $item->passport,
                    'voterid' => $item->voter_id,
                    'driving_license' => $item->driving_license,
                    'rent_docs' => $item->rent_docs,
                    'electricity_bill' => $item->electricity_bill
                ],
            ];
        }

        foreach ($filtered as $user) {
            foreach ($user['doc'] as $key => $docVal) {
                // dd(count($user['doc']));

                if (empty($docVal)) continue;

                if (is_string($docVal)) {
                    $decoded = json_decode($docVal, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $docVal = $decoded;
                    }
                }

                if (is_array($docVal) && count($docVal) > 0) {
                    $docStats[$key]++;
                } elseif (is_string($docVal) && trim($docVal) !== '') {
                    $docStats[$key]++;
                }
            }
        }


        $usersWithDocs = array_reduce($filtered, function ($carry, $user) {
            foreach ($user['doc'] as $doc) {

                if (empty($doc)) continue;

                // Decode JSON if needed
                if (is_string($doc)) {
                    $decoded = json_decode($doc, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $doc = $decoded;
                    }
                }

                if (
                    (is_array($doc) && count($doc) > 0) ||
                    (is_string($doc) && trim($doc) !== '')
                ) {
                    return $carry + 1;
                }
            }

            return $carry;
        }, 0);



        $grouped = collect($data_awaited)
            ->groupBy(function ($item) {
                return ($item['created_date']);
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });

        // slot wise 0 se 23 tak ensure karna
        $hourlySlots = [];
        for ($i = 0; $i < 24; $i++) {
            $startStr = str_pad($i, 2, '0', STR_PAD_LEFT);
            $endStr   = str_pad($i + 1, 2, '0', STR_PAD_LEFT);

            $key = "time_range_{$startStr}_{$endStr}";

            $hourlySlots[$key] = [
                'hour'  => $startStr,
                'count' => $grouped->firstWhere('hour', $startStr)['count'] ?? 0,
            ];
        }

        $grouped_verified = collect($data_verified)
            ->groupBy(function ($item) {
                return ($item['created_date']); // 00,01,02
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });

        // slot wise 0 se 23 tak ensure karna
        $hourlySlotsverfied = [];
        for ($i = 0; $i < 24; $i++) {
            $startStr = str_pad($i, 2, '0', STR_PAD_LEFT);
            $endStr   = str_pad($i + 1, 2, '0', STR_PAD_LEFT);

            $key = "time_range_{$startStr}_{$endStr}";

            $hourlySlotsverfied[$key] = [
                'hour'  => $startStr,
                'count' => $grouped_verified->firstWhere('hour', $startStr)['count'] ?? 0,
            ];
        }




        $grouped_uncomplete = collect($data_users_uncomplete)
            ->groupBy(function ($item) {
                return ($item['created_date']); // 00,01,02
            })
            ->map(function ($users, $hour) {
                return [
                    'hour' => $hour,
                    'count' => count($users),
                ];
            });

        // slot wise 0 se 23 tak ensure karna
        $hourlySlotsuncomplete = [];
        for ($i = 0; $i < 24; $i++) {
            $startStr = str_pad($i, 2, '0', STR_PAD_LEFT);
            $endStr   = str_pad($i + 1, 2, '0', STR_PAD_LEFT);

            $key = "time_range_{$startStr}_{$endStr}";

            $hourlySlotsuncomplete[$key] = [
                'hour'  => $startStr,
                'count' => $grouped_uncomplete->firstWhere('hour', $startStr)['count'] ?? 0,
            ];
        }

        // dd($hourlySlotsuncomplete);


        $totalUsers = count($filtered);
        
        $documentPercentage = $totalUsers > 0 ? round(($usersWithDocs / $totalUsers) * 100, 2) : 0;

        $page = request()->get('page', 1);
        $perPage = 20;

        $filteredCollection = collect($filtered)->sortByDesc('created_at')->values();

        $paginatedData = new LengthAwarePaginator(
            $filteredCollection->forPage($page, $perPage)->values(),
            $filteredCollection->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query()
            ]
        );


        return view('admin.production.AllUserData', [
            'total_users' => $totalUsers,
            'filtered_users' => $paginatedData,
            'doc_stats' => $docStats,
            'gender_breakdown' => $genderCount,
            'device_count' => $deviceCount,
            'step2_completed' => $step2Complete,
            'document_upload_percentage' => $documentPercentage,
            'verified_users' => $verified,
            'awaited_users' => $awaited,
            'pending' => $pending,
            'pending_2nd_done' => $pending_2nd_done,
            'rejected' => $rejected,
            'hold' => $hold,
            'age_count' => $ageGroups,
            'time_range_data' => $allTimeData,
            'second_step_time_range_data' => $allTimeDataup,
            'data_awaited_slots' => $hourlySlots,
            'data_verified' => $hourlySlotsverfied,
            'hourlySlotsuncomplete' => $hourlySlotsuncomplete,
            'filter' => [
                'start' => $startDate,
                'end' => $endDate,
                'user_filter' => $userFilter,
                'age_filter' => $ageFilter,
                'genderFilter' => $genderFilter,
                'reg_time_range' => $reg_time_range,
                'deviceFilter' => $deviceFilter
            ]
        ]);
        
    }




    // public function index(Request $request)
    // {

    //     $response = Http::get('https://neighbrsnook.com/admin/api/get_members_all');
    //     $members = $response->json()['data'];

    //     //    dd($members);

    //     $data = [];



    //     foreach ($members as $index => $item) {
    //         if ($item['stateid'] == 8) {
    //             $data[] = [
    //                 'sl_no' => $index + 1,
    //                 'user_name' => $item['firstname'] . ' ' . $item['lastname'],
    //                 'doc' => [
    //                     'passport' => $item['passport'],
    //                     'aadhar' => $item['aadhar'],
    //                     'voterid' => $item['voterid'],
    //                     'driving_license' => $item['driving_license'],
    //                     'rent_docs' => $item['rent_docs']
    //                 ],
    //                 'verified' => $item['verified'],
    //                 'await_status' => $item['await_status'],
    //                 'state_id' => $item['stateid'],
    //                 'city_id' => $item['cityname'],
    //                 'created_at' => $item['createddate'],
    //                 'gender' => $item['gender']  
    //                 //  if gender == 1 then male and gender == 2 female, getnbder 3 == trans if null then 
    //             ];
    //         }

    //         //  the above data gives 2nd step complete user

    //           if ($item['verified'] == 1) {
    //             $data[] = [
    //                 'sl_no' => $index + 1,
    //                 'user_name' => $item['firstname'] . ' ' . $item['lastname'],
    //                 'doc' => [
    //                     'passport' => $item['passport'],
    //                     'aadhar' => $item['aadhar'],
    //                     'voterid' => $item['voterid'],
    //                     'driving_license' => $item['driving_license'],
    //                     'rent_docs' => $item['rent_docs']
    //                 ],
    //                 'verified' => $item['verified'],
    //                 'await_status' => $item['await_status'],
    //                 'state_id' => $item['stateid'],
    //                 'city_id' => $item['cityname'],
    //                 'created_at' => $item['createddate']
    //             ];
    //         }

    //            //  the above data gives verifed users

    //               if ($item['verified'] == 1) {
    //             $data[] = [
    //                 'sl_no' => $index + 1,
    //                 'user_name' => $item['firstname'] . ' ' . $item['lastname'],
    //                 'doc' => [
    //                     'passport' => $item['passport'],
    //                     'aadhar' => $item['aadhar'],
    //                     'voterid' => $item['voterid'],
    //                     'driving_license' => $item['driving_license'],
    //                     'rent_docs' => $item['rent_docs']
    //                 ],
    //                 'verified' => $item['verified'],
    //                 'await_status' => $item['await_status'],
    //                 'state_id' => $item['stateid'],
    //                 'city_id' => $item['cityname'],
    //                 'created_at' => $item['createddate']
    //             ];
    //         }

    //            //  the above data gives verifed users
    //     }


    //     return response()->json($data);



    //     return view('admin.production.UserData', $data);
    // }
    
}
