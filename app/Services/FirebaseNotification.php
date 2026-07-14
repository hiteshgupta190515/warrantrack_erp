<?php

namespace App\Services;

class FirebaseNotification
{
    private $projectId = 'YOUR_FIREBASE_PROJECT_ID';
    private $credentialsPath;

    public function __construct()
    {
        $this->credentialsPath = storage_path('app/firebase/service-account.json');
    }

    private function getAccessToken()
    {
        $credentials = json_decode(file_get_contents($this->credentialsPath), true);

        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT'
        ];

        $now = time();
        $payload = [
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600
        ];

        $base64Header = str_replace(['+','/','='], ['-','_',''], base64_encode(json_encode($header)));
        $base64Payload = str_replace(['+','/','='], ['-','_',''], base64_encode(json_encode($payload)));

        $signature = '';
        openssl_sign(
            $base64Header.'.'.$base64Payload,
            $signature,
            $credentials['private_key'],
            'sha256WithRSAEncryption'
        );

        $base64Signature = str_replace(['+','/','='], ['-','_',''], base64_encode($signature));

        $jwt = $base64Header.'.'.$base64Payload.'.'.$base64Signature;

        $postFields = http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        return $response['access_token'] ?? null;
    }

    public function send($fcmToken, $title, $body, $data = [])
    {
        $accessToken = $this->getAccessToken();

        if(!$accessToken){
            return false;
        }

        $message = [
            "message" => [
                "token" => $fcmToken,
                "notification" => [
                    "title" => $title,
                    "body" => $body
                ],
                "data" => $data
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer ".$accessToken,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
}
