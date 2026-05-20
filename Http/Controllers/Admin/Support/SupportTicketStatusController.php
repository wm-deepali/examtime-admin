<?php

namespace App\Http\Controllers\Admin\Support;

use App\Http\Controllers\Controller;
use App\SupportTicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupportTicketStatusController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $ticket_statuses = SupportTicketStatus::all();
        return view('admin.support.manage-ticket-status')->with([
            'ticket_statuses' => $ticket_statuses,
        ]);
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
            'name' => 'required|max:255',
            'condition' => 'required',
            'remark' => 'required',
            
        ]);
        if($validator->passes()) {
            try{
                SupportTicketStatus::create([
                    'name' => $request->name,
                    'condition' => $request->condition,
                    'remark' => $request->remark,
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
            $ticket_status = SupportTicketStatus::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.support.ajax.edit-ticket-status')->with([
                    'ticket_status' => $ticket_status,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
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
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'condition' => 'required',
            'remark' => 'required',
            
        ]);
        if($validator->passes()) {
            try{
                $ticket_status = SupportTicketStatus::findOrFail($id);
                $ticket_status->update([
                    'name' => $request->name,
                    'condition' => $request->condition,
                    'remark' => $request->remark,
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

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function destroy($id)
    {
        try {
            $ticket_status = SupportTicketStatus::findOrFail($id);
            $ticket_status->delete();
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
            $ticket_status = SupportTicketStatus::findOrFail($id);
            $status = 'active';
            if($ticket_status->status == 'active') {
                $status = 'block';
            }
            $ticket_status->update([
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
