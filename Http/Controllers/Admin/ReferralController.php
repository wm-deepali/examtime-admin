<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ReferralMaster;
use App\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReferralController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $referral_masters = ReferralMaster::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.referral.ajax.manage-referral')->with([
                'referral_masters' => $referral_masters,
            ]);
        } else {
            return view('admin.referral.manage-referral')->with([
                'referral_masters' => $referral_masters,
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
            'sender_amount' => 'required|gt:0',
            'sender_first_order_required' => 'required',
            'receiver_amount' => 'required|gt:0',
            'receiver_first_order_required' => 'required',
            
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try{
                ReferralMaster::where('status','active')->update([
                    'status' => 'block'
                ]);;
                ReferralMaster::create([
                    'sender_amount' => $request->sender_amount,
                    'sender_first_order_required' => $request->sender_first_order_required,
                    'receiver_amount' => $request->receiver_amount,
                    'receiver_first_order_required' => $request->receiver_first_order_required,
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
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
        //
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

public function userEarning(Request $request)
{
    $referrals = Student::whereNotNull('referred_by')
        ->with(['referrer']) // relationship we will define
        ->latest()
        ->paginate(10);

    if ($request->ajax()) {
        return view('admin.referral.ajax.manage-user-earning', compact('referrals'));
    }

    return view('admin.referral.manage-user-earning', compact('referrals'));
}


    public function viewUserReferral($id)
    {
        $student = Student::findOrFail($id);
        $amount_earned = Student::where('referred_by',$student->referral_code)->where('sender_amount_status','success')->get()->SUM('sender_amount');
        $referred_students = Student::where('referred_by',$student->referral_code)->get();
        return view('admin.referral.view-user-earning')->with([
            'student' => $student,
            'amount_earned' => $amount_earned,
            'referred_students' => $referred_students,
        ]);
    }
}
