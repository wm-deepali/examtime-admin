<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\City;
use App\CompetitiveCommission;
use App\Coupon;
use App\Course;
use App\ExamCategory;
use App\Exports\StudentserrorExport;
use App\Exports\StudentsExport;
use App\Grade;
use App\GstSetting;
use App\Http\Controllers\Controller;
use App\Imports\StudentsImport;
use App\Question;
use App\State;
use App\Student;
use App\StudentCart;
use App\StudentDocument;
use App\StudentEmail;
use App\StudentMessage;
use App\Studentpackage;
use App\Studentpackagedetail;
use App\StudentPackageTest;
use App\StudentPackageTestQuestion;
use App\StudentTest;
use App\StudentTestDetail;
use App\Studenttestdetailquestion;
use App\StudentTestResult;
use App\Studenttransaction;
use App\Subject;
use App\Test;
use App\TestDetail;
use App\TestPackage;
use App\TestSeries;
use App\University;
use App\User;
use App\LiveClassMembershipStudent;
use App\StudentTeacherOnCallPackage;
use App\InterviewMembershipStudent;
use App\TrainingResourceMemberShipUserModal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use PDF;
use App\TestLevel;
use Illuminate\Pagination\LengthAwarePaginator;
class StudentController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::latest()->get();
        if ($request->ajax()) {
            return view('admin.student.ajax.manage-students')->with([
                'students' => $students,
            ]);
        } else {
            return view('admin.student.manage-students')->with([
                'students' => $students,
            ]);
        }
    }
    public function manageloginstudent(Request $request)
    {
        $students = Student::latest()->whereNotNull('session_identifier')->paginate(10);
        if ($request->ajax()) {
            return view('admin.student.ajax.manage-students')->with([
                'students' => $students,
            ]);
        } else {
            return view('admin.student.manage-loginstudents')->with([
                'students' => $students,
            ]);
        }
    }

    public function create()
    {
        $states = State::where('country_id', '101')->get();
        return view('admin.student.add-student')->with([
            'states' => $states,
        ]);
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $student_documents = $request->student_documents;
        $student_document_names = explode(',', $request->student_document_name);
        $validator = Validator::make($requestData, [
            'image' => ['required', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'name' => 'required|min:5|max:255',
            'contact' => 'required|unique:students|digits:10',
            'email' => 'required|unique:students|email',
            'dob' => 'required',
            'gender' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'password' => 'required|min:8|confirmed',
            'status' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                while (true) {
                    $registration_number = 'SRN-' . random_int(1000000, 9999999);
                    if (!Student::where('registration_number', $registration_number)->exists()) {
                        break;
                    }
                }
                $get_name = mb_substr(str_replace(' ', '', $request->name), 0, 5);
                $get_contact = mb_substr($request->contact, -5);
                $studentData = array(
                    'name' => $request->name,
                    'contact' => $request->contact,
                    'email' => $request->email,
                    'dob' => $request->dob,
                    'gender' => $request->gender,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'password' => Hash::make($request->password),
                    'registration_number' => $registration_number,
                    'referral_code' => $get_name . $get_contact,
                    'wallet_amount' => 0,
                    'status' => $request->status,
                );
                if ($request->hasFile('image')) {
                    $studentData['image'] = $request->image->store('students/' . $registration_number);
                }
                $student = Student::create($studentData);
                for ($i = 0; $i < count($student_documents); $i++) {
                    if (isset($student_documents[$i])) {
                        StudentDocument::create([
                            'student_id' => $student->id,
                            'name' => $student_document_names[$i],
                            'document' => $student_documents[$i]->store('students/' . $registration_number . '/documents'),
                        ]);
                    }
                }
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $student = Student::findOrFail($id);
            return view('admin.student.view-student')->with([
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $student = Student::findOrFail($id);
            $states = State::where('country_id', '101')->get();
            $cities = City::where('state_id', $student->state_id)->get();
            return view('admin.student.edit-student')->with([
                'student' => $student,
                'states' => $states,
                'cities' => $cities,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $student_documents = $request->student_documents;
        $student_document_names = explode(',', $request->student_document_name);
        $validator = Validator::make($requestData, [
            'image' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'name' => 'required',
            "email" => ["required", Rule::unique('students', 'email')->ignore($id), "email"],
            "contact" => ["required", Rule::unique('students', 'contact')->ignore($id), "digits:10"],
            'dob' => 'required',
            'gender' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail($id);
                $studentData = array(
                    'name' => $request->name,
                    'contact' => $request->contact,
                    'email' => $request->email,
                    'dob' => $request->dob,
                    'gender' => $request->gender,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                );
                if ($request->hasFile('image')) {
                    $studentData['image'] = $request->image->store('students/' . $student->registration_number);
                    Storage::delete($student->image);
                }
                $student->update($studentData);
                for ($i = 0; $i < count($student_documents); $i++) {
                    if (isset($student_documents[$i])) {
                        StudentDocument::create([
                            'student_id' => $student->id,
                            'name' => $student_document_names[$i],
                            'document' => $student_documents[$i]->store('students/' . $student->registration_number . '/documents'),
                        ]);
                    }
                }
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail($id);
            $student->delete();
            StudentCart::where('student_id', $student->id)->delete();
            StudentDocument::where('student_id', $student->id)->delete();
            StudentEmail::where('student_id', $student->id)->delete();
            StudentMessage::where('student_id', $student->id)->delete();
            Studentpackage::where('student_id', $student->id)->delete();
            Studentpackagedetail::where('student_id', $student->id)->delete();
            StudentPackageTest::where('student_id', $student->id)->delete();
            StudentPackageTestQuestion::where('student_id', $student->id)->delete();
            StudentTest::where('student_id', $student->id)->delete();
            StudentTestResult::where('student_id', $student->id)->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function managestudentlogout($id)
    {

        try {
            $student = Student::findOrFail($id);
            $student->update([
                // 'loggedin_at'=> NULL,
                'session_identifier' => NULL,
            ]);
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function fetchcitybystate(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $city = City::where('state_id', $request->id)->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.cityoptions')->with('cities', $city)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'No State Selected',
            ]);
        }
    }

    public function fetchpackagebycourse(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $packages = Testpackage::where('course_id', $request->id)->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.packageoptions')->with('packages', $packages)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'No Course Selected',
            ]);
        }
    }

    public function uploadstudent()
    {
        return view('admin.student.student-upload');
    }

    public function importstudent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls',
        ]);
        if ($validator->passes()) {
            try {
                $data = array();
                $import = new StudentsImport($data);
                $import->import($request->file);
                if (count($import->failures()) > 0) {
                    foreach ($import->failures() as $failure) {
                        $error[] = array(
                            'row' => $failure->row(), // Row that went wrong
                            'attribute' => $failure->attribute(), // Either heading key (if using heading row concern) or column index
                            'error' => $failure->errors(), // Actual error messages from Laravel validator
                            'value' => $failure->values(), // The values of the row that has failed.
                        );
                    }
                    Excel::store(new StudentserrorExport($error), 'errors/studentuploaderrors.xlsx');
                    return response()->json([
                        'success' => false,
                        'code' => 421,
                        'msgText' => 'Uploaded With Errors',
                        'link' => '<a href="' . asset('storage/errors/studentuploaderrors.xlsx') . '" download>Download</a>',
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'msgText' => 'Upload Successfull',
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function downloadstudent()
    {
        return view('admin.student.student-download');
    }

    public function exportstudent(Request $request)
    {
        $request->validate([
            'downloadtype' => [
                'required',
                Rule::in(['pdf', 'csv']),
            ],
        ]);
        if ($request->downloadtype === 'pdf') {
            return Excel::download(new StudentsExport(), 'students.pdf', \Maatwebsite\Excel\Excel::DOMPDF);
        } else {
            return Excel::download(new StudentsExport(), 'students.csv', \Maatwebsite\Excel\Excel::CSV);
        }
    }

    public function viewstudentreport($id)
    {
        try {
            $student = Student::findOrFail($id);
            $student_tests = StudentTest::where('student_id', $student->id)->get();
            return view('admin.student.student-report')->with([
                'student' => $student,
                'student_tests' => $student_tests,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function viewstudentreportdetail($id)
    {
        try {
            $studenttest = Studenttest::findOrFail($id);
            $studenttestdetails = Studenttestdetailquestion::where('studenttest_id', $studenttest->id)->get();
            return view('admin.student.student-test-report-detail')->with([
                'studenttest' => $studenttest,
                'studenttestdetails' => $studenttestdetails
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function viewtestreport($id)
    {
        try {
            Student::findOrFail($id);
            return view('admin.student.view-test-report');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    private function applyCommonFilters($query, Request $request, $statusColumn = 'order_status')
    {
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // 🔍 SEARCH
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('contact', 'like', "%{$search}%");
                    });
            });
        }

        // ✅ CANCELLED / DELETED FILTER
        if ($request->filled('order_state')) {

            if ($request->order_state === 'cancelled') {
                $query->where($statusColumn, 'cancelled');
            }

            if ($request->order_state === 'deleted') {
                $query->whereNotNull('deleted_at');
            }
        }

        return $query;
    }


    public function manageallorders(Request $request)
    {
        $type = $request->get('type', 'all');

        switch ($type) {

            case 'test-series':
            case 'series':
                $orders = Studentpackage::where('type', 'series')
                    ->whereHas('student');
                $orders = $this->applyCommonFilters($orders, $request)
                    ->latest()
                    ->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'test-series')
                );

                break;

            case 'single-papers':
            case 'single_paper':
                $orders = Studentpackage::where('type', 'single_paper')
                    ->whereHas('student');
                $orders = $this->applyCommonFilters($orders, $request)
                    ->latest()
                    ->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'single-papers')
                );
                break;

            case 'live-classes':
                $orders = LiveClassMembershipStudent::whereHas('student');
                $orders = $this->applyCommonFilters($orders, $request)
                    ->latest()
                    ->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'live-classes')
                );
                break;

            case 'teacher-on-call':
                $orders = StudentTeacherOnCallPackage::whereHas('student');
                $orders = $this->applyCommonFilters($orders, $request)
                    ->latest()
                    ->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'teacher-on-call')
                );
                break;

            case 'interviews':
                $orders = InterviewMembershipStudent::whereHas('student');
                $orders = $this->applyCommonFilters($orders, $request)
                    ->latest()
                    ->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'interviews')
                );
                break;

            default:

                $collections = collect()

                    ->merge(
                        Studentpackage::where('type', 'series')
                            ->whereHas('student')
                            ->latest()
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'test-series'))
                    )

                    ->merge(
                        Studentpackage::where('type', 'single_paper')
                            ->whereHas('student')
                            ->latest()
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'single-papers'))
                    )

                    ->merge(
                        LiveClassMembershipStudent::whereHas('student')
                            ->latest()
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'live-classes'))
                    )

                    ->merge(
                        StudentTeacherOnCallPackage::whereHas('student')
                            ->latest()
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'teacher-on-call'))
                    )

                    ->merge(
                        InterviewMembershipStudent::whereHas('student')
                            ->latest()
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'interviews'))
                    )

                    ->sortByDesc('created_at')
                    ->values();

                $page = max(1, (int) $request->query('page', 1));
                $perPage = 10;

                $orders = new \Illuminate\Pagination\LengthAwarePaginator(
                    $collections->slice(($page - 1) * $perPage, $perPage)->values(),
                    $collections->count(),
                    $perPage,
                    $page,
                    [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ]
                );
                break;
        }

        if ($request->ajax()) {
            return view('admin.student.ajax.manage-all-orders', compact('orders', 'type'));
        }

        return view('admin.student.manage-all-orders', compact('orders', 'type'));
    }

    public function manageCancelledDeletedOrders(Request $request)
    {
        $type = $request->get('type', 'all');

        switch ($type) {

            /* =======================
               TEST SERIES / SINGLE
            ======================= */
            case 'test-series':
            case 'series':
            case 'single-papers':
            case 'single_paper':

                $query = Studentpackage::withTrashed()
                    ->whereHas('student')
                    ->whereIn('type', ['series', 'single_paper'])
                    ->where(function ($q) {
                        $q->where('order_status', 'cancelled')
                            ->orWhereNotNull('deleted_at');
                    });

                $query = $this->applyCommonFilters($query, $request, 'order_status');

                $orders = $query->latest()->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) =>
                    normalizeOrder(
                        $o,
                        $o->type === 'series' ? 'test-series' : 'single-papers'
                    )
                );
                break;

            /* =======================
               LIVE CLASSES
            ======================= */
            case 'live-classes':

                $query = LiveClassMembershipStudent::withTrashed()
                    ->whereHas('student')
                    ->where(function ($q) {
                        $q->where('status', 'cancelled')
                            ->orWhereNotNull('deleted_at');
                    });

                $query = $this->applyCommonFilters($query, $request, 'status');

                $orders = $query->latest()->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'live-classes')
                );
                break;

            /* =======================
               TEACHER ON CALL
            ======================= */
            case 'teacher-on-call':

                $query = StudentTeacherOnCallPackage::withTrashed()
                    ->whereHas('student')
                    ->where(function ($q) {
                        $q->where('order_status', 'cancelled')
                            ->orWhereNotNull('deleted_at');
                    });

                $query = $this->applyCommonFilters($query, $request, 'order_status');

                $orders = $query->latest()->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'teacher-on-call')
                );
                break;

            /* =======================
               INTERVIEWS
            ======================= */
            case 'interviews':

                $query = InterviewMembershipStudent::withTrashed()
                    ->whereHas('student')
                    ->where(function ($q) {
                        $q->where('status', 'cancelled')
                            ->orWhereNotNull('deleted_at');
                    });

                $query = $this->applyCommonFilters($query, $request, 'status');

                $orders = $query->latest()->paginate(10);

                $orders->getCollection()->transform(
                    fn($o) => normalizeOrder($o, 'interviews')
                );
                break;

            /* =======================
               ALL TYPES (MERGED)
            ======================= */
            default:

                $collections = collect()

                    ->merge(
                        Studentpackage::withTrashed()
                            ->whereHas('student')
                            ->where(function ($q) {
                                $q->where('order_status', 'cancelled')
                                    ->orWhereNotNull('deleted_at');
                            })
                            ->tap(fn($q) => $this->applyCommonFilters($q, $request, 'order_status'))
                            ->get()
                            ->map(
                                fn($o) =>
                                normalizeOrder(
                                    $o,
                                    $o->type === 'series' ? 'test-series' : 'single-papers'
                                )
                            )
                    )

                    ->merge(
                        LiveClassMembershipStudent::withTrashed()
                            ->whereHas('student')
                            ->where(function ($q) {
                                $q->where('status', 'cancelled')
                                    ->orWhereNotNull('deleted_at');
                            })
                            ->tap(fn($q) => $this->applyCommonFilters($q, $request, 'status'))
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'live-classes'))
                    )

                    ->merge(
                        StudentTeacherOnCallPackage::withTrashed()
                            ->whereHas('student')
                            ->where(function ($q) {
                                $q->where('order_status', 'cancelled')
                                    ->orWhereNotNull('deleted_at');
                            })
                            ->tap(fn($q) => $this->applyCommonFilters($q, $request, 'order_status'))
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'teacher-on-call'))
                    )

                    ->merge(
                        InterviewMembershipStudent::withTrashed()
                            ->whereHas('student')
                            ->where(function ($q) {
                                $q->where('status', 'cancelled')
                                    ->orWhereNotNull('deleted_at');
                            })
                            ->tap(fn($q) => $this->applyCommonFilters($q, $request, 'status'))
                            ->get()
                            ->map(fn($o) => normalizeOrder($o, 'interviews'))
                    )

                    ->sortByDesc('created_at')
                    ->values();

                $page = max(1, (int) $request->query('page', 1));
                $perPage = 10;

                $orders = new \Illuminate\Pagination\LengthAwarePaginator(
                    $collections->slice(($page - 1) * $perPage, $perPage)->values(),
                    $collections->count(),
                    $perPage,
                    $page,
                    [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ]
                );
                break;
        }

        if ($request->ajax()) {
            return view('admin.student.ajax.manage-cancelled-orders', compact('orders', 'type'));
        }

        return view('admin.student.manage-cancelled-orders', compact('orders', 'type'));
    }


    public function approvestudentpackage(Request $request, $id)
    {
        try {
            $studentpackage = Studentpackage::findOrFail($id);
            Studentpackage::where('id', $studentpackage->id)->update([
                'status' => 'approved',
                'packagestatus' => 'active',
            ]);
            Studenttransaction::where('transaction_number', $studentpackage->transaction_number)->update([
                'status' => 'success'
            ]);
            return redirect(route('admin.manage-student-package'))->with('success', 'Approved Successfully');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student-package'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function editstudenttestdetailmarks($id)
    {
        try {
            $studenttestdetail = StudentTestDetail::findOrFail($id);
            return response()->json([
                'success' => True,
                'html' => view('admin.ajax.edit-studenttestdetail-marks')->with([
                    'studenttestdetail' => $studenttestdetail
                ])->render()
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function updatestudenttestdetailmarks(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'marks' => "required|gte:0"
        ]);
        if ($validator->passes()) {
            $studenttestdetail = StudentTestDetail::findOrFail($id);
            $studenttestdetail->update([
                'marks' => $request->marks
            ]);
            return response()->json([
                'success' => true,
            ]);
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function generatestudentresult($id)
    {
        try {
            $studenttest = Studenttest::findOrFail($id);
            $studenttestresult = Studenttestresult::where('studenttest_id', $studenttest->id)->first();
            if ($studenttestresult) {
                $totalpositivemarksobtained = Studenttestdetail::where('studenttest_id', $studenttest->id)->get()->SUM('marks');
                $data = array(
                    [
                        'totalmarksobtained' => $totalpositivemarksobtained,
                        'totalfinalmarks' => $totalpositivemarksobtained - $studenttestresult->totalmarksdeducted
                    ]
                );
                $studenttestresult->update($data);
                $studenttest->update([
                    'resultstatus' => 'generated'
                ]);
            } else {
                return redirect(route('admin.manage-student.index'))->with('error', 'Unable to Generated result');
            }
            return redirect(route('admin.manage-student.index'))->with('success', 'Result Generated');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function fetchstudentsubjectsbyboardandgrade($board, $grade)
    {
        try {
            $board = Board::findOrFail($board);
            $grade = Grade::findOrFail($grade);
            $subjects = Subject::where('board_id', $board->id)->where('grade_id', $grade->id)->where('disabled', 'no')->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-subject-options')->with([
                    'subjects' => $subjects,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchstudentsubjectsbycourse($course)
    {
        try {
            $course = Course::findOrFail($course);
            $subjects = Subject::where('course_id', $course->id)->where('disabled', 'no')->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-subject-options')->with([
                    'subjects' => $subjects,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchstudenttestpackagebyselections(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_type' => 'required',
            'package_language' => 'required',
            'exam_type' => 'required',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'course' => 'required_if:exam_type,course_wise',
            'subject' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $subject_ids = array_values(array_filter(explode(',', $request->subject)));
                if ($exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $testpackages = TestPackage::where('testlanguage', $request->package_language)
                        ->where('exam_type', $exam_type)->where('board_id', $board->id)
                        ->where('grade_id', $grade->id)->where('test_type', $request->package_type)
                        ->where('disabled', 'no')->get();
                } else {
                    $course = Course::findOrFail($request->course);
                    $testpackages = TestPackage::where('testlanguage', $request->package_language)
                        ->where('exam_type', $exam_type)->where('course_id', $course->id)
                        ->where('test_type', $request->package_type)
                        ->where('disabled', 'no')->get();
                }
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-testpackage-options')->with([
                        'testpackages' => $testpackages,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function fetchstudenttestpackagedetailbyselections($testpackage)
    {
        try {
            $testpackage = TestPackage::findOrFail($testpackage);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-testpackage-detail-table')->with([
                    'testpackage' => $testpackage,
                ])->render(),
                "cost" => $testpackage->cost,
                "discount" => $testpackage->discount,
                'discount_value' => $testpackage->cost - $testpackage->cost_after_discount,
                "cost_after_discount" => $testpackage->cost_after_discount,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchstudenttestseriesbyselections(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_type' => 'required',
            'package_language' => 'required',
            'exam_type' => 'required',
            'exam_category' => 'required',
            'test_series_category' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $test_series_categories = array_values(array_filter(explode(',', $request->test_series_category)));
                $test_series = TestSeries::where('testlanguage', $request->package_language)
                    ->where('test_type', $request->package_type)
                    ->where('exam_category_id', $request->exam_category)
                    ->whereIn('test_series_category_id', $test_series_categories)
                    ->where('disabled', 'no')
                    ->where('is_current_version', 1)
                    ->get();
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-test-series-options')->with([
                        'test_series' => $test_series,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function fetchstudenttestseriesdetailbyselections($test_series)
    {
        try {
            $test_series = TestSeries::where('id', $test_series)
                ->where('is_current_version', 1)
                ->firstOrFail();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-test-series-detail-table')->with([
                    'test_series' => $test_series,
                ])->render(),
                "cost" => $test_series->cost,
                "discount" => $test_series->discount,
                'discount_value' => $test_series->cost - $test_series->cost_after_discount,
                "cost_after_discount" => $test_series->cost_after_discount,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function createstudentregistration(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'image' => 'required|image',
            'name' => 'required',
            'contact' => 'required|unique:students|digits:10',
            'email' => 'required|unique:students|email',
            'dob' => 'required',
            'gender' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'password' => 'required|confirmed',
            'status' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $imagehash = $request->image->hashName();
                $image = $request->image->store('students');
                session([
                    'studentData' => [
                        'image' => $image,
                        'imagehash' => $imagehash,
                        'name' => $request->name,
                        'contact' => $request->contact,
                        'email' => $request->email,
                        'dob' => $request->dob,
                        'gender' => $request->gender,
                        'address' => $request->address,
                        'state' => $request->state,
                        'city' => $request->city,
                        'password' => $request->password,
                        'wallet_amount' => 0,
                        'status' => $request->status,
                    ],
                ]);
                $path = storage_path('app/public/students/' . $imagehash);
                Image::make($request->image)->resize(600, 600, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($path);
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function studentassignpackage($id)
    {
        try {
            $student = Student::findOrFail($id);
            $admin_state = Auth::user()->state_id;
            $universities = University::all();
            $boards = Board::all();
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            $gst_setting = GstSetting::first();
            return view('admin.student.student-assign-package')->with([
                'student' => $student,
                'admin_state' => $admin_state,
                'universities' => $universities,
                'boards' => $boards,
                'competitive_commissions' => $competitive_commissions,
                'exam_categories' => $exam_categories,
                'gst_setting' => $gst_setting,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function fetchtestpackageforstudentassign(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_language' => 'required',
            'package_type' => 'required',
            'purchasing_type' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'test_series_category' => 'required_if:exam_type,category_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'category_wise') {
                    $packages = TestSeries::where('testlanguage', $request->package_language)
                        ->where('exam_category_id', $request->exam_category_id)
                        ->where('test_series_category_id', $request->test_series_category_id)
                        ->where('test_type', $request->package_type)
                        ->where('is_current_version', 1)
                        ->where('status', 'active')
                        ->where('disabled', 'no')
                        ->get();
                } else {
                    $packages = TestPackage::where('testlanguage', $request->package_language)
                        ->where('exam_type', $request->exam_type)
                        ->where('board_id', $request->board)
                        ->where('grade_id', $request->grade)
                        ->where('university_id', $request->university)
                        ->where('course_id', $request->course)
                        ->where('semester_id', $request->semester)
                        ->where('test_type', $request->package_type)
                        ->where('status', 'active')
                        ->where('disabled', 'no')
                        ->get();
                }
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-package-assign-options')->with([
                        'packages' => $packages,
                        'exam_type' => $request->exam_type,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function fetchtestpackagedetailforstudentassign(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_language' => 'required',
            'package_type' => 'required',
            'purchasing_type' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'test_series_category' => 'required_if:exam_type,category_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'category_wise') {
                    $package = TestSeries::where('id', $id)
                        ->where('is_current_version', 1)
                        ->firstOrFail();
                } else {
                    $package = Testpackage::findOrFail($id);
                }
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-package-assign-detail')->with([
                        'package' => $package,
                        'exam_type' => $request->exam_type,
                    ])->render(),
                    "cost" => $package->cost,
                    "discount" => $package->discount,
                    'discount_value' => $package->cost - $package->cost_after_discount,
                    "cost_after_discount" => $package->cost_after_discount,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function summary()
    {
        try {
            $gst_setting = GstSetting::first();
            $admin_state = Auth::user()->state_id;
            $studentData = session('studentData');
            if ($studentData['exam_type'] == 'category_wise') {
                $package = TestSeries::findOrFail($studentData['test_series']);
            } else {
                $package = TestPackage::findOrFail($studentData['testpacakge']);
            }
            $extra_discount_amount = $package->cost_after_discount * ($studentData['extra_discount'] / 100);
            $package_cost_after_discount = $package->cost_after_discount - $extra_discount_amount;
            if ($studentData['state'] == $admin_state) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $studentData['extra_discount_amount'] = $extra_discount_amount;
                $studentData['package_cost_after_discount'] = $package_cost_after_discount;
                $studentData['gst_type'] = 'CGST + SGST';
                $studentData['igst_percentage'] = 0;
                $studentData['cgst_percentage'] = $cgst_percentage;
                $studentData['sgst_percentage'] = $sgst_percentage;
                $studentData['total_gst_percentage'] = $total_gst_percentage;
                $studentData['igst_amount'] = 0;
                $studentData['cgst_amount'] = round($cgst_amount, 2);
                $studentData['sgst_amount'] = round($sgst_amount, 2);
                $studentData['total_gst_amount'] = $total_gst_amount;
                $studentData['final_amount'] = round($final_amount, 2);
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $studentData['extra_discount_amount'] = $extra_discount_amount;
                $studentData['package_cost_after_discount'] = $package_cost_after_discount;
                $studentData['gst_type'] = 'IGST';
                $studentData['igst_percentage'] = $igst_percentage;
                $studentData['cgst_percentage'] = 0;
                $studentData['sgst_percentage'] = 0;
                $studentData['total_gst_percentage'] = $total_gst_percentage;
                $studentData['igst_amount'] = round($igst_amount, 2);
                $studentData['cgst_amount'] = 0;
                $studentData['sgst_amount'] = 0;
                $studentData['total_gst_amount'] = $total_gst_amount;
                $studentData['final_amount'] = round($final_amount, 2);
            }
            session(['studentData' => $studentData]);
            return view('admin.student.add-student-summary')->with([
                'package' => $package,
                'studentData' => $studentData,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function sendsms($id)
    {
        try {
            $student = Student::findOrFail($id);
            return view('admin.student.student-send-sms')->with([
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function submitsms(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string',
            'content' => 'required|string',
        ]);

        try {
            $student = Student::findOrFail($id);

            $data = [
                'student_id' => $student->id,
                'title' => $request->title,
                'content' => $request->content,
                'delivery_report' => 'success', // keep if you want
            ];

            StudentMessage::create($data);

            return redirect(route('admin.student-send-sms', $id))
                ->with('success', 'Notification Sent Successfully');

        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))
                ->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }


    public function sendemail($id)
    {
        try {
            $student = Student::findOrFail($id);
            return view('admin.student.student-send-email')->with([
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function submitemail(Request $request, $id)
    {
        $request->validate([
            'subject' => 'required',
            'message' => 'required',
        ]);
        try {
            $student = Student::findOrFail($id);
            StudentEmail::create([
                'student_id' => $student->id,
                'subject' => $request->subject,
                'message' => $request->message,
                'delivery_report' => 'success',
            ]);
            \Mail::to($student->email)->send(new \App\Mail\StudentMail($request->all()));
            return redirect(route('admin.student-send-email', $id))->with('success', 'Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function fetchstudentsubjectsbyselection(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $subjects = Subject::where('university_id', $request->university)
                        ->where('course_id', $request->course)
                        ->where('semester_id', $request->semester)
                        ->where('disabled', 'no')
                        ->get();
                } else {
                    $subjects = Subject::where('board_id', $request->board)
                        ->where('grade_id', $request->grade)
                        ->where('disabled', 'no')
                        ->get();
                }
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-subject-options')->with([
                        'subjects' => $subjects,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function fetchstudenttestbyselections(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_language' => 'required',
            'package_type' => 'required',
            'purchasing_type' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'subject' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $subject_ids = array_values(array_filter(explode(',', $request->subject)));
                if ($request->exam_type == 'course_wise') {
                    $tests = Test::where('testlanguage', $request->package_language)
                        ->where('exam_type', $request->exam_type)
                        ->where('university_id', $request->university)
                        ->where('course_id', $request->course)
                        ->where('semester_id', $request->semester)
                        ->where('testmode', $request->package_type)
                        ->whereIn('subject_id', $subject_ids)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->get();
                } else {
                    $tests = Test::where('testlanguage', $request->package_language)
                        ->where('exam_type', $request->exam_type)
                        ->where('board_id', $request->board)
                        ->where('grade_id', $request->grade)
                        ->where('testmode', $request->package_type)
                        ->whereIn('subject_id', $subject_ids)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->get();
                }
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-test-options')->with([
                        'tests' => $tests,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function addstudenttesttocart($id)
    {
        try {
            $test = Test::where('id', $id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.student-selected-test-options')->with([
                    'test' => $test,
                ])->render(),
                "cost" => $test->cost,
                "discount" => $test->discount,
                'discount_value' => $test->cost - $test->cost_after_discount,
                "cost_after_discount" => $test->cost_after_discount,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchstudentselectedtestpricedetails(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'test' => 'nullable',
        ]);
        if ($validator->passes()) {
            try {
                $test_ids = array_values(array_filter(explode(',', $request->test)));
                $tests = Test::whereIn('id', $test_ids)
                    ->where('is_current_version', 1)
                    ->get();
                return response()->json([
                    "success" => True,
                    "html" => view('admin.ajax.student-selected-test-summary-list')->with([
                        'tests' => $tests,
                    ])->render(),
                    "cost" => $tests->SUM('cost'),
                    "discount" => $tests->SUM('discount'),
                    'discount_value' => $tests->SUM('cost') - $tests->SUM('cost_after_discount'),
                    "cost_after_discount" => $tests->SUM('cost_after_discount'),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function submitassignstudentpackage(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_language' => 'required',
            'package_type' => 'required',
            'purchasing_type' => 'required',

            'exam_type' => 'required_if:purchasing_type,package_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'test_series_category' => 'required_if:exam_type,category_wise',
            'package' => 'required_if:purchasing_type,package_wise',
            'extra_discount' => 'required|gte:0',
            'gst_applicable' => 'required',

            'exam_type_single' => 'required_if:purchasing_type,single_paper',
            'university_single' => 'required_if:exam_type_single,course_wise',
            'course_single' => 'required_if:exam_type_single,course_wise',
            'semester_single' => 'required_if:exam_type_single,course_wise',
            'board_single' => 'required_if:exam_type_single,board_wise',
            'grade_single' => 'required_if:exam_type_single,board_wise',
            'test' => 'required_if:purchasing_type,single_paper',
            'extra_discount_single' => 'required|gte:0',
            'gst_applicable_single' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail($id);
                $gst_setting = GstSetting::first();
                $admin_state = Auth::user()->state_id;
                $package_language = $request->package_language;
                $package_type = $request->package_type;
                $purchasing_type = $request->purchasing_type;
                while (true) {
                    $order_number = 'SPN-' . random_int(1000000, 9999999);
                    if (!Studentpackage::where('order_number', $order_number)->exists()) {
                        break;
                    }
                }
                if ($purchasing_type == 'package_wise') {
                    $exam_type = $request->exam_type;
                    $university = $request->university;
                    $course = $request->course;
                    $semester = $request->semester;
                    $board = $request->board;
                    $grade = $request->grade;
                    $exam_category = $request->exam_category;
                    $test_series_category = $request->test_series_category;
                    $package = $request->package;
                    $extra_discount = $request->extra_discount;
                    $gst_applicable = $request->gst_applicable;
                    $studentPackageData = array(
                        'student_id' => $student->id,
                        'order_number' => $order_number,
                        'package_language' => $package_language,
                        'package_type' => $package_type,
                        'purchasing_type' => $purchasing_type,
                        'exam_type' => $exam_type,
                        'university_id' => $university,
                        'course_id' => $course,
                        'semester_id' => $semester,
                        'board_id' => $board,
                        'grade_id' => $grade,
                        'exam_category_id' => $exam_category,
                        'test_series_category_id' => $test_series_category,
                        'package_status' => 'pending',
                        'payment_status' => 'pending',
                    );
                    if ($request->exam_type == 'category_wise') {
                        $test_series = TestSeries::where('id', $package)
                            ->where('is_current_version', 1)
                            ->firstOrFail();
                        $extra_discount_amount = $test_series->cost_after_discount * ($extra_discount / 100);
                        $package_cost_after_discount = $test_series->cost_after_discount - $extra_discount_amount;
                        $studentPackageData["test_series_id"] = $test_series->id;
                        $studentPackageData["package_name"] = $test_series->name;
                        $studentPackageData["package_cost"] = $test_series->cost;
                        $studentPackageData["package_discount"] = $test_series->discount;
                        $studentPackageData["package_cost_after_discount"] = $test_series->cost_after_discount;
                        $studentPackageData['package_discount_amount'] = $test_series->cost - $test_series->cost_after_discount;
                        $studentPackageData['extra_discount'] = $extra_discount;
                        $studentPackageData['extra_discount_amount'] = $extra_discount_amount;
                        $studentPackageData['package_cost_after_extra_discount'] = $package_cost_after_discount;
                        $studentPackageData['gst_applicable'] = $gst_applicable;
                        if ($gst_applicable == 'yes') {
                            if ($student->state_id == $admin_state) {
                                $cgst_percentage = $gst_setting->cgst;
                                $sgst_percentage = $gst_setting->sgst;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                                $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $final_amount = $package_cost_after_discount + $total_gst_amount;
                                $studentPackageData['gst_type'] = 'CGST + SGST';
                                $studentPackageData['igst_percentage'] = 0;
                                $studentPackageData['cgst_percentage'] = $cgst_percentage;
                                $studentPackageData['sgst_percentage'] = $sgst_percentage;
                                $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                                $studentPackageData['igst_amount'] = 0;
                                $studentPackageData['cgst_amount'] = round($cgst_amount, 2);
                                $studentPackageData['sgst_amount'] = round($sgst_amount, 2);
                                $studentPackageData['total_gst_amount'] = $total_gst_amount;
                                $studentPackageData['final_amount'] = round($final_amount, 2);
                            } else {
                                $igst_percentage = $gst_setting->igst;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                                $total_gst_amount = $igst_amount;
                                $final_amount = $package_cost_after_discount + $total_gst_amount;
                                $studentPackageData['gst_type'] = 'IGST';
                                $studentPackageData['igst_percentage'] = $igst_percentage;
                                $studentPackageData['cgst_percentage'] = 0;
                                $studentPackageData['sgst_percentage'] = 0;
                                $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                                $studentPackageData['igst_amount'] = round($igst_amount, 2);
                                $studentPackageData['cgst_amount'] = 0;
                                $studentPackageData['sgst_amount'] = 0;
                                $studentPackageData['total_gst_amount'] = $total_gst_amount;
                                $studentPackageData['final_amount'] = round($final_amount, 2);
                            }
                        } else {
                            $studentPackageData['gst_type'] = Null;
                            $studentPackageData['igst_percentage'] = 0;
                            $studentPackageData['cgst_percentage'] = 0;
                            $studentPackageData['sgst_percentage'] = 0;
                            $studentPackageData['total_gst_percentage'] = 0;
                            $studentPackageData['igst_amount'] = 0;
                            $studentPackageData['cgst_amount'] = 0;
                            $studentPackageData['sgst_amount'] = 0;
                            $studentPackageData['total_gst_amount'] = 0;
                            $studentPackageData['final_amount'] = $package_cost_after_discount;
                        }
                        $studentPackageData['total_number_of_tests'] = $test_series->total_number_of_tests;
                        $studentPackageData['number_of_attempt_allowed'] = $test_series->number_of_attempt_allowed;
                        $studentPackageData['reshuffle_allowed'] = $test_series->reshuffle_allowed;
                        $studentPackageData['package_validity'] = $test_series->validity;
                    } else {
                        $testpackage = TestPackage::findOrFail($package);
                        $extra_discount_amount = $testpackage->cost_after_discount * ($extra_discount / 100);
                        $package_cost_after_discount = $testpackage->cost_after_discount - $extra_discount_amount;
                        $studentPackageData["testpackage_id"] = $testpackage->id;
                        $studentPackageData["package_name"] = $testpackage->name;
                        $studentPackageData["package_cost"] = $testpackage->cost;
                        $studentPackageData["package_discount"] = $testpackage->discount;
                        $studentPackageData["package_cost_after_discount"] = $testpackage->cost_after_discount;
                        $studentPackageData['package_discount_amount'] = $testpackage->cost - $testpackage->cost_after_discount;
                        $studentPackageData['extra_discount'] = $extra_discount;
                        $studentPackageData['extra_discount_amount'] = $extra_discount_amount;
                        $studentPackageData['package_cost_after_extra_discount'] = $package_cost_after_discount;
                        $studentPackageData['gst_applicable'] = $gst_applicable;
                        if ($gst_applicable == 'yes') {
                            if ($student->state_id == $admin_state) {
                                $cgst_percentage = $gst_setting->cgst;
                                $sgst_percentage = $gst_setting->sgst;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                                $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $final_amount = $package_cost_after_discount + $total_gst_amount;
                                $studentPackageData['gst_type'] = 'CGST + SGST';
                                $studentPackageData['igst_percentage'] = 0;
                                $studentPackageData['cgst_percentage'] = $cgst_percentage;
                                $studentPackageData['sgst_percentage'] = $sgst_percentage;
                                $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                                $studentPackageData['igst_amount'] = 0;
                                $studentPackageData['cgst_amount'] = round($cgst_amount, 2);
                                $studentPackageData['sgst_amount'] = round($sgst_amount, 2);
                                $studentPackageData['total_gst_amount'] = $total_gst_amount;
                                $studentPackageData['final_amount'] = round($final_amount, 2);
                            } else {
                                $igst_percentage = $gst_setting->igst;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                                $total_gst_amount = $igst_amount;
                                $final_amount = $package_cost_after_discount + $total_gst_amount;
                                $studentPackageData['gst_type'] = 'IGST';
                                $studentPackageData['igst_percentage'] = $igst_percentage;
                                $studentPackageData['cgst_percentage'] = 0;
                                $studentPackageData['sgst_percentage'] = 0;
                                $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                                $studentPackageData['igst_amount'] = round($igst_amount, 2);
                                $studentPackageData['cgst_amount'] = 0;
                                $studentPackageData['sgst_amount'] = 0;
                                $studentPackageData['total_gst_amount'] = $total_gst_amount;
                                $studentPackageData['final_amount'] = round($final_amount, 2);
                            }
                        } else {
                            $studentPackageData['gst_type'] = Null;
                            $studentPackageData['igst_percentage'] = 0;
                            $studentPackageData['cgst_percentage'] = 0;
                            $studentPackageData['sgst_percentage'] = 0;
                            $studentPackageData['total_gst_percentage'] = 0;
                            $studentPackageData['igst_amount'] = 0;
                            $studentPackageData['cgst_amount'] = 0;
                            $studentPackageData['sgst_amount'] = 0;
                            $studentPackageData['total_gst_amount'] = 0;
                            $studentPackageData['final_amount'] = $package_cost_after_discount;
                        }
                        $studentPackageData['total_number_of_tests'] = $testpackage->total_number_of_tests;
                        $studentPackageData['number_of_attempt_allowed'] = $testpackage->number_of_attempt_allowed;
                        $studentPackageData['reshuffle_allowed'] = $testpackage->reshuffle_allowed;
                        $studentPackageData['package_validity'] = $testpackage->validity;
                    }
                } else {
                    $exam_type = $request->exam_type_single;
                    $university = $request->university_single;
                    $course = $request->course_single;
                    $semester = $request->semester_single;
                    $board = $request->board_single;
                    $grade = $request->grade_single;
                    $test_ids = array_values(array_filter(explode(',', $request->test)));
                    $extra_discount = $request->extra_discount_single;
                    $gst_applicable = $request->gst_applicable_single;
                    $tests = Test::whereIn('id', $test_ids)->get();
                    $studentPackageData = array(
                        'student_id' => $student->id,
                        'order_number' => $order_number,
                        'package_language' => $package_language,
                        'package_type' => $package_type,
                        'purchasing_type' => $purchasing_type,
                        'exam_type' => $exam_type,
                        'university_id' => $university,
                        'course_id' => $course,
                        'semester_id' => $semester,
                        'board_id' => $board,
                        'grade_id' => $grade,
                        'total_number_of_tests' => $tests->count(),
                        'number_of_attempt_allowed' => implode(',', $tests->pluck('reattemptnumber')->toArray()),
                        'reshuffle_allowed' => implode(',', $tests->pluck('questionshuffling')->toArray()),
                        'package_validity' => 30,
                        'package_status' => 'pending',
                        'payment_status' => 'pending',
                    );
                    $cost = $tests->SUM('cost');
                    $discount = $tests->SUM('discount');
                    $discount_value = $tests->SUM('cost') - $tests->SUM('cost_after_discount');
                    $cost_after_discount = $tests->SUM('cost_after_discount');

                    $extra_discount_amount = $cost_after_discount * ($extra_discount / 100);
                    $package_cost_after_discount = $cost_after_discount - $extra_discount_amount;
                    $studentPackageData["test_ids"] = implode(',', $tests->pluck('id')->toArray());
                    $studentPackageData["package_name"] = implode(',', $tests->pluck('name')->toArray());
                    $studentPackageData["package_cost"] = $cost;
                    $studentPackageData["package_discount"] = $discount;
                    $studentPackageData["package_cost_after_discount"] = $cost_after_discount;
                    $studentPackageData['package_discount_amount'] = $cost - $cost_after_discount;
                    $studentPackageData['extra_discount'] = $extra_discount;
                    $studentPackageData['extra_discount_amount'] = $extra_discount_amount;
                    $studentPackageData['package_cost_after_extra_discount'] = $package_cost_after_discount;
                    $studentPackageData['gst_applicable'] = $gst_applicable;
                    if ($gst_applicable == 'yes') {
                        if ($student->state_id == $admin_state) {
                            $cgst_percentage = $gst_setting->cgst;
                            $sgst_percentage = $gst_setting->sgst;
                            $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                            $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                            $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                            $total_gst_amount = $sgst_amount + $cgst_amount;
                            $final_amount = $package_cost_after_discount + $total_gst_amount;
                            $studentPackageData['gst_type'] = 'CGST + SGST';
                            $studentPackageData['igst_percentage'] = 0;
                            $studentPackageData['cgst_percentage'] = $cgst_percentage;
                            $studentPackageData['sgst_percentage'] = $sgst_percentage;
                            $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                            $studentPackageData['igst_amount'] = 0;
                            $studentPackageData['cgst_amount'] = round($cgst_amount, 2);
                            $studentPackageData['sgst_amount'] = round($sgst_amount, 2);
                            $studentPackageData['total_gst_amount'] = $total_gst_amount;
                            $studentPackageData['final_amount'] = round($final_amount, 2);
                        } else {
                            $igst_percentage = $gst_setting->igst;
                            $total_gst_percentage = $igst_percentage;
                            $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                            $total_gst_amount = $igst_amount;
                            $final_amount = $package_cost_after_discount + $total_gst_amount;
                            $studentPackageData['gst_type'] = 'IGST';
                            $studentPackageData['igst_percentage'] = $igst_percentage;
                            $studentPackageData['cgst_percentage'] = 0;
                            $studentPackageData['sgst_percentage'] = 0;
                            $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                            $studentPackageData['igst_amount'] = round($igst_amount, 2);
                            $studentPackageData['cgst_amount'] = 0;
                            $studentPackageData['sgst_amount'] = 0;
                            $studentPackageData['total_gst_amount'] = $total_gst_amount;
                            $studentPackageData['final_amount'] = round($final_amount, 2);
                        }
                    } else {
                        $studentPackageData['gst_type'] = Null;
                        $studentPackageData['igst_percentage'] = 0;
                        $studentPackageData['cgst_percentage'] = 0;
                        $studentPackageData['sgst_percentage'] = 0;
                        $studentPackageData['total_gst_percentage'] = 0;
                        $studentPackageData['igst_amount'] = 0;
                        $studentPackageData['cgst_amount'] = 0;
                        $studentPackageData['sgst_amount'] = 0;
                        $studentPackageData['total_gst_amount'] = 0;
                        $studentPackageData['final_amount'] = $package_cost_after_discount;
                    }
                }
                $student_package = Studentpackage::create($studentPackageData);
                if ($purchasing_type == 'single_paper') {
                    foreach ($tests as $test) {
                        Studentpackagedetail::create([
                            'studentpackage_id' => $student_package->id,
                            'test_level_id' => $test->test_level_id,
                            'test_id' => $test->id,
                        ]);
                    }
                } else {
                    if ($student_package->exam_type == 'category_wise') {
                        if (isset($test_series->test_series_details) && count($test_series->test_series_details) > 0) {
                            foreach ($test_series->test_series_details as $test_series_detail) {
                                Studentpackagedetail::create([
                                    'studentpackage_id' => $student_package->id,
                                    'test_level_id' => $test_series_detail->test_level_id,
                                    'test_id' => $test_series_detail->test_id,
                                    'is_previous' => $test_series_detail->is_previous,
                                ]);
                            }
                        }
                    } else {
                        if (isset($testpackage->testpackagedetails) && count($testpackage->testpackagedetails) > 0) {
                            foreach ($testpackage->testpackagedetails as $testpackagedetail) {
                                Studentpackagedetail::create([
                                    'studentpackage_id' => $student_package->id,
                                    'test_level_id' => $testpackagedetail->test_level_id,
                                    'test_id' => $testpackagedetail->test_id,
                                ]);
                            }
                        }
                    }
                }
                DB::commit();
                return response()->json([
                    "success" => true,
                    "registration_number" => $student->registration_number,
                    "order_number" => $student_package->order_number,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function studentpackagepayment($registration_number, $order_number)
    {
        try {
            $gst_setting = GstSetting::first();
            $admin_state = Auth::user()->state_id;
            $student = Student::where('registration_number', $registration_number)->firstOrFail();
            $student_package = Studentpackage::where('student_id', $student->id)->where('order_number', $order_number)->firstOrFail();
            return view('admin.student.student-package-payment')->with([
                'student' => $student,
                'student_package' => $student_package,
                'gst_setting' => $gst_setting,
                'admin_state' => $admin_state,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function studentcart($registration_number, $order_number)
    {
        try {
            $student = Student::where('registration_number', $registration_number)->firstOrFail();
            $student_package = Studentpackage::where('student_id', $student->id)->where('order_number', $order_number)->firstOrFail();
            return view('admin.student.student-cart')->with([
                'student' => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function applyCoupon(Request $request, $student_id, $studentpackage_id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail($student_id);
                $student_package = Studentpackage::findOrFail($studentpackage_id);
                $coupon = Coupon::where('coupon_code', $request->coupon_code)->where('number_of_use_remaining', '>', 0)->where('status', 'active')->whereDate('active_from', '<=', now())->whereDate('active_till', '>=', now())->first();
                if ($coupon) {
                    $subtotal = 0;
                    if ($coupon->exam_type == 'course_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('university_id', explode(',', $coupon->university_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('university_id', explode(',', $coupon->university_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } elseif ($coupon->exam_type == 'category_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('exam_category_id', explode(',', $coupon->exam_category_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('exam_category_id', explode(',', $coupon->exam_category_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } elseif ($coupon->exam_type == 'board_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('board_id', explode(',', $coupon->board_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('board_id', explode(',', $coupon->board_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => [
                                    'Cannot Apply coupon',
                                ],
                            ],
                        ]);
                    }
                    if ($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if ($coupon->discount_type == 'percentage') {
                            $discount = $subtotal - ($subtotal * ($coupon->discount) / 100);
                            if ($coupon->max_discount > $discount) {
                                return response()->json([
                                    'success' => true,
                                    'coupon_discount' => $discount,
                                ]);
                            } else {
                                return response()->json([
                                    'success' => true,
                                    'coupon_discount' => $coupon->max_discount,
                                ]);
                            }
                        } else {
                            return response()->json([
                                'success' => true,
                                'coupon_discount' => $coupon->discount,
                            ]);
                        }
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => [
                                    'Subtotal Not applicable',
                                ],
                            ],
                        ]);
                    }
                } else {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'coupon_code' => [
                                'Enter Valid Coupon',
                            ],
                        ],
                    ]);
                }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }

        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function submitstudentpackagepayment(Request $request, $student_id, $studentpackage_id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'nullable',
            'extra_discount' => 'required|gte:0',
            'gst_applicable' => 'required',
            'payment_method' => 'required',
            'online_payment_mode' => 'required_if:payment_method,online',
            'collected_person_name' => 'required_if:payment_method,cash',
            'collected_person_mobile_number' => 'required_if:payment_method,cash',
            'cheque_number' => 'required_if:payment_method,cheque',
            'cheque_date' => 'required_if:payment_method,cheque',
            'bank_name' => 'required_if:payment_method,cheque',
            'bank_branch' => 'required_if:payment_method,cheque',
            'utr_number' => 'required_if:payment_method,netbanking',
            'utr_date' => 'required_if:payment_method,netbanking',
            'utr_document' => 'required_if:payment_method,netbanking',
            'wallet' => 'required_if:payment_method,wallet',
            'wallet_order_number' => 'required_if:payment_method,wallet',
            'wallet_payment_date' => 'required_if:payment_method,wallet',
            'wallet_document' => 'required_if:payment_method,wallet',
            'pos_bill_number' => 'required_if:payment_method,pos',
            'pos_document' => 'required_if:payment_method,pos',
            'pay_later_deactivation_date' => 'required_if:payment_method,pay_later',
            'remark' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail($student_id);
                $student_package = Studentpackage::findOrFail($studentpackage_id);
                $coupon = Coupon::where('coupon_code', $request->coupon_code)->where('number_of_use_remaining', '>', 0)->where('status', 'active')->whereDate('active_from', '<=', now())->whereDate('active_till', '>=', now())->first();
                $coupon_discount = 0;
                $coupon_code = $coupon->coupon_code ?? Null;
                if ($coupon) {
                    if ($coupon->exam_type == 'course_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('university_id', explode(',', $coupon->university_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('university_id', explode(',', $coupon->university_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } elseif ($coupon->exam_type == 'category_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('exam_category_id', explode(',', $coupon->exam_category_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('exam_category_id', explode(',', $coupon->exam_category_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } elseif ($coupon->exam_type == 'board_wise') {
                        $student_package_cost = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('board_id', explode(',', $coupon->board_ids))->get()->SUM('package_cost_after_discount');
                        $student_single_test_cost = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->whereIn('board_id', explode(',', $coupon->board_ids))->where('purchasing_type', 'single_paper')->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost + $student_single_test_cost;
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => [
                                    'Cannot Apply coupon',
                                ],
                            ],
                        ]);
                    }
                    if ($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if ($coupon->discount_type == 'percentage') {
                            $discount = $subtotal - ($subtotal * ($coupon->discount) / 100);
                            if ($coupon->max_discount > $discount) {
                                $coupon_discount = $discount;
                            } else {
                                $coupon_discount = $coupon->max_discount;
                            }
                        } else {
                            $coupon_discount = $coupon->discount;
                        }
                        $coupon->update([
                            'number_used' => $coupon->number_used + 1,
                            'number_of_use_remaining' => $coupon->number_of_use_remaining - 1,
                        ]);
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => [
                                    'Subtotal Not applicable',
                                ],
                            ],
                        ]);
                    }
                }
                $order_cost_after_discount = $student_package->order_cost_after_discount;
                $order_cost_after_coupon_discount = $order_cost_after_discount - $coupon_discount;
                $extra_discount = $request->extra_discount;
                $extra_discount_amount = $order_cost_after_coupon_discount * ($extra_discount / 100);
                $order_cost_after_extra_discount = $order_cost_after_coupon_discount - $extra_discount_amount;
                $gst_setting = GstSetting::first();
                $admin_state = Auth::user()->state_id;
                $gst_applicable = $request->gst_applicable;
                $data = array(
                    'coupon_code' => $coupon_code,
                    'coupon_discount' => $coupon_discount,
                    'order_cost_after_coupon_discount' => $order_cost_after_coupon_discount,
                    'extra_discount' => $extra_discount,
                    'extra_discount_amount' => $extra_discount_amount,
                    'order_cost_after_extra_discount' => $order_cost_after_extra_discount,
                    'gst_applicable' => $gst_applicable,
                    'payment_method' => $request->payment_method,
                    'pay_later_deactivation_date' => $request->pay_later_deactivation_date,
                    'remark' => $request->remark,
                );
                if ($gst_applicable == 'yes') {
                    if ($student->state_id == $admin_state) {
                        $cgst_percentage = $gst_setting->cgst;
                        $sgst_percentage = $gst_setting->sgst;
                        $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                        $sgst_amount = $order_cost_after_extra_discount * ($sgst_percentage / 100);
                        $cgst_amount = $order_cost_after_extra_discount * ($cgst_percentage / 100);
                        $total_gst_amount = $sgst_amount + $cgst_amount;
                        $order_cost_after_gst = $order_cost_after_extra_discount + $total_gst_amount;
                        $data['gst_type'] = 'CGST + SGST';
                        $data['igst_percentage'] = 0;
                        $data['cgst_percentage'] = $cgst_percentage;
                        $data['sgst_percentage'] = $sgst_percentage;
                        $data['total_gst_percentage'] = $total_gst_percentage;
                        $data['igst_amount'] = 0;
                        $data['cgst_amount'] = round($cgst_amount, 2);
                        $data['sgst_amount'] = round($sgst_amount, 2);
                        $data['total_gst_amount'] = $total_gst_amount;
                        $data['order_cost_after_gst'] = round($order_cost_after_gst, 2);
                    } else {
                        $igst_percentage = $gst_setting->igst;
                        $total_gst_percentage = $igst_percentage;
                        $igst_amount = $order_cost_after_extra_discount * ($igst_percentage / 100);
                        $total_gst_amount = $igst_amount;
                        $order_cost_after_gst = $order_cost_after_extra_discount + $total_gst_amount;
                        $data['gst_type'] = 'IGST';
                        $data['igst_percentage'] = $igst_percentage;
                        $data['cgst_percentage'] = 0;
                        $data['sgst_percentage'] = 0;
                        $data['total_gst_percentage'] = $total_gst_percentage;
                        $data['igst_amount'] = round($igst_amount, 2);
                        $data['cgst_amount'] = 0;
                        $data['sgst_amount'] = 0;
                        $data['total_gst_amount'] = $total_gst_amount;
                        $data['order_cost_after_gst'] = round($order_cost_after_gst, 2);
                    }
                } else {
                    $data['gst_type'] = Null;
                    $data['igst_percentage'] = 0;
                    $data['cgst_percentage'] = 0;
                    $data['sgst_percentage'] = 0;
                    $data['total_gst_percentage'] = 0;
                    $data['igst_amount'] = 0;
                    $data['cgst_amount'] = 0;
                    $data['sgst_amount'] = 0;
                    $data['total_gst_amount'] = 0;
                    $data['order_cost_after_gst'] = $order_cost_after_extra_discount;
                }
                if ($request->payment_method == 'cash') {
                    $data['collected_person_name'] = $request->collected_person_name;
                    $data['collected_person_mobile_number'] = $request->collected_person_mobile_number;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = now();
                    $data['payment_approved'] = 'yes';
                } elseif ($request->payment_method == 'cheque') {
                    $data['cheque_number'] = $request->cheque_number;
                    $data['cheque_date'] = $request->cheque_date;
                    $data['bank_name'] = $request->bank_name;
                    $data['bank_branch'] = $request->bank_branch;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = now();
                    $data['payment_approved'] = 'yes';
                } elseif ($request->payment_method == 'netbanking') {
                    $data['utr_number'] = $request->utr_number;
                    $data['utr_date'] = $request->utr_date;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = now();
                    $data['payment_approved'] = 'yes';
                } elseif ($request->payment_method == 'pos') {
                    $data['pos_bill_number'] = $request->pos_bill_number;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = now();
                    $data['payment_approved'] = 'yes';
                } elseif ($request->payment_method == 'wallet') {
                    $data['wallet'] = $request->wallet;
                    $data['wallet_order_number'] = $request->wallet_order_number;
                    $data['wallet_payment_date'] = $request->wallet_payment_date;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = now();
                    $data['payment_approved'] = 'yes';
                } elseif ($request->payment_method == 'pay_later') {
                    $data['payment_status'] = 'pending';
                    $data['order_status'] = 'pending';
                    $data['order_activation_date'] = Null;
                    $data['order_payment_date'] = Null;
                } elseif ($request->payment_method == 'pay_later_act') {
                    $data['payment_status'] = 'pending';
                    $data['order_status'] = 'active';
                    $data['order_activation_date'] = now()->toDateString();
                    $data['order_payment_date'] = Null;
                } elseif ($request->payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['payment_approved'] = 'yes';
                    $data['transaction_number'] = Str::uuid();
                    $data['transaction_detail'] = 'Transaction Details Here';
                    $data['order_activation_date'] = now();
                    $data['order_payment_date'] = now();
                }

                if ($request->hasFile('utr_document')) {
                    $data['utr_document'] = $request->utr_document->store('admin/students/' . $student->registration_number . '/' . $student_package->order_number);
                }
                if ($request->hasFile('pos_document')) {
                    $data['pos_document'] = $request->pos_document->store('admin/students/' . $student->registration_number . '/' . $student_package->order_number);
                }
                if ($request->hasFile('wallet_document')) {
                    $data['wallet_document'] = $request->wallet_document->store('admin/students/' . $student->registration_number . '/' . $student_package->order_number);
                }
                $student_package->update($data);
                $student_package_details = Studentpackagedetail::where('studentpackage_id', $student_package->id)->get();
                foreach ($student_package_details as $student_package_detail) {
                    if ($request->payment_method == 'pay_later') {
                        $student_package_detail->update([
                            'package_activation_date' => Null,
                            'package_expiry_date' => Null,
                            'package_status' => 'pending'
                        ]);
                    } else {
                        $student_package_detail->update([
                            'package_activation_date' => now()->toDateString(),
                            'package_expiry_date' => now()->addDay($student_package_detail->package_validity)->toDateString(),
                            'package_status' => 'active'
                        ]);
                    }
                }
                $student_package_tests = StudentPackageTest::where('studentpackage_id', $student_package->id)->get();
                foreach ($student_package_tests as $student_package_test) {
                    if ($request->payment_method == 'pay_later') {
                        $student_package_test->update([
                            'test_activation_date' => Null,
                            'test_expiry_date' => Null,
                            'test_status' => 'pending'
                        ]);
                    } else {
                        $student_package_test->update([
                            'test_activation_date' => now()->toDateString(),
                            'test_expiry_date' => now()->addDay(30)->toDateString(),
                            'test_status' => 'active'
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    "success" => True,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function studentpaymenthistory($id)
    {
        try {
            $student = Student::findOrFail($id);
            return view('admin.student.student-payment-history')->with([
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-student.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function fetchorderdetail($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.order-detail')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchordertransactiondetail($id)
    {
        try {
            $student_package = Studentpackage::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.student-order-transaction-detail')->with([
                    'student_package' => $student_package,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function changestatus($id)
    {
        $student = Student::findOrFail($id);
        if ($student->status == 'active') {
            $status = 'block';
        } else {
            $status = 'active';
        }
        $student->update(['status' => $status]);
        return response()->json([
            'success' => true,
        ]);
    }

    public function fetchstudentpackagebyselections(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'package_type' => 'required',
            'package_language' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'purchasing_type' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $selected_test_ids = explode(',', $request->selected_test_ids);
                $selected_test_series_ids = explode(',', $request->selected_test_series_ids);
                $selected_test_package_ids = explode(',', $request->selected_test_package_ids);
                if ($request->purchasing_type == 'package_wise') {
                    if ($request->exam_type == 'category_wise') {
                        $packages = TestSeries::where('testlanguage', $request->package_language)
                            ->where('exam_category_id', $request->exam_category_id)
                            ->where('test_type', $request->package_type)
                            ->where('is_current_version', 1)
                            ->where('status', 'active')
                            ->where('disabled', 'no')
                            ->get();
                    } else {
                        $packages = TestPackage::where('testlanguage', $request->package_language)
                            ->where('exam_type', $request->exam_type)
                            ->where('board_id', $request->board)
                            ->where('grade_id', $request->grade)
                            ->where('university_id', $request->university)
                            ->where('course_id', $request->course)
                            ->where('test_type', $request->package_type)
                            ->where('status', 'active')
                            ->where('disabled', 'no')
                            ->get();
                    }
                    return response()->json([
                        "success" => true,
                        "data_count" => $packages->count(),
                        "html" => view('admin.ajax.student-order-package-list')->with([
                            'packages' => $packages,
                            'exam_type' => $exam_type,
                            'selected_test_series_ids' => $selected_test_series_ids,
                            'selected_test_package_ids' => $selected_test_package_ids,
                        ])->render(),
                    ]);
                } else {
                    if ($request->exam_type == 'course_wise') {
                        $tests = Test::where('testlanguage', $request->package_language)
                            ->where('exam_type', $request->exam_type)
                            ->where('university_id', $request->university)
                            ->where('course_id', $request->course)
                            ->where('testmode', $request->package_type)
                            ->where('paper_type', 'normal')
                            ->where('status', 'active')
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->get();
                    } elseif ($request->exam_type == 'board_wise') {
                        $tests = Test::where('testlanguage', $request->package_language)
                            ->where('exam_type', $request->exam_type)
                            ->where('board_id', $request->board)
                            ->where('grade_id', $request->grade)
                            ->where('testmode', $request->package_type)
                            ->where('paper_type', 'normal')
                            ->where('status', 'active')
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->get();
                    } else {
                        $tests = Test::where('testlanguage', $request->package_language)
                            ->where('exam_type', $request->exam_type)
                            ->where('exam_category_id', $request->exam_category)
                            ->where('testmode', $request->package_type)
                            ->where('paper_type', 'normal')
                            ->where('status', 'active')
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->get();
                    }
                    return response()->json([
                        "success" => true,
                        'data_count' => $tests->count(),
                        "html" => view('admin.ajax.student-order-test-list')->with([
                            'tests' => $tests,
                            'exam_type' => $exam_type,
                            'selected_test_ids' => $selected_test_ids,
                        ])->render(),
                    ]);
                }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function submitstudentpackagebyselections(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [

        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail($id);
                $selected_test_ids = array_values(array_filter(explode(',', $request->selected_test_ids)));
                $selected_test_count = count($selected_test_ids);
                $selected_test_series_ids = array_values(array_filter(explode(',', $request->selected_test_series_ids)));
                $selected_test_series_count = count($selected_test_series_ids);
                $selected_test_package_ids = array_values(array_filter(explode(',', $request->selected_test_package_ids)));
                $selected_test_package_count = count($selected_test_package_ids);
                $total_cart_count = $selected_test_count + $selected_test_series_count + $selected_test_package_count;
                if ($total_cart_count == 0) {
                    return response()->json([
                        'success' => false,
                        'msgText' => "NO Test Or Package Selected",
                    ]);
                }
                while (true) {
                    $order_number = 'SPN-' . random_int(1000000, 9999999);
                    if (!Studentpackage::where('order_number', $order_number)->exists()) {
                        break;
                    }
                }
                $tests = Test::whereIn('id', $selected_test_ids)->get();
                $testpackages = TestPackage::whereIn('id', $selected_test_package_ids)->get();
                $test_series = TestSeries::whereIn('id', $selected_test_series_ids)
                    ->where('is_current_version', 1)
                    ->get();
                $tests_cost = $tests->SUM('cost');
                $testpackages_cost = $testpackages->SUM('cost');
                $test_series_cost = $test_series->SUM('cost');
                $total_cost = $tests_cost + $testpackages_cost + $test_series_cost;
                $tests_discount = $tests->SUM('discount');
                $testpackages_discount = $testpackages->SUM('discount');
                $test_series_discount = $test_series->SUM('discount');
                $total_discount = $tests_discount + $testpackages_discount + $test_series_discount;
                $tests_cost_after_discount = $tests->SUM('cost_after_discount');
                $testpackages_cost_after_discount = $testpackages->SUM('cost_after_discount');
                $test_series_cost_after_discount = $test_series->SUM('cost_after_discount');
                $total_cost_after_discount = $tests_cost_after_discount + $testpackages_cost_after_discount + $test_series_cost_after_discount;
                $studentPackageData = array(
                    'student_id' => $student->id,
                    'order_number' => $order_number,
                    'total_items' => $total_cart_count,
                    'order_cost' => $total_cost,
                    'order_discount' => $total_discount / $total_cart_count,
                    'order_discount_amount' => $total_cost - $total_cost_after_discount,
                    'order_cost_after_discount' => $total_cost_after_discount,
                    'extra_discount' => 0,
                    'extra_discount_amount' => 0,
                    'order_cost_after_extra_discount' => $total_cost_after_discount,
                    'gst_applicable' => 'no',
                    'gst_type' => Null,
                    'igst_percentage' => 0,
                    'cgst_percentage' => 0,
                    'sgst_percentage' => 0,
                    'total_gst_percentage' => 0,
                    'igst_amount' => 0,
                    'cgst_amount' => 0,
                    'sgst_amount' => 0,
                    'total_gst_amount' => 0,
                    'order_cost_after_gst' => $total_cost_after_discount,
                    'payment_method' => Null,
                    'online_payment_mode' => Null,
                    'collected_person_name' => Null,
                    'collected_person_mobile_number' => Null,
                    'cheque_number' => Null,
                    'cheque_date' => Null,
                    'bank_name' => Null,
                    'bank_branch' => Null,
                    'utr_number' => Null,
                    'utr_date' => Null,
                    'wallet' => Null,
                    'wallet_order_number' => Null,
                    'wallet_payment_date' => Null,
                    'pos_bill_number' => Null,
                    'pay_later_deactivation_date' => Null,
                    'remark' => Null,
                    'transaction_number' => Null,
                    'transaction_detail' => Null,
                    'utr_document' => Null,
                    'pos_document' => Null,
                    'wallet_document' => Null,
                    'order_activation_date' => Null,
                    'order_payment_date' => Null,
                    'order_status' => 'pending',
                    'payment_status' => 'pending',
                );
                $studentpackage = Studentpackage::create($studentPackageData);
                if (isset($testpackages) && count($testpackages) > 0) {
                    foreach ($testpackages as $testpackage) {
                        $studentPackageDetailData = array(
                            'student_id' => $student->id,
                            'studentpackage_id' => $studentpackage->id,
                            'test_series_id' => Null,
                            'testpackage_id' => $testpackage->id,
                            'package_type' => $testpackage->test_type,
                            'package_language' => $testpackage->testlanguage,
                            'exam_type' => $testpackage->exam_type,
                            'university_id' => $testpackage->university_id,
                            'course_id' => $testpackage->course_id,
                            'semester_id' => $testpackage->semester_id,
                            'board_id' => $testpackage->board_id,
                            'grade_id' => $testpackage->grade_id,
                            'package_name' => $testpackage->name,
                            'package_description' => $testpackage->feature,
                            'package_cost' => $testpackage->cost,
                            'package_discount' => $testpackage->discount,
                            'package_discount_amount' => $testpackage->cost - $testpackage->cost_after_discount,
                            'package_cost_after_discount' => $testpackage->cost_after_discount,
                            'total_number_of_tests' => $testpackage->total_number_of_tests,
                            'number_of_attempt_allowed' => $testpackage->number_of_attempt_allowed,
                            'reshuffle_allowed' => $testpackage->reshuffle_allowed,
                            'package_validity' => $testpackage->validity,
                            'package_activation_date' => Null,
                            'package_expiry_date' => Null,
                            'package_status' => 'pending',
                            'data_details' => $testpackage->data_details,
                        );
                        $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                        if (isset($testpackage->testpackagedetails) && count($testpackage->testpackagedetails) > 0) {
                            foreach ($testpackage->testpackagedetails as $testpackagedetail) {
                                $test = Test::findOrFail($testpackagedetail->test_id);
                                $studentPackageDetailTestsData = array(
                                    'student_id' => $student->id,
                                    'studentpackage_id' => $studentpackage->id,
                                    'studentpackagedetail_id' => $studentpackagedetail->id,
                                    'test_language' => $test->testlanguage,
                                    'purchase_type' => 'package',
                                    'paper_type' => $test->paper_type,
                                    'exam_type' => $test->exam_type,
                                    'year' => $test->year,
                                    'competitive_commission_id' => $test->competitive_commission_id,
                                    'exam_category_id' => $test->exam_category_id,
                                    'competitive_topic_ids' => $test->competitive_topic_ids,
                                    'board_id' => $test->board_id,
                                    'grade_id' => $test->grade_id,
                                    'university_id' => $test->university_id,
                                    'course_id' => $test->course_id,
                                    'semester_id' => $test->semester_id,
                                    'questioncategory' => $test->questioncategory,
                                    'subject_id' => $test->subject_id,
                                    'test_series_id' => Null,
                                    'testpackage_id' => $testpackage->id,
                                    'test_id' => $testpackagedetail->test_id,
                                    'name' => $test->name,
                                    'duration' => $test->duration,
                                    'test_level_id' => $test->test_level_id,
                                    'total_questions' => $test->total_questions,
                                    'total_marks' => $test->total_marks,
                                    'test_instruction_id' => $test->test_instruction_id,
                                    'result_date_time' => $test->resultdatetime,
                                    'test_solution_url' => $test->testsolutionurl,
                                    'test_result_system' => $test->testresultsystem,
                                    'test_mode' => $test->testmode,
                                    'cost' => $test->cost,
                                    'discount' => $test->discount,
                                    'cost_after_discount' => $test->cost_after_discount,
                                    'pdf_cost' => $test->pdf_cost,
                                    'pdf' => $test->pdf,
                                    'security_mode' => $test->securitymode,
                                    'question_shuffling' => $test->questionshuffling,
                                    're_attempt_allowed' => $test->reattempt,
                                    're_attempt_number' => $test->reattemptnumber,
                                    'calculator_allowed' => $test->calculatorallowed,
                                    'equation_from_browser' => $test->equationfrombrowser,
                                    'has_negative_marks' => $test->has_negative_marks,
                                    'question_type_mcq' => $test->question_type_mcq,
                                    'number_of_questions_mcq' => $test->number_of_questions_mcq,
                                    'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                    'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                    'question_type_mca' => $test->question_type_mca,
                                    'number_of_questions_mca' => $test->number_of_questions_mca,
                                    'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                    'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                    'question_type_digit_numeric' => $test->question_type_digit_numeric,
                                    'number_of_questions_digit_numeric' => $test->number_of_questions_digit_numeric,
                                    'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                    'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                    'question_type_passage' => $test->question_type_passage,
                                    'number_of_questions_passage' => $test->number_of_questions_passage,
                                    'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                    'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                    'question_type_reasoning' => $test->question_type_reasoning,
                                    'number_of_questions_reasoning' => $test->number_of_questions_reasoning,
                                    'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                    'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                    'question_type_true_false' => $test->question_type_true_false,
                                    'number_of_questions_true_false' => $test->number_of_questions_true_false,
                                    'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                    'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                    'purchasing_type' => 'package_wise',
                                    'is_previous' => Null,
                                    'test_validity' => 30,
                                    'test_activation_date' => Null,
                                    'test_expiry_date' => Null,
                                    'test_status' => 'pending',
                                    'image' => $test->image,
                                    'video' => $test->video,
                                );
                                $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                $question_ids = TestDetail::where('test_id', $test->id)->pluck('question_id')->toArray();
                                $questions = Question::whereIn('id', $question_ids)->get();
                                if (isset($questions) && count($questions) > 0) {
                                    foreach ($questions as $question) {
                                        StudentPackageTestQuestion::create([
                                            'student_id' => $student->id,
                                            'studentpackage_id' => $studentpackage->id,
                                            'studentpackagedetail_id' => $studentpackagedetail->id,
                                            'student_package_test_id' => $student_package_test->id,
                                            'exam_type' => $question->exam_type,
                                            'competitive_commission_id' => $question->competitive_commission_id,
                                            'exam_category_id' => $question->exam_category_id,
                                            'competitive_topic_id' => $question->competitive_topic_id,
                                            'board_id' => $question->board_id,
                                            'grade_id' => $question->grade_id,
                                            'university_id' => $question->university_id,
                                            'course_id' => $question->course_id,
                                            'semester_id' => $question->semester_id,
                                            'subject_id' => $question->subject_id,
                                            'topic_id' => $question->topic_id,
                                            'test_level_id' => $question->test_level_id,
                                            'haveinstruction' => $question->haveinstruction,
                                            'haveoptione' => $question->haveoptione,
                                            'havesolution' => $question->havesolution,
                                            'havepassage' => $question->havepassage,
                                            'questiontype' => $question->questiontype,
                                            'questionlanguage' => $question->questionlanguage,
                                            'instruction' => $question->instruction,
                                            'question' => $question->question,
                                            'passagecode' => $question->passagecode,
                                            'column1option' => $question->column1option,
                                            'column2option' => $question->column2option,
                                            'answer' => $question->answer,
                                            'answera' => $question->answera,
                                            'answerb' => $question->answerb,
                                            'answerc' => $question->answerc,
                                            'answerd' => $question->answerd,
                                            'answere' => $question->answere,
                                            'optiona' => $question->optiona,
                                            'optionb' => $question->optionb,
                                            'optionc' => $question->optionc,
                                            'optiond' => $question->optiond,
                                            'optione' => $question->optione,
                                            'solution' => $question->solution,
                                            'passagequestiontype' => $question->passagequestiontype,
                                            'answer_format' => $question->answer_format,
                                            'has_year' => $question->has_year,
                                            'year' => $question->year,
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }
                if (isset($test_series) && count($test_series) > 0) {
                    foreach ($test_series as $series) {
                        $studentPackageDetailData = array(
                            'student_id' => $student->id,
                            'studentpackage_id' => $studentpackage->id,
                            'test_series_id' => $series->id,
                            'testpackage_id' => Null,
                            'package_type' => $series->test_type,
                            'package_language' => $series->testlanguage,
                            'exam_type' => 'category_wise',
                            'university_id' => Null,
                            'course_id' => Null,
                            'semester_id' => Null,
                            'board_id' => Null,
                            'grade_id' => Null,
                            'competitive_commission_id' => $series->competitive_commission_id,
                            'exam_category_id' => $series->exam_category_id,
                            'test_series_category_id' => $series->test_series_category_id,
                            'package_name' => $series->name,
                            'package_description' => $series->description,
                            'package_cost' => $series->cost,
                            'package_discount' => $series->discount,
                            'package_discount_amount' => $series->cost - $series->cost_after_discount,
                            'package_cost_after_discount' => $series->cost_after_discount,
                            'total_number_of_tests' => $series->total_number_of_tests,
                            'number_of_attempt_allowed' => $series->number_of_attempt_allowed,
                            'reshuffle_allowed' => $series->reshuffle_allowed,
                            'package_validity' => $series->validity,
                            'package_activation_date' => Null,
                            'package_expiry_date' => Null,
                            'package_status' => 'pending',
                            'data_details' => $series->data_details,
                        );
                        $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                        if (isset($series->test_series_details) && count($series->test_series_details) > 0) {
                            foreach ($series->test_series_details as $test_series_detail) {
                                $test = Test::findOrFail($test_series_detail->test_id);
                                $studentPackageDetailTestsData = array(
                                    'student_id' => $student->id,
                                    'studentpackage_id' => $studentpackage->id,
                                    'studentpackagedetail_id' => $studentpackagedetail->id,
                                    'test_language' => $test->testlanguage,
                                    'purchase_type' => 'series',
                                    'exam_type' => $test->exam_type,
                                    'year' => $test->year,
                                    'competitive_commission_id' => $test->competitive_commission_id,
                                    'exam_category_id' => $test->exam_category_id,
                                    'competitive_topic_ids' => $test->competitive_topic_ids,
                                    'board_id' => $test->board_id,
                                    'grade_id' => $test->grade_id,
                                    'university_id' => $test->university_id,
                                    'course_id' => $test->course_id,
                                    'semester_id' => $test->semester_id,
                                    'questioncategory' => $test->questioncategory,
                                    'subject_id' => $test->subject_id,
                                    'testpackage_id' => Null,
                                    'test_series_id' => $series->id,
                                    'test_id' => $test_series_detail->test_id,
                                    'name' => $test->name,
                                    'duration' => $test->duration,
                                    'test_level_id' => $test->test_level_id,
                                    'total_questions' => $test->total_questions,
                                    'total_marks' => $test->total_marks,
                                    'test_instruction_id' => $test->test_instruction_id,
                                    'result_date_time' => $test->resultdatetime,
                                    'test_solution_url' => $test->testsolutionurl,
                                    'test_result_system' => $test->testresultsystem,
                                    'test_mode' => $test->testmode,
                                    'cost' => $test->cost,
                                    'discount' => $test->discount,
                                    'cost_after_discount' => $test->cost_after_discount,
                                    'pdf_cost' => $test->pdf_cost,
                                    'pdf' => $test->pdf,
                                    'security_mode' => $test->securitymode,
                                    'question_shuffling' => $test->questionshuffling,
                                    're_attempt_allowed' => $test->reattempt,
                                    're_attempt_number' => $test->reattemptnumber,
                                    'calculator_allowed' => $test->calculatorallowed,
                                    'equation_from_browser' => $test->equationfrombrowser,
                                    'has_negative_marks' => $test->has_negative_marks,
                                    'question_type_mcq' => $test->question_type_mcq,
                                    'number_of_questions_mcq' => $test->number_of_questions_mcq,
                                    'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                    'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                    'question_type_mca' => $test->question_type_mca,
                                    'number_of_questions_mca' => $test->number_of_questions_mca,
                                    'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                    'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                    'question_type_digit_numeric' => $test->question_type_digit_numeric,
                                    'number_of_questions_digit_numeric' => $test->number_of_questions_digit_numeric,
                                    'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                    'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                    'question_type_passage' => $test->question_type_passage,
                                    'number_of_questions_passage' => $test->number_of_questions_passage,
                                    'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                    'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                    'question_type_reasoning' => $test->question_type_reasoning,
                                    'number_of_questions_reasoning' => $test->number_of_questions_reasoning,
                                    'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                    'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                    'question_type_true_false' => $test->question_type_true_false,
                                    'number_of_questions_true_false' => $test->number_of_questions_true_false,
                                    'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                    'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                    'purchasing_type' => 'package_wise',
                                    'is_previous' => $test_series_detail->is_previous,
                                    'test_validity' => 30,
                                    'test_activation_date' => Null,
                                    'test_expiry_date' => Null,
                                    'test_status' => 'pending',
                                    'image' => $test->image,
                                    'video' => $test->video,
                                );
                                $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                $question_ids = TestDetail::where('test_id', $test->id)->pluck('question_id')->toArray();
                                $questions = Question::whereIn('id', $question_ids)->get();
                                if (isset($questions) && count($questions) > 0) {
                                    foreach ($questions as $question) {
                                        StudentPackageTestQuestion::create([
                                            'student_id' => $student->id,
                                            'studentpackage_id' => $studentpackage->id,
                                            'studentpackagedetail_id' => $studentpackagedetail->id,
                                            'student_package_test_id' => $student_package_test->id,
                                            'exam_type' => $question->exam_type,
                                            'competitive_commission_id' => $question->competitive_commission_id,
                                            'exam_category_id' => $question->exam_category_id,
                                            'competitive_topic_id' => $question->competitive_topic_id,
                                            'board_id' => $question->board_id,
                                            'grade_id' => $question->grade_id,
                                            'university_id' => $question->university_id,
                                            'course_id' => $question->course_id,
                                            'semester_id' => $question->semester_id,
                                            'subject_id' => $question->subject_id,
                                            'topic_id' => $question->topic_id,
                                            'test_level_id' => $question->test_level_id,
                                            'haveinstruction' => $question->haveinstruction,
                                            'haveoptione' => $question->haveoptione,
                                            'havesolution' => $question->havesolution,
                                            'havepassage' => $question->havepassage,
                                            'questiontype' => $question->questiontype,
                                            'questionlanguage' => $question->questionlanguage,
                                            'instruction' => $question->instruction,
                                            'question' => $question->question,
                                            'passagecode' => $question->passagecode,
                                            'column1option' => $question->column1option,
                                            'column2option' => $question->column2option,
                                            'answer' => $question->answer,
                                            'answera' => $question->answera,
                                            'answerb' => $question->answerb,
                                            'answerc' => $question->answerc,
                                            'answerd' => $question->answerd,
                                            'answere' => $question->answere,
                                            'optiona' => $question->optiona,
                                            'optionb' => $question->optionb,
                                            'optionc' => $question->optionc,
                                            'optiond' => $question->optiond,
                                            'optione' => $question->optione,
                                            'solution' => $question->solution,
                                            'passagequestiontype' => $question->passagequestiontype,
                                            'answer_format' => $question->answer_format,
                                            'has_year' => $question->has_year,
                                            'year' => $question->year,
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }
                if (isset($tests) && count($tests) > 0) {
                    foreach ($tests as $test) {
                        $studentPackageDetailTestsData = array(
                            'student_id' => $student->id,
                            'studentpackage_id' => $studentpackage->id,
                            'studentpackagedetail_id' => Null,
                            'test_language' => $test->testlanguage,
                            'purchase_type' => 'single_paper',
                            'exam_type' => $test->exam_type,
                            'year' => $test->year,
                            'competitive_commission_id' => $test->competitive_commission_id,
                            'exam_category_id' => $test->exam_category_id,
                            'competitive_topic_ids' => $test->competitive_topic_ids,
                            'board_id' => $test->board_id,
                            'grade_id' => $test->grade_id,
                            'university_id' => $test->university_id,
                            'course_id' => $test->course_id,
                            'semester_id' => $test->semester_id,
                            'questioncategory' => $test->questioncategory,
                            'subject_id' => $test->subject_id,
                            'testpackage_id' => Null,
                            'test_series_id' => Null,
                            'test_id' => $test->id,
                            'name' => $test->name,
                            'duration' => $test->duration,
                            'test_level_id' => $test->test_level_id,
                            'total_questions' => $test->total_questions,
                            'total_marks' => $test->total_marks,
                            'test_instruction_id' => $test->test_instruction_id,
                            'result_date_time' => $test->resultdatetime,
                            'test_solution_url' => $test->testsolutionurl,
                            'test_result_system' => $test->testresultsystem,
                            'test_mode' => $test->testmode,
                            'cost' => $test->cost,
                            'discount' => $test->discount,
                            'cost_after_discount' => $test->cost_after_discount,
                            'pdf_cost' => $test->pdf_cost,
                            'pdf' => $test->pdf,
                            'security_mode' => $test->securitymode,
                            'question_shuffling' => $test->questionshuffling,
                            're_attempt_allowed' => $test->reattempt,
                            're_attempt_number' => $test->reattemptnumber,
                            'calculator_allowed' => $test->calculatorallowed,
                            'equation_from_browser' => $test->equationfrombrowser,
                            'has_negative_marks' => $test->has_negative_marks,
                            'question_type_mcq' => $test->question_type_mcq,
                            'number_of_questions_mcq' => $test->number_of_questions_mcq,
                            'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                            'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                            'question_type_mca' => $test->question_type_mca,
                            'number_of_questions_mca' => $test->number_of_questions_mca,
                            'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                            'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                            'question_type_digit_numeric' => $test->question_type_digit_numeric,
                            'number_of_questions_digit_numeric' => $test->number_of_questions_digit_numeric,
                            'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                            'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                            'question_type_passage' => $test->question_type_passage,
                            'number_of_questions_passage' => $test->number_of_questions_passage,
                            'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                            'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                            'question_type_reasoning' => $test->question_type_reasoning,
                            'number_of_questions_reasoning' => $test->number_of_questions_reasoning,
                            'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                            'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                            'question_type_true_false' => $test->question_type_true_false,
                            'number_of_questions_true_false' => $test->number_of_questions_true_false,
                            'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                            'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                            'purchasing_type' => 'single_paper',
                            'is_previous' => Null,
                            'test_validity' => 30,
                            'test_activation_date' => Null,
                            'test_expiry_date' => Null,
                            'test_status' => 'pending',
                            'image' => $test->image,
                            'video' => $test->video,
                        );
                        $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                        $question_ids = TestDetail::where('test_id', $test->id)->pluck('question_id')->toArray();
                        $questions = Question::whereIn('id', $question_ids)->get();
                        if (isset($questions) && count($questions) > 0) {
                            foreach ($questions as $question) {
                                StudentPackageTestQuestion::create([
                                    'student_id' => $student->id,
                                    'studentpackage_id' => $studentpackage->id,
                                    'studentpackagedetail_id' => Null,
                                    'student_package_test_id' => $student_package_test->id,
                                    'exam_type' => $question->exam_type,
                                    'competitive_commission_id' => $question->competitive_commission_id,
                                    'exam_category_id' => $question->exam_category_id,
                                    'competitive_topic_id' => $question->competitive_topic_id,
                                    'board_id' => $question->board_id,
                                    'grade_id' => $question->grade_id,
                                    'university_id' => $question->university_id,
                                    'course_id' => $question->course_id,
                                    'semester_id' => $question->semester_id,
                                    'subject_id' => $question->subject_id,
                                    'topic_id' => $question->topic_id,
                                    'test_level_id' => $question->test_level_id,
                                    'haveinstruction' => $question->haveinstruction,
                                    'haveoptione' => $question->haveoptione,
                                    'havesolution' => $question->havesolution,
                                    'havepassage' => $question->havepassage,
                                    'questiontype' => $question->questiontype,
                                    'questionlanguage' => $question->questionlanguage,
                                    'instruction' => $question->instruction,
                                    'question' => $question->question,
                                    'passagecode' => $question->passagecode,
                                    'column1option' => $question->column1option,
                                    'column2option' => $question->column2option,
                                    'answer' => $question->answer,
                                    'answera' => $question->answera,
                                    'answerb' => $question->answerb,
                                    'answerc' => $question->answerc,
                                    'answerd' => $question->answerd,
                                    'answere' => $question->answere,
                                    'optiona' => $question->optiona,
                                    'optionb' => $question->optionb,
                                    'optionc' => $question->optionc,
                                    'optiond' => $question->optiond,
                                    'optione' => $question->optione,
                                    'solution' => $question->solution,
                                    'passagequestiontype' => $question->passagequestiontype,
                                    'answer_format' => $question->answer_format,
                                    'has_year' => $question->has_year,
                                    'year' => $question->year,
                                ]);
                            }
                        }
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'registration_number' => $student->registration_number,
                    'order_number' => $order_number
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function removepackagefromstudentcart($student_id, $student_package_id, $student_package_detail_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail($student_id);
            $student_package = Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->firstOrFail();
            $student_package_detail = Studentpackagedetail::where('id', $student_package_detail_id)->where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->firstOrFail();
            StudentPackageTest::where('studentpackagedetail_id', $student_package_detail->id)->delete();
            Studentpackagedetail::where('id', $student_package_detail_id)->where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->delete();
            $student_package_test_data = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->where('purchasing_type', 'single_paper')->get();
            $student_package_detail_data = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->get();
            $total_items = $student_package_test_data->count() + $student_package_detail_data->count();
            $order_cost = $student_package_test_data->SUM('cost') + $student_package_detail_data->SUM('package_cost');
            $order_discount = $student_package_test_data->SUM('discount') + $student_package_detail_data->SUM('package_discount');
            $order_cost_after_discount = $student_package_test_data->SUM('cost_after_discount') + $student_package_detail_data->SUM('package_cost_after_discount');
            if ($total_items == 0) {
                $student_package = Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->delete();
            } else {
                Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->update([
                    'total_items' => $total_items,
                    'order_cost' => $order_cost,
                    'order_discount' => $order_discount,
                    'order_discount_amount' => $order_cost - $order_cost_after_discount,
                    'order_cost_after_discount' => $order_cost_after_discount,
                    'order_cost_after_extra_discount' => $order_cost_after_discount,
                    'order_cost_after_gst' => $order_cost_after_discount,
                ]);
            }
            DB::commit();
            return response()->json([
                "success" => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function removetestfromstudentcart($student_id, $student_package_id, $student_package_test_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail($student_id);
            $student_package = Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->firstOrFail();

            $student_package_test = StudentPackageTest::where('id', $student_package_test_id)->where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->firstOrFail();
            $student_package_test->delete();
            $student_package_test_data = StudentPackageTest::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->where('purchasing_type', 'single_paper')->get();
            $student_package_detail_data = Studentpackagedetail::where('student_id', $student->id)->where('studentpackage_id', $student_package->id)->get();
            $total_items = $student_package_test_data->count() + $student_package_detail_data->count();
            $order_cost = $student_package_test_data->SUM('cost') + $student_package_detail_data->SUM('package_cost');
            $order_discount = $student_package_test_data->SUM('discount') + $student_package_detail_data->SUM('package_discount');
            $order_cost_after_discount = $student_package_test_data->SUM('cost_after_discount') + $student_package_detail_data->SUM('package_cost_after_discount');
            if ($total_items == 0) {
                $student_package = Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->delete();
            } else {
                Studentpackage::where('student_id', $student->id)->where('id', $student_package_id)->update([
                    'total_items' => $total_items,
                    'order_cost' => $order_cost,
                    'order_discount' => $order_discount,
                    'order_discount_amount' => $order_cost - $order_cost_after_discount,
                    'order_cost_after_discount' => $order_cost_after_discount,
                    'order_cost_after_extra_discount' => $order_cost_after_discount,
                    'order_cost_after_gst' => $order_cost_after_discount,
                ]);
            }
            DB::commit();
            return response()->json([
                "success" => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function deletestudentorder($type, $id)
    {
        DB::beginTransaction();

        try {

            switch ($type) {

                /**
                 * =====================
                 * TEST SERIES / SINGLE PAPERS
                 * =====================
                 */
                case 'test-series':
                case 'series':
                case 'single-papers':
                case 'single_paper'::

                $studentPackage = Studentpackage::findOrFail($id);

                    StudentPackageTestQuestion::where('studentpackage_id', $studentPackage->id)->delete();
                    StudentPackageTest::where('studentpackage_id', $studentPackage->id)->delete();
                    Studentpackagedetail::where('studentpackage_id', $studentPackage->id)->delete();
                    StudentTest::where('studentpackage_id', $studentPackage->id)->delete();

                    $studentPackage->delete();
                    break;

                /**
                 * =====================
                 * LIVE CLASSES
                 * =====================
                 */
                case 'live-classes':

                    $order = LiveClassMembershipStudent::findOrFail($id);
                    $order->delete();
                    break;

                /**
                 * =====================
                 * TEACHER ON CALL
                 * =====================
                 */
                case 'teacher-on-call':

                    $order = StudentTeacherOnCallPackage::findOrFail($id);
                    $order->delete();
                    break;

                /**
                 * =====================
                 * INTERVIEWS
                 * =====================
                 */
                case 'interviews':

                    $order = InterviewMembershipStudent::findOrFail($id);
                    $order->delete();
                    break;

                default:
                    throw new \Exception('Invalid order type');
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order deleted successfully'
            ]);

        } catch (\Exception $ex) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()
            ]);
        }
    }


    public function cancelstudentorder(Request $request, $type, $id)
    {
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        DB::beginTransaction();

        try {

            switch ($type) {

                /**
                 * =====================
                 * TEST SERIES / SINGLE PAPERS
                 * =====================
                 */
                case 'test-series':
                case 'series':
                case 'single-papers':
                case 'single_paper':

                    $order = Studentpackage::findOrFail($id);

                    $order->update([
                        'order_status' => 'cancelled',
                        'cancel_transaction_id' => $request->transaction_id,
                    ]);
                    break;

                /**
                 * =====================
                 * LIVE CLASSES
                 * =====================
                 */
                case 'live-classes':

                    $order = LiveClassMembershipStudent::findOrFail($id);

                    $order->update([
                        'status' => 'cancelled',
                        // 'cancel_transaction_id'  => $request->transaction_id,
                    ]);
                    break;

                /**
                 * =====================
                 * TEACHER ON CALL
                 * =====================
                 */
                case 'teacher-on-call':

                    $order = StudentTeacherOnCallPackage::findOrFail($id);

                    $order->update([
                        'order_status' => 'cancelled',
                        // 'cancel_transaction_id'  => $request->transaction_id,
                    ]);
                    break;

                /**
                 * =====================
                 * INTERVIEWS
                 * =====================
                 */
                case 'interviews':

                    $order = InterviewMembershipStudent::findOrFail($id);

                    $order->update([
                        'status' => 'cancelled',
                        // 'cancel_transaction_id'  => $request->transaction_id,
                    ]);
                    break;

                default:
                    throw new \Exception('Invalid order type');
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully'
            ]);

        } catch (\Exception $ex) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }


    public function fetchstudentdetailbycontact(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'search_contact' => 'required|digits:10',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::where('contact', $request->search_contact)->first();
                if (isset($student)) {
                    return response()->json([
                        "success" => True,
                        "student_id" => $student->id,
                        "student_registration_number" => $student->registration_number ?? null,
                        "student_name" => $student->name ?? null,
                        "student_email" => $student->email ?? null,
                        "student_contact" => $student->contact ?? null,
                        "student_state" => $student->state->name ?? null,
                        "student_city" => $student->city->name ?? null,
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'search_contact' => [
                                'Student does not exist'
                            ],
                        ],
                    ]);
                }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function addnewstudentorder()
    {
        $universities = University::all();
        $boards = Board::all();
        $competitive_commissions = CompetitiveCommission::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        return view('admin.student.add-student-order')->with([
            'universities' => $universities,
            'boards' => $boards,
            'competitive_commissions' => $competitive_commissions,
            'exam_categories' => $exam_categories,
        ]);
    }

    public function fetchaddstudentform()
    {
        $states = State::where('country_id', '101')->get();
        return response()->json([
            "success" => true,
            "html" => view('admin.ajax.add-new-student')->with([
                'states' => $states,
            ])->render(),
        ]);
    }

    public function addnewstudent(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'name' => 'required',
            'contact' => 'required|unique:students|digits:10',
            'email' => 'required|unique:students|email',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'password' => 'required|confirmed',
        ]);
        if ($validator->passes()) {
            try {
                while (true) {
                    $registration_number = 'SRN-' . random_int(1000000, 9999999);
                    if (!Student::where('registration_number', $registration_number)->exists()) {
                        break;
                    }
                }
                $studentData = array(
                    'name' => $request->name,
                    'contact' => $request->contact,
                    'email' => $request->email,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'password' => Hash::make($request->password),
                    'registration_number' => $registration_number,
                    'status' => 'active',
                );
                $student = Student::create($studentData);
                return response()->json([
                    'success' => true,
                    "student_id" => $student->id,
                    "student_name" => $student->name,
                    "student_email" => $student->email,
                    "student_contact" => $student->contact,
                    "student_state" => $student->state->name,
                    "student_city" => $student->city->name,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function studentorderdetail($type, $registration_number, $order_number)
    {
        try {

            $student = Student::where('registration_number', $registration_number)
                ->firstOrFail();

            switch ($type) {

                case 'test-series':
                case 'series':
                case 'single-papers':
                case 'single_paper':
                    $order = Studentpackage::with(
                        'studentpackagedetails',
                        'single_paper_student_package_tests'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    //dd($order->toArray());
                    break;

                case 'live-classes':
                    $order = LiveClassMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'teacher-on-call':
                    $order = StudentTeacherOnCallPackage::with(
                        'teacher',
                        'exam_category'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'interviews':
                    $order = InterviewMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                default:
                    abort(404);
            }

            // ðŸ”¥ ONE LINE NORMALIZATION
            $order = normalizeOrder($order, $type);

            return view('admin.student.student-order-detail', compact(
                'student',
                'order',
                'type'
            ));

        } catch (\Exception $ex) {
            return redirect()
                ->route('admin.manage-all-orders')
                ->with('error', 'Order not found');
        }
    }

    public function studentorderinvoice($type, $registration_number, $order_number)
    {
        try {
            $student = Student::where('registration_number', $registration_number)
                ->firstOrFail();

            switch ($type) {

                case 'test-series':
                case 'series':
                case 'single-papers':
                case 'single_paper':

                    $order = Studentpackage::with(
                        'studentpackagedetails',
                        'single_paper_student_package_tests'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'live-classes':

                    $order = LiveClassMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'teacher-on-call':

                    $order = StudentTeacherOnCallPackage::with(
                        'teacher',
                        'exam_category'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'interviews':

                    $order = InterviewMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                default:
                    abort(404, 'Invalid Order Type');
            }

            // ðŸ”¥ SAME NORMALIZATION
            $order = normalizeOrder($order, $type);

            $user = auth()->user();

            return view('admin.student.student-order-invoice', compact(
                'student',
                'order',
                'user',
                'type'
            ));

        } catch (\Exception $ex) {

            return redirect()
                ->route('admin.manage-all-orders')
                ->with('error', 'Invoice not found');
        }
    }


    public function printstudentorderinvoice($type, $registration_number, $order_number)
    {
        try {

            $student = Student::where('registration_number', $registration_number)
                ->firstOrFail();

            switch ($type) {

                case 'test-series':
                case 'series':
                case 'single-papers':
                case 'single_paper':
                    $order = Studentpackage::with(
                        'studentpackagedetails',
                        'single_paper_student_package_tests'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'live-classes':
                    $order = LiveClassMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'teacher-on-call':
                    $order = StudentTeacherOnCallPackage::with(
                        'teacher',
                        'exam_category'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                case 'interviews':
                    $order = InterviewMembershipStudent::with(
                        'competitive_commission',
                        'examcategory'
                    )
                        ->where('student_id', $student->id)
                        ->where('order_number', $order_number)
                        ->firstOrFail();
                    break;

                default:
                    abort(404, 'Invalid Order Type');
            }

            // 🔥 SAME NORMALIZATION (CRITICAL)
            $order = normalizeOrder($order, $type);

            $user = auth()->user();

            $pdf = \PDF::loadView(
                'admin.student.print-student-order-invoice',
                compact('student', 'order', 'user', 'type')
            );

            return $pdf->download("invoice-{$order->order_number}.pdf");

        } catch (\Exception $ex) {

            return redirect()
                ->route('admin.manage-all-orders')
                ->with('error', 'Unable to generate invoice');
        }
    }


    public function changestudentpassword($id)
    {
        $student = Student::findOrFail($id);
        return response()->json([
            "success" => true,
            "html" => view('admin.ajax.change-student-password')->with([
                'student' => $student,
            ])->render(),
        ]);
    }

    public function submitstudentpassword(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'password' => 'required|confirmed',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail($id);
                $student->update([
                    'password' => Hash::make($request->password),
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function studentApprovePayment($registration_number, $order_number)
    {
        DB::beginTransaction();
        try {
            $student = Student::where('registration_number', $registration_number)->firstOrFail();
            $student_package = Studentpackage::where('student_id', $student->id)->where('order_number', $order_number)->firstOrFail();
            $student_package->update([
                'payment_approved' => 'yes',
                'payment_status' => 'paid',
                'order_status' => 'active',
                'order_activation_date' => now(),
            ]);
            foreach ($student_package->studentpackagedetails as $studentpackagedetail) {
                $studentpackagedetail->update([
                    'package_activation_date' => now(),
                    'package_expiry_date' => now()->addDay($studentpackagedetail->package_validity)->toDateString(),
                    'package_status' => 'active',
                ]);
            }
            foreach ($student_package->student_package_tests as $student_package_test) {
                $student_package_test->update([
                    'test_activation_date' => now(),
                    'test_expiry_date' => now()->addDay($student_package_test->test_validity)->toDateString(),
                    'test_status' => 'active',
                ]);
            }
            DB::commit();
            return redirect()->back()->with('success', 'Payment Approved');
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect()->back()->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

}