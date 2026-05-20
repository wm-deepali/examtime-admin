<?php

namespace App\Http\Resources;
use App\ExamCategory;
use App\TestSeriesCategory;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class TestSeriesByExamCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $exam_categorys = ExamCategory::where('id',$this->id)->get();
             $allchilds = [];
             foreach ($exam_categorys as $exam_category) {
                $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds[] = $exam_category->id; // Prepend the current category ID
            }
                 $allchildcategories = Arr::flatten($allchilds);
        $testseries = TestSeriesCategory::where('status','active')->whereIn('exam_category_id',$allchildcategories)->get();
        return [
            'id' => $this->id,
            'category_name' => $this->name,
            'slug' => $this->slug,
            'test_series' => TestSeriesListResource::collection($testseries),
        ];
    }
}
