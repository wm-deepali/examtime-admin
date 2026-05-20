<?php

namespace App\Http\Resources;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestSolutionResource extends JsonResource
{
    /**
     * Transform the resource into an array.  
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    { 
        
        $start = $this->start_time;
        $end   = $this->end_time;
        
        if ($start && $end) {
            $start = Carbon::parse($start);
            $end   = Carbon::parse($end);
            $totalTime = $start->diff($end)->format('%H:%I:%S');
        } else {
            $totalTime = null; // or "00:00:00" if you prefer
        }

        

        return [ 
              'student_name'=>$this->student->name ?? "",
            'student_address'=>$this->student->address ?? "",
            'student_email'=>$this->student->email ??"",
            'student_contact'=>$this->student->contact ??"",
            'student_state_name'=>$this->student->state->name ?? "",
            'student_city_name'=>$this->student->city->name ?? "",
             'exam_type'=>$this->exam_type ?? "",
             'exam_category'=>$this->exam_category->name ?? "",
             'competitive_commission'=>$this->competitive_commission->name ?? "",
             'test_series_category'=>$this->test_series_category->name ?? "",
            'test_attempt_data'=>$this->created_at->format('d-m-Y'),
            'test_level'=>$this->test_level->name ?? "",
            'total_questions'=>$this->total_questions,
            'total_skip_questions'=>$this->student_test_details->where('status','not_attempted')->count() ?? 0,
            'total_marks'=>$this->total_marks,
            'test_language'=>$this->test_language,
            'attempt_number'=>$this->attempt_number,
            'total_time_taken'=>$totalTime,//$this->total_time,
            'test_name'=>$this->name,
            'duration'=>$this->duration,
            'has_negative_marks'=>$this->has_negative_marks,
            'calculator_allowed'=>$this->calculator_allowed, 
            'has_section'=>$this->has_section, 
            'test_solution_url'=>$this->test_solution_url ?? NULL, 
            'student_test_details'=>StudentTestDetailQuestionSolutionResource::collection($this->student_test_details), 
        ];
    }
}
