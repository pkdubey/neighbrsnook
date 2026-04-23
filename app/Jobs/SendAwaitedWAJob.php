<?php

namespace App\Jobs;

use App\Services\WhatsAppAwaitService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class SendAwaitedWAJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $name;
    protected string $phone_no;
    protected string $template;
    protected string $msg;
    protected string $title;

    /**
     * Create a new job instance.
     */
    public function __construct($name, $phone_no, $template, $msg, $title)
    {
        $this->name = $name;
        $this->phone_no = $phone_no;
        $this->template = $template;
        $this->msg = $msg;
        $this->title = $title;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $WhatsAppAwaitService = new WhatsAppAwaitService();
        $WhatsAppAwaitService->sendWhatsAppMessage($this->name, $this->phone_no, $this->template, $this->msg, $this->title);
    }
}
