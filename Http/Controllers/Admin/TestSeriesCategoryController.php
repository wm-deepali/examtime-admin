<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\CompetitiveCommission;
use App\ExamCategory;
use App\TestSeries;
use App\TestSeriesCategory;
use App\TestSeriesDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class TestSeriesCategoryController extends Controller
{
    public function index(Request $request)
    {
        $test_series_categories = TestSeriesCategory::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.test-series-category.ajax.manage-test-series-category')->with([
                'test_series_categories' => $test_series_categories
            ]);
        } else {
            return view('admin.test-series-category.manage-test-series-category')->with([
                'test_series_categories' => $test_series_categories
            ]);
        }
    }

    public function create(Request $request)
    {
        $competitive_commissions = CompetitiveCommission::all();
        return view('admin.test-series-category.add-test-series-category')->with([
            'competitive_commissions' => $competitive_commissions,
        ]);
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            'name' => 'required|max:250',
            'slug' => 'required|max:250|unique:test_series_categories',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'remark' => 'nullable',
            'show_as_popular' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $data = array(
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'remark'=>$request->remark,
                    'show_as_popular' => $request->show_as_popular,
                    'meta_title' => $request->meta_title,
                    'meta_keyword' => $request->meta_keyword,
                    'meta_description' => $request->meta_description,
                    'status' => $request->status,
                );
                if($request->hasFile('image')){
                    $data['image']=$request->image->store('test-series-categories');
                }
                TestSeriesCategory::create($data);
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
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function edit($id)
    {
        $test_series_category = TestSeriesCategory::findOrFail($id);
        return view('admin.test-series-category.edit-test-series-category')->with([
            'test_series_category' => $test_series_category,
        ]);
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:250',
            'slug'=>['required',Rule::unique('test_series_categories')->ignore($id),'max:250'],
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'remark' => 'nullable',
            'show_as_popular' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $test_series_category = TestSeriesCategory::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'remark' => $request->remark,
                    'show_as_popular' => $request->show_as_popular,
                    'status' => $request->status,
                    'meta_title' => $request->meta_title,
                    'meta_keyword' => $request->meta_keyword,
                    'meta_description' => $request->meta_description,
                );
                if($request->hasFile('image')){
                    $data['image']=$request->image->store('test-series-categories');
                    if(isset($test_series_category->image) && Storage::Exists($test_series_category->image)) {
                        Storage::delete($test_series_category->image);
                    }
                }
                $test_series_category->update($data);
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
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $test_series_category = TestSeriesCategory::findOrFail($id);
            if(isset($test_series_category->image) && Storage::Exists($test_series_category->image)) {
                Storage::delete($test_series_category->image);
            }
            TestSeries::where('test_series_category_id',$test_series_category->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_category->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $test_series_category->name,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function managesubcategory($id)
    {
        try {
            $parent_category = TestSeriesCategory::findOrFail($id);
            $test_series_categories = TestSeriesCategory::where('parent_id',$parent_category->id)->get();
            return view('admin.test-series-category.manage-test-series-category')->with([
                'parent_category' => $parent_category,
                'test_series_categories' => $test_series_categories,
            ]);
        } catch(\Exception $ex) {

        }
    }

    public function fetchCommission($type)
    {
        try{
            if($type =="current_affairs"){
                 $datas = CompetitiveCommission::where('id',21)->get();
            }else{
                 $datas = CompetitiveCommission::where('id','!=',21)->get();
            }
           
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.options')->with([
                    'datas' => $datas,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchExamCategoryByCommission($commission)
    {
        try{
            $competitive_commission = CompetitiveCommission::findOrFail($commission);
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id',$competitive_commission->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.exam-category-by-commission-list')->with([
                    'competitive_commission' => $competitive_commission,
                    'exam_categories' => $exam_categories,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    
    public function fetchmainExamCategoryByCommission($commission)
    {
        try{
            $competitive_commission = CompetitiveCommission::findOrFail($commission);
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id',$competitive_commission->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.main-exam-category-by-commission-list')->with([
                    'competitive_commission' => $competitive_commission,
                    'exam_categories' => $exam_categories,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
}
