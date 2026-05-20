<?php

namespace App\Http\Controllers\Admin;

use App\ApiKey;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $api_keys = ApiKey::all();
        return view('admin.master.manage-api')->with([
            'api_keys' => $api_keys,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'client_key' => 'required|max:255',
            'secret_key' => 'required|max:255',
            
        ]);
        if($validator->passes()) {
            try{
                ApiKey::create([
                    'name' => $request->name,
                    'client_key' => $request->client_key,
                    'secret_key' => $request->secret_key,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        try{
            $api_key = ApiKey::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.master.ajax.edit-api')->with([
                    'api_key' => $api_key,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'client_key' => 'required|max:255',
            'secret_key' => 'required|max:255',
            
        ]);
        if($validator->passes()) {
            try{
                $api_key = ApiKey::findOrFail($id);
                if($id == 6){
                    $path = base_path('.env');
                if (file_exists($path)) {
            file_put_contents($path, str_replace(
                'AGORA_APP_ID='.env('AGORA_APP_ID'), 'AGORA_APP_ID='.$request->client_key, file_get_contents($path)
            ));
            file_put_contents($path, str_replace(
                'AGORA_APP_CERTIFICATE='.env('AGORA_APP_CERTIFICATE'), 'AGORA_APP_CERTIFICATE='.$request->secret_key, file_get_contents($path)
            ));
            }
                }
                $api_key->update([
                    'name' => $request->name,
                    'client_key' => $request->client_key,
                    'secret_key' => $request->secret_key,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function changeStatus($id)
    {
        try {
            $api_key = ApiKey::findOrFail($id);
            $status = 'active';
            if($api_key->status == 'active') {
                $status = 'block';
            }
            $api_key->update([
                'status' => $status
            ]);
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
