<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


class MarkIdleTeachersOffline extends Command
{
    // Command signature you will run or schedule
    protected $signature = 'teachers:mark-offline';

    protected $description = 'Mark teachers offline if idle more than 30 minutes';

    public function handle()
    {
        //Log::info('This is an info log.');

        
        // Get last activity per teacher
        $lastActivities = DB::table('teacher_activity_logs')
            ->select('teacher_id', DB::raw('MAX(created_at) as last_activity'))
            ->groupBy('teacher_id')
            ->get();

        // Idle teachers (no activity in last 30 mins)
        $idleTeacherIds = $lastActivities->filter(function ($activity) {
            return Carbon::parse($activity->last_activity)->lt(now()->subMinutes(30));
        })->pluck('teacher_id')->toArray();

        // Update idle teachers: offline + call_status available
        $affectedIdle = 0;
        if (!empty($idleTeacherIds)) {
            $affectedIdle = DB::table('teachers')
                ->whereIn('id', $idleTeacherIds)
                ->update([
                    //'teacher_on_call_status' => 'offline',
                    'call_status' => 'available'
                ]);
        }
        
        // Busy teachers (from teachers table) excluding idle ones
        $busyTeacherIds = DB::table('teachers')
            ->whereIn('busy_reason', ['Live Class', 'Interview'])
            ->where('busy_status', 'busy')
            ->whereNotIn('id', $idleTeacherIds) // exclude idle teachers
            ->pluck('id')
            ->toArray();

        // Update busy teachers: only offline, keep call_status
        $affectedBusy = 0;
        if (!empty($busyTeacherIds)) {
            $affectedBusy = DB::table('teachers')
                ->whereIn('id', $busyTeacherIds)
                ->update([
                    'teacher_on_call_status' => 'offline'
                ]);
        }

        $this->info("Marked {$affectedIdle} idle teachers offline and {$affectedBusy} busy teachers offline.");

        return 0;
    }
}