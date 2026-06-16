<?php

namespace App\Services;

use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    protected $projectId;
    protected $accessToken;

    public function __construct()
    {
        $this->projectId = $this->getProjectId();
        $this->accessToken = $this->getAccessToken();
    }

    /**
     * Get Firebase Project ID from service account JSON
     */
    protected function getProjectId(): ?string
    {
        $credentialsPath = storage_path('app/tugasakhirku-e9b4c-firebase-adminsdk-fbsvc-d9ae499080.json');
        
        if (!file_exists($credentialsPath)) {
            Log::error('FCM Service: Service account JSON not found', ['path' => $credentialsPath]);
            return null;
        }

        $credentials = json_decode(file_get_contents($credentialsPath), true);
        return $credentials['project_id'] ?? null;
    }

    /**
     * Get OAuth 2.0 Access Token using Service Account
     */
    protected function getAccessToken(): ?string
    {
        $credentialsPath = storage_path('app/tugasakhirku-e9b4c-firebase-adminsdk-fbsvc-d9ae499080.json');
        
        if (!file_exists($credentialsPath)) {
            return null;
        }

        try {
            $client = new GoogleClient();
            $client->setAuthConfig($credentialsPath);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            
            $token = $client->fetchAccessTokenWithAssertion();
            
            if (isset($token['access_token'])) {
                Log::info('FCM Service: Access token obtained successfully');
                return $token['access_token'];
            }
            
            Log::error('FCM Service: Failed to get access token', ['response' => $token]);
            return null;
        } catch (\Exception $e) {
            Log::error('FCM Service: Exception getting access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Send FCM notification using HTTP v1 API
     */
    public function send(string $fcmToken, string $title, string $body, array $data = []): bool
    {
        if (!$this->projectId || !$this->accessToken) {
            Log::error('FCM Service: Missing project ID or access token');
            return false;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

        $payload = [
            'message' => [
                'token' => $fcmToken,
                'data' => array_map('strval', $data), // FCM v1 requires all data values to be strings
                'android' => [
                    'priority' => 'high',
                ],
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->accessToken}",
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            Log::info('FCM v1 Response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'fcm_token_prefix' => substr($fcmToken, 0, 20) . '...',
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('FCM v1 Error', [
                'status' => $response->status(),
                'error' => $response->json(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM v1 Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
