<?php

namespace App\Http\Resources;
use App\Topic;
use App\ExamCategory;
use Illuminate\Http\Resources\Json\JsonResource;

class TestPaperDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        
        $topic_normal_count =  $this->tests->where('test_type','topic_wise')->where('paper_type','normal')->count();
        $topic_pyq_count =  $this->tests->where('test_type','topic_wise')->count() - $topic_normal_count;
        $topic_ids = $this->tests
                ->pluck('competitive_topic_ids') // Get the strings
                ->filter() // Remove null or empty
                ->flatMap(function ($ids) {
                    return explode(',', $ids); // Split each comma-separated string into an array
                })
               ->map(function ($id) {
                    return (int) trim($id); // Convert to integer and trim spaces
                })
                ->unique() // Remove duplicates
                ->values(); // Reindex
        
        
                
        $data_details = $this->tests;
        $testpaperdetail = [];
        $testlevel = "";
        $testtypes="Test";
        if(isset($data_details) && count($data_details)>0){
            foreach($data_details as $data_detail){
                
                $testlevel = $data_detail->test_type ?? "";
                $testpaperdetail[$data_detail->test_type][] =[
                    'papaer_type'=>$data_detail['paper_type'],
                     'testtypes_name' => $testtypes,
                    'test_name'=>$data_detail['name'],
                    'test_id'=>$data_detail['id'],
                    'cost'=>$data_detail['cost'],
                    'discount'=>$data_detail['discount'],
                    'cost_after_discount'=>$data_detail['cost_after_discount'],
                    'total_questions'=>$data_detail['total_questions'],
                    'duration'=>$data_detail['duration'],
                    'test_level'=>$data_detail->test_level->name ?? "",
                    'total_questions_mcq'=>$data_detail->total_questions_mcq,
                    'total_questions_mca'=>$data_detail->total_questions_mca,
                    'total_questions_digit_numeric'=>$data_detail->total_questions_digit_numeric,
                    'total_questions_true_false'=>$data_detail->total_questions_true_false,
                    'total_questions_reasoning'=>$data_detail->total_questions_reasoning,
                    'total_questions_passage'=>$data_detail->total_questions_passage,
                    'total_questions_fill_in_the_blank'=>$data_detail->total_questions_fill_in_the_blank,
                   
                   
                    ];
                    $testpaperdetail['all'][] =[
                    'papaer_type'=>$data_detail['paper_type'],
                     'testtypes_name' => $testtypes,
                    'test_name'=>$data_detail['name'],
                    'test_id'=>$data_detail['id'],
                    'cost'=>$data_detail['cost'],
                    'discount'=>$data_detail['discount'],
                    'cost_after_discount'=>$data_detail['cost_after_discount'],
                    'total_questions'=>$data_detail['total_questions'],
                    'duration'=>$data_detail['duration'],
                    'test_level'=>$data_detail->test_level->name ?? "",
                    'total_questions_mcq'=>$data_detail->total_questions_mcq,
                    'total_questions_mca'=>$data_detail->total_questions_mca,
                    'total_questions_digit_numeric'=>$data_detail->total_questions_digit_numeric,
                    'total_questions_true_false'=>$data_detail->total_questions_true_false,
                    'total_questions_reasoning'=>$data_detail->total_questions_reasoning,
                    'total_questions_passage'=>$data_detail->total_questions_passage,
                    'total_questions_fill_in_the_blank'=>$data_detail->total_questions_fill_in_the_blank,
                    
                    ];
            }
        }
        
        $full_normal_count =  $this->tests->where('test_type','full_test')->where('paper_type','normal')->count();
        $full_pyq_count =  $this->tests->where('test_type','full_test')->count() - $full_normal_count;
        
        $subject_wise_normal_count =  $this->tests->where('test_type','subject_wise')->where('paper_type','normal')->count();
        $subject_wise_pyq_count =  $this->tests->where('test_type','subject_wise')->count() - $subject_wise_normal_count;
        
        
        $chapter_normal_count =  $this->tests->where('test_type','chapter_wise')->where('paper_type','normal')->count();
        $chapter_pyq_count =  $this->tests->where('test_type','chapter_wise')->count() - $chapter_normal_count;
        
        $current_affairs_normal_count =  $this->tests->where('test_type','current_affairs')->where('paper_type','normal')->count();
        $current_affairs_pyq_count =  $this->tests->where('test_type','current_affairs')->count() - $current_affairs_normal_count;
        
       
        
        if(isset($topic_ids) && !empty($topic_ids))
        {
            $topics = Topic::with('parent', 'childs')->whereIn('id', $topic_ids)->get();
           
            $chapterCovered = isset($topics->parent) ? $topics->parent->count() : 0;
            
        }
        else
        {
            $chapterCovered = 0;
        }
        
        $examCat = ExamCategory::where('id', $this->exam_category_id)->first();
        if(isset($examCat) && $examCat->parent_id != "")
        {
            $examCat1 = ExamCategory::where('id', $examCat->parent_id)->first();
            $category = $examCat1->name ?? "";
            $subcategory = $examCat->name ?? "";
        }
        else
        {
            $category =$this->exam_category->name ?? "";
            $subcategory = "";
        }
        return [
            'id' => $this->id,
            'exam_category_name' => $category,
            'exam_subcategory_name' => $subcategory,
            'competitive_commission_name' => $this->competitive_commission->name ?? "",
            'test_series_category_name' => $this->test_series_category->name ?? "",
            'language' => $this->language ?? "",
            
            // 'test_series_category_name' => $this->test_series_category->name ?? "",
            // 'test_level' => $this->test_level->name ?? "",
            'name' => $this->name,
            'description' => $this->description ?? "",
            'slug' => $this->slug,
            'image' => $this->image,
            'total_number_of_tests' => $this->total_number_of_tests,
            'video' => $this->video,
            'total_test'=>$this->tests->count(),
            'full_tests' => $this->tests->where('test_type','full_test')->count(),
            'pyq_tests' => $this->tests->where('paper_type','previous_year')->count(),
            'subject_wise_tests' => $this->tests->where('test_type','subject_wise')->count(),
            'current_affairs_tests' => $this->tests->where('test_type','current_affairs')->count(),
            'chapter_tests' => $this->tests->where('test_type','chapter_wise')->count(),
            'topic_tests' => $this->tests->where('test_type','topic_wise')->count(),
            
            'full_tests_details' => $full_normal_count.' Normal | '.$full_pyq_count.' PYQ',
            'subject_wise_tests_details' => $subject_wise_normal_count.' Normal | '.$subject_wise_pyq_count.' PYQ',
            'current_affairs_tests_details' => $current_affairs_normal_count.' Normal | '.$current_affairs_pyq_count.' PYQ',
            'chapter_tests_details' => $chapter_normal_count.' Normal | '.$chapter_pyq_count.' PYQ',
            'topic_tests_details' => $topic_normal_count.' Normal | '.$topic_pyq_count.' PYQ',
            'topic_covered'=>count($topic_ids) ?? 0,
            'chapter_covered'=>$chapterCovered,
            
            'free_tests' => $this->tests->where('testmode','free')->count(),
            'cost' => $this->cost,
            'discount' => $this->discount,
            'cost_after_discount' => $this->cost_after_discount,
            'final_price' => $this->final_price,
            'validity' => $this->validity,
            'rating' => $this->rating,
            'student_enrolled' => $this->student_enrolled,
            'testpaper' => $testpaperdetail,
        ];
    }
}
