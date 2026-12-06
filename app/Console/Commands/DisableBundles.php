<?php

namespace App\Console\Commands;

use App\Models\Bundle;
use Illuminate\Console\Command;

class DisableBundles extends Command
{
    protected $signature   = 'bundles:disable';
    protected $description = 'Mark as inactive any bundle whose disabled_at date has passed';

    public function handle(): int
    {
        $count = Bundle::where('is_active', true)
            ->whereNotNull('disabled_at')
            ->where('disabled_at', '<=', now())
            ->update(['is_active' => false]);

        $this->info("Disabled {$count} bundle(s).");

        return self::SUCCESS;
    }
}
