<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Student;
use App\StudentWalletHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\GeneralSetting;

class StudentWalletController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::latest()->with('latest_student_wallet_history')->paginate(10);
        $minimum_recharge = GeneralSetting::first()->minimum_wallet_recharge ?? '';
        if($request->ajax()) {
            return view('admin.student-wallet.ajax.manage-student-wallet')->with([
                'students' => $students,
            ]);
        } else {
            return view('admin.student-wallet.manage-student-wallet')->with([
                'students' => $students,
                'minimum_recharge'=> $minimum_recharge,
            ]);
        }
    }

    public function create()
    {
        return view('admin.student-wallet.add-student-wallet');
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'student' => 'required',
            'amount' => 'required|gt:0',
            'document' => 'nullable',
            'payment_method'=>'required',
            'collected_person_name' => 'required_if:payment_method,cash',
            'collected_person_mobile_number' => 'required_if:payment_method,cash',
            'cheque_number' => 'required_if:payment_method,cheque',
            'cheque_date' => 'required_if:payment_method,cheque',
            'bank_name' =>'required_if:payment_method,cheque',
            'bank_branch' => 'required_if:payment_method,cheque',
            'utr_number' => 'required_if:payment_method,netbanking',
            'utr_date' => 'required_if:payment_method,netbanking',
            'wallet' => 'required_if:payment_method,wallet',
            'wallet_order_number' => 'required_if:payment_method,wallet',
            'wallet_payment_date' => 'required_if:payment_method,wallet',
            'pos_bill_number' => 'required_if:payment_method,pos',
            'remark' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail($request->student);
                while(true) {
                    $transaction_number='OPM-'.random_int(100000, 999999);
                    if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
                $data = array(
                    'student_id' => $student->id,
                    'amount' => $request->amount,
                    'transaction_type' => 'credit',
                    'payment_method' => $request->payment_method,
                    'collected_person_name' => $request->collected_person_name,
                    'collected_person_mobile_number' => $request->collected_person_mobile_number,
                    'cheque_number' => $request->cheque_number,
                    'cheque_date' => $request->cheque_date,
                    'bank_name' => $request->bank_name,
                    'bank_branch' => $request->bank_branch,
                    'utr_number' => $request->utr_number,
                    'utr_date' => $request->utr_date,
                    'wallet' => $request->wallet,
                    'wallet_order_number' => $request->wallet_order_number,
                    'wallet_payment_date' => $request->wallet_payment_date,
                    'pos_bill_number' => $request->pos_bill_number,
                    'transaction_number' => $transaction_number,
                    'transaction_detail' => 'Online transaction detail here',
                    'remark' => 'Add Fund to Wallet',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                    'wallet_amount_before_transaction' => 0,
                    'wallet_amount_after_transaction' => $request->amount,
                );
                if($request->hasFile('document')) {
                    $data['document'] = $request->document->store('student/'.$student->registration_number.'/wallet-transaction');
                }
                StudentWalletHistory::create($data);
                $student->update([
                    'wallet_amount' => $student->wallet_amount + $request->amount
                ]);
                DB::commit();
                return response()->json([
                    "success" => True,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage(),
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

    public function walletHistory($id)
    {
        try {
            $student = Student::where('id',$id)->with(['student_wallet_histories','latest_student_wallet_history'])->firstOrFail();
            return view('admin.student-wallet.student-wallet-history')->with([
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
    }
    

   public function saveMinimumRecharge(Request $request)
{
    $request->validate([
        'amount' => 'required|numeric|min:1'
    ]);

    $setting = GeneralSetting::first();
    $setting->minimum_wallet_recharge = $request->amount;
    $setting->save();

    return response()->json(['success' => true]);
}

}
