<?php

namespace App\Helpers;
require_once app_path('Helpers/Agora/AccessToken2.php');
require_once app_path('Helpers/Agora/RtmTokenBuilder2.php');
require_once app_path('Helpers/Agora/Util.php');
require_once app_path('Helpers/Agora/RtcTokenBuilder2.php');

class AgoraRTM
{
   public static function generateToken($appId, $appCertificate, $uid, $expireSeconds = 3600)
    {
        $currentTs = time();
        $expireTs = $currentTs + $expireSeconds;

        // RTM token generation
        return \RtmTokenBuilder2::buildToken(
            $appId,
            $appCertificate,
            $uid,                    
            $expireTs
        );
    
    }
}
