<?php

namespace App\Console\Commands;

use App\Models\JournalEntry;
use App\Models\ReceiptsVoucher;
use App\Models\Vendor;
use App\Models\VoucherMaster;
use App\Services\BalanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileAccounting extends Command
{
    protected $signature = 'accounting:reconcile {--fix : Apply safe cleanup fixes inside a transaction}';

    protected $description = 'Audit and safely reconcile orphan journal entries, stale receipt settlements, and vendor balance mismatches.';

    public function handle(BalanceService $balanceService): int
    {
        $fix = (bool) $this->option('fix');

        $this->info($fix ? 'Running accounting reconcile (FIX mode)...' : 'Running accounting reconcile (DRY-RUN mode)...');
        $this->newLine();

        // 1. Orphan Journal Entries whose VoucherMaster no longer exists
        $orphanJes = JournalEntry::where('source_type', VoucherMaster::class)
            ->leftJoin('voucher_masters', 'journal_entries.source_id', '=', 'voucher_masters.id')
            ->whereNull('voucher_masters.id')
            ->select(
                'journal_entries.id',
                'journal_entries.source_id',
                'journal_entries.party_type',
                'journal_entries.party_id',
                'journal_entries.entry_date',
                'journal_entries.debit',
                'journal_entries.credit',
                'journal_entries.description'
            )
            ->get();

        $this->line("1) Orphan journal_entries (missing VoucherMaster): <comment>{$orphanJes->count()}</comment>");
        if ($orphanJes->isNotEmpty()) {
            $this->table(
                ['JE ID', 'Voucher ID', 'Date', 'Party ID', 'Debit', 'Credit', 'Description'],
                $orphanJes->map(fn ($e) => [
                    $e->id,
                    $e->source_id,
                    $e->entry_date,
                    $e->party_id ?? '-',
                    number_format((float) $e->debit, 2),
                    number_format((float) $e->credit, 2),
                    mb_strimwidth((string) $e->description, 0, 50, '...'),
                ])->all()
            );
        }

        // 2. Zeroed Receipt Vouchers with stale settled_invoices
        $staleReceipts = ReceiptsVoucher::where('total_amount', '<=', 0)
            ->whereNotNull('settled_invoices')
            ->where('settled_invoices', '!=', '')
            ->where('settled_invoices', '!=', '[]')
            ->select('id', 'rvid', 'party_id', 'total_amount', 'settled_invoices')
            ->get();

        $this->newLine();
        $this->line("2) Zeroed receipts_vouchers with stale settled_invoices: <comment>{$staleReceipts->count()}</comment>");
        if ($staleReceipts->isNotEmpty()) {
            $this->table(
                ['ID', 'RVID', 'Party ID', 'Total', 'Stale settled_invoices'],
                $staleReceipts->map(fn ($r) => [
                    $r->id,
                    $r->rvid,
                    $r->party_id,
                    number_format((float) $r->total_amount, 2),
                    mb_strimwidth((string) $r->settled_invoices, 0, 55, '...'),
                ])->all()
            );
        }

        // 3. Apply safe fixes if --fix is passed
        if ($fix && ($orphanJes->isNotEmpty() || $staleReceipts->isNotEmpty())) {
            DB::transaction(function () use ($orphanJes, $staleReceipts) {
                if ($orphanJes->isNotEmpty()) {
                    JournalEntry::whereIn('id', $orphanJes->pluck('id')->all())->delete();
                }
                if ($staleReceipts->isNotEmpty()) {
                    ReceiptsVoucher::whereIn('id', $staleReceipts->pluck('id')->all())
                        ->update(['settled_invoices' => '[]']);
                }
            });

            $this->newLine();
            $this->info("Fixed {$orphanJes->count()} orphan journal_entries and cleared {$staleReceipts->count()} stale receipts_vouchers.");
        } elseif (!$fix && ($orphanJes->isNotEmpty() || $staleReceipts->isNotEmpty())) {
            $this->newLine();
            $this->comment('Dry-run complete. Run `php artisan accounting:reconcile --fix` to apply the safe cleanup above.');
        }

        // 4. Vendor Payable Mismatch Report (Party Balance/Dashboard vs Vendor Ledger)
        $mismatches = [];
        $vendors = Vendor::select('id', 'name')->orderBy('id')->get();
        $endDate = now()->addDay()->toDateString();

        foreach ($vendors as $vendor) {
            $apBalance = $balanceService->getVendorBalance((int) $vendor->id);
            $ledger = $balanceService->getVendorLedger((int) $vendor->id, '2000-01-01', $endDate);
            $txns = $ledger['transactions'] ?? [];
            $ledgerClosing = !empty($txns)
                ? (float) end($txns)['balance']
                : (float) ($ledger['opening_balance'] ?? 0);

            $diff = $apBalance - $ledgerClosing;
            if (abs($diff) > 0.01) {
                $mismatches[] = [
                    $vendor->id,
                    mb_strimwidth((string) $vendor->name, 0, 35, '...'),
                    number_format($apBalance, 2),
                    number_format($ledgerClosing, 2),
                    number_format($diff, 2),
                ];
            }
        }

        $this->newLine();
        $this->line('3) Vendor Payable Mismatches (Party Balance vs Ledger): <comment>' . count($mismatches) . '</comment>');
        if (!empty($mismatches)) {
            $this->table(['Vendor ID', 'Vendor Name', 'Party Balance (AP)', 'Vendor Ledger', 'Difference'], $mismatches);
        } else {
            $this->info('All vendor balances match between Party Balance Report and Vendor Ledger.');
        }

        return self::SUCCESS;
    }
}
