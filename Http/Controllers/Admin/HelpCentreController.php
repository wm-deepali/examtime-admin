<?php

namespace App\Http\Controllers\Admin;

use App\HelpCentre;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class HelpCentreController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $help_centres = HelpCentre::all();
        return view('admin.help-centre.manage-help-centre')->with([
            'help_centres' => $help_centres,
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
                "html" => view('admin.help-centre.ajax.add-help-centre')->render(),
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
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'mobile_number' => 'required|max:255',
            'email' => 'required|max:255',
            'address' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $data = array(
                    'name' => $request->name,
                    'mobile_number' => $request->mobile_number,
                    'email' => $request->email,
                    'address' => $request->address,
                    'image' => $request->image->store('help-centres'),
                    'status' => $request->status,
                );
                HelpCentre::create($data);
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
            $help_centre = HelpCentre::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.help-centre.ajax.edit-help-centre')->with([
                    'help_centre' => $help_centre,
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
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'mobile_number' => 'required|max:255',
            'email' => 'required|max:255',
            'address' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $help_centre = HelpCentre::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'mobile_number' => $request->mobile_number,
                    'email' => $request->email,
                    'address' => $request->address,
                    'status' => $request->status,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('help-centres');
                    if(isset($help_centre->image) && Storage::exists($help_centre->image)) {
                        Storage::delete($help_centre->image);
                    }
                }
                $help_centre->update($data);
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
            $help_centre = HelpCentre::findOrFail($id);
            if(isset($help_centre->image) && Storage::exists($help_centre->image)) {
                Storage::delete($help_centre->image);
            }
            $help_centre->delete();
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
    }
}
