<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\StudentPackageTest;
use App\StudentTest;
use Illuminate\Support\Facades\Log;

class DeactivateTestStatus extends Command
{
    protected $signature = 'test:deactivate';
    protected $description = 'Deactivate test status records';

    public function handle()
    {
         Log::info('DeactivateTestStatus started at ' . now());

        // Expired StudentPackageTests → mark as expired
        StudentPackageTest::where('test_status', 'active')
            ->whereNotNull('test_expiry_date')
            ->whereDate('test_expiry_date', '<', now())
            ->whereHas('studentpackage', function ($query) {
                $query->where('payment_status', 'paid');
            })
            ->update([
                'test_status' => 'expired',
                'updated_at' => now(),
            ]);

        //  Active tests → check attempt limits
        
        $datas = StudentPackageTest::where('test_status', 'active')
            ->whereNotNull('test_expiry_date')
            ->where('purchase_type', 'single_paper')
            ->whereDate('test_expiry_date', '>=', now())
            ->whereHas('studentpackage', function ($query) {
                $query->where('payment_status', 'paid');
            })
            ->get(['id', 'test_id', 'student_id']);

        if ($datas->isNotEmpty()) {
             $inactiveCount = 0;
            foreach ($datas as $data) {
                $student_test = StudentTest::where('student_package_test_id', $data->id)
                    ->where('student_id', $data->student_id)
                    ->where('test_id', $data->test_id)
                    ->latest()
                    ->first();

                if ($student_test && $student_test->attempt_number >= $student_test->re_attempt_number) {
                    $data->update([
                        'test_status' => 'inactive'
                    ]);
                     $inactiveCount++;
                }
            }
             Log::info("StudentPackageTests set to inactive due to attempt limit: $inactiveCount");
                Log::info('DeactivateTestStatus finished at ' . now());
        }
    }
}