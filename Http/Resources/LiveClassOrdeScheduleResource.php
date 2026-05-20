<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassOrdeScheduleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
    
    public function toArray($request)
{
    
    $studentId = auth()->id();

$join = \App\StudentLiveClassScheduleBooking::where([
    'student_id' => $studentId,
    'live_class_id' => $this->id
])->first();

    $order = \App\StudentLiveClassBooking::where('class_id', $this->schedule_id)->where( 'student_id' , $studentId)->first();
  
    // ✅ get demo flag
     $isDemo = optional($order->studentorder)->is_demo == 1;
     $demoLimit = optional($order->studentorder)->demo_limit ?? 0;

    // ❗ get index (IMPORTANT)
    static $index = 0;
    $currentIndex = $index++;

    // ✅ access logic
    if ($isDemo) {

    if ($demoLimit == 0) {
        $accessStatus = 'locked';
    } else {
        $accessStatus = $currentIndex < $demoLimit ? 'demo_available' : 'locked';
    }

} else {
    $accessStatus = 'full_access';
}

    return [
        'id'=> $this->id ?? "",
        'date' => date('d-M-Y', strtotime($this->date)),
        'start_time' => date('h:i A', strtotime($this->start_time)),
        'end_time' => date('h:i A', strtotime($this->end_time)),
        'teacher_first_name'=> $this->teacher->first_name ?? "",
        'teacher_last_name'=> $this->teacher->last_name ?? "",
        'teacher_qualification'=> $this->teacher->qualification ?? "",
        'day_name'=> $this->day_name ?? "",
        'topic_name'=> $this->topic_name ?? "",
        'call_status'=> $this->call_status ?? "",
        'live_stream_order_number'=> $this->live_stream_order_number ?? "",
        'room_uuid'=> $this->room_uuid ?? "",
        'teacher_uid'=> $this->teacher_uid ?? "",
        'package_name'=> $this->schedulemain->package->name ?? "",
        'classroom_name'=> $this->schedulemain->classroom_name ?? "",
        'order_number'=> $order->studentorder->order_number ?? "",
        'assignment_file' => $this->assignment_file ?? "",

        // ✅ ADD THIS
        'access_status' => $accessStatus,
        
        'is_joined' => $join ? true : false,

    ];
}
}
