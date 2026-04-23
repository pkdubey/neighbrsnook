<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Models\FirebaseData;

class TransactionPushNotiService
{
    public function send($firebaseToken, $title, $body, $transaction_id, $noti_id, $type, $userId, $OwnerId, $OwnerName, $OwnerPic)
    {
        try {
            $firebase = (new Factory)->withServiceAccount([
                "type" => "service_account",
                "project_id" => "neighbrsnook-20eef",
                "private_key_id" => "025340926f84c3b9ad034464ed55c1c54bd277ec",
                "private_key" => "-----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQCSMCZwFvZ06vmH\nHs4jSKlDDUwgxTsCDGDRetkm66RnVAQzgpvzohxNVERt8yivTRxWLLs/Gd2vtL66\npuiHzbxaSaJfxKgHtlwkayqv73H5cKeCGHaBRXxztu1SoZLo7NoPfKXMjGVyPFzm\nik9bW+sevxlVj0/ypBT+wonSN2KtxxUUrjQ2Nz5161N2MmuXnL8fJX8G8gqBLj+9\nHY4zpFWBp09Cvf2mvTW0QthIL8TAY8gn9iS661Mr8Habi/QBYXkOWuGrVSBD6Rci\njka+Qk+hFoztMgSTpPxZwb5cNPWjrc+fmwKqGOj50Zlwa3mHtLBg2CbTsVbsEvAL\nUo/Tt3TPAgMBAAECggEAOcdTIeFJhptqhTetNK/eylQinx8k++HFkHX0BtiC0Z4Y\nzP0Vw1zyv7OLGkPNdD/Pb9XdKgsAnhYbfi1C4Y30oGDTDvPsj6PJVlGO/Rtv2i1m\n31no2J4MmrWVph+bL3mRlCZpZ2ekHtrxwuKui8bQLoZMLo9mg1nLvIdKLq5aT6Ez\nW1OKymeMzfb795fE9JuI0pZQ5Y7SRhL92OhCzWQG/+gFRXLPBw50CZOMLJeyHXlu\nkoF8GIwV8wmCxjROeURkLt6jnXT+u4TnmM0Szk3kCL8sRLVaOtoxcVoR3kvtYa76\nzmyWyQjSrbCGzgqQDv8m1tPq073MBapGXoeBNPGURQKBgQDHbm/bOMUaTqqfwrjb\nChY+SGzqrGXLI9Dg78NblfdbPPi71uObXW65M5of56LeNOyFhCbd8m+jro0BYQh4\nEBct+GNjqhOZgKpGpGCWCWhkbLAKf7ponWHyR8apXx1Lw1QroF1gmvcjGbMK8kIa\ni+WbHx4LQmLMgiac1CH6w3e78wKBgQC7p31lfOV9uYqPVcPKxWj/ZGK6pwReqndM\nugyh1c8hUUmr4e/a/xBmKAVGKQ6zIXAxf4DMPabdhQiX77EiCgT0AdTbS+wtk464\nFZFhlms7uM3HcDasExPAC2S8gCadeMpN71g6CXuLh59+O/hW44EG6plVWmtMWPhy\nTNwnDxCmtQKBgQCpVrzkCHBUxjdbMJyGYSpB+H2DRp+oveC/HtdjDRPcBQmvdegO\nJGfAGnDkZmuFAqtTM8NM8m6ZLb3NTfdC+2azQhYiqme6D+aF1U2uGI7rtt5EC/Dc\no8ZnU0r8xia6DkGKScEAJpVy2H+O6+X1ZJSyAtof9V6vCFSBFh9ELnWcwQKBgF/6\nmrh92SMk8ym8xBfCQKHfxl+RbTq+Faa4wh1ELlzsJrIzLWrlao3Vil0IQux7/dZT\nUJ0mK2LB2FNd1UuDtGTZSvWfL31gK28cGO/A77fsHdQUIOKCH2fqa+u94AJK9a5G\n7OlCUF5dT8ZRBgPq+OOAukxdouO53dkYVsHjgrDBAoGAJdK+6S1UIY5/m4sMnk6E\nkgsEx6lF8CVr5TqvrfCg//+ueNrcrEpdnGbRigyNg04ZQxuXTqHD8vRomiIlHKdN\nrL1rqOUU19Az4+kJzIsA9v6IdD/nFQx9RaWMKq0AALQgNyPHjwWSBEPWNpK34Jwl\n7g5vQeXOFMNQzZAxauR+Ykg=\n-----END PRIVATE KEY-----\n",
                "client_email" => 'firebase-adminsdk-d1c9j@neighbrsnook-20eef.iam.gserviceaccount.com',
                "client_id" => '109972929782826464425',
                "auth_uri" => "https://accounts.google.com/o/oauth2/auth",
                "token_uri" => 'https://oauth2.googleapis.com/token',
                "auth_provider_x509_cert_url" => "https://www.googleapis.com/oauth2/v1/certs",
                "client_x509_cert_url" => 'https://www.googleapis.com/robot/v1/metadata/x509/firebase-adminsdk-d1c9j%40neighbrsnook-20eef.iam.gserviceaccount.com',
                "universe_domain" => "googleapis.com"
            ]);

            $messaging = $firebase->createMessaging();

            $message = CloudMessage::withTarget('token', $firebaseToken)
                ->withNotification(Notification::create($title, $body))
                ->withData([
                    'transaction_id' => (int) $transaction_id,
                    'noti_id'        => (int) $noti_id,
                    'userId'        => (int) $userId,
                    'OwnerId'        => (int) $OwnerId,
                    'type'           => (string) $type,
                    'OwnerName'  => (string) $OwnerName,
                    'OwnerPic'  => (string) $OwnerPic,
                ]);

            $response = $messaging->send($message);

            \Log::info('Push sent successfully', [
                'noti_id' => $noti_id,
                'transaction_id' => $transaction_id,
                'type' => $type,
            ]);

            FirebaseData::create([
                'user_id' => (int) $userId,
                'status' => "success",
                'module' => 'Transaction',
                'transaction_id' => (int) $transaction_id,
                'type' => (string) $type,

            ]);

            return $response;
        } catch (\Throwable $e) {
            \Log::error('Firebase Push Error', [
                'noti_id' => $noti_id,
                'transaction_id' => $transaction_id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            FirebaseData::create([
                'user_id' =>  (int) $userId,
                'status' => "failed",
                'module' => 'Transaction',
                'transaction_id' => (int) $transaction_id,
                'type' => (string) $type,
            ]);
            return false;
        }
    }
}
