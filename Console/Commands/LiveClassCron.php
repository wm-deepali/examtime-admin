<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\LiveClassSchedule;
class LiveClassCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'live:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $now = Carbon::now(); // Get the current time
        $fourHoursAfterNow  = $now->addHours(4); // Calculate 4 hours before the current time
        $live_class_streamings = LiveClassSchedule::latest()
            // ->where('teacher_id', $teacher->id)
            ->where('date', '>=', $fourHoursAfterNow->toDateString()) // Filter by date
            ->where(function ($query) use ($fourHoursAfterNow) {
                $query->where('date', $fourHoursAfterNow->toDateString()) // Filter by date
                    ->whereTime('start_time', '=', $fourHoursAfterNow->toTimeString()); // Filter by start time
            })
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('end_time')
            ->get();
        foreach($live_class_streamings as $live_class_streaming){
            $data = [
                "name"=>$live_class_streaming->teacher->name,
                "time"=>$live_class_streaming->start_time->format('h:i A'),
                "url"=>"https://themetoaster.site/exam-toaster/live-class/ORD55517339",
                ];
                \Mail::to($live_class_streaming->teacher->email)->send(new \App\Mail\TeacherLiveClassMail($data));
                if($live_class_streaming->studentpackage && count($live_class_streaming->studentpackage)>0){
                    foreach($live_class_streaming->studentpackage as $studentpackage){
                        $data = [
                        "name"=>$studentpackage->student->name,
                        "time"=>$live_class_streaming->start_time->format('h:i A'),
                        "url"=>"https://themetoaster.site/exam-toaster/live-class/ORD55517339",
                        ];
                         \Mail::to($studentpackage->student->email)->send(new \App\Mail\StudentLiveClassMail($data));
                    }
                }
            
           
        }
        
    
    }
}
