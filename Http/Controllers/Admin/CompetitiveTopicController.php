<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\Http\Controllers\Controller;
use App\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CompetitiveTopicController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $parent_topic = Null;
        if($request->has('parent_topic')) {
            $parent_topic = $request->parent_topic;
            $topics = CompetitiveTopic::latest()->where('parent_id',$parent_topic)->withCount('childs')->paginate(10);
        } else {
            $topics = CompetitiveTopic::latest()->whereNull('parent_id')->withCount('childs')->paginate(10);
        }
        if($request->ajax()) {
            return view('admin.competitive-topic.ajax.manage-competitive-topic')->with([
                'topics' => $topics,
                'parent_topic' => $parent_topic,
            ]);
        } else {
            return view('admin.competitive-topic.manage-competitive-topic')->with([
                'topics' => $topics,
                'parent_topic' => $parent_topic,
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        try{
            $parent_topic = $request->parent_topic;
            $competitive_commissions = CompetitiveCommission::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.competitive-topic.ajax.add-competitive-topic')->with([
                    'parent_topic' => $parent_topic,
                    'competitive_commissions' => $competitive_commissions,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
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
        $validator = Validator::make($requestData, [
            'parent_topic' => 'nullable',
            'competitive_commission' => 'required_without:parent_topic',
            'exam_category' => 'required_without:parent_topic',
            'name' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $parent_topic = CompetitiveTopic::where('id',$request->parent_topic)->first();
                $data = array(
                    'parent_id' => ($parent_topic) ? $parent_topic->id : Null,
                    'competitive_commission_id' => ($parent_topic) ? $parent_topic->competitive_commission_id : $request->competitive_commission,
                    'exam_category_id' => ($parent_topic) ? $parent_topic->exam_category_id : $request->exam_category,
                    'name' => $request->name,
                    'status' => $request->status,
                );
                CompetitiveTopic::create($data);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Topic Created',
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
            $topic = CompetitiveTopic::findOrFail($id);
            return response()->json([
                "success"=>True,
                "html" => view('admin.competitive-topic.ajax.edit-competitive-topic')->with([
                    'topic' => $topic,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success"=>False,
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
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $topic = CompetitiveTopic::findOrFail($id);
                $topic->update([
                    'name' => $request->name,
                    'status' => $request->status,
                ]);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Topic Updated',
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
            $competitive_topic = CompetitiveTopic::findOrFail($id);
            if($competitive_topic->childs->count() > 0) {
                return response()->json([
                    'success' => false,
                    'msgText' => 'Cant delete when child is present',
                ]);
            } else {
                Question::where('competitive_topic_id',$competitive_topic->id)->update([
                    'competitive_topic_id' => Null,
                    'disabled' => 'yes',
                    'status' => 'block',
                ]);
            }
            $competitive_topic->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $competitive_topic->name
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
