<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
class StudentTestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $topic =  "Combined";
        if(isset($this->test->test_type) && $this->test->test_type != "full_test"){
          $d =  \App\CompetitiveTopic::whereIn('id',explode(",",$this->test->competitive_topic_ids))->pluck('name')->toArray();
          $topic = implode(",",$d);
        }else{
            $topic =  "Combined";
        }
        
        
         $labels = [
            'digit_numeric'                 => 'Digit Numeric',
            'mca'                           => 'MCA',
            'mcq'                           => 'MCQ',
            'passage'                       => 'Passage',
            'fill_in_the_blanks'            => 'Fill in tha blanks',
            'true_false'                    => 'True/False',
            'reasoning'                    => 'Reasoning/Subjective',
        ];
        
        $values = [
            'digit_numeric'                 => $this->number_of_questions_digit_numeric,
            'mca'                           => $this->number_of_questions_mca,
            'mcq'                           => $this->number_of_questions_mcq,
            'passage'                       => $this->number_of_questions_passage,
            'fill_in_the_blanks'            => $this->number_of_questions_fill_in_the_blank,
            'true_false'                    => $this->number_of_questions_true_false,
            'reasoning'                     => $this->number_of_questions_reasoning,
        ];
        
        // Get active labels in one compact loop
        $active = [];
        foreach ($values as $key => $val) {
            if ($val > 0) $active[] = $labels[$key];
        }
        
        // Paper type
        $paper_type = count($active) > 1
            ? "Combined"
            : (count($active) === 1 ? $active[0] : "N/A");
            
            
        $questiontype = [];

        if ($this->number_of_questions_mcq > 0) {
            $questiontype[] = ['MCQ' => $this->number_of_questions_mcq];
        }
        
        if ($this->number_of_questions_mca > 0) {
            $questiontype[] = ['MCA' => $this->number_of_questions_mca];
        }
        
        if ($this->number_of_questions_digit_numeric > 0) {
            $questiontype[] = ['Digit Numeric' => $this->number_of_questions_digit_numeric];
        }
        
        if ($this->number_of_questions_true_false > 0) {
            $questiontype[] = ['True False' => $this->number_of_questions_true_false];
        }
        
        if ($this->number_of_questions_reasoning > 0) {
            $questiontype[] = ['Reasoning' => $this->number_of_questions_reasoning];
        }
        
        if ($this->number_of_questions_passage > 0) {
            $questiontype[] = ['Passage / Story' => $this->number_of_questions_passage];
        }
        
        if ($this->number_of_questions_fill_in_the_blank > 0) {
            $questiontype[] = ['Fill In The Blanks' => $this->number_of_questions_fill_in_the_blank];
        }
        
        
        $attemptCount = 0;
        $student_test = \App\StudentTest::where('student_package_test_id',$this->id)->where('test_id',$this->test_id)->where('student_id',Auth::user()->id)->first();
        
        $status = null;

        if ($student_test) {
        
            // Case 1: Test already submitted
            if ($student_test->test_status === 'submitted') {
        
                if (
                    $student_test->re_attempt_allowed === 'yes' &&
                    $student_test->re_attempt_number > $student_test->attempt_number
                ) {
                    $status = 'pending';
                } else {
                    $status = 'limit reached';
                }
        
            }
            // Case 2: Test is started
            elseif ($student_test->test_status === 'started') {
        
                if ($student_test->re_attempt_allowed === 'no') {
                    $status = 'Reattempt not allowed';
                } else {
                    if ($student_test->re_attempt_number > $student_test->attempt_number) {
                        $status = 'pending';
                    } else {
                        $status = 'limit reached';
                    }
                }
        
            }
        }
        
        $studentAttemptCount = $student_test->attempt_number ?? 0;
        $allow_re_attempt = $student_test->re_attempt_allowed ?? $this->re_attempt_allowed;
        $number_of_re_attempt_allowed = $student_test->re_attempt_number ?? $this->re_attempt_number;

       
       
       
        return [
            'id' => $this->id,
            'created_at' => $this->created_at,
            'test_id' => $this->test_id,
            'paper_type' => $this->paper_type,
            'year' => $this->test->previous_year ?? "",
            'name' => $this->name,
            'duration' => $this->duration,
            'test_language' => $this->test_language,
            'total_marks' => $this->total_marks,
            're_attempt_allowed'=> $allow_re_attempt,
             're_attempt_number'=> $number_of_re_attempt_allowed,
            'student_attempt_number'=>$studentAttemptCount,
           
            'attempt_limit_status'=> $status,
            'total_questions' => $this->total_questions,
            'has_negative_marks' => $this->has_negative_marks,
            'test_status' => $this->test_status,
            'question_type'=>$paper_type,
           'paper_question_type_count'=>$questiontype,
            'test_type' => changeName($this->test->test_type ?? "full_test") ?? "",
        ];
    }
}
