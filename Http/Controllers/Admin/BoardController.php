<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\BoardGrade;
use App\Http\Controllers\Controller;
use App\PackagePageContent;
use App\Question;
use App\Subject;
use App\Test;
use App\TestDetail;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use App\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BoardController extends Controller
{
    public function index(Request $request)
    {
        $boards = Board::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.board.ajax.manage-boards')->with([
                'boards' => $boards,
            ]);
        } else {
            return view('admin.board.manage-boards')->with([
                'boards' => $boards,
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
            return response()->json([
                "success" => true,
                "html" => view('admin.board.ajax.add-board')->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name'=>'required|max:255',
            'slug'=>'required|unique:boards',
            'status'=>'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try{
                $data=array(
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'status'=>$request->status,
                );
                $board = Board::create($data);
                $contentData = array([
                    'exam_type' => 'board_wise',
                    'board_id' => $board->id,
                    'name' => 'Section 1',
                    'heading_tag' => 'Enter %ClassName% if you want class name',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'board_wise',
                    'board_id' => $board->id,
                    'name' => 'Section 2',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'board_wise',
                    'board_id' => $board->id,
                    'name' => 'Section 3',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'board_wise',
                    'board_id' => $board->id,
                    'name' => 'Section 4',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                PackagePageContent::insert($contentData);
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
        try{
            $board = Board::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.board.ajax.edit-board')->with([
                    'board' => $board,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name'=>'required|max:255',
            'slug'=>['required',Rule::unique('boards','slug')->ignore($id)],
            'status'=>'required',
        ]);
        if($validator->passes()) {
            try{
                $board = Board::findOrFail($id);
                $data=array(
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'status'=>$request->status,
                );
                $board->update($data);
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
        DB::beginTransaction();
        try {
            $board = Board::findOrFail($id);
            $grade_ids = BoardGrade::where('board_id',$board->id)->pluck('grade_id')->toArray();

            $subject_ids = Subject::where('grade_id',$grade_ids)->pluck('id')->toArray();
            $topic_ids=Topic::whereIn('subject_id',$subject_ids)->pluck('id')->toArray();
            $question_ids = Question::whereIn('topic_id',$topic_ids)->pluck('id')->toArray();
            $test_ids = TestDetail::whereIn('question_id',$question_ids)->pluck('test_id')->toArray();
            $test_package_ids = TestPackageDetail::whereIn('test_id',$test_ids)->pluck('test_package_id')->toArray();
            TestPackage::whereIn('id',$test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::whereIn('test_id',$test_ids)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id',$test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::whereIn('id',$test_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            TestSeriesDetail::whereIn('test_id',$test_ids)->delete();
            TestPackageDetail::whereIn('test_id',$test_ids)->delete();
            TestDetail::whereIn('question_id',$question_ids)->delete();
            Question::whereIn('topic_id',$topic_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Topic::whereIn('subject_id',$subject_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Subject::whereIn('grade_id',$grade_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);

            BoardGrade::where('board_id',$board->id)->delete();
            $board->delete();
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
}
