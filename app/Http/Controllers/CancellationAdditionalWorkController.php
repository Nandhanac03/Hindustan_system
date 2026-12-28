<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;
use App\Models\SaleExtraWork;
use App\Models\Project;
use App\Models\CompanyBankAccount;
use App\Services\PdfExportService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CancellationAdditionalWorkController extends Controller
{
    public function index(Request $request)
    {
        $cancellationCharges = Sale::where('status', 'cancelled')
            ->with([
                'customer',
                'project',
                'broker',
                'unit.unitType',
                'unit.floor',
                'saleUnits.unit.unitType',
                'saleUnits.unit.floor',
                'receipts.bank',
                'receipts.companyBankAccount',
                'statusLogs.performedBy'
            ])
            ->withSum('receipts as total_paid', 'amount')
            ->orderByDesc('cancelled_at')
            ->orderByDesc('updated_at')
            ->get();

        // Fetch refund disbursement vouchers if any to provide comprehensive refund payout details
        $postedVouchers = DB::table('vouchers')
            ->whereIn('type', ['Receipt', 'Payment'])
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'voucher_number', 'date', 'reference_no', 'company_bank_account_id', 'created_by', 'created_at']);

        $bankNames = CompanyBankAccount::get(['id', 'bank_name', 'account_number'])->keyBy('id');
        $userNames = DB::table('users')
            ->whereIn('id', $postedVouchers->pluck('created_by')->filter()->unique()->all())
            ->pluck('name', 'id');

        $refundsPaidBySale = [];
        $refundPaymentsBySale = [];
        foreach ($postedVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $sId = (int)$alloc['target_id'];
                        $amt = (float)($alloc['amount'] ?? 0);
                        $refundsPaidBySale[$sId] = ($refundsPaidBySale[$sId] ?? 0.0) + $amt;

                        $bankId = $refData['company_bank_account_id'] ?? $v->company_bank_account_id;
                        $bank = $bankId ? $bankNames->get((int)$bankId) : null;
                        $refundPaymentsBySale[$sId][] = [
                            'voucher_id'     => $v->id,
                            'voucher_number' => $v->voucher_number,
                            'date'           => $v->date,
                            'created_at'     => $v->created_at,
                            'amount'         => $amt,
                            'payment_mode'   => $refData['payment_mode'] ?? 'Bank Transfer',
                            'bank_name'      => $bank ? $bank->bank_name . ($bank->account_number ? ' (' . $bank->account_number . ')' : '') : '—',
                            'remarks'        => $refData['remarks'] ?? 'Cancellation refund payout',
                            'processed_by'   => $v->created_by ? ($userNames[$v->created_by] ?? null) : null,
                        ];
                    }
                }
            }
        }

        $cancellationCharges->transform(function ($sale) use ($refundsPaidBySale, $refundPaymentsBySale) {
            $sale->refund_paid = $refundsPaidBySale[$sale->id] ?? 0.00;
            $sale->refund_payments = $refundPaymentsBySale[$sale->id] ?? [];
            return $sale;
        });

        $additionalWorks = SaleExtraWork::with([
            'sale.customer',
            'sale.project',
            'sale.unit.unitType',
            'sale.unit.floor',
            'sale.saleUnits.unit.unitType',
            'sale.saleUnits.unit.floor',
            'sale.broker',
            'sale.receipts'
        ])
        ->orderByDesc('id')
        ->get();

        $projects = Project::orderBy('name')->get();
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $request->has('project_id')
            ? (string) $request->query('project_id', '')
            : (string) ($activeProject->id ?? '');

        return view('cancellation-additional-work.index', compact('cancellationCharges', 'additionalWorks', 'projects', 'defaultProjectId'));
    }

    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $tab = strtolower((string) $request->query('tab', 'cancellation'));
        $isAdditional = ($tab === 'additional' || $tab === 'additional_work');
        $projectId = $request->filled('project_id') ? (string) $request->query('project_id') : '';
        $search = strtolower(trim((string) $request->query('search', '')));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));
        $project = $projectId !== '' ? Project::find($projectId) : null;

        if ($isAdditional) {
            $works = SaleExtraWork::with([
                'sale.customer',
                'sale.project',
                'sale.unit.unitType',
                'sale.unit.floor',
                'sale.saleUnits.unit.unitType',
                'sale.saleUnits.unit.floor',
            ])
                ->orderByDesc('id')
                ->get();

            $rows = $works->map(function ($work) {
                $uDisplay = 'N/A';
                if ($work->sale && $work->sale->saleUnits && $work->sale->saleUnits->count() > 0) {
                    $uDisplay = $work->sale->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
                } elseif ($work->sale && $work->sale->unit) {
                    $uDisplay = $work->sale->unit->formatted_name;
                }
                $custName = $work->sale?->customer?->name ?? ($work->sale?->customer_name ?? 'N/A');
                $saleNumber = $work->sale?->sale_number ?? 'N/A';
                $desc = $work->description ?? 'N/A';

                return [
                    'project_id' => (string) ($work->sale?->project_id ?? ''),
                    'project_name' => $work->sale?->project?->name ?? '—',
                    'sale_number' => $saleNumber,
                    'customer_name' => $custName,
                    'unit_display' => $uDisplay ?: 'N/A',
                    'description' => $desc,
                    'amount' => (float) ($work->amount ?? 0),
                    'created_at' => $work->created_at ? $work->created_at->format('d/m/Y') : 'N/A',
                    'status' => strtolower((string) ($work->sale?->status ?? 'active')),
                    'search_text' => strtolower($saleNumber . ' ' . $custName . ' ' . $uDisplay . ' ' . $desc),
                ];
            })->filter(function ($item) use ($projectId, $search, $statusFilter) {
                $matchProject = ($projectId === '') || ($item['project_id'] === $projectId);
                $matchSearch = ($search === '') || str_contains($item['search_text'], $search);
                $matchStatus = ($statusFilter === '') || ($item['status'] === $statusFilter);
                return $matchProject && $matchSearch && $matchStatus;
            })->values();

            $prefix = $project?->name ? (preg_replace('/[^A-Za-z0-9_\-]/', '_', $project->name) . '_') : '';
            $filename = $prefix . 'Additional_Work_Report_' . date('Y-m-d') . '.pdf';

            return $pdf->streamView(
                'pdf.cancellation_additional_work',
                [
                    'tab' => 'additional',
                    'rows' => $rows,
                    'project' => $project,
                    'reportTitle' => 'ADDITIONAL WORK REPORT',
                ],
                $filename,
                [
                    'format' => 'A4-L',
                    'margin_left' => 8,
                    'margin_right' => 8,
                    'margin_top' => 34,
                    'margin_bottom' => 13,
                ]
            );
        }

        $charges = Sale::where('status', 'cancelled')
            ->with([
                'customer',
                'project',
                'unit.unitType',
                'unit.floor',
                'saleUnits.unit.unitType',
                'saleUnits.unit.floor',
            ])
            ->orderByDesc('cancelled_at')
            ->orderByDesc('updated_at')
            ->get();

        $rows = $charges->map(function ($charge) {
            $uDisplay = 'N/A';
            if ($charge->saleUnits && $charge->saleUnits->count() > 0) {
                $uDisplay = $charge->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
            } elseif ($charge->unit) {
                $uDisplay = $charge->unit->formatted_name;
            }
            $custName = $charge->customer?->name ?? ($charge->customer_name ?? 'N/A');
            $saleNumber = $charge->sale_number ?? 'N/A';
            $reason = $charge->cancellation_reason ?: 'Customer Request';

            return [
                'project_id' => (string) ($charge->project_id ?? ''),
                'project_name' => $charge->project?->name ?? '—',
                'sale_number' => $saleNumber,
                'customer_name' => $custName,
                'unit_display' => $uDisplay ?: 'N/A',
                'updated_at' => $charge->updated_at ? $charge->updated_at->format('d/m/Y') : 'N/A',
                'cancellation_fee' => (float) ($charge->cancellation_fee ?? 0),
                'cancellation_reason' => $reason,
                'status' => strtolower((string) ($charge->status ?? 'cancelled')),
                'search_text' => strtolower($saleNumber . ' ' . $custName . ' ' . $uDisplay . ' ' . $reason),
            ];
        })->filter(function ($item) use ($projectId, $search, $statusFilter) {
            $matchProject = ($projectId === '') || ($item['project_id'] === $projectId);
            $matchSearch = ($search === '') || str_contains($item['search_text'], $search);
            $matchStatus = ($statusFilter === '') || ($item['status'] === $statusFilter);
            return $matchProject && $matchSearch && $matchStatus;
        })->values();

        $prefix = $project?->name ? (preg_replace('/[^A-Za-z0-9_\-]/', '_', $project->name) . '_') : '';
        $filename = $prefix . 'Cancellation_Charges_Report_' . date('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.cancellation_additional_work',
            [
                'tab' => 'cancellation',
                'rows' => $rows,
                'project' => $project,
                'reportTitle' => 'CANCELLATION CHARGES REPORT',
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 8,
                'margin_right' => 8,
                'margin_top' => 34,
                'margin_bottom' => 13,
            ]
        );
    }
}

