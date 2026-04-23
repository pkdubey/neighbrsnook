<?php

namespace App\Jobs;

use App\Services\TransactionPushNotiService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class SendTransactionNotiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $firebaseToken;
    protected string $title;
    protected int $transaction_id;
    protected int $noti_id;
    protected string $type;
    protected string $body;
    protected int $userId;
    protected int $OwnerId;
    protected string $OwnerName;
    protected string $OwnerPic;

    public function __construct($firebaseToken, $title, $transaction_id, $noti_id, $type, $body, $userId, $OwnerId, $OwnerName, $OwnerPic)
    {
        $this->firebaseToken = $firebaseToken;
        $this->title = $title;
        $this->transaction_id = (int) $transaction_id;
        $this->noti_id = (int) $noti_id;
        $this->type = (string) $type;
        $this->body = $body;
        $this->userId = isset($userId) ? (int) $userId : 0;
        $this->OwnerId = isset($OwnerId) ? (int) $OwnerId : 0;
        $this->OwnerName = (string) $OwnerName;
        $this->OwnerPic = (string) $OwnerPic;
    }


    public function handle(): void
    {
        try {
            $pushService = new TransactionPushNotiService();

            $pushService->send(
                $this->firebaseToken,
                $this->title,
                $this->body,
                $this->transaction_id,
                $this->noti_id,
                $this->type,
                $this->userId,
                $this->OwnerId,
                $this->OwnerName,
                $this->OwnerPic
            );

            \Log::info('Push sent via job', [
                'userId' => $this->userId,
                'noti_id' => $this->noti_id,
                'transaction_id' => $this->transaction_id,
                'type' => $this->type,
                'user_id' => $this->userId,
                'OwnerId' => $this->OwnerId,
                'OwnerName' => $this->OwnerName,
                'OwnerPic' => $this->OwnerPic
            ]);
        } catch (\Throwable $e) {
            \Log::error('Push failed in SendTransactionNotiJob', [
                'noti_id' => $this->noti_id,
                'transaction_id' => $this->transaction_id,
                'type' => $this->type,
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
                'OwnerId' => $this->OwnerId,
                'OwnerName' => $this->OwnerName,
                'OwnerPic' => $this->OwnerPic
            ]);
        }
    }
}
