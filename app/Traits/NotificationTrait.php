<?php

namespace App\Traits;

use App\Models\User;
use App\Models\Notification;
use App\Models\NearbyNeighborhood;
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
use App\Services\TransactionPushNotiService;
use App\Jobs\SendTransactionNotiJob;

trait NotificationTrait
{
    public function createAreaBasedNotifications($modelInstance, $templateTitle)
    {

        $user = Auth::user();
        $host = request()->getSchemeAndHttpHost();
        // dd($user);
        $neighborhoodId = $user->neighborhood_id ?? null;
        $creatorId = $modelInstance->user_id ?? $modelInstance->from_user_id ?? $modelInstance->seller_id ??  $modelInstance->buyer_id ?? null;
        // dd([
        //     'class' => get_class($modelInstance),
        //     'modelType' => class_basename($modelInstance),
        //     'data' => $modelInstance
        // ]);
        if (!$neighborhoodId || !$creatorId) {
            return;
        }


        $template = NotificationTemplate::where('status', 1)
            ->where('title', $templateTitle)
            ->first();
        if (!$template) {
            return;
        }

        // dd($template);
        // if (!$template) {
        //     \Log::error("Notification template not found for title: " . $templateTitle);
        //     return;
        // }

        $replacements = [
            '$user_name' => $user->name ?: $user->first_name . ' ' . $user->last_name ?? 'Someone',
            '$neighborhood' => $user->neighborhood->name ?? '',
            '$business_name' => $modelInstance->business_name ?? $modelInstance->business->name ?? '',
            '$group_name' => $modelInstance->name ?? $modelInstance->group->name ?? '',
            '$event_name' => $modelInstance->title ?? $modelInstance->event->title ?? '',
            '$Event_name' => $modelInstance->title ?? $modelInstance->event->title ?? '',
            '$poll_name' => $modelInstance->poll_name ?? $modelInstance->poll->title ?? $modelInstance->title ?? '',
            '$username' =>  $user->name ?: $user->first_name . ' ' . $user->last_name ?? 'Someone',
            '$groupname' => $modelInstance->name ?? '',
            '$businessname' => $modelInstance->business_name ?? '',

        ];

        // dd($replacements);
        $parsedMessage = $template->message;
        $parsedTitle = $template->title;

        foreach ($replacements as $key => $val) {
            $parsedMessage = str_replace($key, $val, $parsedMessage);
            $parsedTitle = str_replace($key, $val, $parsedTitle);
        }

        $modelType = class_basename($modelInstance);

        $transactionId = 0;
        $OwnerId = 0;

        $OwnerPic = "";

        $OwnerName = "";

        // dd($modelType);
        if ($modelType === 'Comment') {
            $post = Post::find($modelInstance->post_id);

            // dd($transactionId);
            if ($post && $post->user_id != $creatorId) {
                $userIds = [$post->user_id];
                $neighborhoodId = $post->neighborhood_id;
                $transactionId = $post->id;

                // dd($transactionId);
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'PostInteraction') {

            $post = Post::find($modelInstance->post_id);


            if ($post && $post->user_id != $creatorId) {
                //  dd($post);
                $transactionId = $post->id;
                $userIds = [$post->user_id];
                $neighborhoodId = $post->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'PostEmoji') {


            $post = Post::find($modelInstance->post_id);
            $transactionId = $post->id;
            if ($post && $post->user_id != $creatorId) {
                $userIds = [$post->user_id];
                $neighborhoodId = $post->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'EventLike') {


            $event = Event::find($modelInstance->event_id);
            $transactionId = $event->id;
            if ($event && $event->user_id != $creatorId) {
                $userIds = [$event->user_id];
                $neighborhoodId = $event->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'EventComment') {
            $event = Event::find($modelInstance->event_id);
            $transactionId = $event->id;
            if ($event && $event->user_id != $creatorId) {
                $userIds = [$event->user_id];
                $neighborhoodId = $event->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'EventJoin' && $templateTitle == 'Event Attendance') {
            $event = Event::find($modelInstance->event_id ?? null);
            $transactionId = $event->id;

            if ($event) {
                $userIds = [$event->user_id];
                $neighborhoodId = $event->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'EventJoin' && $templateTitle == 'Event Attendance Update') {
            $event = Event::find($modelInstance->event_id ?? null);
            $transactionId = $event->id;

            if ($event) {
                $userIds = [$event->user_id];
                $neighborhoodId = $event->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'Event' && $templateTitle == 'Event Delete') {
            $event = Event::find($modelInstance->id ?? null);
            $transactionId = $event->id;

            if ($event) {
                $joinUserIds = EventJoin::where('event_id', $event->id)
                    ->where('user_id', '!=', $event->user_id)
                    ->pluck('user_id')
                    ->unique()
                    ->toArray();

                $userIds = $joinUserIds;

                $neighborhoodId = $event->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'GroupUser') {

            $group = Group::find($modelInstance->group_id ?? null);

            if ($group) {
                $transactionId = $group->id;

                if ($templateTitle == "Group joining request - Approved") {

                    $userIds = [$modelInstance->user_id];
                    // dd($userIds);
                } elseif ($templateTitle == 'Group Joined') {
                    foreach ($group->members as $member) {
                        $userIds = [$member->user_id];
                    }
                } else {
                    $userIds = [$group->user_id];
                }
                $neighborhoodId = $group->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'Group' && $templateTitle == 'Group Deleted') {
            $group = Group::with('members')->find($modelInstance->id);
            $transactionId = $group->id;
            if ($group) {
                foreach ($group->members as $member) {
                    $userIds[] = $member->user_id;
                }

                $neighborhoodId = $group->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'GroupChat' && $templateTitle == 'Group Chat') {
            $group = Group::with('members')->find($modelInstance->group_id);

            if ($group) {
                $transactionId = $group->id;
                foreach ($group->members as $member) {
                    if ($member->user_id !== $modelInstance->user_id) {
                        $userIds[] = $member->user_id;
                    }
                }

                $neighborhoodId = $group->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'GroupUser' && $templateTitle == '$user_name has left the group $group_name') {
            $group = Group::with('members')->find($modelInstance->group_id);
            $transactionId = $group->id;
            if ($group) {
                foreach ($group->members as $member) {
                    if ($member->user_id !== $modelInstance->user_id) {
                        $userIds[] = $member->user_id;
                        // dd($userIds);
                    }
                }

                $neighborhoodId = $group->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'DirectMessage') {
            $dm = DirectMessage::find($modelInstance->id);
            $transactionId = $dm->id;
            if ($dm) {
                $userIds = [$dm->to_user_id];
                $OwnerId  = $dm->from_user_id;
                $Owneruser = User::find($OwnerId);
                $OwnerName = $Owneruser->name;
                $OwnerPic =   $host . '/storage/' . ltrim($Owneruser->userpic, '/');
            } else {
                $userIds = [];
            }
        } else if ($modelType === 'BusinessRating') {
            $br = BusinessRating::find($modelInstance->id);
            $b_id = $modelInstance->business_id;
            $transactionId = $b_id;

            $biz = Business::find($b_id);

            if ($br) {
                $userIds = [$biz->user_id];
                //   dd($userIds);

            } else {
                $userIds = [];
            }
        } else if ($modelType === 'BusinessReview') {
            $br = BusinessReview::find($modelInstance->id);
            $b_id = $modelInstance->business_id;

            $biz = Business::find($b_id);
            $transactionId = $b_id;
            if ($br) {
                $userIds = [$biz->user_id];
                //   dd($userIds);

            } else {
                $userIds = [];
            }
        } else if ($modelType === 'MarketplaceProductChat') {

            $chat = MarketplaceProductChat::with('product')->find($modelInstance->id);
            // dd($chat);
            // Use relationship to get neighborhood_id
            $transactionId = $chat->product->id;
            $neighborhoodId = $chat->product->neighborhood_id;

            // Notify the opposite party
            if ($chat->sent_by === 'buyer') {
                $userIds = [$chat->seller_id]; // Notify seller
                $OwnerId  = $chat->buyer_id;
                $Owneruser = User::find($OwnerId);
                $OwnerName = $Owneruser->name;
                $OwnerPic =   $host . '/storage/' . ltrim($Owneruser->userpic, '/');

                // dd($userIds);
            } else {
                $userIds = [$chat->buyer_id]; // Notify buyer
                $OwnerId  = $chat->seller_id;
                $Owneruser = User::find($OwnerId);
                $OwnerName = $Owneruser->name;
                $OwnerPic =   $host . '/storage/' . ltrim($Owneruser->userpic, '/');
                // dd($userIds);
            }
        } else if ($modelType === 'PollVote') {
            $poll = Poll::find($modelInstance->poll_id ?? null);
            // dd($poll);
            $transactionId = $poll->id;
            if ($poll && $poll->user_id != $creatorId) {
                $userIds = [$poll->user_id]; // Sirf poll creator ko notify करो
                $neighborhoodId = $poll->neighborhood_id;
            } else {
                $userIds = [];
            }
        } else {
            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
            $nearbyNeighborhoodIds[] = $user->neighborhood_id;
            $nearbyNeighborhoodIds[] = $neighborhoodId;
            $nearbyNeighborhoodIds = array_unique($nearbyNeighborhoodIds);
            // dd($nearbyNeighborhoodIds);
            $transactionId = $modelInstance->id;
            $userIds = User::whereIn('neighborhood_id', $nearbyNeighborhoodIds)
                ->where('id', '!=', $creatorId)
                ->where('verified', 1)
                ->pluck('id')
                ->toArray();
        }

        $moduleMap = [
            'Post' => ['Post', 'Comment', 'PostInteraction', 'PostEmoji'],
            'Event' => ['Event', 'EventLike', 'EventComment', 'EventJoin'],
            'Group' => ['Group', 'GroupUser'],
            'Business' => ['Business', 'BusinessRating', 'BusinessReview'],
            'DirectMessage' => ['DirectMessage'],
            'Poll' => ['Poll', 'PollVote'],
            'MarketProduct' => ['MarketProduct'],
            'MarketplaceProductChat' => ['MarketplaceProductChat'],
            'GroupChat' => ['GroupChat'],
        ];



        $realType = method_exists($modelInstance, 'getNotificationType')
            ? $modelInstance->getNotificationType()
            : class_basename($modelInstance);

        $parentModule = null;
        foreach ($moduleMap as $moduleName => $modelTypes) {
            if (in_array($realType, $modelTypes)) {
                $parentModule = $moduleName;
                break;
            }
        }

        // dd($userIds);

        foreach ($userIds as $userId) {
            if ($parentModule) {
                $isHidden = HiddenNotification::where('user_id', $userId)
                    ->where('notifiable_type', $parentModule)
                    ->exists();

                if ($isHidden) {
                    continue;
                }
            }

            $noti = Notification::create([
                'transaction_id' => $transactionId,
                'transaction_type' => $realType,
                'user_id' => $userId,
                'neighborhood_id' => $neighborhoodId,
                'title' => $parsedTitle,
                'message' => $parsedMessage,
            ]);


            \Log::info('Before db Noti', [
                'noti' => $noti,
            ]);


            // 🎯 Decide if this notification is targeted or broadcast
            $isTargeted = in_array($realType, [
                'Comment',
                'PostInteraction',
                'PostEmoji',
                'EventLike',
                'EventComment',
                'EventJoin',
                'GroupUser',
                'GroupChat',
                'DirectMessage',
                'BusinessRating',
                'BusinessReview',
                'PollVote',
                'MarketplaceProductChat',
            ]);

            if ($isTargeted) {
                // 🔥 Direct user notification — NO neighborhood filter
                $userModel = User::select('id', 'firebase_token')
                    ->where('id', $userId)
                    ->first();
            } else {
                // 📢 Broadcast notification — neighborhood + nearby filter
                $allowedNeighborhoodIds = $user->nearbyNeighborhoods
                    ->pluck('neighborhood_id')
                    ->push($user->neighborhood_id)
                    ->unique()
                    ->values()
                    ->toArray();

                $userModel = User::select('id', 'firebase_token', 'neighborhood_id')
                    ->where('id', $userId)
                    ->where('verified', 1)
                    ->whereIn('neighborhood_id', $allowedNeighborhoodIds)
                    ->first();
            }



            // // Same logic as poll/filter — relation based
            // if (!empty($neighborhoodId)) {
            //     // Sirf current neighbourhood
            //     $allowedNeighborhoodIds = [$neighborhoodId];
            // } else {
            //     // User ke neighbourhood + nearby neighbourhoods
            //     $allowedNeighborhoodIds = $user->nearbyNeighborhoods
            //         ->pluck('neighborhood_id')
            //         ->push($user->neighborhood_id)
            //         ->unique()
            //         ->values()
            //         ->toArray();

            //         // dd($allowedNeighborhoodIds);
            // }



            // $userModel = User::select('id', 'firebase_token', 'neighborhood_id')
            //     ->where('id', $userId)
            //     ->whereIn('neighborhood_id', $allowedNeighborhoodIds)
            //     ->first();

            //   dd($userModel);
            if ($userModel && !empty($userModel->firebase_token)) {
                \Log::info('Before dispatch', [
                    'user_id' => $userId,
                    'token' => $userModel->firebase_token,
                ]);

                SendTransactionNotiJob::dispatch(
                    $userModel->firebase_token,
                    $parsedTitle,
                    $transactionId,
                    $noti->id,
                    $parentModule ?? $realType,
                    $parsedMessage,
                    $userId,
                    $OwnerId ?? 0,
                    $OwnerName ?? '',
                    $OwnerPic ?? ''
                )->delay(now()->addSeconds(15));

                \Log::info('After dispatch', [
                    'user_id' => $userId,
                ]);
            }


            //            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods
            //     ->pluck('neighborhood_id')
            //     ->toArray();

            // $nearbyNeighborhoodIds[] = $user->neighborhood_id;
            // $nearbyNeighborhoodIds[] = $neighborhoodId;

            // $nearbyNeighborhoodIds = array_unique(array_filter($nearbyNeighborhoodIds));

            // // dd($nearbyNeighborhoodIds);

            // $userModel = User::select('id', 'firebase_token', 'neighborhood_id')
            //     ->where('id', $userId)
            //     ->whereIn('neighborhood_id', $nearbyNeighborhoodIds)
            //     ->first();

            // // 🔥 PUSH — yahin send hoga
            // $userModel = User::find($userId);

            // if ($userModel && !empty($userModel->firebase_token)) {
            //     \Log::info('Before dispatch', [
            //         'user_id' => $userId,
            //         'token' => $userModel->firebase_token,
            //     ]);

            //     SendTransactionNotiJob::dispatch(
            //         $userModel->firebase_token,
            //         $parsedTitle,
            //         $transactionId,
            //         $noti->id,
            //         $parentModule ?? $realType,
            //         $parsedMessage,
            //         $userId,
            //         $OwnerId,
            //         $OwnerName,
            //     $OwnerPic
            //   )->delay(now()->addSeconds(15));

            //     \Log::info('After dispatch', [
            //         'user_id' => $userId,
            //     ]);
            // }

            // dd($noti);
        }
    }
}
