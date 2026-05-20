<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Studentpackage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class StudentPackageController extends Controller
{
    public function index()
    {
        $packages=Studentpackage::all();
        return view('admin.student-package.manage-student-packages')->with([
            'packages' => $packages
        ]);
    }

    public function studentpackagepaymentinformation($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-package-payment-detail')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function studentpackagestudentinformation($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-package-student-detail')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function studentpackagepackageinformation($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-package-package-detail')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function studentpackageextendexpiry($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-package-extend-expiry')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function submitstudentpackageextendexpiry(Request $request,$id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'days' => 'required|gt:0',
        ]);
        if($validator->passes()) {
            try{
                $student_package = Studentpackage::findOrFail($id);
                $expiry_date = Carbon::parse($student_package->package_expiry_date);
                $student_package->update([
                    'package_expiry_date' => $expiry_date->addDay($request->days)->toDateString(),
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
}
