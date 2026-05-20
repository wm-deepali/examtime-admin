<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InterviewOrdeSchedulerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
    public function toArray($request)
    {
        
        $teacher = \App\Teacher::whereIn('id', explode(",", $this->teacher_id))
    ->get(['first_name', 'last_name', 'photograph']) // 🔥 add image column
    ->map(function ($t) {

        return [
            'name' => $t->first_name . ' ' . $t->last_name,

            // 👉 full image URL (important)
            'image' => $t->photograph 
                ? $t->photograph
                : null,
        ];
    })->toArray();
    
$callStatus = $this->call_status ?? "Not Started";

$now = now();
$startDateTime = \Carbon\Carbon::parse($this->date . ' ' . $this->start_time);
$endDateTime   = \Carbon\Carbon::parse($this->date . ' ' . $this->end_time);

// ✅ If student left manually
if ($this->student_leave_at) {
    $callStatus = 'Completed'; // or 'Left'
}

// 🔴 If time is over
elseif ($now->greaterThan($endDateTime)) {

    if (!$this->student_join_at) {
        $callStatus = 'Not Attempted';
    } else {
        $callStatus = 'Completed';
    }
}

        return [
            // 'created_at' => $this->created_at,
            'package_name' => $this->package->name ?? "",
            'date' => $this->date ?? "",
            'start_time' => $this->start_time ?? "",
            'end_time' => $this->end_time ?? "",
            'teacher_name' => $teacher ?? "",
            'booking_status' => $this->booking_status ?? "",
           'call_status' => $callStatus,
            'live_stream_order_number' => $this->live_stream_order_number ?? "",
            'order_number' => $this->studentorder->order_number ?? "",
            // 'name' => $this->student->name ?? "",
            // 'email' => $this->student->email ?? "",
            // 'contact' => $this->student->contact ?? "",
            'id' => $this->id,
            // 'package_title' => $this->package_title,
            // 'package_price' => $this->package_price,
            // 'discount_ammount' => $this->discount_ammount,
            // 'total_gst' => $this->total_gst,
            // 'total_amount_paid' => $this->total_amount_paid,
            // 'payment_status' => $this->payment_status,
            // 'no_of_interview' => $this->no_of_interview,
            // 'no_of_interview_completed' => $this->no_of_interview_completed ?? 0,
            // 'no_of_interview_pending' => $this->no_of_interview_pending ?? 0,
            // 'competitive_commission_name' => $this->competitive_commission->name ??"",
            // 'status' => $this->status,
          'duration' => $this->student_watch_time
    ? $this->formatDuration($this->student_watch_time)
    : null,

'result_status' => $this->finalResult ? 'published' : 'pending',

'final_marks' => optional($this->finalResult)->average_marks,

'final_remarks' => optional($this->finalResult)->admin_remarks,
        ];
    }
    
    private function formatDuration($seconds)
{
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;

    $parts = [];

    if ($hours > 0) {
        $parts[] = $hours . ' hour' . ($hours > 1 ? 's' : '');
    }

    if ($minutes > 0) {
        $parts[] = $minutes . ' min';
    }

    if ($secs > 0 || empty($parts)) {
        $parts[] = $secs . ' sec';
    }

    return implode(' ', $parts);
}

}
