<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class StudentResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        
        $start = Carbon::parse($this->start_time);
        $end   = Carbon::parse($this->end_time);

        $totalTime = $start->diff($end)->format('%H:%I:%S');
        
        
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
        
        $total_attempted_mcq = $this->student_test_details->where('questiontype', 'multiple_choice')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_mcq = $this->student_test_details->where('questiontype', 'multiple_choice')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_mcq = $this->student_test_details->where('questiontype', 'multiple_choice')->where('answer_status', 'correct')->count() ?? 0;
        $total_incorrect_mcq = $this->student_test_details->where('questiontype', 'multiple_choice')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_mcq = $this->negative_marks_per_question_mcq ?? 0;
        $positive_mark_mcq = $this->positive_marks_per_question_mcq ?? 0;

        $getmarksmcq = getcorrectmarksquestions($this, 'multiple_choice', 'mcq');

        $total_marks_obtained_mcq = ($getmarksmcq - $total_incorrect_mcq*$negative_mark_mcq) ?? 0;
        $total_negative_marks_mcq = $total_incorrect_mcq*$negative_mark_mcq ?? 0;
        
        
        $total_attempted_mca = $this->student_test_details->where('questiontype', 'multiple_answer')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_mca = $this->student_test_details->where('questiontype', 'multiple_answer')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_mca = $this->student_test_details->where('questiontype', 'multiple_answer')->where('answer_status', 'correct')->count() ?? 0;
        $total_incorrect_mca = $this->student_test_details->where('questiontype', 'multiple_answer')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_mca = $this->negative_marks_per_question_mca ?? 0;
        $positive_mark_mca = $this->positive_marks_per_question_mca ?? 0;
        $getmarksmca = getcorrectmarksquestions($this, 'multiple_answer', 'mca');
        $total_marks_obtained_mca  = ($getmarksmca - $total_incorrect_mca*$negative_mark_mca) ?? 0;
        $total_negative_marks_mca = $total_incorrect_mca*$negative_mark_mca ?? 0;
        
        
        $total_attempted_true_false = $this->student_test_details->where('questiontype', 'true_false')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_true_false = $this->student_test_details->where('questiontype', 'true_false')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_true_false = $this->student_test_details->where('questiontype', 'true_false')->where('answer_status', 'correct')->count() ?? 0;
        $total_incorrect_true_false = $this->student_test_details->where('questiontype', 'true_false')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_true_false = $this->negative_marks_per_question_true_false ?? 0;
        $positive_mark_true_false = $this->positive_marks_per_question_true_false ?? 0;
        $getmarkstf = getcorrectmarksquestions($this, 'true_false', 'true_false');
        $total_marks_obtained_true_false = ($getmarkstf - $total_incorrect_true_false*$negative_mark_true_false) ?? 0;
         $total_negative_marks_true_false = $total_incorrect_true_false*$negative_mark_true_false ?? 0;
        
        
        $total_attempted_fill_in_the_blank = $this->student_test_details->where('questiontype', 'fill_in_the_blank')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_fill_in_the_blank = $this->student_test_details->where('questiontype', 'fill_in_the_blank')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_fill_in_the_blank = $this->student_test_details->where('questiontype', 'fill_in_the_blank')->where('answer_status', 'correct')->count() ?? 0;
        $total_incorrect_fill_in_the_blank = $this->student_test_details->where('questiontype', 'fill_in_the_blank')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_fill_in_the_blank = $this->negative_marks_per_question_fill_in_the_blank ?? 0;
        $positive_mark_fill_in_the_blank = $this->positive_marks_per_question_fill_in_the_blank ?? 0;
        $getmarksfitb = getcorrectmarksquestions($this, 'fill_in_the_blank', 'fill_in_the_blank');
        $total_marks_obtained_fill_in_the_blank = ($getmarksfitb - $total_incorrect_fill_in_the_blank*$negative_mark_fill_in_the_blank) ?? 0;
         $total_negative_marks_fill_in_the_blank = $total_incorrect_fill_in_the_blank*$negative_mark_fill_in_the_blank ?? 0;
        
        
        $total_attempted_digit_numeric = $this->student_test_details->where('questiontype', 'digit_numeric')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_digit_numeric = $this->student_test_details->where('questiontype', 'digit_numeric')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_digit_numeric = $this->student_test_details->where('questiontype', 'digit_numeric')->where('answer_status', 'correct')->count() ?? 0;
        $total_incorrect_digit_numeric = $this->student_test_details->where('questiontype', 'digit_numeric')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_digit_numeric = $this->negative_marks_per_question_digit_numeric ?? 0;
        $positive_mark_digit_numeric = $this->positive_marks_per_question_digit_numeric ?? 0;
        $getmarksdn = getcorrectmarksquestions($this, 'digit_numeric', 'digit_numeric');
        $total_marks_obtained_digit_numeric = ($getmarksdn - $total_incorrect_digit_numeric*$negative_mark_digit_numeric) ?? 0;
         $total_negative_marks_digit_numeric = $total_incorrect_digit_numeric*$negative_mark_digit_numeric ?? 0;
        
        $total_attempted_reasoning = $this->student_test_details->where('questiontype', 'reasoning_subjective')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_reasoning = $this->student_test_details->where('questiontype', 'reasoning_subjective')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_reasoning = $this->student_test_details->where('questiontype', 'reasoning_subjective')->where('answer_status', 'correct')->count() ?? 0;
        
        $total_partially_correct_subjective = $this->student_test_details->where('questiontype', 'reasoning_subjective')->where('answer_status', 'partially_correct')->count() ?? 0;
        
        $total_incorrect_reasoning = $this->student_test_details->where('questiontype', 'reasoning_subjective')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_reasoning = $this->negative_marks_per_question_reasoning ?? 0;
        $positive_mark_reasoning = $this->positive_marks_per_question_reasoning ?? 0;
        $getmarksreasoning = getcorrectmarksquestions($this, 'reasoning_subjective', 'reasoning');
        $total_marks_obtained_reasoning = ($getmarksreasoning - $total_incorrect_reasoning*$negative_mark_reasoning) ?? 0;
         $total_negative_marks_reasoning = $total_incorrect_reasoning*$negative_mark_reasoning ?? 0;
        
        
        $total_attempted_passage = $this->student_test_details->where('questiontype', 'passage')->where('status', 'attempted')->count() ?? 0;
        $total_not_attempted_passage = $this->student_test_details->where('questiontype', 'passage')->where('status', 'not_attempted')->count() ?? 0;
        $total_correct_passage = $this->student_test_details->where('questiontype', 'passage')->where('answer_status', 'correct')->count() ?? 0;
        $total_partially_correct_passage = $this->student_test_details->where('questiontype', 'passage')->where('answer_status', 'partially_correct')->count() ?? 0;
        
        $total_incorrect_passage = $this->student_test_details->where('questiontype', 'passage')->where('answer_status', 'incorrect')->count() ?? 0;
        $negative_mark_passage = $this->negative_marks_per_question_passage ?? 0;
        $positive_mark_passage = $this->positive_marks_per_question_passage ?? 0;
        $getmarkspassage = getcorrectmarksquestions($this, 'passage', 'passage');
        $total_marks_obtained_passage = ($getmarkspassage - $total_incorrect_passage*$negative_mark_passage) ?? 0;
         $total_negative_marks_passage = $total_incorrect_passage*$negative_mark_passage ?? 0;
         
        return [
            'test_paper_type'=>$paper_type,
            'exam_type'=>$this->exam_type,
            'test_attempt_data'=>$this->created_at->format('d-m-Y'),
            'test_level'=>$this->test_level->name ?? "",
            'total_questions'=>$this->total_questions,
            'total_marks'=>$this->total_marks,
            'duration'=>$this->duration,
            'has_negative_marks'=>$this->has_negative_marks,
            'calculator_allowed'=>$this->calculator_allowed,
            'question_type_mcq'=>$this->number_of_questions_mcq > 0 ?"yes":"no",
             'test_language'=>$this->test_language,
             'attempt_number'=>$this->attempt_number,
            'total_time_taken'=>$totalTime,
            'total_skip_questions'=>$this->student_test_details->where('status','not_attempted')->count() ?? 0,
            
            'number_of_questions_mcq'=>$this->number_of_questions_mcq,
            'total_attempted_mcq'=>$total_attempted_mcq,
            'total_not_attempted_mcq'=>$total_not_attempted_mcq,
            'total_correct_mcq'=>$total_correct_mcq,
            'total_incorrect_mcq'=>$total_incorrect_mcq,
            'total_marks_obtained_mcq'=>round($total_marks_obtained_mcq, 2),
            'total_negative_marks_mcq' => round($total_negative_marks_mcq, 2),
            
            
            
             'question_type_mca'=>$this->number_of_questions_mca >0 ?"yes":"no",
            'number_of_questions_mca'=>$this->number_of_questions_mca,
            'total_attempted_mca'=>$total_attempted_mca,
            'total_not_attempted_mca'=>$total_not_attempted_mca,
            'total_correct_mca'=>$total_correct_mca,
            'total_incorrect_mca'=>$total_incorrect_mca,
            'total_marks_obtained_mca'=>round($total_marks_obtained_mca, 2),
            'total_negative_marks_mca' => round($total_negative_marks_mca, 2),
            
            'question_type_digit_numeric'=>$this->number_of_questions_digit_numeric ? "yes":"no",
            'number_of_questions_digit_numeric'=>$this->number_of_questions_digit_numeric,
            'total_attempted_digit_numeric'=>$total_attempted_digit_numeric,
            'total_not_attempted_digit_numeric'=>$total_not_attempted_digit_numeric,
            'total_correct_digit_numeric'=>$total_correct_digit_numeric,
            'total_incorrect_digit_numeric'=>$total_incorrect_digit_numeric,
            'total_marks_obtained_digit_numeric'=>round($total_marks_obtained_digit_numeric, 2),
            'total_negative_marks_digit_numeric' => round($total_negative_marks_digit_numeric, 2),
            
            'question_type_true_false'=>$this->question_type_true_false,
             'number_of_questions_true_false'=>$this->number_of_questions_true_false,
            'total_attempted_true_false'=>$total_attempted_true_false,
            'total_not_attempted_true_false'=>$total_not_attempted_true_false,
            'total_correct_true_false'=>$total_correct_true_false,
            'total_incorrect_true_false'=>$total_incorrect_true_false,
            'total_marks_obtained_true_false'=>round($total_marks_obtained_true_false, 2),
            'total_negative_marks_true_false' => round($total_negative_marks_true_false, 2),
            
            'question_type_passage'=>$this->question_type_passage,
             'number_of_questions_passage'=>$this->number_of_questions_passage,
            'total_attempted_passage'=>$total_attempted_passage,
            'total_not_attempted_passage'=>$total_not_attempted_passage,
            'total_correct_passage'=>$total_correct_passage,
            'total_incorrect_passage'=>$total_incorrect_passage,
            'total_marks_obtained_passage'=>round($total_marks_obtained_passage, 2),
            'total_negative_marks_passage' => round($total_negative_marks_passage, 2),
            'total_partially_correct_passage' => round($total_partially_correct_passage, 2),
            
            'question_type_reasoning'=>$this->question_type_reasoning,
            'number_of_questions_reasoning'=>$this->number_of_questions_reasoning,
            'total_attempted_reasoning'=>$total_attempted_reasoning,
            'total_not_attempted_reasoning'=>$total_not_attempted_reasoning,
            'total_correct_reasoning'=>$total_correct_reasoning,
            'total_incorrect_reasoning'=>$total_incorrect_reasoning,
            'total_marks_obtained_reasoning'=>round($total_marks_obtained_reasoning, 2),
            'total_negative_marks_reasoning' => round($total_negative_marks_reasoning, 2),
            'total_partially_correct_subjective' => round($total_partially_correct_subjective, 2),
            
             'question_type_fill_in_the_blank'=>$this->question_type_fill_in_the_blank,
            'number_of_questions_fill_in_the_blank'=>$this->number_of_questions_fill_in_the_blank,
            'total_attempted_fill_in_the_blank'=>$total_attempted_fill_in_the_blank,
            'total_not_attempted_fill_in_the_blank'=>$total_not_attempted_fill_in_the_blank,
            'total_correct_fill_in_the_blank'=>$total_correct_fill_in_the_blank,
            'total_incorrect_fill_in_the_blank'=>$total_incorrect_fill_in_the_blank,
            'total_marks_obtained_fill_in_the_blank'=>round($total_marks_obtained_fill_in_the_blank, 2),
            'total_negative_marks_fill_in_the_blank' => round($total_negative_marks_fill_in_the_blank, 2),
            
            'resultmaindata' => new StudentResultMainResource($this->student_test_result),
          'paper_question_type_count'=>$questiontype,
          'paper_sub_question_summery'=>getpassageSubTypeCount($this),
          
          
        ];
    }

}
