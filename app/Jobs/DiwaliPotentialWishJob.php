<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DiwaliPotentialWishJob implements ShouldQueue
{
    use Queueable;

    protected $data;

    /**
     * Create a new job instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $number = $this->data['phoneno'];
        $name   = $this->data['name'];

        $accessToken   = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
        $phoneNumberId = '543346142206698';

        $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => '+' . preg_replace('/\D/', '', $number),
            "type" => "template",
            "template" => [
                "name" => "wishes_diwali_potential_5", 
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
            \Log::error("WhatsApp message failed to {$name} ({$number}): " . $err);
        } else {
            \Log::info("WhatsApp message sent to {$name} ({$number}): " . $response);
        }
    }
}
