<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\SessionPack;
use Illuminate\Console\Command;

class UptowareDailyRemindersCommand extends Command
{
    protected $signature = 'uptoware:daily-reminders';
    protected $description = 'Send daily reminders for low session packs and overdue invoices.';

    public function handle(): int
    {
        $lowPacks = SessionPack::with('student')
            ->where('status', 'active')
            ->where('remaining_sessions', '<=', 3)
            ->count();

        $overdueInvoices = Invoice::with('student')
            ->where('status', '!=', 'paid')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        ActivityLog::record(
            'daily_reminders',
            "Daily cron checked {$lowPacks} low session pack(s) and {$overdueInvoices} overdue invoice(s)."
        );

        $this->info("Checked {$lowPacks} low packs and {$overdueInvoices} overdue invoices.");
        return self::SUCCESS;
    }
}
