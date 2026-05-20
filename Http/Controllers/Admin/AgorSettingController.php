<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AgorSettingController extends Controller
{
    public function index(){
        return view('admin.agora-setting');
    }
    public function store(Request $request){
        $path = base_path('.env');
            
            if (file_exists($path)) {
            file_put_contents($path, str_replace(
                'AGORA_APP_ID='.env('AGORA_APP_ID'), 'AGORA_APP_ID='.$request->agora_app_id, file_get_contents($path)
            ));
            file_put_contents($path, str_replace(
                'AGORA_APP_CERTIFICATE='.env('AGORA_APP_CERTIFICATE'), 'AGORA_APP_CERTIFICATE='.$request->agora_app_certificate, file_get_contents($path)
            ));
            }
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
    }
}
