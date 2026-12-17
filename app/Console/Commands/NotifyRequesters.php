<?php

namespace App\Console\Commands;

use App\Models\LyricRequest;
use App\Services\RequestNotifier;
use Illuminate\Console\Command;

class NotifyRequesters extends Command
{
    protected $signature = 'lyrics:notify-requesters';

    protected $description = 'Email people who asked for lyrics that now exist (also retries failed sends)';

    public function handle(): int
    {
        $ids = LyricRequest::whereNotNull('song_id')->whereNotNull('email')->whereNull('notified_at')->distinct()->pluck('song_id');
        foreach ($ids as $id) {
            RequestNotifier::fulfil((int) $id, true);
        }
        $this->info('Checked '.$ids->count().' song(s) with waiting emails.');

        return self::SUCCESS;
    }
}
