<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class GenerateTasksPdf implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle()
    {
        Browsershot::url(url('/tasks'))
            ->setExtraHttpHeaders(['X-Printing-Pdf' => 'true'])
            ->showBackground()
            ->paperSize(596, 795, 'px')
            ->timeout(120)
            ->save(Storage::path('tasks.pdf'));
    }
}
