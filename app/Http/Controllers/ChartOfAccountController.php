<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ChartOfAccountController extends Controller
{
    public function index(Request $request): View
    {
        $all = ChartOfAccount::orderBy('account_code')->get();
        $totalAccounts   = $all->count();
        $assetCount      = $all->where('account_type', 'ASSET')->count();
        $liabilityCount  = $all->where('account_type', 'LIABILITY')->count();
        $revenueCount    = $all->where('account_type', 'REVENUE')->count();
        $expenseCount    = $all->where('account_type', 'EXPENSE')->count();
        $equityCount     = $all->where('account_type', 'EQUITY')->count();

        $isLocked = \App\Models\AccountingSetting::isOpeningBalanceLocked();

        return view('chart-of-accounts.index', [
            'accounts'       => $all,
            'allAccounts'    => $all,
            'totalAccounts'  => $totalAccounts,
            'assetCount'     => $assetCount,
            'liabilityCount' => $liabilityCount,
            'revenueCount'   => $revenueCount,
            'expenseCount'   => $expenseCount,
            'equityCount'    => $equityCount,
            'isLocked'       => $isLocked,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_code' => 'required|string|max:20|unique:chart_of_accounts,account_code',
            'account_name' => 'required|string|max:100',
            'account_type' => 'required|in:ASSET,LIABILITY,REVENUE,EXPENSE,EQUITY',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:DR,CR',
            'is_active'    => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        if (\App\Models\AccountingSetting::isOpeningBalanceLocked()) {
            unset($validated['opening_balance'], $validated['opening_balance_type']);
        }

        ChartOfAccount::create($validated);

        return redirect()->route('chart-of-accounts.index')
            ->with('success', 'Chart of Account created successfully.');
    }

    public function update(Request $request, ChartOfAccount $chartOfAccount): RedirectResponse
    {
        if ($chartOfAccount->is_historical || $chartOfAccount->is_editable === false) {
            return redirect()->route('chart-of-accounts.index')
                ->with('error', "Historical / locked account '{$chartOfAccount->account_name}' cannot be edited.");
        }

        $validated = $request->validate([
            'account_code' => 'required|string|max:20|unique:chart_of_accounts,account_code,' . $chartOfAccount->id,
            'account_name' => 'required|string|max:100',
            'account_type' => 'required|in:ASSET,LIABILITY,REVENUE,EXPENSE,EQUITY',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:DR,CR',
            'is_active'    => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $chartOfAccount->is_active;

        if (\App\Models\AccountingSetting::isOpeningBalanceLocked()) {
            unset($validated['opening_balance'], $validated['opening_balance_type']);
        }

        $chartOfAccount->update($validated);

        return redirect()->route('chart-of-accounts.index')
            ->with('success', 'Chart of Account updated successfully.');
    }

    public function destroy(ChartOfAccount $chartOfAccount): RedirectResponse
    {
        if ($chartOfAccount->is_historical || $chartOfAccount->is_editable === false) {
            return redirect()->route('chart-of-accounts.index')
                ->with('error', "Historical / locked account '{$chartOfAccount->account_name}' cannot be deleted.");
        }

        $name = $chartOfAccount->account_name;
        $chartOfAccount->delete();

        return redirect()->route('chart-of-accounts.index')
            ->with('success', "Chart of Account '{$name}' deleted successfully.");
    }

    public function toggleStatus(ChartOfAccount $chartOfAccount): RedirectResponse
    {
        if ($chartOfAccount->is_historical || $chartOfAccount->is_editable === false) {
            return redirect()->route('chart-of-accounts.index')
                ->with('error', "Historical / locked account '{$chartOfAccount->account_name}' cannot be modified.");
        }

        $chartOfAccount->update(['is_active' => !$chartOfAccount->is_active]);

        $statusStr = $chartOfAccount->is_active ? 'activated' : 'deactivated';
        return redirect()->route('chart-of-accounts.index')
            ->with('success', "Account '{$chartOfAccount->account_name}' {$statusStr}.");
    }

    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $rows = [];
        if (isset($payload['rows']) && is_array($payload['rows'])) {
            foreach ($payload['rows'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rows[] = [
                    'account_code' => (string) ($row['account_code'] ?? ''),
                    'account_name' => (string) ($row['account_name'] ?? ''),
                    'account_type' => strtoupper((string) ($row['account_type'] ?? 'ASSET')),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                    'is_locked' => (bool) (($row['is_historical'] ?? false) || ($row['is_editable'] ?? true) === false || ($row['is_locked'] ?? false)),
                ];
            }
        } else {
            $typeFilter = strtoupper(trim((string) $request->input('account_type', '')));
            $statusFilter = strtolower(trim((string) $request->input('status', '')));
            $searchFilter = strtolower(trim((string) $request->input('search', '')));

            $accounts = ChartOfAccount::orderBy('account_code')->get();
            foreach ($accounts as $acc) {
                if ($typeFilter !== '' && strtoupper((string) $acc->account_type) !== $typeFilter) {
                    continue;
                }
                if ($statusFilter === 'active' && !$acc->is_active) {
                    continue;
                }
                if ($statusFilter === 'inactive' && $acc->is_active) {
                    continue;
                }
                if ($searchFilter !== '') {
                    $blob = strtolower(($acc->account_code ?? '') . ' ' . ($acc->account_name ?? '') . ' ' . ($acc->account_type ?? ''));
                    if (!str_contains($blob, $searchFilter)) {
                        continue;
                    }
                }
                $rows[] = [
                    'account_code' => (string) $acc->account_code,
                    'account_name' => (string) $acc->account_name,
                    'account_type' => strtoupper((string) $acc->account_type),
                    'is_active' => (bool) $acc->is_active,
                    'is_locked' => (bool) ($acc->is_historical || $acc->is_editable === false),
                ];
            }
        }

        $typeCounts = [
            'ASSET' => 0,
            'LIABILITY' => 0,
            'REVENUE' => 0,
            'EXPENSE' => 0,
            'EQUITY' => 0,
        ];
        foreach ($rows as $r) {
            $t = $r['account_type'] ?? '';
            if (isset($typeCounts[$t])) {
                $typeCounts[$t]++;
            }
        }

        $activeProject = \App\Models\Project::where('is_active', true)->first() ?? \App\Models\Project::first();
        $filename = 'Chart_of_Accounts_Master_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.chart_of_accounts_register',
            [
                'rows' => $rows,
                'typeCounts' => $typeCounts,
                'project' => $activeProject,
                'projectName' => $activeProject?->name ?? 'All Projects',
                'reportTitle' => 'CHART OF ACCOUNTS MASTER',
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 7,
                'margin_right' => 7,
                'margin_top' => 34,
                'margin_bottom' => 13,
                'download' => $request->boolean('download'),
            ]
        );
    }
}
