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

class Historical201415Seeder extends Seeder
{
    /**
     * Seed Tabasco 2014-15 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all Chart of Accounts heads for FY 2014-15 exist.
            // Existing operational COA codes are preserved as editable; new historical-only
            // ledger heads are marked is_historical = true and is_editable = false.
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Aircondition', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Fixed Asset'],
                ['account_code' => '1215', 'account_name' => 'Invertor', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Current Asset'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2014-15 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2013', 'account_name' => 'Audit Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco 2014-15 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2205', 'account_name' => 'Loan - Basheer Madathil', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco 2014-15 Unsecured Loan'],
                ['account_code' => '2206', 'account_name' => 'Loan - Mohammed Ibrahim M', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco 2014-15 Unsecured Loan'],

                // Capital / Equity (3xxx)
                ['account_code' => '3003', 'account_name' => 'Share Application Money Pending Allotment', 'account_type' => 'EQUITY', 'remarks' => 'Tabasco 2014-15 Capital Account'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Direct Expense (Closing WIP/Stock: 71,413,890.00)'],

                // Indirect Incomes (5xxx)
                ['account_code' => '5020', 'account_name' => 'Deferred Tax (Indirect Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco 2014-15 Indirect Income'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4112', 'account_name' => 'Business Promotion', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4113', 'account_name' => 'Depreciation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4114', 'account_name' => 'Filing Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'News Paper & Periodicals', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4117', 'account_name' => 'Office Inauguration Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4118', 'account_name' => 'Preliminery Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4120', 'account_name' => 'Security Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2014-15 Indirect Expense'],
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

            // Ensure shared master accounts used by 2014-15 exist if seeded on a fresh DB
            $sharedAccounts = [
                ['account_code' => '1001', 'account_name' => 'Bank Balances', 'account_type' => 'ASSET'],
                ['account_code' => '1002', 'account_name' => 'Petty Cash Box', 'account_type' => 'ASSET'],
                ['account_code' => '1020', 'account_name' => 'Work In Progress (WIP) / Stock', 'account_type' => 'ASSET'],
                ['account_code' => '2001', 'account_name' => 'Sundry Creditors (Material & Service Vendors)', 'account_type' => 'LIABILITY'],
                ['account_code' => '2023', 'account_name' => 'TDS Payable (Sec 194I)', 'account_type' => 'LIABILITY'],
                ['account_code' => '3001', 'account_name' => 'Share Capital', 'account_type' => 'EQUITY'],
                ['account_code' => '4101', 'account_name' => 'Marketing & Advertising Expenses', 'account_type' => 'EXPENSE'],
                ['account_code' => '4103', 'account_name' => 'Office Printing, Stationery & Courier', 'account_type' => 'EXPENSE'],
                ['account_code' => '4104', 'account_name' => 'Office Utilities (Electricity, Water & Internet)', 'account_type' => 'EXPENSE'],
                ['account_code' => '4105', 'account_name' => 'Staff Salaries, Allowances & Bonus', 'account_type' => 'EXPENSE'],
                ['account_code' => '4106', 'account_name' => 'Office Rent & Maintenance', 'account_type' => 'EXPENSE'],
                ['account_code' => '4109', 'account_name' => 'General Office & Administrative Expenses', 'account_type' => 'EXPENSE'],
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

            // 3. Trial Balance & P&L / Balance Sheet Ledger Entries for FY 2014-15 (1-Apr-2014 to 31-Mar-2015)
            // Exact Debit = 75,335,154.00 | Exact Credit = 75,335,154.00
            $entries = [
                // Capital Account (31,390,000.00 Cr)
                ['account_id' => '3003', 'debit' => 0.00, 'credit' => 30890000.00, 'narration' => 'Share Application Money Pending Allotment (FY 2014-15)'],
                ['account_id' => '3001', 'debit' => 0.00, 'credit' => 500000.00,   'narration' => 'Share Capital (FY 2014-15)'],

                // Loans (Liability) (30,521,425.00 Cr)
                ['account_id' => '2205', 'debit' => 0.00, 'credit' => 17000000.00, 'narration' => 'Loans (Liability) - Basheer Madathil (FY 2014-15)'],
                ['account_id' => '2206', 'debit' => 0.00, 'credit' => 13521425.00, 'narration' => 'Loans (Liability) - Mohammed Ibrahim M (FY 2014-15)'],

                // Current Liabilities (13,417,250.00 Cr)
                ['account_id' => '2001', 'debit' => 0.00, 'credit' => 13400000.00, 'narration' => 'Sundry Creditors (FY 2014-15)'],
                ['account_id' => '2013', 'debit' => 0.00, 'credit' => 17250.00,    'narration' => 'Audit Fee Payable (FY 2014-15)'],

                // Fixed Assets (153,251.94 Dr)
                ['account_id' => '1211', 'debit' => 52562.28, 'credit' => 0.00, 'narration' => 'Fixed Asset - Aircondition (FY 2014-15)'],
                ['account_id' => '1212', 'debit' => 28815.75, 'credit' => 0.00, 'narration' => 'Fixed Asset - Computer (FY 2014-15)'],
                ['account_id' => '1213', 'debit' => 10789.04, 'credit' => 0.00, 'narration' => 'Fixed Asset - Electrical Fittings (FY 2014-15)'],
                ['account_id' => '1214', 'debit' => 27234.01, 'credit' => 0.00, 'narration' => 'Fixed Asset - Furniture (FY 2014-15)'],
                ['account_id' => '1215', 'debit' => 33850.86, 'credit' => 0.00, 'narration' => 'Fixed Asset - Invertor (FY 2014-15)'],

                // Current Assets (2,758,434.50 Dr in TB; Closing Stock 71,413,890.00 carried in Balance Sheet)
                ['account_id' => '1014', 'debit' => 27000.00,   'credit' => 0.00, 'narration' => 'Loans & Advances (Asset) (FY 2014-15)'],
                ['account_id' => '1002', 'debit' => 2723514.00, 'credit' => 0.00, 'narration' => 'Cash-in-hand (FY 2014-15)'],
                ['account_id' => '1001', 'debit' => 1441.50,    'credit' => 0.00, 'narration' => 'Bank Accounts (FY 2014-15)'],
                ['account_id' => '1032', 'debit' => 6479.00,    'credit' => 0.00, 'narration' => 'Deferred Tax Assets (FY 2014-15)'],

                // Direct Expenses (71,413,890.00 Dr | Closing Stock / WIP = 71,413,890.00)
                ['account_id' => '4010', 'debit' => 71413890.00, 'credit' => 0.00, 'narration' => 'Direct Expense - Project Expense / Closing WIP (FY 2014-15)'],

                // Indirect Incomes (6,479.00 Cr)
                ['account_id' => '5020', 'debit' => 0.00, 'credit' => 6479.00, 'narration' => 'Indirect Income - Deferred Tax (FY 2014-15)'],

                // Indirect Expenses (1,009,577.56 Dr -> Nett Loss 1,003,098.56)
                ['account_id' => '4101', 'debit' => 84700.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Advertisement (FY 2014-15)'],
                ['account_id' => '4110', 'debit' => 17250.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Audit Fee (FY 2014-15)'],
                ['account_id' => '4111', 'debit' => 3105.50,   'credit' => 0.00, 'narration' => 'Indirect Expense - Bank Charges (FY 2014-15)'],
                ['account_id' => '4112', 'debit' => 32000.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Business Promotion (FY 2014-15)'],
                ['account_id' => '4113', 'debit' => 3828.06,   'credit' => 0.00, 'narration' => 'Indirect Expense - Depreciation (FY 2014-15)'],
                ['account_id' => '4104', 'debit' => 4201.00,   'credit' => 0.00, 'narration' => 'Indirect Expense - Electricity Expenses (FY 2014-15)'],
                ['account_id' => '4114', 'debit' => 594703.00, 'credit' => 0.00, 'narration' => 'Indirect Expense - Filing Fee (FY 2014-15)'],
                ['account_id' => '4109', 'debit' => 11219.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - General Expenses (FY 2014-15)'],
                ['account_id' => '4115', 'debit' => 640.00,    'credit' => 0.00, 'narration' => 'Indirect Expense - News Paper & Periodicals (FY 2014-15)'],
                ['account_id' => '4116', 'debit' => 18407.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Office Expenses (FY 2014-15)'],
                ['account_id' => '4117', 'debit' => 50850.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Office Inauguration Expenses (FY 2014-15)'],
                ['account_id' => '4118', 'debit' => 21425.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Preliminery Expenses (FY 2014-15)'],
                ['account_id' => '4103', 'debit' => 42439.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Printing and Stationery (FY 2014-15)'],
                ['account_id' => '4106', 'debit' => 58000.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Rent Paid (FY 2014-15)'],
                ['account_id' => '4119', 'debit' => 7900.00,   'credit' => 0.00, 'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2014-15)'],
                ['account_id' => '4105', 'debit' => 51500.00,  'credit' => 0.00, 'narration' => 'Indirect Expense - Salary (FY 2014-15)'],
                ['account_id' => '4120', 'debit' => 300.00,    'credit' => 0.00, 'narration' => 'Indirect Expense - Security Charges (FY 2014-15)'],
                ['account_id' => '4121', 'debit' => 4550.00,   'credit' => 0.00, 'narration' => 'Indirect Expense - Telephone Charges (FY 2014-15)'],
                ['account_id' => '4122', 'debit' => 2560.00,   'credit' => 0.00, 'narration' => 'Indirect Expense - Travelling Expenses (FY 2014-15)'],
            ];

            $totalDr = round(array_sum(array_column($entries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($entries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2014-15 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $journalVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201415-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2015-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2014-15',
                    'narration'       => 'Tabasco 2014-15 (No 11/21 Uppalagate, B T Road, Uppala) — Audited Trial Balance, P&L & Balance Sheet (1-Apr-14 to 31-Mar-15)',
                    'status'          => 'Posted',
                    'is_historical'   => true,
                    'is_editable'     => false,
                    'is_active'       => true,
                ]
            );

            // Replace lines idempotently if re-run
            JournalEntry::where('voucher_id', $journalVoucher->id)->delete();

            foreach ($entries as $line) {
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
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
