<?php

namespace App\Traits;

use App\Models\User;
use App\Models\Notification;
use App\Models\DefaultNearbyNeighborhood;
use Illuminate\Support\Facades\Auth;
use App\Models\NotificationTemplate;
use App\Models\Post;
use App\Models\Event;
use App\Models\EventJoin;
use App\Models\Group;
use App\Models\DirectMessage;
use App\Models\Business;
use App\Models\BusinessRating;
use App\Models\BusinessReview;
use App\Models\HiddenNotification;
use App\Models\MarketplaceProductChat;
use App\Models\MarketplaceProduct;
use App\Models\Poll;
use App\Models\UserEmailNotification;
use App\Models\EmailNotification;
use App\Models\Neighborhood;


trait EmailNotificationTrait
{
    public function createEmailBasedNotifications($modelInstance, $transaction_name)
    {

        $user_id = Auth::user()->id ?? null;
        if ($user_id == null) {
            $user_id = $modelInstance->user_id;
            $sender_id = $user_id;
        }
        $sender = User::find($user_id);

        $user = User::find($user_id);
        $neighborhoodId = $user->neighborhood_id ?? null;
        $neighbourhoodIds = [];
        $neighbourhoodIds[] = $neighborhoodId;
        $neighbor = Neighborhood::with('defaultNearbyNeighborhoods')->find($neighborhoodId);
        $denearbys = $neighbor->defaultNearbyNeighborhoods;
        // dd($denearbys);

        foreach ($denearbys as $dby) {
            $neighbourhoodIds[] = $dby->default_nearby_neighborhood_id;
        }

        $users = User::whereIn('neighborhood_id', $neighbourhoodIds)
            ->where('id', '!=', $user_id)
            ->with('defaultSettings')
            ->get();

        $users_busi = [];

        foreach ($users as $user) {
            $setting = $user->defaultSettings;
            if (
                $setting &&
                $setting->business_module_email_notification == true &&
                !$sender->hasBlocked($user) &&
                !$user->hasBlocked($sender)
            ) {
                $users_busi[] = $user->id;
            }
        }
        // dd($users_busi);




        $noti = EmailNotification::where('transaction_name', $transaction_name)->first();

        if ($transaction_name == "Business Approved") {
            $replacements = [
                '$business_name' => $modelInstance->name,
                'user_name' => $user->name,
            ];
            $parsedMessage = $noti->message;
            $parsedSubject = $noti->subject;
            foreach ($replacements as $key => $val) {
                $parsedMessage = str_replace($key, $val, $parsedMessage);
                $parsedSubject = str_replace($key, $val, $parsedSubject);
            }
            UserEmailNotification::create([
                'user_id' => $user_id,
                'transaction_name' => $transaction_name,
                'subject' => $noti->subject,
                'message' => $parsedMessage,
            ]);
        } elseif ($transaction_name == "Business Created") {
            foreach ($users_busi as $user_id) {
                $user = User::find($user_id);
                $replacements = [
                    '$business_name' => $modelInstance->name,
                    '$user_name' => $user->name,
                    '$usernames' => $user->name,
                ];
                $parsedMessage = $noti->message;
                $parsedSubject = $noti->subject;
                foreach ($replacements as $key => $val) {
                    $parsedMessage = str_replace($key, $val, $parsedMessage);
                    $parsedSubject = str_replace($key, $val, $parsedSubject);
                }
                $user = User::find($user_id);
                UserEmailNotification::create([
                    'user_id' => $user->id,
                    'transaction_name' => $transaction_name,
                    'subject' => $parsedSubject,
                    'message' => $parsedMessage,
                ]);
            }
        } elseif ($transaction_name == "Business Updated") {
           $replacements = [
                '$business_name' => $modelInstance->name,
                'user_name' => $user->name,
            ];
            $parsedMessage = $noti->message;
            $parsedSubject = $noti->subject;
            foreach ($replacements as $key => $val) {
                $parsedMessage = str_replace($key, $val, $parsedMessage);
                $parsedSubject = str_replace($key, $val, $parsedSubject);
            }
            UserEmailNotification::create([
                'user_id' => $user_id,
                'transaction_name' => $transaction_name,
                'subject' => $noti->subject,
                'message' => $parsedMessage,
            ]);
        }
    }
}
