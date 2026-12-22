<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\OfficeExpenseCategory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OfficeExpenseCategoryController extends Controller
{
    protected function ensureTableExists(): void
    {
        if (!Schema::hasTable('office_expense_categories')) {
            Schema::create('office_expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('category_code', 50)->nullable();
                $table->string('category_name', 255);
                $table->unsignedBigInteger('chart_of_account_id')->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->index('status', 'oec_status_idx');
                $table->index('chart_of_account_id', 'oec_coa_idx');
                $table->foreign('chart_of_account_id', 'oec_coa_fk')
                    ->references('id')
                    ->on('chart_of_accounts')
                    ->nullOnDelete();
            });
        }
    }

    public function index(Request $request): View
    {
        $this->ensureTableExists();

        $coaAccounts = ChartOfAccount::where('account_type', 'EXPENSE')
            ->where('is_active', true)
            ->where('account_code', '4003')
            ->orderBy('account_code')
            ->get();

        $selectedStatus = $request->input('status', 'All');
        $search = $request->input('search', '');

        $query = OfficeExpenseCategory::with('chartOfAccount');

        if ($selectedStatus && $selectedStatus !== 'All') {
            $query->where('status', strtolower((string) $selectedStatus));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('category_name', 'like', "%{$search}%")
                    ->orWhere('category_code', 'like', "%{$search}%")
                    ->orWhereHas('chartOfAccount', function ($coaQuery) use ($search) {
                        $coaQuery->where('account_name', 'like', "%{$search}%")
                            ->orWhere('account_code', 'like', "%{$search}%");
                    });
            });
        }

        $categories = $query->orderBy('category_name', 'asc')->get();

        $categoriesArray = $categories->map(function ($c) {
            return [
                'id' => $c->id,
                'category_code' => $c->category_code ?? '',
                'category_name' => $c->category_name,
                'chart_of_account_id' => (string) ($c->chart_of_account_id ?? ''),
                'coa_code' => $c->chartOfAccount->account_code ?? '',
                'coa_name' => $c->chartOfAccount->account_name ?? '',
                'description' => $c->description ?? '',
                'status' => $c->status ?? 'active',
                'created_at' => $c->created_at ? $c->created_at->format('d-M-Y H:i') : '—',
            ];
        })->values();

        $totalCategories = OfficeExpenseCategory::count();
        $activeCategories = OfficeExpenseCategory::where('status', 'active')->count();
        $inactiveCategories = OfficeExpenseCategory::where('status', 'inactive')->count();

        return view('office-expense-categories.index', compact(
            'categories',
            'categoriesArray',
            'coaAccounts',
            'selectedStatus',
            'search',
            'totalCategories',
            'activeCategories',
            'inactiveCategories'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureTableExists();

        if ($request->input('chart_of_account_id') === '') {
            $request->merge(['chart_of_account_id' => null]);
        }

        $validated = $request->validate([
            'category_code' => 'nullable|string|max:50',
            'category_name' => 'required|string|max:255',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        if (empty($validated['status'])) {
            $validated['status'] = 'active';
        }
        if (empty($validated['category_code'])) {
            $validated['category_code'] = null;
        }

        $category = OfficeExpenseCategory::create($validated);

        return redirect()->route('office-expense-categories.index')
            ->with('success', 'Office Expense Category "' . $category->category_name . '" added successfully.');
    }

    public function update(Request $request, OfficeExpenseCategory $officeExpenseCategory): RedirectResponse
    {
        $this->ensureTableExists();

        if ($request->input('chart_of_account_id') === '') {
            $request->merge(['chart_of_account_id' => null]);
        }

        $validated = $request->validate([
            'category_code' => 'nullable|string|max:50',
            'category_name' => 'required|string|max:255',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|string|in:active,inactive',
        ]);

        if (empty($validated['category_code'])) {
            $validated['category_code'] = $officeExpenseCategory->category_code;
        }

        $officeExpenseCategory->update($validated);

        return redirect()->route('office-expense-categories.index')
            ->with('success', 'Office Expense Category updated successfully.');
    }

    public function toggleStatus(OfficeExpenseCategory $officeExpenseCategory): RedirectResponse
    {
        $newStatus = strtolower((string) $officeExpenseCategory->status) === 'active' ? 'inactive' : 'active';
        $officeExpenseCategory->update(['status' => $newStatus]);

        return back()->with('success', 'Office Expense Category status changed to ' . ucfirst($newStatus) . '.');
    }

    public function destroy(OfficeExpenseCategory $officeExpenseCategory): RedirectResponse
    {
        $name = $officeExpenseCategory->category_name;
        $officeExpenseCategory->delete();

        return back()->with('success', 'Office Expense Category "' . $name . '" deleted successfully.');
    }
}
