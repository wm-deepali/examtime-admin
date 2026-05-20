<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestCompleteResource extends JsonResource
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
        return [
            'id' => $this->id,
            'test_id' => $this->test_id,
            'paper_type' => $this->paper_type,
            'year' => $this->test->previous_year ?? "",
            'name' => $this->name,
            'commission' => $this->competitive_commission->name ?? "",
            'exam_category' => $this->exam_category->name ?? "",
            'test_series_category' => $this->test_series_category->name ?? "",
            'board' => $this->board->name ?? "",
            'grade' => $this->grade->name ?? "",
            'university' => $this->university->name ?? "",
            'course' => $this->course->name ?? "",
            'semester' => $this->semester->name ?? "",
            'test_level' => $this->test_level->name ?? "",
            'duration' => $this->duration,
            'test_language' => $this->test_language,
            'total_questions' => $this->total_questions,
            'total_marks' => $this->test->total_marks ?? 0,
            'test_instruction' => $this->test->test_instruction ?? "",
            'test_result_system' => $this->test->test_result_system ?? "",
            'testmode' => $this->test->testmode ?? "",
            'question_shuffling' => $this->test->question_shuffling ?? "",
            'allow_re_attempt' => $this->test->allow_re_attempt ?? "",
            'number_of_re_attempt_allowed' => $this->test->number_of_re_attempt_allowed ?? "",
            'allow_re_attempt' => $this->test->number_of_sections ?? "",
            'has_negative_marks' => $this->has_negative_marks,
            'test_status' => $this->test_status,
            'question_type' => $topic,
            'test_type' => changeName($this->test->test_type ?? "full_test") ?? "",
        ];
    }
}
