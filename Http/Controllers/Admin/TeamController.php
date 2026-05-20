<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Team;
use App\TeamCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Validator;

class TeamController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $teams = Team::all();
        return view('admin.team.manage-team')->with([
            'teams' => $teams,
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
            $team_categories = TeamCategory::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.team.ajax.add-team')->with([
                    'team_categories' => $team_categories,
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
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'team_category' => 'required',
           'title' => 'nullable|max:255',
'name' => 'required|max:255',
            'designation' => 'required|max:255',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $data = array(
                    'title' => $request->title ?? '',
                    'team_category_id' => $request->team_category,
                    'name' => $request->name,
                    'designation' => $request->designation,
                    'image' => $request->image->store('teams'),
                    'status' => $request->status,
                    'description' => $request->description,
                );
                Team::create($data);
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
        try {
            $team_categories = TeamCategory::all();
            $team = Team::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.team.ajax.edit-team')->with([
                    'team_categories' => $team_categories,
                    'team' => $team,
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
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'team_category' => 'required',
           'title' => 'nullable|max:255',
'name' => 'required|max:255',
            'designation' => 'required|max:255',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $team = Team::findOrFail($id);
                $data = array(
                    'title' => $request->title ?? '',
                    'team_category_id' => $request->team_category,
                    'name' => $request->name,
                    'designation' => $request->designation,
                    'status' => $request->status,
                    'description' => $request->description,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('teams');
                    if(isset($team->image) && Storage::exists($team->image)){
                        Storage::delete($team->image);
                    }
                }
                $team->update($data);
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
            $team = Team::findOrFail($id);
            if(isset($team->image) && Storage::exists($team->image)){
                Storage::delete($team->image);
            }
            $team->delete();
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
