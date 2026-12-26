<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Daily clean-up of records that only grow: old notifications and old admin activity logs.
 * Scheduled in routes/console.php.
 */
class PruneOldRecords extends Command
{
    protected $signature = 'app:prune
        {--read-notification-days=90 : Delete read notifications older than this}
        {--notification-days=365 : Delete any notification older than this, read or not}
        {--activity-log-days=365 : Delete admin activity logs older than this}
        {--dry-run : Only count what would be deleted}';

    protected $description = 'Delete old notifications and activity logs';

    public function handle(): int
    {
        $queries = [
            'read notifications' => DatabaseNotification::query()
                ->whereNotNull('read_at')
                ->where('created_at', '<', now()->subDays($this->days('read-notification-days'))),
            'old notifications' => DatabaseNotification::query()
                ->where('created_at', '<', now()->subDays($this->days('notification-days'))),
            'activity logs' => ActivityLog::query()
                ->where('created_at', '<', now()->subDays($this->days('activity-log-days'))),
        ];

        foreach ($queries as $label => $query) {
            $count = $this->option('dry-run') ? $query->count() : $query->delete();
            $this->line(($this->option('dry-run') ? 'Would delete ' : 'Deleted ')."{$count} {$label}.");
        }

        return self::SUCCESS;
    }

    private function days(string $option): int
    {
        return max(1, (int) $this->option($option));
    }
}
