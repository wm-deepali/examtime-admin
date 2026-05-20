<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentCartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */ 
    public function toArray($request)
    { 
        $detailsn = [];
        $data_details = json_decode($this->data_details,true);
        if (isset($data_details) && count($data_details)>0){
		for ($i = 0; $i < count($data_details); $i++){
		if ($data_details[$i]['test_level_id'] == 'previous_year'){
		    $detailsn[] = [
		        'number_of_test'=>$data_details[$i]['number_of_test'],
		        'type'=>'previous_year',
		        ];
		
		}else{
			
			//	$test_level = \App\TestLevel::find($data_details[$i]['test_level_id']);
		  $detailsn[] = [
		        'number_of_test'=>$data_details[$i]['number_of_test'],
		        'type'=>$data_details[$i]['test_level_id'] ?? "",
		        ];
			
		}
		}
        } 
        return [
            'id' => $this->id,
            'test_series_id' => $this->test_series_id,
            'test_id' => $this->test_id,
            'name' => $this->name,
            'type' => $this->type,
            'image' => $this->image,
            'description' => $this->description,
            'validity' => $this->validity,
            'cost_after_discount' => $this->cost_after_discount,
            'cost' => $this->cost,
            'discount' => $this->discount, 
            'is_pdf_purchase' => $this->is_pdf_purchase,
            'pdf_cost' => $this->pdf_cost,
            'details' => $detailsn,
        ];
    }
}
