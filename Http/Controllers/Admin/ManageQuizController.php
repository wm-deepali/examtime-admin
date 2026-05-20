<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ManageQuiz;
use App\ManageQuizQuestion;
use App\StudentQuiz;
use App\StudentQuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
class ManageQuizController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $datas = ManageQuiz::latest()->paginate(20);
        return view('admin.quiz.manage-quiz')->with([
            'datas' => $datas
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.quiz.add-quiz');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $questions = [
            'title'=>'required',
            'status'=>'required',
            'schedule_date'=>'required',
            'slug'=>'required|unique:manage_quiz,slug',
            'image'=>'nullable|image|mimes:jpg,jpeg,png,svg',
            'description'=>'required',
            
            ];
    foreach ($request->input('question') as $key => $value) {
        $questions["question.{$key}"] = 'required';
        $questions["answer.{$key}"] = ['required',Rule::in(['a','b','c','d','e','A','B','C','D','E'])];
        $questions["option_a.{$key}"] = 'required';
        $questions["option_b.{$key}"] = 'required';
        $questions["option_c.{$key}"] = 'required';
        $questions["option_d.{$key}"] = 'required';
        // $invoices["option_e.{$key}"] = 'required';
        // $questions["solution.{$key}"] = 'required';
    }
         $validator = Validator::make($request->all(),$questions);
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => '422',
                'errors' => $validator->errors(),
            ]);
        }
        try{
            DB::beginTransaction();
            $data = $request->all();
            if($request->hasFile('image')){
                $data['image'] = $request->image->store('quiz');
            }
            $data1 =  ManageQuiz::create($data);
           foreach($request->input('question') as $key => $value){
               $query = [
                   'quiz_id'=>$data1->id,
                   'question'=>$request->question[$key],
                   'answer'=>$request->answer[$key],
                   'option_a'=>$request->option_a[$key],
                   'option_b'=>$request->option_b[$key],
                   'option_c'=>$request->option_c[$key],
                   'option_d'=>$request->option_d[$key],
                   'option_e'=>$request->option_e[$key],
                   'solution'=>$request->solution[$key],
                   ];
                   ManageQuizQuestion::create($query);
           }
           
            DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Quiz Added Successfully',
                ]);
        }
        catch(\Exception $ex){
            DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage() .'-'. $ex->getLine(),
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
        try {
            $data = ManageQuiz::findOrFail($id);
            return view('admin.quiz.edit-quiz')->with([
                'quiz' => $data
            ]);
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-quiz.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        $questions = [
            'title'=>'required',
            'status'=>'required',
            'schedule_date'=>'required',
            'slug'=>'required|unique:manage_quiz,slug,'.$id,
            'image'=>'nullable|image|mimes:jpg,jpeg,png,svg',
            'description'=>'required',
            
            ];
    foreach ($request->input('question') as $key => $value) {
        $questions["question.{$key}"] = 'required';
        $questions["answer.{$key}"] = ['required',Rule::in(['a','b','c','d','e','A','B','C','D','E'])];
        $questions["option_a.{$key}"] = 'required';
        $questions["option_b.{$key}"] = 'required';
        $questions["option_c.{$key}"] = 'required';
        $questions["option_d.{$key}"] = 'required';
        // $invoices["option_e.{$key}"] = 'required';
        // $questions["solution.{$key}"] = 'required';
    }
         $validator = Validator::make($request->all(),$questions);
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => '422',
                'errors' => $validator->errors(),
            ]);
        }
        try{
            DB::beginTransaction();
            $data = $request->all();
            if($request->hasFile('image')){
                $data['image'] = $request->image->store('quiz');
            }
            $quiz =  ManageQuiz::findOrFail($id);
            $quiz = $quiz->update($data);
            ManageQuizQuestion::where('quiz_id',$id)->whereNotIn('id',$request->id)->delete();
           foreach($request->input('question') as $key => $value){
               $query = [
                   'quiz_id'=>$id,
                   'question'=>$request->question[$key],
                   'answer'=>$request->answer[$key],
                   'option_a'=>$request->option_a[$key],
                   'option_b'=>$request->option_b[$key],
                   'option_c'=>$request->option_c[$key],
                   'option_d'=>$request->option_d[$key],
                   'option_e'=>$request->option_e[$key],
                   'solution'=>$request->solution[$key],
                   ];
                   ManageQuizQuestion::updateOrCreate(['id'=>$request->id[$key]],$query);
           }
            
            DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Quiz Updated Successfully',
                ]);
        }
        catch(\Exception $ex){
            DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage() .'-'. $ex->getLine(),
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
        DB::beginTransaction();
        try {
            $quiz=ManageQuiz::findOrFail($id);
            if(isset($quiz->image) && Storage::Exists($quiz->image)) {
                Storage::delete($quiz->image);
            }
            ManageQuizQuestion::where('quiz_id',$id)->delete();
            $quiz->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    public function studentQuizResult(){
       $results = StudentQuiz::latest()->paginate(10);
       return view('admin.quiz.student-quiz-result')->with([
                'datas' => $results
            ]);
    }
    
    public function deleteQuizResult($id)
    {
        DB::beginTransaction();
        try {
            $quiz=StudentQuiz::findOrFail($id);
            StudentQuizQuestion::where('quiz_id',$id)->delete();
            $quiz->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    public function studentQuizResultShow($id)
    {
        try {
            $data = StudentQuiz::findOrFail($id);
            return view('admin.quiz.show-student-quiz-result')->with([
                'data' => $data
            ]);
        } catch(\Exception $ex) {
            return redirect(route('admin.student-quiz-result'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
    
}
