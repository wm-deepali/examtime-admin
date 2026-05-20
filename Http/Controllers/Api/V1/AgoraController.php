<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Zoom;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use DateTimeImmutable;
use DateInterval;
use App\ApiKey;

class AgoraController extends Controller 
{ 
    
    public function generateAgoraChatToken()
    {
        try {
           
            
            $appID = "411417015#1618660";
        $url = "https://a41.chat.agora.io/v1/apps/{$appID}/token";

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($url, [
                'grant_type' => 'client_credentials',
                    'client_id' => '2d34e2865caa42539a6efad6eab6d85d',
                    'client_secret' => '15bb18c66d2b4ca19478a50dd0a27631'
                ]
            );
    
            return response()->json([
                'success' => true,
                'data' => $response->json()
            ]);
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}