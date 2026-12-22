<?php

namespace App\Console\Commands;

use App\Models\IncomeSchedule;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseIncomeSmoother extends Command
{
    protected $signature = 'sakuin:release-smoother {--dry-run : Tampilkan jadwal yang jatuh tempo tanpa mengubah data}';

    protected $description = 'Cairkan jadwal Income Smoother yang sudah jatuh tempo ke kantong target';

    public function handle(): int
    {
        $today = now()->toDateString();

        $schedules = IncomeSchedule::with(['user', 'sourceEnvelope', 'targetEnvelope'])
            ->where('status', 'active')
            ->whereDate('next_release_date', '<=', $today)
            ->get();

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal Income Smoother yang jatuh tempo hari ini.');
            return self::SUCCESS;
        }

        foreach ($schedules as $schedule) {
            $source = $schedule->sourceEnvelope;
            $target = $schedule->targetEnvelope;
            $wallet = $schedule->user->wallets()->first();

            if (! $source || ! $target || ! $wallet) {
                $this->warn("Skip [{$schedule->title}]: relasi kantong atau dompet belum lengkap.");
                continue;
            }

            $remainingMonths = max(0, $schedule->months_total - $schedule->months_released);
            if ($remainingMonths === 0 || $source->allocated_amount <= 0) {
                if (! $this->option('dry-run')) {
                    $schedule->update(['status' => 'completed']);
                }
                $this->info("Selesai [{$schedule->title}]: ditandai completed.");
                continue;
            }

            $payout = min($schedule->monthly_payout, $source->allocated_amount);

            if ($this->option('dry-run')) {
                $this->line("[DRY-RUN] {$schedule->title}: Rp" . number_format($payout, 0, ',', '.') . " ({$source->name} -> {$target->name})");
                continue;
            }

            DB::transaction(function () use ($schedule, $source, $target, $wallet, $payout) {
                $source->decrement('allocated_amount', $payout);
                $target->increment('allocated_amount', $payout);

                Transaction::create([
                    'user_id' => $schedule->user_id,
                    'wallet_id' => $wallet->id,
                    'envelope_id' => $target->id,
                    'category_id' => null,
                    'type' => 'transfer',
                    'amount' => $payout,
                    'description' => "Income Smoother: {$schedule->title} ({$source->name} -> {$target->name})",
                    'transaction_date' => now(),
                ]);

                $nextReleased = $schedule->months_released + 1;
                $isCompleted = $nextReleased >= $schedule->months_total;

                $schedule->update([
                    'months_released' => $nextReleased,
                    'next_release_date' => $schedule->next_release_date->copy()->addMonth(),
                    'status' => $isCompleted ? 'completed' : 'active',
                ]);
            });

            $this->info("Cair [{$schedule->title}]: Rp" . number_format($payout, 0, ',', '.'));
        }

        return self::SUCCESS;
    }
}