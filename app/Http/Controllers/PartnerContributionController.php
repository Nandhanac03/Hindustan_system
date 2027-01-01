<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CompanyBankAccount;
use App\Models\PartnerContribution;
use App\Models\Payee;
use App\Models\PaymentMode;
use App\Models\Project;
use App\Models\Account;
use App\Services\PdfExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnerContributionController extends Controller
{
    /**
     * Display a listing of partner contributions.
     */
    public function index(Request $request): View
    {
        $systemId = auth()->user()->system_id ?? 1;

        // Ensure default partners exist if payees list is empty
        $partnerCount = Payee::where('type', 'Partner')->count();
        if ($partnerCount === 0) {
            $basheerAcc = Account::firstOrCreate(
                ['code' => 'PRT-ACC-01'],
                [
                    'system_id' => $systemId,
                    'name' => 'Basheer Capital',
                    'type' => 'liability',
                    'is_active' => true,
                ]
            );
            Payee::firstOrCreate(
                ['type' => 'Partner', 'name' => 'Basheer'],
                [
                    'system_id' => $systemId,
                    'linked_account_id' => $basheerAcc->id,
                    'is_active' => true,
                ]
            );

            $pavoorAcc = Account::firstOrCreate(
                ['code' => 'PRT-ACC-02'],
                [
                    'system_id' => $systemId,
                    'name' => 'Pavoor Capital',
                    'type' => 'liability',
                    'is_active' => true,
                ]
            );
            Payee::firstOrCreate(
                ['type' => 'Partner', 'name' => 'Pavoor'],
                [
                    'system_id' => $systemId,
                    'linked_account_id' => $pavoorAcc->id,
                    'is_active' => true,
                ]
            );
        }

        $projects = Project::orderBy('name')->get();
        $partners = Payee::where('type', 'Partner')->orderBy('name')->get();
        $companyBankAccounts = CompanyBankAccount::orderByDesc('is_default')->orderBy('bank_name')->get();
        $paymentModes = PaymentMode::where('status', 'active')->orWhereNull('status')->orderBy('id')->get();
        if ($paymentModes->isEmpty()) {
            $paymentModes = PaymentMode::all();
        }

        $allContributionsRaw = PartnerContribution::with(['partner', 'project', 'companyBankAccount', 'paymentMode'])
            ->orderByDesc('contribution_date')
            ->orderByDesc('id')
            ->get();

        $allContributions = $allContributionsRaw->map(function ($item) {
            $bankAcc = $item->companyBankAccount;
            $bankFormatted = $bankAcc
                ? ($bankAcc->bank_name . ' ' . substr((string)$bankAcc->account_number, -4) . ' (****' . substr((string)$bankAcc->account_number, -4) . ')')
                : '-';

            return [
                'id'                      => $item->id,
                'partner_id'              => $item->partner_id,
                'partner_name'            => $item->partner?->name ?? 'N/A',
                'project_id'              => $item->project_id,
                'project_name'            => $item->project?->name ?? 'N/A',
                'company_bank_account_id' => $item->company_bank_account_id,
                'bank_name_formatted'     => $bankFormatted,
                'contribution_date'       => $item->contribution_date ? $item->contribution_date->format('Y-m-d') : '',
                'formatted_date'          => $item->contribution_date ? $item->contribution_date->format('d-M-Y') : '-',
                'amount'                  => (float) $item->amount,
                'formatted_amount'        => number_format((float)$item->amount, 2),
                'payment_mode_id'         => $item->payment_mode_id,
                'payment_mode'            => $item->paymentMode?->name ?? 'Bank Transfer',
                'reference_no'            => $item->reference_no ?: '-',
                'remarks'                 => $item->remarks ?: '-',
                'status'                  => $item->status ?? 'Posted',
            ];
        });

        $existingReferenceNos = $this->getExistingReferenceNos();

        return view('partner-contributions.index', compact(
            'allContributions',
            'projects',
            'partners',
            'companyBankAccounts',
            'paymentModes',
            'existingReferenceNos'
        ));
    }

    private function getExistingReferenceNos(): array
    {
        $refs = [];

        $pcRefs = PartnerContribution::whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($pcRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $voucherRefs = DB::table('vouchers')
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->pluck('reference_no');
        foreach ($voucherRefs as $vRef) {
            $raw = trim((string) $vRef);
            if ($raw === '') {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $inner = trim((string) ($decoded['reference_no'] ?? ''));
                if ($inner !== '') {
                    $norm = strtolower($inner);
                    $refs[$norm] = $norm;
                }
            } else {
                $norm = strtolower($raw);
                $refs[$norm] = $norm;
            }
        }

        $receiptRefs = DB::table('receipts')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($receiptRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $raRefs = DB::table('ra_bill_payments')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($raRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        return array_values($refs);
    }

    private function isDuplicateReferenceNo(string $referenceNo): bool
    {
        $trimmed = trim($referenceNo);
        if ($trimmed === '') {
            return false;
        }
        return in_array(strtolower($trimmed), $this->getExistingReferenceNos(), true);
    }

    /**
     * Stream Partner Contributions Register as an mPDF document.
     */
    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $contributions = is_array($payload['contributions'] ?? null) ? $payload['contributions'] : null;

        $projects = Project::orderBy('name')->get();
        $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();

        $projectId = (string) ($filters['project_id'] ?? $request->input('project_id', $defaultProject?->id ?? ''));
        $partnerId = (string) ($filters['partner_id'] ?? $request->input('partner_id', ''));
        $fyValue = (string) ($filters['financial_year'] ?? $request->input('financial_year', 'All'));
        $fromDate = (string) ($filters['from_date'] ?? $request->input('from_date', ''));
        $toDate = (string) ($filters['to_date'] ?? $request->input('to_date', ''));
        $search = strtolower(trim((string) ($filters['search'] ?? $request->input('search', ''))));

        if ($contributions === null) {
            $query = PartnerContribution::with(['partner', 'project', 'companyBankAccount', 'paymentMode'])
                ->orderByDesc('contribution_date')
                ->orderByDesc('id');

            if ($projectId !== '' && strtolower($projectId) !== 'all') {
                $query->where('project_id', $projectId);
            }
            if ($partnerId !== '' && strtolower($partnerId) !== 'all') {
                $query->where('partner_id', $partnerId);
            }
            if ($fromDate !== '') {
                $query->whereDate('contribution_date', '>=', $fromDate);
            }
            if ($toDate !== '') {
                $query->whereDate('contribution_date', '<=', $toDate);
            }

            $rows = $query->get()->map(function ($item) {
                $bankAcc = $item->companyBankAccount;
                $bankFormatted = $bankAcc
                    ? ($bankAcc->bank_name . ' ' . substr((string) $bankAcc->account_number, -4) . ' (****' . substr((string) $bankAcc->account_number, -4) . ')')
                    : '-';

                return [
                    'partner_name'        => $item->partner?->name ?? 'N/A',
                    'project_name'        => $item->project?->name ?? 'N/A',
                    'bank_name_formatted' => $bankFormatted,
                    'formatted_date'      => $item->contribution_date ? $item->contribution_date->format('d-M-Y') : '-',
                    'amount'              => (float) $item->amount,
                    'payment_mode'        => $item->paymentMode?->name ?? 'Bank Transfer',
                    'reference_no'        => $item->reference_no ?: '-',
                    'remarks'             => $item->remarks ?: '-',
                    'status'              => $item->status ?? 'Posted',
                ];
            });

            if ($search !== '') {
                $rows = $rows->filter(function ($item) use ($search) {
                    return str_contains(strtolower($item['reference_no']), $search)
                        || str_contains(strtolower($item['remarks']), $search)
                        || str_contains(strtolower($item['partner_name']), $search)
                        || str_contains(strtolower($item['project_name']), $search)
                        || str_contains(strtolower($item['payment_mode']), $search);
                })->values();
            }

            $contributions = $rows->all();
        }

        $totalAmount = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $contributions));
        $uniquePartners = count(array_unique(array_filter(array_map(fn ($r) => (string) ($r['partner_name'] ?? ''), $contributions))));
        $latestDate = !empty($contributions) ? (string) ($contributions[0]['formatted_date'] ?? '—') : '—';

        $selectedProject = ($projectId !== '' && strtolower($projectId) !== 'all')
            ? Project::find($projectId)
            : null;
        $activeProject = $selectedProject ?? $defaultProject;
        $projectName = $selectedProject?->name ?? ($activeProject?->name ?? 'Partner Contributions');

        $projectLabel = (string) ($payload['projectLabel'] ?? ($selectedProject?->name ?? 'All Projects'));
        $partnerLabel = (string) ($payload['partnerLabel'] ?? ($partnerId !== '' ? (Payee::find($partnerId)?->name ?? 'Selected Partner') : 'All Partners'));
        $fyLabel = (string) ($payload['fyLabel'] ?? (($fyValue === '' || $fyValue === 'All') ? 'All Financial Years' : ('FY ' . ltrim($fyValue, 'FY '))));
        $periodLabel = (string) ($payload['periodLabel'] ?? (($fromDate !== '' && $toDate !== '') ? "{$fromDate} to {$toDate}" : ($fromDate !== '' ? "From {$fromDate}" : ($toDate !== '' ? "Up to {$toDate}" : 'All Dates'))));

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectLabel), '_') ?: 'Partner_Contributions';
        $filename = "{$projSlug}_Partner_Contributions_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.partner_contributions', [
            'project'        => $activeProject,
            'projectName'    => $projectName,
            'reportTitle'    => 'PARTNER CONTRIBUTIONS REGISTER',
            'projectLabel'   => $projectLabel,
            'partnerLabel'   => $partnerLabel,
            'fyLabel'        => $fyLabel,
            'periodLabel'    => $periodLabel,
            'searchQuery'    => $search,
            'contributions'  => $contributions,
            'totalAmount'    => $totalAmount,
            'uniquePartners' => $uniquePartners,
            'latestDate'     => $latestDate,
        ], $filename, [
            'format'        => 'A4-L',
            'margin_left'   => 7,
            'margin_right'  => 7,
            'margin_top'    => 34,
            'margin_bottom' => 13,
            'download'      => $request->boolean('download'),
        ]);
    }

    /**
     * Store a newly created partner contribution.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_id'              => 'required|exists:payees,id',
            'project_id'              => 'required|exists:projects,id',
            'company_bank_account_id' => 'required|exists:company_bank_accounts,id',
            'contribution_date'       => 'required|date',
            'amount'                  => 'required|numeric|min:0.01',
            'payment_mode_id'         => 'required|exists:payment_modes,id',
            'reference_no'            => 'nullable|string|max:255',
            'remarks'                 => 'nullable|string',
        ]);

        if (!empty($validated['reference_no']) && $this->isDuplicateReferenceNo($validated['reference_no'])) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['reference_no' => 'This reference number already exists.'])
                ->with('error', 'This reference number already exists.');
        }

        DB::beginTransaction();
        try {
            $validated['system_id']  = auth()->user()->system_id ?? 1;
            $validated['created_by'] = auth()->id();
            $validated['status']     = 'Posted';
            $validated['is_historical'] = $request->boolean('is_historical');

            $contribution = PartnerContribution::create($validated);

            $isHistorical = $request->boolean('is_historical');

            // Always fetch the bank account (needed for voucher/journal creation)
            $bankAccount = CompanyBankAccount::lockForUpdate()->find($validated['company_bank_account_id']);

            // Only update live bank balance if NOT a historical entry
            if (!$isHistorical && $bankAccount) {
                $bankAccount->increment('current_balance', (float) $validated['amount']);
            }

            // Create corresponding system Voucher & Double Entry Accounting Postings
            try {
                $partner = Payee::find($validated['partner_id']);
                $project = Project::find($validated['project_id']);
                $pm = PaymentMode::find($validated['payment_mode_id']);
                $partnerName = $partner?->name ?? 'Partner';
                $projectName = $project?->name ?? 'Project';
                $paymentModeName = $pm?->name ?? 'Bank Transfer';

                $narrationText = 'Partner Contribution from ' . $partnerName . ' (' . $projectName . ')';
                if (!empty($validated['remarks'])) {
                    $narrationText .= ' — ' . $validated['remarks'];
                }

                $voucher = \App\Models\Voucher::create([
                    'system_id'               => $validated['system_id'],
                    'voucher_number'          => 'PRTC/' . str_pad((string)$contribution->id, 5, '0', STR_PAD_LEFT),
                    'type'                    => 'Receipt',
                    'date'                    => $validated['contribution_date'],
                    'company_bank_account_id' => $validated['company_bank_account_id'],
                    'reference_no'            => $validated['reference_no'] ?? null,
                    'narration'               => $narrationText,
                    'created_by'              => $validated['created_by'],
                    'status'                  => 'Posted',
                ]);

                // 1. Debit Bank Account (Asset increases)
                $bankAccountChart = \App\Models\Account::where('system_id', $validated['system_id'])
                    ->where('type', 'Asset')
                    ->where(function($q) use ($bankAccount) {
                        $q->where('name', 'like', '%' . ($bankAccount?->bank_name ?? 'bank') . '%')->orWhere('code', 'like', '%bank%');
                    })->first();
                $payAccountId = $bankAccountChart ? $bankAccountChart->id : 1;

                $debitLine = \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $payAccountId,
                    'debit'          => (float)$validated['amount'],
                    'credit'         => 0.00,
                    'line_narration' => 'Partner Capital Contribution Received in Bank Account',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id'       => $validated['system_id'],
                    'account_id'      => $payAccountId,
                    'voucher_id'      => $voucher->id,
                    'voucher_line_id' => $debitLine->id,
                    'date'            => $validated['contribution_date'],
                    'debit'           => (float)$validated['amount'],
                    'credit'          => 0.00,
                    'running_balance' => 0.00,
                ]);

                // 2. Credit Partner Capital / Equity Account
                $partnerAccountId = $partner?->linked_account_id ?? 2;
                $creditLine = \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $partnerAccountId,
                    'debit'          => 0.00,
                    'credit'         => (float)$validated['amount'],
                    'line_narration' => 'Credit Partner Capital Contribution (' . $partnerName . ')',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id'       => $validated['system_id'],
                    'account_id'      => $partnerAccountId,
                    'voucher_id'      => $voucher->id,
                    'voucher_line_id' => $creditLine->id,
                    'date'            => $validated['contribution_date'],
                    'debit'           => 0.00,
                    'credit'          => (float)$validated['amount'],
                    'running_balance' => 0.00,
                ]);

                // 3. Create Double Entry Accounting Postings in journal_vouchers & journal_entries
                $allPartners = Payee::where('type', 'Partner')->orderBy('id')->get();
                $partnerIndex = $allPartners->search(function ($item) use ($partner) {
                    return $item?->id == $partner?->id;
                });
                $partnerCode = (string)(3001 + ($partnerIndex !== false ? $partnerIndex : 0));

                $requiredAccounts = [
                    '3001' => ['name' => 'Share Capital', 'type' => 'EQUITY'],
                    // $partnerCode => ['name' => 'Partner ' . $partnerName . ' Capital Account', 'type' => 'EQUITY'],
                    '1001'       => ['name' => 'Bank Balances', 'type' => 'ASSET'],
                ];
                foreach ($requiredAccounts as $accCode => $accInfo) {
                    \App\Models\ChartOfAccount::firstOrCreate(
                        ['account_code' => $accCode],
                        [
                            'account_name' => $accInfo['name'],
                            'account_type' => $accInfo['type'],
                            'is_active'    => true,
                        ]
                    );
                }

                $voucherType = \App\Models\VoucherType::firstOrCreate(
                    ['code' => 'PARTNER_CONTRIBUTION'],
                    [
                        'name'        => 'Partner Capital Contribution Voucher',
                        'prefix'      => 'JV-PC',
                        'description' => 'Generated on partner capital contribution deposit',
                        'is_active'   => true,
                    ]
                );

                $jvNo = 'JV-PA-' . date('Y', strtotime($validated['contribution_date'])) . '-' . str_pad((string)$contribution->id, 4, '0', STR_PAD_LEFT);
                $journalVoucher = \App\Models\JournalVoucher::create([
                    'voucher_no'      => $jvNo,
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => $validated['contribution_date'],
                    'reference_id'    => $contribution->id,
                    'narration'       => 'Partner contribution from ' . strtolower($partnerName),
                    'is_active'       => true,
                ]);

                // Debit 1001 Bank Account (Asset increases)
                \App\Models\JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '1001',
                    'debit_amount'   => (float)$validated['amount'],
                    'credit_amount'  => 0.00,
                    'entity_type'    => 'BANK',
                    'entity_id'      => $validated['company_bank_account_id'],
                    'line_narration' => 'Bank Account Deposit (Asset Increases)',
                ]);

                // // Credit Partner Capital Account (Equity increases)
                // \App\Models\JournalEntry::create([
                //     'voucher_id'     => $journalVoucher->id,
                //     'account_id'     => $partnerCode,
                //     'debit_amount'   => 0.00,
                //     'credit_amount'  => (float)$validated['amount'],
                //     'entity_type'    => 'PARTNER',
                //     'entity_id'      => $partner?->id,
                //     'line_narration' => 'Partner Capital Contribution Credited (' . $partnerName . ')',
                // ]);
            } catch (\Exception $e) {}

            DB::commit();

            return redirect()->route('partner-contributions.index')
                ->with('success', 'Partner contribution of ₹' . number_format((float)$validated['amount'], 2) . ' recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Failed to record contribution: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified partner contribution.
     */
    public function destroy(PartnerContribution $contribution): RedirectResponse
    {
        DB::beginTransaction();
        try {
            // Revert bank account balance
            if ($contribution->company_bank_account_id) {
                $bankAccount = CompanyBankAccount::lockForUpdate()->find($contribution->company_bank_account_id);
                if ($bankAccount) {
                    $bankAccount->decrement('current_balance', (float) $contribution->amount);
                }
            }

            $contribution->delete();

            DB::commit();

            return redirect()->route('partner-contributions.index')
                ->with('success', 'Partner contribution record removed and bank balance adjusted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to delete contribution: ' . $e->getMessage());
        }
    }
}
