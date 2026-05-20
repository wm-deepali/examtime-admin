<?php

namespace App\Http\Controllers\Admin\Support;

use App\Http\Controllers\Controller;
use App\SupportTopic;
use App\ContactReason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupportTopicController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $topics = SupportTopic::latest()
            ->whereNull('deleted_at')   // exclude soft deleted
            ->paginate(10);
        if($request->ajax()) {
            return view('admin.support.ajax.manage-support-topic')->with([
                'topics' => $topics,
            ]);
        } else {
            return view('admin.support.manage-support-topic')->with([
                'topics' => $topics,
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
    try {
        $reasons = ContactReason::where('status', 'active')
    ->orderBy('reason')
    ->get();

        return response()->json([
            'success' => true,
            'html' => view('admin.support.ajax.add-topic', compact('reasons'))->render(),
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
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
    $validator = Validator::make($request->all(), [
        'created_for' => 'required|in:student,teacher,employee',
        'reason_for_contact' => 'required|exists:contact_reasons,id',
        'topic' => 'required|string|max:255',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success'  => false,
            'code'     => 422,
            'errors'   => $validator->errors(),
        ]);
    }

    try {
        SupportTopic::create([
            'created_for'        => $request->created_for,
            'contact_reason_id'  => $request->reason_for_contact,
            'name'               => $request->topic,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topic added successfully'
        ]);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'code'    => 400,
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
    try {
        $topic   = SupportTopic::findOrFail($id);
        $reasons = ContactReason::where('status', 'active')
    ->orderBy('reason')
    ->get();


        return response()->json([
            'success' => true,
            "html" => view('admin.support.ajax.edit-topic')
                        ->with([
                            'topic'   => $topic,
                            'reasons' => $reasons
                        ])->render(),
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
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
    $validator = Validator::make($request->all(), [
        'created_for'        => 'required|in:student,teacher,employee',
        'reason_for_contact' => 'required|exists:contact_reasons,id',
        'topic'              => 'required|string|max:255',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'code'    => 422,
            'errors'  => $validator->errors(),
        ]);
    }

    try {
        $topic = SupportTopic::findOrFail($id);
        $topic->update([
            'created_for'        => $request->created_for,
            'contact_reason_id'  => $request->reason_for_contact,
            'name'               => $request->topic,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topic updated successfully'
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'code'    => 400,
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
            $topic = SupportTopic::findOrFail($id);
            $topic->delete();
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

    public function changeStatus($id)
    {
        try {
            $topic = SupportTopic::findOrFail($id);
            $status = 'active';
            if($topic->status == 'active') {
                $status = 'block';
            }
            $topic->update([
                'status' => $status
            ]);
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