<?php

namespace App\Http\Controllers\Admin;

use App\EmailTemplate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class EmailTemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $templates = EmailTemplate::latest()->get();
        return view('admin.email-template.manage-email-template')->with([
            'templates'=>$templates
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.email-template.add-email-template');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'=>'required|regex:/^[a-zA-Z](.*)*[a-zA-Z0-9]$/|max:255',
            'subject'=>'required|regex:/^[a-zA-Z](.*)*[a-zA-Z0-9]$/',
            'template'=>'required'
        ]);
        try{
            EmailTemplate::create([
                'title'=>$request->title,
                'subject'=>$request->subject,
                'template'=>$request->template
            ]);
            return redirect(route('admin.manage-email-template.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-email-template.index'))->with('error',$ex->getMessage());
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
        try{
            $template=EmailTemplate::findOrFail($id);
            $subject=$template->subject;
            $ordertemplate = $template->template;
            $finaltemplate = html_entity_decode(strip_tags($ordertemplate));
            $data=array(
                'email'=>'customer@email.com',
                'name'=>'customername',
                'subject'=>$subject,
                'template'=>$finaltemplate,
                'image'=>$template->image
            );
            Mail::send('email.template',$data,function($message) use($data){
                $message->to($data['email'],$data['name'])
                ->subject($data['subject'])
                ->from("examtoaster@themetoaster.co.in","Exam Toaster");
            });
        }catch(\Exception $ex){
            return redirect(route('admin.manage-email-template.index'))->with('error',$ex->getMessage());
        }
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
            $template=EmailTemplate::findOrFail($id);
            return view('admin.email-template.edit-email-template')->with([
                'template'=>$template
            ]);
        }catch(\Exception $ex){
            return redirect(route('manage-email-template.index'))->with('error',$ex->getMessage());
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
            'title'=>'required|regex:/^[a-zA-Z](.*)*[a-zA-Z0-9]$/|max:255',
            'subject'=>'required|regex:/^[a-zA-Z](.*)*[a-zA-Z0-9]$/',
            'template'=>'required',
            'image'=>'nullable'
        ]);
        if($validator->passes()){
            try{
                $template=EmailTemplate::findOrFail($id);
                $data=array(
                    'title'=>$request->title,
                    'subject'=>$request->subject,
                    'template'=>$request->template
                );
                if($request->hasFile('image')){
                    $data['image']=$request->image->store('templates');
                }
                $template->update($data);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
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
        //
    }

    public function changestatus($id)
    {
        try{
            $template=EmailTemplate::findOrFail($id);
            if($template->status=='active'){
                $status='block';
            } else {
                $status='active';
            }
            $template->update([
                'status'=>$status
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
