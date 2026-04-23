<?php

if (!function_exists('convertNullToEmpty')) {
    function convertNullToEmpty($array) {
        array_walk_recursive($array, function (&$value) {
            if (is_null($value)) {
                $value = "";
            }
        });
        return $array;
    }
}

if (!function_exists('datetime_to_elapsed')) {
    function datetime_to_elapsed($datetimeStr)
    {
        if (!$datetimeStr) return null;

        $now  = \Carbon\Carbon::now();
        $time = \Carbon\Carbon::parse($datetimeStr);

        $seconds = $time->diffInSeconds($now);

        // 🔹 0–59 seconds → always "now"
        if ($seconds < 60) {
            return 'now';
        }

        // 🔹 1 minute+ → normal Carbon output
        return $time->diffForHumans([
            'short'  => true,
            'parts'  => 1,
            'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
        ]);
    }
}



// if (!function_exists('datetime_to_elapsed')) {
//     function datetime_to_elapsed($datetimeStr)
//     {
//         $datetime = new \DateTime($datetimeStr);
//         $now = new \DateTime();

//         // Calculate the time difference
//         $diff = $now->diff($datetime);

//         if ($diff->days >= 365) {
//             $years = floor($diff->days / 365);
//             return $years . ($years > 1 ? ' years' : ' year');
//         }

//         if ($diff->days >= 30) {
//             $months = floor($diff->days / 30);
//             return $months . ($months > 1 ? ' months' : ' month');
//         }

//         if ($diff->days > 0) {
//             return $diff->format('%ad');
//         }

//         if ($diff->h > 0) {
//             return $diff->format('%hh');
//         }

//         if ($diff->i > 0) {
//             return $diff->format('%im');
//         }

//         return 'Now';
//     }
// }

