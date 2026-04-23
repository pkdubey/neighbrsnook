<?php

namespace App\Jobs;

use App\Models\Admin;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;

class SendRegistrationMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $email;
    protected string $subject;
    protected string $msg;

    /**
     * Create a new job instance.
     */
    public function __construct($email, $subject, $msg)
    {
        $this->email = $email;
        $this->subject = $subject;
        $this->msg = $msg;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $mailService = new MailService();
        $mailService->mail($this->email, $this->subject, $this->msg);
    }
}
