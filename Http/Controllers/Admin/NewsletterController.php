<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Newsletter;
use App\Newsletterimage;
use App\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewsLetterMail;
use App\Jobs\SendNewsletterJob;
class NewsletterController extends Controller
{
    public function index()
    {
        $newsletters = Newsletter::latest()->get();
        return view('admin.newsletter.manage-newsletter')->with([
            'newsletters' => $newsletters
        ]);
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
                "html" => view('admin.newsletter.ajax.add-newsletter')->render(),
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
        $request->validate([
            'title'=>'required',
            'description'=>'required',
            'attachments'=>'required',
        ]);
        try{
            $newsletter = Newsletter::create([
                'title'=>$request->title,
                'description'=>$request->description,
            ]);
            foreach($request->attachments as $image){
                Newsletterimage::create([
                    'newsletter_id'=>$newsletter->id,
                    'image'=>$image->store('newsletters')
                ]);
            }
            return redirect(route('admin.manage-newsletter.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-newsletter.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $newsletter = Newsletter::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.newsletter.ajax.edit-newsletter')->with([
                    'newsletter' => $newsletter
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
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
        $request->validate([
            'title'=>'required',
            'description'=>'required',
            'attachments'=>'nullable',
        ]);
        try{
            $newsletter = Newsletter::findOrFail($id);
            $newsletter->update([
                'title'=>$request->title,
                'description'=>$request->description,
            ]);
            if(isset($request->attachments) && count($request->attachments)>0) {
                foreach($request->attachments as $image) {
                    Newsletterimage::create([
                        'newsletter_id'=>$newsletter->id,
                        'image'=>$image->store('newsletters')
                    ]);
                }
            }
            return redirect(route('admin.manage-newsletter.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-newsletter.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $newsletter = Newsletter::findOrFail($id);
            $newsletter->delete();
            return redirect(route('admin.manage-newsletter.index'))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-newsletter.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function deletenewsletterimage($id)
    {
        try {
            $image = Newsletterimage::findOrFail($id);
            if(isset($image->image) && Storage::Exists($image->image)) {
                Storage::delete($image->image);
            }
            $image->delete();
            return response()->json([
                "success" => true,
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    // public function sendnewsletter($id)
    // {
    //     try{
    //         $newsletter = Newsletter::findOrFail($id);
    //         $subscribers = NewsletterSubscriber::latest()->get();
    //         foreach($subscribers as $subscriber) {
    //           Mail::to($subscriber->email)->send(new NewsLetterMail($newsletter));
    //         }
    //         return response()->json([
    //             "success" => true,
    //         ]);
    //     }
    //     catch(\Exception $ex){
    //         return response()->json([
    //             "success" => false,
    //             'msgText' =>$ex->getMessage(),
    //         ]);
    //     }
    // }
    
    public function sendnewsletter($id)
{
    try {
        $newsletter = Newsletter::findOrFail($id);

        // dispatch job (background)
        SendNewsletterJob::dispatch($newsletter);

        return response()->json([
            "success" => true,
            "message" => "Emails are being sent in background..."
        ]);
    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}
}
