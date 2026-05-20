<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestDetailQuestionNewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
    public function toArray($request)
    {
       
       
        if($this->answergiven != '')
        {
            if($this->max_marks == $this->marks) {
                $answer_status1 = 'correct';
            } elseif($this->marks == 0) {
                if($this->qtype == 'reasoning_subjective')
                {
                    $answer_status1 = $this->marks_assigned_by !="" ? 'incorrect': 'under review';
                }
                else
                {
                    $answer_status1 = 'incorrect';
                }
                
            } else {
                $answer_status1 = 'partially_correct';
            }
        }
        else
        {
            $answer_status1 = 'not_attempted';
        }
        
        return [
            'id' => $this->id,
            'question_id' => $this->question_id,
            'studenttestdetail_id' => $this->studenttestdetail_id,
            'question' => $this->question,
            'optiona' => $this->optiona,
            'optionb' => $this->optionb,
            'optionc' => $this->optionc,
            'optiond' => $this->optiond,
            'answer' => $this->answer,
            'answer_format' => $this->answer_format,
            'answer_given' => $this->answergiven,
            'remarks' => $this->remarks ?? "",
            'marks_assigned_by' => $this->marks_assigned_by ?? "",
            'teacher_uploaded' => $this->teacher_uploaded ?? "",
            'admin_uploaded' => $this->admin_uploaded ?? "",
            'final_uploaded_file' => $this->final_uploaded_file ?? "",
            'marks' => $this->marks,
            'max_marks' => $this->max_marks,
            'answer_status' => $answer_status1,
             
        ];
    }
}