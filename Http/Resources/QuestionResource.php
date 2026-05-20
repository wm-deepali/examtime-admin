<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'course'=>$this->course->name,
            'subject'=>$this->subject->name,
            'topic'=>$this->topic->name,
            'haveinstruction'=>$this->haveinstruction,
            'haveoptione'=>$this->haveoptione,
            'havesolution'=>$this->havesolution,
            'havepassage'=>$this->havepassage,
            'questiontype'=>$this->questiontype,
            'questionlanguage'=>$this->questionlanguage,
            'instruction'=>$this->instruction,
            'question'=>$this->question,
            'passagecode'=>$this->passagecode,
            'optiona'=>$this->optiona,
            'optionb'=>$this->optionb,
            'optionc'=>$this->optionc,
            'optiond'=>$this->optiond,
            'optione'=>$this->optione,
            'solution'=>$this->solution,
        ];
    }
}
