<?php

namespace App\Services;
use Illuminate\Support\Facades\Log;
class WhatsAppAwaitService
{
    public function sendWhatsAppMessage($name, $number, $template, $msg, $title)
    {
        $accessToken   = 'EAATp9YsT5QwBO3m7ZBZCAxylY9t5l6xCxESTxfBq0JF5L7Wwzkfb4K1ZB4zZByodEgwRqFCp8KyRnWMC2fcs1VPhqwY1RbM7npZA6wPHSD4F4mGF3r4EthQvdNUpRKwDPbPI9eaXcOjef75j0LBCf8JLegWegTLNUUW9BDbXjxa5ZCQ7EnvKlOFRlb9ZAtwJQAqDgZDZD';
        $phoneNumberId = '543346142206698';

        $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => '+' . preg_replace('/\D/', '', $number),
            "type" => "template",
            "template" => [
                "name" => $template,
                "language" => ["code" => "en"],
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            ["type" => "text", "text" => $name],
                             ["type" => "text", "text" => $msg],
                        ]
                    ]
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer $accessToken",
                "Content-Type: application/json"
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        // ❌ ERROR / FAILED
        if ($error || $httpCode >= 400) {
            Log::error('❌ WhatsApp message failed', [
                'name'       => $name,
                'number'     => $number,
                'template'   => $template,
                'http_code'  => $httpCode,
                'curl_error' => $error,
                'response'  => $response,
            ]);

            return [
                'status' => 'failed',
                'http_code' => $httpCode,
            ];
        }

        // ✅ SUCCESS
        Log::info('✅ WhatsApp message sent', [
            'name'     => $name,
            'number'   => $number,
            'template' => $template,
            'response' => $response,
        ]);

        return [
            'status' => 'sent',
            'http_code' => $httpCode,
        ];
    }
}
