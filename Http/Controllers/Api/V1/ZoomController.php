<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Zoom;
use Carbon\Carbon;
use GuzzleHttp\Client;
use \Firebase\JWT\JWT;
use DateTimeImmutable;
use DateInterval;
use App\Traits\ZoomTrait;
class ZoomController extends Controller 
{ 
    
    
    public function index(){
        $client = new Client([
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode(config('zoom.client_id') . ':' . config('zoom.client_secret')),
                'Host' => 'zoom.us',
            ],
        ]);

        $response = $client->request('POST', "https://zoom.us/oauth/token", [
            'form_params' => [
                'grant_type' => 'account_credentials',
                'account_id' => config('zoom.account_id'),
            ],
        ]);

        $responseBody = json_decode($response->getBody(), true);
        $tokena = $responseBody['access_token'];
        $client = new Client([
            'headers' => [
                'Authorization' => 'Bearer ' .$tokena,
            ],
            ]);
$res = $client->request('GET','https://api.zoom.us/v2/users/OjVUSxUnTme68XwOPUZUVg/token?type=zak');
$responseBody1 = json_decode($res->getBody(), true);
$zaktoken = $responseBody1['token'];
//  $meeting = Zoom::getMeeting('81524094565');
     $meeting = Zoom::createMeeting([
    "agenda" => 'Raushan Kumar',
    "topic" => 'Test Meeting',
    "type" => 2,
    "duration" => 60,
    "timezone" => 'Asia/Kolkata',
    "password" => '',
    "start_time" => now()->addHour()->toIso8601String(),
    "template_id" => '',
    "pre_schedule" => false,  
    "schedule_for" => '', 
    "settings" => [  
        'join_before_host' => true,
        'host_video' => true,
        'participant_video' => true,
        'mute_upon_entry' => true,
        'waiting_room' => true,
        'audio' => 'both', 
        'auto_recording' => 'none',
        'approval_type' => 0,
    ],
]); 
$users = Zoom::getUsers(['status' => 'active']);
            // $user = Zoom::user();
         return response()->json([ 
             'data'=>$meeting,
             'users'=>$users,
             'token'=>$tokena,
             'zaktoken'=>$zaktoken,
             ]);
    }
    
     public function generateSignature(Request $request)
    {
        // $apiKey = config('zoom.client_id');
        // $apiSecret = config('zoom.client_secret');
        // $meetingNumber = $request->input('meetingNumber');
        // $role = $request->input('role');

        // $time = time() * 1000 - 30000; // Adjust for any clock skew between client and server
        // $data = base64_encode($apiKey . $meetingNumber . $time . $role);
        // $hash = hash_hmac('sha256', $data, $apiSecret, true);
        // $signature = $apiKey . '.' . $meetingNumber . '.' . $time . '.' . $role . '.' . base64_encode($hash);

        $apiKey = 'KYsirSKZQSuB7kNaWr_3SQ';
$apiSecret = '1z6702nKuyAF5JTVZOzsJ2JPzE3exU3P';
// $meetingNumber = $request->input('meetingNumber');
// $role = $request->input('role');

// $time = time(); // Current time

        // $key = $this->zoom_api_key;
        // $secret = $this->zoom_api_secret;
        $meeting_number = $request->meetingNumber;
        $role = $request->role;
    //   date_default_timezone_set("UTC");
        $iIat = (new DateTimeImmutable())->getTimestamp();
        $iExp = (new DateTimeImmutable())->add(new DateInterval("PT2H"))->getTimestamp();
        $oHeader = array(
            "alg" => "HS256", 
            "typ" => "JWT" 
        );
        $payload = array(
            "sdkKey" => $apiKey,
            "appKey" => $apiKey,
            "mn" => $meeting_number,
            "role" => $role,
            "exp" => $iExp,
            "iat" => $iIat,
            "tokenExp" => $iExp 
        );
        $sdkJwt = JWT::encode($payload, $apiSecret, 'HS256');

return response()->json(['signature' => $sdkJwt]);

    }
    
    public function getMeeting($id){
        $meeting = ZoomTrait::getmeeting($id);
        return response()->json([ 
             'data'=>$meeting,
             ]);
    }
    
    
}
