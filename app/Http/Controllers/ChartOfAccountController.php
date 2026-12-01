<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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
}
