<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\MemberShipResourceModal;
use App\TrainingResourceMemberShipUserModal;
use App\FreeResourceModal;
use Illuminate\Support\Facades\Validator;
use PDF;
class MemberShipResourceController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try{
        $memberships = MemberShipResourceModal::latest()->paginate(10);
        return view('admin.membership.index',compact('memberships'));
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try{
            return view('admin.membership.create');
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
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
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'price' => 'required',
            'maximum_per_day_download' => 'required',
            'time' => 'required',
            'maximum_resource_use' => 'required_without:unlimited',
            'unlimited' => 'required_without:maximum_resource_use',
            'status' => 'required',
            'image' => 'required|image:mimes,jpg,png,pneg',
            
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            if($request->hasFile('image')){
                $requestData['image'] = $request->image->store('membership');
            }
            $requestData['unlimited'] = $request->unlimited ? "yes" : "no";
        MemberShipResourceModal::create($requestData);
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
            $membership = MemberShipResourceModal::findOrFail($id);
            return view('admin.membership.edit')->with([
                'membership' => $membership
            ]);
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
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
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'price' => 'required',
            'maximum_per_day_download' => 'required',
            'time' => 'required',
            'maximum_resource_use' => 'required_without:unlimited',
            'unlimited' => 'required_without:maximum_resource_use',
            'status' => 'required',
            'image' => 'nullable|image:mimes,jpg,png,pneg',
            
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
         try{
        $membership_resource = MemberShipResourceModal::findOrFail($id);
        if($request->hasFile('image')){
                $requestData['image'] = $request->image->store('membership');
            }else{
                $requestData['image'] = $membership_resource->image;
            }
            $requestData['unlimited'] = $request->unlimited ? "yes" : "no";
        $membership_resource->update($requestData);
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
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $membership_resource = MemberShipResourceModal::findOrFail($id);
            $membership_resource->delete();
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
    public function freemembership()
    {
        try{
        $membership = FreeResourceModal::first();
        return view('admin.membership.freemembership',compact('membership'));
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }
    public function updatefreemembership(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'free_user_per_day_download_limit' => 'required',
            'free_user_max_dwnload_limit' => 'required_without:free_user_unlimited_download',
            'free_user_unlimited_download' => 'required_without:free_user_max_dwnload_limit',
            'paid_user_per_day_download_limit' => 'required',
            'paid_user_max_dwnload_limit' => 'required_without:paid_user_unlimited_download',
            'paid_user_unlimited_download' => 'required_without:paid_user_max_dwnload_limit',
            
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
         try{
        $membership_resource = FreeResourceModal::first();
            // $requestData['unlimited'] = $request->unlimited ? "yes" : "no";
        $membership_resource->update($requestData);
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
    }
    
    public function managemembershiporder()
    {
        try{
        $memberships = TrainingResourceMemberShipUserModal::latest()->paginate(10);
        return view('admin.membership.managemembership-order',compact('memberships'));
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }
    public function managemembershiporderView($id)
    {
        try{
        $membership = TrainingResourceMemberShipUserModal::findOrFail($id);
        return view('admin.membership.view',compact('membership'));
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    public function managemembershiporderDownloadPdf($id)
    {
        try{
            $membership = TrainingResourceMemberShipUserModal::findOrFail($id);
            $data['membership']=$membership;
            $pdf = Pdf::loadView('admin.membership.order-pdf', $data);

            return $pdf->download('membership-order.pdf');
       
        }catch(\Exception $ex){
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }
    
}
