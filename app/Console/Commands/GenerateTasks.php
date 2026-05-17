<?php

namespace App\Console\Commands;

use App\Jobs\GenerateTasksPdf;
use Illuminate\Console\Command;

class GenerateTasks extends Command
{
    protected $signature = 'generate:tasks';

    protected $description = 'Generate tasks PDF for reMarkable';

    public function handle()
    {
        GenerateTasksPdf::dispatch();

        $this->info('Tasks generated');
    }
}
