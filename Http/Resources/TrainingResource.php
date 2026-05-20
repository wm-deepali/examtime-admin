<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\TrainingResource As TrainingResources;
class TrainingResource extends JsonResource
{
    public function toArray($request)
    {
        $resources = TrainingResources::where('exam_type','category_wise')
							->where('exam_category_id',$this->id)
				// 			->where('mode','free')
				// 			->where('type','!=','video')
							->where('status','active')
							->get(['id','title','type','mode','video','short_description','content']);
        return [
            'id'=>$this->id,
            'exam_category_name'=>$this->name,
            'resource_data'=>$resources,
        ];
    }

}
