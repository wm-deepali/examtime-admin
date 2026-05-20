<?php

namespace App\Traits;
use GuzzleHttp\Client;
use Zoom;
use Carbon\Carbon;
use \Firebase\JWT\JWT;
use DateTimeImmutable;
use DateInterval;
trait ZoomTrait
{
    public function addmeeting($agenda,$topic,$type,$duration,$start_time,$host_video,$participant_video)
    {
        
         $meetings = Zoom::createMeeting([
            "agenda" => $agenda,
            "topic" => $topic,
            "type" => $type,
            "duration" => $duration,
            "timezone" => 'Asia/Kolkata',
            "password" => '',
            "start_time" => $start_time,
            "template_id" => '',
            "pre_schedule" => false,  
            "schedule_for" => '', 
            "settings" => [  
                'join_before_host' => false,
                'host_video' => $host_video,
                'participant_video' => $participant_video,
                'mute_upon_entry' => false,
                'waiting_room' => false,
                'audio' => 'both', 
                'auto_recording' => 'none',
                'approval_type' => 0,
                    ],
                ]); 
        return $meetings['data'];
    }
    
    public function getmeeting($meetingId){
     $meeting = Zoom::getMeeting($meetingId);
      return $meeting['data'];
    }
    
    public function getallmeeting(){
           return $meetings = Zoom::getAllMeeting();
    }
        public function getupcomingmeeting(){
           return $meetings = Zoom::getUpcomingMeeting();
    }
    
     public function getpreviousmeeting(){
           return $meetings = Zoom::getPreviousMeetings();
    }
    
    public function generatetoken()
    {
        $client = new Client([
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode(
                    config('zoom.client_id') . ':' . config('zoom.client_secret')
                ),
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
        ]);
    
        $response = $client->post('https://zoom.us/oauth/token', [
            'form_params' => [
                'grant_type' => 'account_credentials',
                'account_id' => config('zoom.account_id'),
            ],
        ]);
    
        $data = json_decode($response->getBody(), true);
    
        return $data['access_token'];
    }
    //     public function generatetoken(){
    //     $client = new Client([
    //         'headers' => [
    //             'Authorization' => 'Basic ' . base64_encode(config('zoom.client_id') . ':' . config('zoom.client_secret')),
    //             'Host' => 'zoom.us',
    //         ],
    //     ]);

    //     $response = $client->request('POST', "https://zoom.us/oauth/token", [
    //         'form_params' => [
    //             'grant_type' => 'account_credentials',
    //             'account_id' => config('zoom.account_id'),
    //         ],
    //     ]);

    //     $responseBody = json_decode($response->getBody(), true);
    //     $tokena = $responseBody['access_token'];
    //     $client = new Client([
    //         'headers' => [
    //             'Authorization' => 'Bearer ' .$tokena,
    //         ],
    //         ]);
    //     $res = $client->request('GET','https://api.zoom.us/v2/users/OjVUSxUnTme68XwOPUZUVg/token?type=zak');
    //     $responseBody1 = json_decode($res->getBody(), true);
        
    //     $zaktoken = $responseBody1['token'];
        
    //     return ['token'=>$tokena,'zaktoken'=>$zaktoken];
    // }
     public function generateSignature($meeting_number,$role)
    {
        $sdkKey = 'KYsirSKZQSuB7kNaWr_3SQ';
        $sdkSecret = '1z6702nKuyAF5JTVZOzsJ2JPzE3exU3P';
        $iIat = (new DateTimeImmutable())->getTimestamp();
        $iExp = (new DateTimeImmutable())->add(new DateInterval("PT2H"))->getTimestamp();
        $oHeader = array(
            "alg" => "HS256", 
            "typ" => "JWT" 
        );
        $payload = array(
            "sdkKey" => $sdkKey,
            "appKey" => $sdkKey,
            "mn" => $meeting_number,
            "role" => $role,
            "exp" => $iExp,
            "iat" => $iIat,
            "tokenExp" => $iExp 
        );
        $sdkJwt = JWT::encode($payload, $sdkSecret, 'HS256');
        return $sdkJwt;

    }
    
}
