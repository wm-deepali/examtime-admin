<?php

namespace App\Console\Commands;
use App\Test;
use Illuminate\Console\Command;

class GenerateAllTestPdfs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:all-test-pdfs';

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
    $tests = Test::where('generate_pdf', 'yes')->get();

    if ($tests->isEmpty()) {
        $this->info('No tests found for PDF generation.');
        return;
    }

    foreach ($tests as $test) {
        try {
            app(\App\Http\Controllers\Admin\TestController::class)
                ->generatePaperPdf($test->id);

            $this->info("✅ Generated PDF for Test ID: {$test->id}");
        } catch (\Exception $e) {
            $this->error("❌ Failed for Test ID: {$test->id} - " . $e->getMessage());
        }
    }

    $this->info('🎉 All PDFs generated successfully!');
}
}
