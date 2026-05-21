<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\ExamCategory;
use App\PreviousYearTestSeries;
use App\Question;
use App\Test;
use App\TestInstruction;
use App\TestSeries;
use App\TestSeriesCategory;
use App\TestSeriesPageContent;
use App\TrainingResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ExamCategoryController extends Controller
{
    public function index(Request $request)
    {
        $parent_category = Null;

        if ($request->ajax()) {
            $search = $request->search;
            if ($request->has('parent_category')) {
                $exam_categories = ExamCategory::with('competitive_commission')->latest()->where('parent_id', $request->parent_category)
                    ->when($search, function ($query0, $search) {
                        return $query0->where('name', 'like', "%{$search}%")->orWhere(function ($query0) use ($search) {
                            $query0->whereHas('competitive_commission', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%");
                            });
                        });
                    })
                    ->withCount('childs')->paginate(10);
                $parent_category = $request->parent_category;
            } else {
                $exam_categories = ExamCategory::with('competitive_commission')->latest()->whereNull('parent_id')
                    ->when($search, function ($query0, $search) {
                        return $query0->where('name', 'like', "%{$search}%")->orWhere(function ($query0) use ($search) {
                            $query0->whereHas('competitive_commission', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%");
                            });
                        });
                    })
                    ->withCount('childs')->paginate(10);
            }

            return view('admin.exam-category.ajax.manage-exam-category')->with([
                'exam_categories' => $exam_categories,
                'parent_category' => $parent_category,
            ]);
        } else {
            if ($request->has('parent_category')) {
                $exam_categories = ExamCategory::latest()->where('parent_id', $request->parent_category)->withCount('childs')->paginate(10);
                $parent_category = $request->parent_category;
            } else {
                $exam_categories = ExamCategory::latest()->whereNull('parent_id')->withCount('childs')->paginate(10);
            }
            return view('admin.exam-category.manage-exam-category')->with([
                'exam_categories' => $exam_categories,
                'parent_category' => $parent_category,
            ]);
        }
    }

    public function create(Request $request)
    {
        try {
            $parent_category = Null;
            if ($request->has('parent_category')) {
                $parent_category = $request->parent_category;
            }
            $competitive_commissions = CompetitiveCommission::all();
            return view('admin.exam-category.add-exam-category')->with([
                'parent_category' => $parent_category,
                'competitive_commissions' => $competitive_commissions,
            ]);
            // return response()->json([
            //     "success" => true,
            //     "html" => view('admin.exam-category.ajax.add-exam-category')->with([
            //         'parent_category' => $parent_category,
            //         'competitive_commissions' => $competitive_commissions,
            //     ])->render(),
            // ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'parent_category' => 'nullable',
            'competitive_commission' => 'required_without:parent_category',
            'name' => 'required|max:250',
            'slug' => 'required|max:250|unique:exam_categories',
            'image' => ['required', 'image'],
            'remark' => 'nullable',
            'flag_name' => 'nullable',
            'flag_color' => 'required_with:flag_name',
            'title' => 'nullable',
            'short_description' => 'nullable',
            'show_as_popular' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
            'button_pdf' => 'nullable|file|mimes:pdf',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $data = array(
                    'parent_id' => $request->parent_category ?? Null,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'remark' => $request->remark,
                    'title' => $request->title ?? Null,
                    'flag_name' => $request->flag_name ?? Null,
                    'flag_color' => $request->flag_color ?? Null,
                    'short_description' => $request->short_description ?? Null,
                    'show_as_popular' => $request->show_as_popular,
                    'meta_title' => $request->meta_title,
                    'meta_keyword' => $request->meta_keyword,
                    'meta_description' => $request->meta_description,
                    'status' => $request->status,
                    'popularexam' => $request->popularexam,
                    'interview' => $request->interview,
                    'content' => $request->content,
                    'heading1' => $request->heading1,
                    'heading2' => $request->heading2,
                    'heading3' => $request->heading3,
                    'heading4' => $request->heading4,
                    'heading5' => $request->heading5,
                    'subtitle1' => $request->subtitle1,
                    'subtitle2' => $request->subtitle2,
                    'subtitle3' => $request->subtitle3,
                    'subtitle4' => $request->subtitle4,
                    'subtitle5' => $request->subtitle5,
                    'button_txt' => $request->button_txt,
                    'overview' => $request->overview,
                    // 'button_pdf' => $request->button_pdf,
                    'eligibility_criteria' => $request->eligibility_criteria,
                );
                if ($request->filled('parent_category')) {
                    $parentCategory = ExamCategory::where('id', $request->parent_category)->firstOrFail();
                    $data['competitive_commission_id'] = $parentCategory->competitive_commission_id;
                } else {
                    $data['competitive_commission_id'] = $request->competitive_commission;
                }
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('exam-categories');
                }
                if ($request->hasFile('button_pdf')) {
                    $data['button_pdf'] = $request->button_pdf->store('exam-categories');
                }
                $exam_category = ExamCategory::create($data);
                $contentData = array(
                    [
                        'competitive_commission_id' => $exam_category->competitive_commission_id,
                        'exam_category_id' => $exam_category->id,
                        'name' => 'Section 1',
                        'heading_tag' => 'Enter %CategoryName% if you want Exam Category name',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'competitive_commission_id' => $exam_category->competitive_commission_id,
                        'exam_category_id' => $exam_category->id,
                        'name' => 'Section 2',
                        'heading_tag' => Null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'competitive_commission_id' => $exam_category->competitive_commission_id,
                        'exam_category_id' => $exam_category->id,
                        'name' => 'Section 3',
                        'heading_tag' => Null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'competitive_commission_id' => $exam_category->competitive_commission_id,
                        'exam_category_id' => $exam_category->id,
                        'name' => 'Section 4',
                        'heading_tag' => Null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'competitive_commission_id' => $exam_category->competitive_commission_id,
                        'exam_category_id' => $exam_category->id,
                        'name' => 'Section 5',
                        'heading_tag' => Null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
                TestSeriesPageContent::insert($contentData);
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function edit($id)
    {
        try {
            $competitive_commissions = CompetitiveCommission::all();
            $exam_category = ExamCategory::findOrFail($id);
            return view('admin.exam-category.edit-exam-category')->with([
                'exam_category' => $exam_category,
                'competitive_commissions' => $competitive_commissions,
            ]);
            // return response()->json([
            //     "success" => true,
            //     "html" => view('admin.exam-category.ajax.edit-exam-category')->with([
            //         'exam_category' => $exam_category,
            //     ])->render(),
            // ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:250',
            'slug' => ['required', Rule::unique('exam_categories')->ignore($id), 'max:250'],
            // 'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'image' => ['nullable', 'image'],
            'remark' => 'nullable',
            'flag_name' => 'nullable',
            'flag_color' => 'required_with:flag_name',
            'title' => 'nullable',
            'short_description' => 'nullable',
            'show_as_popular' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
            'button_pdf' => 'nullable|file|mimes:pdf',
        ]);
        if ($validator->passes()) {
            try {
                $exam_category = ExamCategory::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'remark' => $request->remark,
                    'title' => $request->title ?? Null,
                    'flag_name' => $request->flag_name ?? Null,
                    'flag_color' => $request->flag_color ?? Null,
                    'short_description' => $request->short_description ?? Null,
                    'show_as_popular' => $request->show_as_popular,
                    'meta_title' => $request->meta_title,
                    'meta_keyword' => $request->meta_keyword,
                    'meta_description' => $request->meta_description,
                    'status' => $request->status,
                    'popularexam' => $request->popularexam,
                    'interview' => $request->interview,
                    'content' => $request->content,
                    'heading1' => $request->heading1,
                    'heading2' => $request->heading2,
                    'heading3' => $request->heading3,
                    'heading4' => $request->heading4,
                    'heading5' => $request->heading5,
                    'subtitle1' => $request->subtitle1,
                    'subtitle2' => $request->subtitle2,
                    'subtitle3' => $request->subtitle3,
                    'subtitle4' => $request->subtitle4,
                    'subtitle5' => $request->subtitle5,
                    'button_txt' => $request->button_txt,
                    'overview' => $request->overview,
                    // 'button_pdf' => $request->button_pdf,
                    'eligibility_criteria' => $request->eligibility_criteria,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('exam-categories');
                    if (isset($exam_category->image) && Storage::Exists($exam_category->image)) {
                        Storage::delete($exam_category->image);
                    }
                }
                if ($request->hasFile('button_pdf')) {
                    $data['button_pdf'] = $request->button_pdf->store('exam-categories');
                    if (isset($exam_category->button_pdf) && Storage::Exists($exam_category->button_pdf)) {
                        Storage::delete($exam_category->button_pdf);
                    }
                }
                $exam_category->update($data);
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $exam_category = ExamCategory::findOrFail($id);
            // if($exam_category->childs->count() > 0) {
            //     return response()->json([
            //         'success' => false,
            //         'msgText' => 'Cant delete when child is present',
            //     ]);
            // } else {
            ExamCategory::where('parent_id', $id)->delete();
            CompetitiveTopic::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            TestSeriesCategory::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);

            Question::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            TestInstruction::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            Test::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            TestSeries::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            PreviousYearTestSeries::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            TrainingResource::where('exam_category_id', $exam_category->id)->update([
                'exam_category_id' => Null,
                'disabled' => 'yes',
                'status' => 'block',
            ]);
            TestSeriesPageContent::where('exam_category_id', $exam_category->id)->delete();
            if (isset($exam_category->image) && Storage::exists($exam_category->image)) {
                Storage::delete($exam_category->image);
            }
            if (isset($exam_category->button_pdf) && Storage::Exists($exam_category->button_pdf)) {
                Storage::delete($exam_category->button_pdf);
            }
            $exam_category->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $exam_category->name,
            ]);
            // }
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }



    public function testpapercounts($id)
    {
        $exam_category = ExamCategory::where('id', $id)->without('childs')->where('status', 'active')->firstOrFail();

        $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
        $allchilds = Arr::prepend($allchilds, $exam_category->id);
        $allchildcategories = Arr::flatten($allchilds);

        $tests = Test::where('exam_type', 'category_wise')
            ->whereIn('exam_category_id', $allchildcategories)->where('status', 'active')
            ->where('is_current_version', 1)
            ->where('disabled', 'no')->get();

        return view('admin.exam-category.manage-test-paper-count')->with([
            'tests' => $tests,
            'exam_category' => $exam_category
        ]);

    }

}