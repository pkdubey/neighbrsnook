<?php

namespace App\Jobs;

use App\Models\Admin;
use App\Models\User;
use App\Services\WhatsAppRegService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class SendRegistrationWAJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $name;
    protected string $phone_no;
    protected string $waTemplate;

    /**
     * Create a new job instance.
     */
    public function __construct($name, $phone_no, $waTemplate)
    {
        $this->name = $name;
        $this->phone_no = $phone_no;
        $this->waTemplate = $waTemplate;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // $WhatsAppRegService = new WhatsAppRegService();
        // $WhatsAppRegService->sendWhatsAppMessage($this->name, $this->phone_no, $this->waTemplate);
        Log::info('SendRegistrationWAJob started', [
            'name' => $this->name,
            'phone' => $this->phone_no,
            'template' => $this->waTemplate,
            'executed_at' => now()->toDateTimeString(),
        ]);
    }
}
