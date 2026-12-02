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

class Historical201516Seeder extends Seeder
{
    /**
     * Seed Tabasco 2015-16 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all Chart of Accounts heads for FY 2015-16 exist.
            // Historical-only ledger heads are marked is_historical = true, is_editable = false.
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Aircondition', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1216', 'account_name' => 'Xerox Machine', 'account_type' => 'ASSET', 'remarks' => 'Tabasco 2015-16 Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2013', 'account_name' => 'Audit Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2205', 'account_name' => 'Loan - Basheer Madathil', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loan'],
                ['account_code' => '2206', 'account_name' => 'Loan - Mohammed Ibrahim M', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loan'],

                // Capital / Equity (3xxx)
                ['account_code' => '3003', 'account_name' => 'Share Application Money Pending Allotment', 'account_type' => 'EQUITY', 'remarks' => 'Tabasco Historical Capital Account'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Incomes (5xxx)
                ['account_code' => '5020', 'account_name' => 'Deferred Tax (Indirect Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco Historical Indirect Income'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4112', 'account_name' => 'Business Promotion', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4113', 'account_name' => 'Depreciation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'News Paper & Periodicals', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4120', 'account_name' => 'Security Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4123', 'account_name' => 'Rates and Taxes', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2015-16 Indirect Expense'],
                ['account_code' => '4124', 'account_name' => 'Cleaning Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2015-16 Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2015-16 Indirect Expense'],
                ['account_code' => '4126', 'account_name' => 'Water Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco 2015-16 Indirect Expense'],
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

            // Ensure shared master accounts exist if seeded on a fresh DB (preserve live editable status)
            $sharedAccounts = [
                ['account_code' => '1001', 'account_name' => 'Bank Balances', 'account_type' => 'ASSET'],
                ['account_code' => '1002', 'account_name' => 'Petty Cash Box', 'account_type' => 'ASSET'],
                ['account_code' => '1020', 'account_name' => 'Work In Progress (WIP) / Stock', 'account_type' => 'ASSET'],
                ['account_code' => '2001', 'account_name' => 'Sundry Creditors (Material & Service Vendors)', 'account_type' => 'LIABILITY'],
                ['account_code' => '3001', 'account_name' => 'Share Capital', 'account_type' => 'EQUITY'],
                ['account_code' => '3002', 'account_name' => 'Reserves & Surplus', 'account_type' => 'EQUITY'],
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

            // 3. Opening Balances as on 1-Apr-2015 (Balanced: Dr = 75,328,675.00 | Cr = 75,328,675.00)
            $openingEntries = [
                // Capital & Reserves (Net 30,386,901.44 Cr)
                ['account_id' => '3002', 'debit' => 1003098.56,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Reserves & Surplus (FY 2014-15 Nett Loss)'],
                ['account_id' => '3003', 'debit' => 0.00,        'credit' => 30890000.00, 'narration' => 'Opening Balance (1-Apr-2015) - Share Application Money Pending Allotment'],
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2015) - Share Capital'],

                // Loans (Liability) (30,521,425.00 Cr)
                ['account_id' => '2205', 'debit' => 0.00,        'credit' => 17000000.00, 'narration' => 'Opening Balance (1-Apr-2015) - Loan - Basheer Madathil'],
                ['account_id' => '2206', 'debit' => 0.00,        'credit' => 13521425.00, 'narration' => 'Opening Balance (1-Apr-2015) - Loan - Mohammed Ibrahim M'],

                // Current Liabilities (13,417,250.00 Cr)
                ['account_id' => '2001', 'debit' => 0.00,        'credit' => 13400000.00, 'narration' => 'Opening Balance (1-Apr-2015) - Sundry Creditors'],
                ['account_id' => '2013', 'debit' => 0.00,        'credit' => 17250.00,    'narration' => 'Opening Balance (1-Apr-2015) - Audit Fee Payable'],

                // Fixed Assets (153,251.94 Dr — Electrical Fittings 10,789.04 + Invertor 33,850.86 merged to 44,639.90)
                ['account_id' => '1211', 'debit' => 52562.28,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Aircondition'],
                ['account_id' => '1212', 'debit' => 28815.75,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Computer'],
                ['account_id' => '1213', 'debit' => 44639.90,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 27234.01,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Furniture'],

                // Current Assets & Opening Stock (74,172,324.50 Dr)
                ['account_id' => '1020', 'debit' => 71413890.00, 'credit' => 0.00,        'narration' => 'Opening Stock (1-Apr-2015) - WIP-Land'],
                ['account_id' => '1014', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 2723514.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Cash-in-hand'],
                ['account_id' => '1001', 'debit' => 1441.50,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Bank Accounts'],
                ['account_id' => '1032', 'debit' => 6479.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2015) - Deferred Tax Assets'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2015-16 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201516-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2015-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2015-16-OB',
                    'narration'       => 'Tabasco 2015-16 (No 11/21 Uppalagate, B T Road, Uppala) — Audited Opening Balances as on 1-Apr-2015',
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

            // 4. Period Transactions for FY 2015-16 (1-Apr-2015 to 31-Mar-2016)
            // Exact Debit = 72,417,737.59 | Exact Credit = 72,417,737.59
            $txEntries = [
                // Capital Account
                ['account_id' => '3003', 'debit' => 31790000.00, 'credit' => 900000.00,   'narration' => 'Share Application Money Pending Allotment Transactions (FY 2015-16)'],
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43367800.00, 'narration' => 'Share Capital Allotted / Received (FY 2015-16)'],

                // Loans (Liability)
                ['account_id' => '2205', 'debit' => 2877800.00,  'credit' => 3090385.00,  'narration' => 'Loan Transactions - Basheer Madathil (FY 2015-16)'],
                ['account_id' => '2206', 'debit' => 12122940.00, 'credit' => 8812500.00,  'narration' => 'Loan Transactions - Mohammed Ibrahim M (FY 2015-16)'],

                // Current Liabilities
                ['account_id' => '2001', 'debit' => 6000000.00,  'credit' => 0.00,        'narration' => 'Sundry Creditors Paid / Adjusted (FY 2015-16)'],
                ['account_id' => '2013', 'debit' => 0.00,        'credit' => 40250.00,    'narration' => 'Audit Fee Payable Accrued (FY 2015-16)'],

                // Fixed Assets
                ['account_id' => '1211', 'debit' => 0.00,        'credit' => 3642.57,     'narration' => 'Fixed Asset - Aircondition Depreciation (FY 2015-16)'],
                ['account_id' => '1212', 'debit' => 0.00,        'credit' => 5700.00,     'narration' => 'Fixed Asset - Computer Depreciation (FY 2015-16)'],
                ['account_id' => '1213', 'debit' => 0.00,        'credit' => 3080.71,     'narration' => 'Fixed Asset - Electrical Fittings Depreciation (FY 2015-16)'],
                ['account_id' => '1214', 'debit' => 386400.00,   'credit' => 33830.50,    'narration' => 'Fixed Asset - Furniture Additions & Depreciation (FY 2015-16)'],
                ['account_id' => '1216', 'debit' => 44000.00,    'credit' => 1633.31,     'narration' => 'Fixed Asset - Xerox Machine Additions & Depreciation (FY 2015-16)'],

                // Current Assets
                ['account_id' => '1014', 'debit' => 325000.00,   'credit' => 225000.00,   'narration' => 'Loans & Advances (Asset) Transactions (FY 2015-16)'],
                ['account_id' => '1002', 'debit' => 1905450.00,  'credit' => 2961695.00,  'narration' => 'Cash-in-hand Transactions (FY 2015-16)'],
                ['account_id' => '1001', 'debit' => 13052885.00, 'credit' => 12958747.50, 'narration' => 'Bank Accounts Transactions (FY 2015-16)'],
                ['account_id' => '1032', 'debit' => 13473.00,    'credit' => 0.00,        'narration' => 'Deferred Tax Assets Recognized (FY 2015-16)'],

                // Direct Expenses (Closing Stock = 71,413,890 + 2,277,400 = 73,691,290.00)
                ['account_id' => '4010', 'debit' => 2277400.00,  'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense / WIP Additions (FY 2015-16)'],

                // Indirect Incomes (13,473.00 Cr)
                ['account_id' => '5020', 'debit' => 0.00,        'credit' => 13473.00,    'narration' => 'Indirect Income - Deferred Tax (FY 2015-16)'],

                // Indirect Expenses (1,622,389.59 Dr -> Nett Loss 1,608,916.59)
                ['account_id' => '4123', 'debit' => 118140.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rates and Taxes (FY 2015-16)'],
                ['account_id' => '4101', 'debit' => 20000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement (FY 2015-16)'],
                ['account_id' => '4110', 'debit' => 40250.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Audit Fee (FY 2015-16)'],
                ['account_id' => '4111', 'debit' => 2237.50,     'credit' => 0.00,        'narration' => 'Indirect Expense - Bank Charges (FY 2015-16)'],
                ['account_id' => '4112', 'debit' => 115000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Business Promotion (FY 2015-16)'],
                ['account_id' => '4124', 'debit' => 13000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Cleaning Charges (FY 2015-16)'],
                ['account_id' => '4113', 'debit' => 47887.09,    'credit' => 0.00,        'narration' => 'Indirect Expense - Depreciation (FY 2015-16)'],
                ['account_id' => '4125', 'debit' => 501600.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2015-16)'],
                ['account_id' => '4104', 'debit' => 11935.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Expenses (FY 2015-16)'],
                ['account_id' => '4109', 'debit' => 1800.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - General Expenses (FY 2015-16)'],
                ['account_id' => '4115', 'debit' => 2220.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - News Paper & Periodicals (FY 2015-16)'],
                ['account_id' => '4116', 'debit' => 10198.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Office Expenses (FY 2015-16)'],
                ['account_id' => '4103', 'debit' => 223713.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Printing and Stationery (FY 2015-16)'],
                ['account_id' => '4106', 'debit' => 108000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent Paid (FY 2015-16)'],
                ['account_id' => '4119', 'debit' => 200.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2015-16)'],
                ['account_id' => '4105', 'debit' => 247250.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2015-16)'],
                ['account_id' => '4120', 'debit' => 1100.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Security Charges (FY 2015-16)'],
                ['account_id' => '4121', 'debit' => 16575.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Charges (FY 2015-16)'],
                ['account_id' => '4122', 'debit' => 140424.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expenses (FY 2015-16)'],
                ['account_id' => '4126', 'debit' => 860.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Water Expenses (FY 2015-16)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2015-16 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201516-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2016-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2015-16',
                    'narration'       => 'Tabasco 2015-16 (No 11/21 Uppalagate, B T Road, Uppala) — Audited Trial Balance, P&L & Balance Sheet (1-Apr-15 to 31-Mar-16)',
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
