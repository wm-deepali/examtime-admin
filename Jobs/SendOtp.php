<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;   // ✅ ONLY HERE

class SendOtp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function handle()
{
    $mobile_number = '91' . $this->data['mobile_number'];
    $message = $this->data['message'];
    $dlt_id = $this->data['dlt_id'];

    // encode message like browser
    $encodedMessage = rawurlencode($message);

    $url = "http://sms.webmingo.in/api/sendhttp.php";
    $url .= "?authkey=133780A8wYdynRwZ69ccbd4dP1";
    $url .= "&mobiles={$mobile_number}";
    $url .= "&sender=WMINGO";
    $url .= "&message={$encodedMessage}";
    $url .= "&route=4";
    $url .= "&country=91";
    $url .= "&DLT_TE_ID={$dlt_id}";
    $url .= "&PE_ID=1301160576431389865";

    \Log::info('SMS URL', ['url' => $url]);

    $response = Http::withoutVerifying()
        ->withHeaders([
            'User-Agent' => 'Mozilla/5.0',
        ])
        ->get($url);

    \Log::info('SMS Response', [
        'body' => $response->body(),
        'status' => $response->status()
    ]);
}
}
