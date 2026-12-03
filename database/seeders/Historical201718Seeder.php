<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalVoucher;
use App\Models\VoucherType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Historical201718Seeder extends Seeder
{
    /**
     * Seed Tabasco FY 2017-18 historical Trial Balance, P&L, and Balance Sheet data.
     *
     * All historical records created by this seeder are flagged:
     *   is_historical = true
     *   is_editable   = false
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            // 1. Ensure Voucher Type for Historical Financial Statements exists
            $voucherType = VoucherType::updateOrCreate(
                ['code' => 'HISTORICAL_CLOSING'],
                [
                    'name'        => 'Historical Financial Statement',
                    'prefix'      => 'JV-HIST',
                    'description' => 'Audited historical Balance Sheet, P&L & Trial Balance entries (Read-Only)',
                    'is_active'   => true,
                ]
            );

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2017-18 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1016', 'account_name' => 'Staff Advance', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1018', 'account_name' => 'ADVANCES', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1019', 'account_name' => 'Difference in opening balances', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Opening Rounding Adjustment'],
                ['account_code' => '1021', 'account_name' => 'Opening Stock (Carried WIP)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Opening Stock Carried on BS'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1041', 'account_name' => 'Govardhan Group - Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1042', 'account_name' => 'Ramya - Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1043', 'account_name' => 'Rent Deposit', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1044', 'account_name' => 'Reshma Gst Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1045', 'account_name' => 'Salim and Associates', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],
                ['account_code' => '1046', 'account_name' => 'Shivasankaran Nair-Gst Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2017-18 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Current Liability'],
                ['account_code' => '2018', 'account_name' => 'Advance From Clients', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Current Liability'],
                ['account_code' => '2019', 'account_name' => 'Payable Muhammed Rafeeque', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Current Liability'],
                ['account_code' => '2020', 'account_name' => 'Payable - Suresh', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2017-18 Unsecured Loans'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense (Closing WIP: 19,922,593.00)'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4113', 'account_name' => 'Depreciation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'Newspaper Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4124', 'account_name' => 'Cleaning Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4126', 'account_name' => 'Water Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4136', 'account_name' => 'Courier Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2017-18 Indirect Expense'],
                ['account_code' => '4137', 'account_name' => 'Deferred Tax (Expense)', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2017-18 Indirect Expense'],
                ['account_code' => '4138', 'account_name' => 'Food Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2017-18 Indirect Expense'],
                ['account_code' => '4139', 'account_name' => 'TDS Late Filing Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2017-18 Indirect Expense'],
            ];

            foreach ($historicalAccounts as $acc) {
                ChartOfAccount::updateOrCreate(
                    ['account_code' => $acc['account_code']],
                    [
                        'account_name'         => $acc['account_name'],
                        'account_type'         => $acc['account_type'],
                        'opening_balance'      => 0.00,
                        'opening_balance_type' => in_array($acc['account_type'], ['ASSET', 'EXPENSE'], true) ? 'DR' : 'CR',
                        'remarks'              => $acc['remarks'],
                        'is_active'            => true,
                        'is_historical'        => true,
                        'is_editable'          => false,
                    ]
                );
            }

            // Shared operational accounts preserved as editable
            $sharedAccounts = [
                ['account_code' => '1001', 'account_name' => 'Bank Balances', 'account_type' => 'ASSET'],
                ['account_code' => '1002', 'account_name' => 'Petty Cash Box', 'account_type' => 'ASSET'],
                ['account_code' => '1020', 'account_name' => 'Work In Progress (WIP) / Stock', 'account_type' => 'ASSET'],
                ['account_code' => '2023', 'account_name' => 'TDS Payable (Sec 194I)', 'account_type' => 'LIABILITY'],
                ['account_code' => '3001', 'account_name' => 'Share Capital', 'account_type' => 'EQUITY'],
                ['account_code' => '3002', 'account_name' => 'Reserves & Surplus', 'account_type' => 'EQUITY'],
                ['account_code' => '4103', 'account_name' => 'Office Printing, Stationery & Courier', 'account_type' => 'EXPENSE'],
                ['account_code' => '4104', 'account_name' => 'Office Utilities (Electricity, Water & Internet)', 'account_type' => 'EXPENSE'],
                ['account_code' => '4105', 'account_name' => 'Staff Salaries, Allowances & Bonus', 'account_type' => 'EXPENSE'],
                ['account_code' => '4106', 'account_name' => 'Office Rent & Maintenance', 'account_type' => 'EXPENSE'],
            ];

            foreach ($sharedAccounts as $acc) {
                ChartOfAccount::firstOrCreate(
                    ['account_code' => $acc['account_code']],
                    [
                        'account_name'         => $acc['account_name'],
                        'account_type'         => $acc['account_type'],
                        'opening_balance'      => 0.00,
                        'opening_balance_type' => in_array($acc['account_type'], ['ASSET', 'EXPENSE'], true) ? 'DR' : 'CR',
                        'is_active'            => true,
                        'is_historical'        => false,
                        'is_editable'          => true,
                    ]
                );
            }

            // 3. Opening Balances as on 1-Apr-2017 (Balanced: Dr = 84,963,030.00 | Cr = 84,963,030.00)
            $openingEntries = [
                // Capital & Accumulated P&L Loss
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2017) - Share Capital'],
                ['account_id' => '3002', 'debit' => 6193783.66,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Profit & Loss A/c (Accumulated Loss)'],

                // Loans (Liability)
                ['account_id' => '2207', 'debit' => 0.00,        'credit' => 32448030.00, 'narration' => 'Opening Balance (1-Apr-2017) - Unsecured Loans'],

                // Current Liabilities (Net 8,643,700.00 Cr)
                ['account_id' => '2017', 'debit' => 0.00,        'credit' => 47200.00,    'narration' => 'Opening Balance (1-Apr-2017) - Provisions'],
                ['account_id' => '2018', 'debit' => 0.00,        'credit' => 700000.00,   'narration' => 'Opening Balance (1-Apr-2017) - Advance From Clients'],
                ['account_id' => '2015', 'debit' => 0.00,        'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2017) - C Sharadamma'],
                ['account_id' => '2016', 'debit' => 0.00,        'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2017) - Security Deposit'],
                ['account_id' => '2023', 'debit' => 3500.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - TDS Payable'],

                // Fixed Assets (717,351.83 Dr)
                ['account_id' => '1211', 'debit' => 44996.94,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 142497.23,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Computer'],
                ['account_id' => '1213', 'debit' => 72273.15,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 352151.01,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 105433.50,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Plant and Machinery'],

                // Current Assets (78,048,394.50 Dr)
                ['account_id' => '1002', 'debit' => 3684.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Cash-in-hand'],
                ['account_id' => '1001', 'debit' => 46364.50,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Bank Accounts'],
                ['account_id' => '1018', 'debit' => 1000000.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - ADVANCES'],
                ['account_id' => '1032', 'debit' => 23135.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Deferred Tax Asset'],
                ['account_id' => '1021', 'debit' => 76940211.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Opening Stock (Carried WIP)'],
                ['account_id' => '1043', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Rent Deposit'],
                ['account_id' => '1016', 'debit' => 8000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Staff Advance'],

                // Difference in opening balances (0.01 rounding from FY 2016-17 Fixed Assets)
                ['account_id' => '1019', 'debit' => 0.01,        'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2017) - Difference in opening balances'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2017-18 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201718-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2017-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2017-18-OB',
                    'narration'       => 'Tabasco FY 2017-18 — Audited Opening Balances as on 1-Apr-2017',
                    'status'          => 'Posted',
                    'is_historical'   => true,
                    'is_editable'     => false,
                    'is_active'       => true,
                ]
            );

            JournalEntry::where('voucher_id', $obVoucher->id)->delete();
            foreach ($openingEntries as $line) {
                JournalEntry::create([
                    'voucher_id'     => $obVoucher->id,
                    'account_id'     => $line['account_id'],
                    'debit_amount'   => $line['debit'],
                    'credit_amount'  => $line['credit'],
                    'line_narration' => $line['narration'],
                    'entity_type'    => null,
                    'entity_id'      => null,
                    'is_historical'  => true,
                    'is_editable'    => false,
                ]);
            }

            // 4. Period Transactions for FY 2017-18 (1-Apr-2017 to 31-Mar-2018)
            // Exact Debit = 96,380,742.38 | Exact Credit = 96,380,742.38
            $txEntries = [
                // Loans (Liability)
                ['account_id' => '2207', 'debit' => 2000000.00,  'credit' => 25914500.00, 'narration' => 'Unsecured Loans Transactions (FY 2017-18)'],

                // Current Liabilities
                ['account_id' => '2029', 'debit' => 875464.00,   'credit' => 753964.00,   'narration' => 'Duties & Taxes Transactions (Closing -121,500.00) (FY 2017-18)'],
                ['account_id' => '2017', 'debit' => 47200.00,    'credit' => 2366836.00,  'narration' => 'Provisions Settled & Accrued (FY 2017-18)'],
                ['account_id' => '2018', 'debit' => 476013.00,   'credit' => 20013893.00, 'narration' => 'Advance From Clients Transactions (FY 2017-18)'],
                ['account_id' => '2019', 'debit' => 0.00,        'credit' => 64286.00,    'narration' => 'Payable Muhammed Rafeeque (FY 2017-18)'],
                ['account_id' => '2020', 'debit' => 0.00,        'credit' => 21429.00,    'narration' => 'Payable - Suresh (FY 2017-18)'],
                ['account_id' => '2023', 'debit' => 499560.00,   'credit' => 661560.00,   'narration' => 'TDS Payable Transactions (FY 2017-18)'],

                // Fixed Assets
                ['account_id' => '1211', 'debit' => 0.00,        'credit' => 4249.67,     'narration' => 'Fixed Asset - Air Conditioner Depreciation (FY 2017-18)'],
                ['account_id' => '1212', 'debit' => 26040.00,    'credit' => 95166.89,    'narration' => 'Fixed Asset - Computer Additions & Depreciation (FY 2017-18)'],
                ['account_id' => '1213', 'debit' => 0.00,        'credit' => 6203.01,     'narration' => 'Fixed Asset - Electrical Fittings Depreciation (FY 2017-18)'],
                ['account_id' => '1214', 'debit' => 0.00,        'credit' => 51585.00,    'narration' => 'Fixed Asset - Furniture and Fittings Depreciation (FY 2017-18)'],
                ['account_id' => '1217', 'debit' => 7200.00,     'credit' => 8182.76,     'narration' => 'Fixed Asset - Plant and Machinery Additions & Depreciation (FY 2017-18)'],

                // Current Assets
                ['account_id' => '1014', 'debit' => 22848000.00, 'credit' => 0.00,        'narration' => 'Loans & Advances (Asset) (FY 2017-18)'],
                ['account_id' => '1002', 'debit' => 545000.00,   'credit' => 544707.00,   'narration' => 'Cash-in-hand Transactions (FY 2017-18)'],
                ['account_id' => '1001', 'debit' => 46252059.00, 'credit' => 44808160.05, 'narration' => 'Bank Accounts Transactions (FY 2017-18)'],
                ['account_id' => '1018', 'debit' => 45000.00,    'credit' => 1042000.00,  'narration' => 'ADVANCES Transactions (FY 2017-18)'],
                ['account_id' => '1032', 'debit' => 0.00,        'credit' => 16020.00,    'narration' => 'Deferred Tax Asset Reversal (FY 2017-18)'],
                ['account_id' => '1041', 'debit' => 1320000.00,  'credit' => 0.00,        'narration' => 'Govardhan Group - Receivable (FY 2017-18)'],
                ['account_id' => '1042', 'debit' => 62780.00,    'credit' => 0.00,        'narration' => 'Ramya - Receivable (FY 2017-18)'],
                ['account_id' => '1044', 'debit' => 52520.00,    'credit' => 0.00,        'narration' => 'Reshma Gst Receivable (FY 2017-18)'],
                ['account_id' => '1045', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Salim and Associates (FY 2017-18)'],
                ['account_id' => '1046', 'debit' => 117572.00,   'credit' => 0.00,        'narration' => 'Shivasankaran Nair-Gst Receivable (FY 2017-18)'],
                ['account_id' => '1016', 'debit' => 0.00,        'credit' => 8000.00,     'narration' => 'Staff Advance Cleared (FY 2017-18)'],

                // Direct Expenses (Closing Stock / WIP = 19,922,593.00)
                ['account_id' => '4010', 'debit' => 19922593.00, 'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense / Closing WIP (FY 2017-18)'],

                // Indirect Expenses (1,256,741.38 Dr -> Nett Loss 1,256,741.38)
                ['account_id' => '4125', 'debit' => 295000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2017-18)'],
                ['account_id' => '4133', 'debit' => 54510.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges (FY 2017-18)'],
                ['account_id' => '4119', 'debit' => 20800.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2017-18)'],
                ['account_id' => '4105', 'debit' => 383000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2017-18)'],
                ['account_id' => '4110', 'debit' => 60000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Audit Fee (FY 2017-18)'],
                ['account_id' => '4111', 'debit' => 27241.05,    'credit' => 0.00,        'narration' => 'Indirect Expense - Bank Charges (FY 2017-18)'],
                ['account_id' => '4124', 'debit' => 16400.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Cleaning Charges (FY 2017-18)'],
                ['account_id' => '4136', 'debit' => 170.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Courier Expense (FY 2017-18)'],
                ['account_id' => '4137', 'debit' => 16020.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Deferred Tax (FY 2017-18)'],
                ['account_id' => '4113', 'debit' => 165387.33,   'credit' => 0.00,        'narration' => 'Indirect Expense - Depreciation (FY 2017-18)'],
                ['account_id' => '4104', 'debit' => 20860.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charges (FY 2017-18)'],
                ['account_id' => '4138', 'debit' => 7319.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Food Expense (FY 2017-18)'],
                ['account_id' => '4115', 'debit' => 1600.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Newspaper Expense (FY 2017-18)'],
                ['account_id' => '4116', 'debit' => 22677.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Office Expense (FY 2017-18)'],
                ['account_id' => '4103', 'debit' => 24681.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2017-18)'],
                ['account_id' => '4106', 'debit' => 108000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2017-18)'],
                ['account_id' => '4139', 'debit' => 3500.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - TDS Late Filing Fee (FY 2017-18)'],
                ['account_id' => '4121', 'debit' => 21836.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Expense (FY 2017-18)'],
                ['account_id' => '4122', 'debit' => 5760.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2017-18)'],
                ['account_id' => '4126', 'debit' => 1980.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Water Charges (FY 2017-18)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2017-18 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201718-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2018-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2017-18',
                    'narration'       => 'Tabasco FY 2017-18 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-17 to 31-Mar-18)',
                    'status'          => 'Posted',
                    'is_historical'   => true,
                    'is_editable'     => false,
                    'is_active'       => true,
                ]
            );

            JournalEntry::where('voucher_id', $txVoucher->id)->delete();
            foreach ($txEntries as $line) {
                JournalEntry::create([
                    'voucher_id'     => $txVoucher->id,
                    'account_id'     => $line['account_id'],
                    'debit_amount'   => $line['debit'],
                    'credit_amount'  => $line['credit'],
                    'line_narration' => $line['narration'],
                    'entity_type'    => null,
                    'entity_id'      => null,
                    'is_historical'  => true,
                    'is_editable'    => false,
                ]);
            }
        });
    }
}
