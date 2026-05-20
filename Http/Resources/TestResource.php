<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TestResource extends JsonResource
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
            'name'=>$this->name,
            'duration'=>$this->duration,
            'totalquestions'=>$this->totalquestions,
            'totalmarks'=>$this->totalmarks,
            'positivemark'=>$this->positivemark,
            'negetivemark'=>$this->negetivemark,
            'scoringtype'=>$this->scoringtype,
            'partialpositivemark'=>$this->partialpositivemark,
            'partialnegetivemark'=>$this->partialnegetivemark,
            'resultdatetime'=>$this->resultdatetime,
            'questioncategory'=>$this->questioncategory,
            'testlanguage'=>$this->testlanguage,
            'reattempt'=>$this->reattempt,
            'calculatorallowed'=>$this->calculatorallowed,
            'equationfrombrowser'=>$this->equationfrombrowser,
        ];
    }
}
