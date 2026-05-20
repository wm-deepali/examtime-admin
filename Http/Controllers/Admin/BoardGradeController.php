<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Board;
use App\BoardGrade;
use App\Grade;
use Illuminate\Support\Facades\Validator;

class BoardGradeController extends Controller
{
    public function index()
    {
        $boards = Board::has('grades')->get();
        return view('admin.board-grade.manage-board-grades')->with([
            'boards' => $boards
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try {
            $boards = Board::doesntHave('grades')->get();
            $grades = Grade::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.board-grade.ajax.add-board-grades')->with([
                    'boards' => $boards,
                    'grades' => $grades,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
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
        $requestData['grades'] = array_values(array_filter(json_decode($request->grades)));
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'board'=>'required',
            'grades'=>'required',
        ]);
        if($validator->passes()) {
            try{
                $board = Board::findOrFail($request->board);
                $grades = $request->grades;
                if(isset($grades) && count($grades)>0) {
                    $board->grades()->sync($grades);
                }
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
            $board = Board::findOrFail($id);
            $grades = Grade::all();
            $board_grades = BoardGrade::where('board_id',$board->id)->pluck('grade_id')->toArray();
            return response()->json([
                "success" => true,
                "html" => view('admin.board-grade.ajax.edit-board-grades')->with([
                    'board' => $board,
                    'grades' => $grades,
                    'board_grades' => $board_grades,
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
        $requestData['grades'] = array_values(array_filter(json_decode($request->grades)));
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'grades'=>'required',
        ]);
        if($validator->passes()) {
            try {
                $board = Board::findOrFail($id);
                $grades = $request->grades;
                if(isset($grades) && count($grades)>0) {
                    $board->grades()->sync($grades);
                }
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
        try {
            $board = Board::findOrFail($id);
            BoardGrade::where('board_id',$board->id)->delete();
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
