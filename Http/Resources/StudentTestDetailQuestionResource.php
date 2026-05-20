<?php

namespace App\Http\Resources;
use App\StudentTest;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestDetailQuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
     
    private  function getQuestionmarks($test_id, $type)
    {
       
    
        $student_test = StudentTest::where('id', $test_id)
            ->firstOrFail();
    
        $typeMap = [
            'fill_in_the_blank' => 'positive_marks_per_question_fill_in_the_blank',
            'true_false' => 'positive_marks_per_question_true_false',
            'multiple_choice' => 'positive_marks_per_question_mcq',
            'digit_numeric' => 'positive_marks_per_question_digit_numeric',
            'reasoning_subjective' => 'positive_marks_per_question_reasoning',
            'multiple_answer' => 'positive_marks_per_question_mca',
            'passage' => 'positive_marks_per_question_passage',
        ];
    
        return $marks = $student_test->{$typeMap[$type] ?? ''} ?? 0;
    }
    
    public function toArray($request)
    {
       
        $qmarks = $this->max_marks ?? $this->getQuestionmarks($this->student_test_id, $this->questiontype);
        
        
        
        $submarks = "";
        $student_test = StudentTest::where('id', $this->student_test_id)
            ->firstOrFail();
        $testdetails1count = \App\StudentTestDetailQuestion::where('studenttestdetail_id',$this->id)->count();
        $negative_marks = $this->max_negative_marks ?? get_question_negative_marks($this->questiontype, $student_test) ?? 0;
        
        $testdetails1 = \App\StudentTestDetailQuestion::where(
            'studenttestdetail_id',
            $this->id
        )->get(['id','question','answergiven','optiona','optionb','optionc','optiond'])
         ->map(function($item) use($testdetails1count, $qmarks, $negative_marks) {
             $item->marks = $testdetails1count > 0 ? $qmarks/$testdetails1count : 0;
              $item->negative_marks = $testdetails1count > 0 ? round(($negative_marks/$testdetails1count),2) : 0;
             $item->questiontype = $this->passagequestiontype;
             return $item;
         });
        
        
            
        
        
        $subQuesCount = $testdetails1->count() ?? 0;
        
        if ($this->questiontype === 'passage' && $subQuesCount > 0 && $qmarks > 0) {
            // Recommended correct formula:
            $submarks = $qmarks / $subQuesCount;
        }
    
       
        
        return [
            'test_id' => $this->student_test_id,
            'test_detail_id' => $this->id,
            'questiontype' => $this->questiontype,
            'passagequestiontype' => $this->passagequestiontype,
            'haveinstruction' => $this->haveinstruction,
            'instruction' => $this->instruction,
            'question' => $this->question,
            'optiona' => $this->optiona,
            'optionb' => $this->optionb,
            'optionc' => $this->optionc,
            'optiond' => $this->optiond,
            'optione' => $this->optione,
             'answer_given' => $this->answer_given,
             'audio_answer_given' => $this->audio_answer_given,
             'video_answer_given' => $this->video_answer_given,
             'document_answer_given' => $this->document_answer_given,
             'image_answer_given' => $this->image_answer_given,
            'answer_format' => $this->answer_format,
            
            'marks' => $qmarks,
            'negative_marks' => $negative_marks,
            'each_sub_question_marks' => $submarks,
            
            'testdetail' => $testdetails1,
        ];
    }
}
