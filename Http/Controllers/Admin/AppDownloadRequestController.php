<?php

namespace App\Http\Controllers\Admin;

use App\AppDownloadRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AppDownloadRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $app_requests = AppDownloadRequest::latest()->get();
        return view('admin.app-download-request.manage-app-download-request')->with([
            'app_requests' => $app_requests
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
        $request->validate([
            'contact'=>'required|digits:10',
        ]);
        try{
            AppDownloadRequest::create(['contact'=>$request->contact]);
            return redirect(route('admin.manage-app-download-request.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        //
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
        $request->validate([
            'contact'=>'required|digits:10',
        ]);
        try{
            AppDownloadRequest::findOrFail($id);
            AppDownloadRequest::where('id',$id)->update(['contact'=>$request->contact]);
            return redirect(route('admin.manage-app-download-request.index'))->with('success','Update Successfull');
        }
        catch(\Illuminate\Database\Eloquent\ModelNotFoundException $ex){
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Data Not found by id#' . $id);
        }
        catch(\Exception $ex) {
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        try{
            AppDownloadRequest::findOrFail($id);
            AppDownloadRequest::where('id',$id)->delete();
            return redirect(route('admin.manage-app-download-request.index'))->with('success','Delete Successfull');
        }
        catch(\Illuminate\Database\Eloquent\ModelNotFoundException $ex){
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Data Not found by id#' . $id);
        }
        catch(\Exception $ex) {
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function sendapplink($id)
    {
        try{
            $app_request = AppDownloadRequest::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.app-download-request.ajax.send-app-link')->with([
                    'app_request' => $app_request
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function submitapplink(Request $request,$id)
    {
        $request->validate([
            'link' => 'required|url',
        ]);
        try {
            $app_request = AppDownloadRequest::findOrFail($id);
            // $message="Use this link to download our App ".$request->link;
            
            $mobile_number = $app_request->contact;
            $link = $request->link;
                $message="$link is the OTP (One Time Password) to reset your Password at The Exam Time, Do not share this with anyone. Thanks Admin Web Mingo";
                $dlt_id = '1307169579363968438';
                $request_parameter = array(
                    'authkey'   => '133780AZGqc6gKWfh63da1812P1',
                    'mobiles'   => $mobile_number,
                    'message'   => urlencode($message),
                    'sender'    => 'WMINGO',
                    'route'     => '4',
                    'country'   => '91',
                    'unicode'   => '1',
                );
                $url = "https://sms.webmingo.in/api/sendhttp.php?";
                foreach($request_parameter as $key=>$val)
                {
                    $url.=$key.'='.$val.'&';
                }
                $url = $url.'DLT_TE_ID='.$dlt_id;
                $url =rtrim($url , "&");
                try {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    //get response
                    $output = curl_exec($ch);
                    curl_close($ch);
                    // return true;
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
                
            // $sms = array(
            //     'reciever'=>$app_request->contact,
            //     'sms'=>$message);
            // $curl = curl_init();
            // curl_setopt_array($curl, array(
            //     CURLOPT_URL => "http://api.msg91.com/api/sendhttp.php?route=4&sender=EXAMTR&mobiles=".$sms["reciever"]."&authkey=334224AmKnuIUJXIg5efc109fP1&message=".urlencode($sms["sms"])."&country=91",
            //     CURLOPT_RETURNTRANSFER => true,
            //     CURLOPT_ENCODING => "",
            //     CURLOPT_MAXREDIRS => 10,
            //     CURLOPT_TIMEOUT => 30,
            //     CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            //     CURLOPT_CUSTOMREQUEST => "GET",
            //     CURLOPT_SSL_VERIFYHOST => 0,
            //     CURLOPT_SSL_VERIFYPEER => 0,
            // ));
            // $response = curl_exec($curl);
            // $err = curl_error($curl);
            // curl_close($curl);
            return redirect(route('admin.manage-app-download-request.index'))->with('success','Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-app-download-request.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
