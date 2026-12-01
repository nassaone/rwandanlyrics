<?php

namespace App\Console\Commands;

use App\Services\ChartRecap;
use Illuminate\Console\Command;

class NewsChartRecap extends Command
{
    protected $signature = 'news:chart-recap';

    protected $description = 'Create this week\'s chart recap as a draft news article';

    public function handle(): int
    {
        $a = ChartRecap::draft();
        $this->info($a ? 'Draft ready: '.$a->title : 'Not enough chart data yet.');

        return self::SUCCESS;
    }
}
