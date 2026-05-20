<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Studentpackagedetail;
class TestPaperDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $data_details = $this->tests;
        $testpaperdetail = [];
        $testlevel = "";
        // if(isset($data_details) && count($data_details)>0){
        //     foreach($data_details as $data_detail){
        //         $testlevel = $data_detail->test_type ?? "";
        //         $testpaperdetail[$data_detail->test_type][] =[
        //             'papaer_type'=>$data_detail['paper_type'],
        //             'test_name'=>$data_detail['name'],
        //             'test_id'=>$data_detail['id'],
        //             'cost'=>$data_detail['cost'],
        //             'discount'=>$data_detail['discount'],
        //             'cost_after_discount'=>$data_detail['cost_after_discount'],
        //             'total_questions'=>$data_detail['total_questions'],
        //             'duration'=>$data_detail['duration'],
        //             'test_level'=>$data_detail->test_level->name ?? "",
        //             'total_questions_mcq'=>$data_detail->total_questions_mcq,
        //             'total_questions_mca'=>$data_detail->total_questions_mca,
        //             'total_questions_digit_numeric'=>$data_detail->total_questions_digit_numeric,
        //             'total_questions_true_false'=>$data_detail->total_questions_true_false,
        //             'total_questions_reasoning'=>$data_detail->total_questions_reasoning,
        //             'total_questions_passage'=>$data_detail->total_questions_passage,
        //             'total_questions_fill_in_the_blank'=>$data_detail->total_questions_fill_in_the_blank,
                   
        //             ];
        //     }
        // }
        
        $topic_normal_count =  $this->tests->where('test_type','topic_wise')->where('paper_type','normal')->count();
        $topic_pyq_count =  $this->tests->where('test_type','topic_wise')->count() - $topic_normal_count;
        $full_normal_count =  $this->tests->where('test_type','full_test')->where('paper_type','normal')->count();
        $full_pyq_count =  $this->tests->where('test_type','full_test')->count() - $full_normal_count;
        
        $subject_wise_normal_count =  $this->tests->where('test_type','subject_wise')->where('paper_type','normal')->count();
        $subject_wise_pyq_count =  $this->tests->where('test_type','subject_wise')->count() - $subject_wise_normal_count;
        
        
        $chapter_normal_count =  $this->tests->where('test_type','chapter_wise')->where('paper_type','normal')->count();
        $chapter_pyq_count =  $this->tests->where('test_type','chapter_wise')->count() - $chapter_normal_count;
        
        $current_affairs_normal_count =  $this->tests->where('test_type','current_affairs')->where('paper_type','normal')->count();
        $current_affairs_pyq_count =  $this->tests->where('test_type','current_affairs')->count() - $current_affairs_normal_count;
        
        $student_registered = Studentpackagedetail::where('test_series_id', $this->id)->groupBy('student_id')->count();
        
        return [
            'id' => $this->id,
            'exam_category_name' => $this->exam_category->name ?? "",
            'parent_exam_category_name' => $this->exam_category->parent->slug ?? "",
            // 'test_series_category_name' => $this->test_series_category->name ?? "",
            // 'test_level' => $this->test_level->name ?? "",
            'name' => $this->name,
            'description' => $this->description ?? "",
            'slug' => $this->slug,
            'image' => $this->image,
            'language' => $this->language,
            'total_number_of_tests' => $this->total_number_of_tests,
            'video' => $this->video,
            'full_tests' => $this->tests->where('test_type','full_test')->count(),
            'pyq_tests' => $this->tests->where('paper_type','previous_year')->count(),
            'subject_wise_tests' => $this->tests->where('test_type','subject_wise')->count(),
            'current_affairs_tests' => $this->tests->where('test_type','current_affairs')->count(),
            'chapter_tests' => $this->tests->where('test_type','chapter_wise')->count(),
            'topic_tests' => $this->tests->where('test_type','topic_wise')->count(),
            'free_tests' => $this->tests->where('testmode','free')->count(),
            'cost' => $this->cost,
            'discount' => $this->discount,
            'final_price' => $this->final_price,
            'validity' => $this->validity,
            'rating' => $this->rating,
            'student_enrolled' => $this->student_enrolled,
            // 'testpaper' => $testpaperdetail,
            
            'full_tests_details' => $full_normal_count.' Normal | '.$full_pyq_count.' PYQ',
            'subject_wise_tests_details' => $subject_wise_normal_count.' Normal | '.$subject_wise_pyq_count.' PYQ',
            'current_affairs_tests_details' => $current_affairs_normal_count.' Normal | '.$current_affairs_pyq_count.' PYQ',
            'chapter_tests_details' => $chapter_normal_count.' Normal | '.$chapter_pyq_count.' PYQ',
            'topic_tests_details' => $topic_normal_count.' Normal | '.$topic_pyq_count.' PYQ',
            'student_registered'=>$student_registered
        ];
    }
}
