<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Payee;
use App\Models\Account;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use App\Models\RaBill;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $projects = Project::where('system_id', $systemId)->orderBy('name')->get(['id', 'name', 'is_active']);
        if ($projects->isEmpty()) {
            $projects = Project::orderBy('name')->get(['id', 'name', 'is_active']);
        }
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $request->has('project_id')
            ? (string) $request->input('project_id', '')
            : (string) ($activeProject?->id ?? '');
        $projectId = $defaultProjectId !== '' ? (int) $defaultProjectId : null;

        // Sync any unlinked RA bills by contractor_name before project filtering
        $unlinkedNames = RaBill::where('system_id', $systemId)
            ->whereNotNull('contractor_name')
            ->where(function ($q) {
                $q->whereNull('contractor_id')->orWhere('contractor_id', 0);
            })
            ->distinct()
            ->pluck('contractor_name');

        if ($unlinkedNames->isNotEmpty()) {
            $payeeMap = Payee::where('system_id', $systemId)
                ->whereIn('type', ['Contractor', 'Supplier'])
                ->whereIn('name', $unlinkedNames)
                ->pluck('id', 'name');
            foreach ($payeeMap as $pName => $pId) {
                RaBill::where('system_id', $systemId)
                    ->where('contractor_name', $pName)
                    ->where(function ($q) {
                        $q->whereNull('contractor_id')->orWhere('contractor_id', 0);
                    })
                    ->update(['contractor_id' => $pId]);
            }
        }

        $query = Payee::where('system_id', $systemId)
            ->whereIn('type', ['Contractor', 'Supplier'])
            ->with('linkedAccount')
            ->withCount(['raBills' => function ($q) use ($projectId) {
                $q->when($projectId, fn($pq) => $pq->where('project_id', $projectId));
            }])
            ->withSum(['raBills as total_billed' => function ($q) use ($projectId) {
                $q->when($projectId, fn($pq) => $pq->where('project_id', $projectId));
            }], 'net_approved_amount');

        if ($projectId) {
            $raIds = RaBill::where('system_id', $systemId)
                ->where('project_id', $projectId)
                ->whereNotNull('contractor_id')
                ->pluck('contractor_id');
            $billIds = DB::table('bills')
                ->where('project_id', $projectId)
                ->whereNotNull('payee_id')
                ->pluck('payee_id');
            $expenseIds = DB::table('site_expenses')
                ->where('project_id', $projectId)
                ->whereNotNull('payee_id')
                ->pluck('payee_id');

            $matchedIds = $raIds->merge($billIds)->merge($expenseIds)->map(fn($id) => (int) $id)->unique()->values();

            $assignedRaIds = RaBill::where('system_id', $systemId)
                ->whereNotNull('project_id')
                ->whereNotNull('contractor_id')
                ->pluck('contractor_id');
            $assignedBillIds = DB::table('bills')
                ->whereNotNull('project_id')
                ->whereNotNull('payee_id')
                ->pluck('payee_id');
            $assignedExpenseIds = DB::table('site_expenses')
                ->whereNotNull('project_id')
                ->whereNotNull('payee_id')
                ->pluck('payee_id');

            $anyProjectAssignedIds = $assignedRaIds
                ->merge($assignedBillIds)
                ->merge($assignedExpenseIds)
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();

            // Show contractors linked to this project OR unassigned master payees with no project transactions yet
            $query->where(function ($q) use ($matchedIds, $anyProjectAssignedIds) {
                if ($matchedIds->isNotEmpty()) {
                    $q->whereIn('id', $matchedIds);
                    if ($anyProjectAssignedIds->isNotEmpty()) {
                        $q->orWhereNotIn('id', $anyProjectAssignedIds);
                    } else {
                        $q->orWhereRaw('1 = 1');
                    }
                } elseif ($anyProjectAssignedIds->isNotEmpty()) {
                    $q->whereNotIn('id', $anyProjectAssignedIds);
                }
            });
        }

        $suppliers = $query->orderBy('name')->get();

        $totalContractors = $suppliers->count();
        $activeContractorsCount = $suppliers->filter(fn($s) => (bool) ($s->is_active ?? true))->count();
        $inactiveContractorsCount = $totalContractors - $activeContractorsCount;
        $gstinCount = $suppliers->filter(fn($s) => !empty($s->gstin))->count();
        $totalBillsAmount = RaBill::where('system_id', $systemId)
            ->when($projectId, fn($q) => $q->where('project_id', $projectId))
            ->sum('net_approved_amount');
        $activeWithBills = RaBill::where('system_id', $systemId)
            ->when($projectId, fn($q) => $q->where('project_id', $projectId))
            ->distinct('contractor_id')
            ->count('contractor_id');

        $allContractorsList = $suppliers->map(fn($s) => (object) [
            'id' => $s->id,
            'name' => $s->name,
            'type' => $s->type,
            'is_active' => $s->is_active,
        ]);

        return view('suppliers.index', compact(
            'suppliers',
            'totalContractors',
            'activeContractorsCount',
            'inactiveContractorsCount',
            'gstinCount',
            'totalBillsAmount',
            'activeWithBills',
            'allContractorsList',
            'projects',
            'defaultProjectId'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $request->validate([
            'name' => 'required|string|max:191|unique:payees,name,NULL,id,system_id,' . $systemId,
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'gstin' => 'nullable|string|size:15|alpha_num',
            'pan' => 'nullable|string|max:100',
            'address' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $systemId) {
            $baseCode = 'SUP-ACC-';
            $existingCodes = Account::where('system_id', $systemId)
                ->where('code', 'like', $baseCode . '%')
                ->pluck('code');

            $maxId = 0;
            foreach ($existingCodes as $code) {
                $idPart = (int) str_replace($baseCode, '', $code);
                if ($idPart > $maxId) {
                    $maxId = $idPart;
                }
            }
            $nextId = $maxId + 1;
            $accountCode = $baseCode . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);

            // Create liability account for the contractor (Accounts Payable)
            $account = Account::create([
                'system_id' => $systemId,
                'code' => $accountCode,
                'name' => $request->name . ' (Payable)',
                'type' => 'Liability',
                'is_active' => true,
            ]);

            // Create payee entry
            Payee::create([
                'system_id' => $systemId,
                'type' => 'Contractor',
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'address' => $request->address,
                'linked_account_id' => $account->id,
            ]);
        });

        return redirect()->route('contractors.index')->with('status', '✅ Contractor registered successfully and ledger account created.');
    }

    public function update(Request $request, int $id)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $payee = Payee::where('system_id', $systemId)
            ->whereIn('type', ['Contractor', 'Supplier'])
            ->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:191|unique:payees,name,' . $payee->id . ',id,system_id,' . $systemId,
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'gstin' => 'nullable|string|size:15|alpha_num',
            'pan' => 'nullable|string|max:100',
            'address' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $payee) {
            $payee->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'address' => $request->address,
            ]);

            // Update linked account name
            $account = Account::find($payee->linked_account_id);
            if ($account) {
                $account->update(['name' => $request->name . ' (Payable)']);
            }
        });

        return redirect()->route('contractors.index')->with('status', '✅ Contractor details updated successfully.');
    }

    public function toggleStatus($id)
    {
        $id = (int) $id;
        $user = Auth::user();
        $systemId = $user->system_id;

        $payee = Payee::where('system_id', $systemId)
            ->whereIn('type', ['Contractor', 'Supplier'])
            ->findOrFail($id);

        $newStatus = !$payee->is_active;
        $payee->update(['is_active' => $newStatus]);

        $statusMsg = $newStatus
            ? "✅ Contractor '{$payee->name}' restored to active list."
            : "⚠️ Contractor '{$payee->name}' removed from active list. Data is safely preserved in the database.";

        return redirect()->route('contractors.index')->with('status', $statusMsg);
    }

    public function destroy(int $id)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $payee = Payee::where('system_id', $systemId)
            ->whereIn('type', ['Contractor', 'Supplier'])
            ->findOrFail($id);

        // Soft deactivation: Do not hard delete from database to protect historical bills and ledger integrity
        $payee->update(['is_active' => false]);

        return redirect()->route('contractors.index')->with('status', "⚠️ Contractor '{$payee->name}' removed from active list. Data is safely preserved in the database.");
    }
}
