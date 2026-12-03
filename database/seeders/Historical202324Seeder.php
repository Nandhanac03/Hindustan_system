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

class Historical202324Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2023-24 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2023-24 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1019', 'account_name' => 'Difference in opening balances', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Opening Rounding Adjustment'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1053', 'account_name' => 'Advance Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1056', 'account_name' => 'Input CGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1057', 'account_name' => 'Input SGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1058', 'account_name' => 'TCS Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1059', 'account_name' => 'TDS Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1060', 'account_name' => 'Electronic Cash Ledger Balance', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2023-24 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2013', 'account_name' => 'Audit Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2042', 'account_name' => 'GST Late Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2043', 'account_name' => 'Jhancy', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2045', 'account_name' => 'CGST Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2023-24 Current Liability'],
                ['account_code' => '2046', 'account_name' => 'SGST Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2023-24 Current Liability'],
                ['account_code' => '2047', 'account_name' => 'Commission Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2023-24 Current Liability'],
                ['account_code' => '2048', 'account_name' => 'Interest Payable on GST', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2023-24 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Secured Loans Liability'],

                // Direct Income (5xxx)
                ['account_code' => '5025', 'account_name' => 'Advance From Clients (Direct Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco Historical Direct Operating Revenue'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4129', 'account_name' => 'Interest on TDS', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4143', 'account_name' => 'Commission Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4145', 'account_name' => 'GST Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4146', 'account_name' => 'GST Late Fee Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4148', 'account_name' => 'Interest on GST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4150', 'account_name' => 'MCA Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4160', 'account_name' => 'Round Off', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense Rounding'],
                ['account_code' => '4161', 'account_name' => 'Office and Administration Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4162', 'account_name' => 'CGST Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4166', 'account_name' => 'SGST Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4167', 'account_name' => 'Tax Paid - Appeal', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4168', 'account_name' => 'Permit Renewal Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2023-24 Indirect Expense'],
                ['account_code' => '4169', 'account_name' => 'SIB Term Loan Insurance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2023-24 Indirect Expense'],
                ['account_code' => '4170', 'account_name' => 'Tally Software Services', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2023-24 Indirect Expense'],
                ['account_code' => '4171', 'account_name' => 'TDS Fine Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2023-24 Indirect Expense'],
                ['account_code' => '4172', 'account_name' => 'TDS Paid for Previous Year', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2023-24 Indirect Expense'],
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
                ['account_code' => '2001', 'account_name' => 'Sundry Creditors (Material & Service Vendors)', 'account_type' => 'LIABILITY'],
                ['account_code' => '2011', 'account_name' => 'Salary Payable', 'account_type' => 'LIABILITY'],
                ['account_code' => '2012', 'account_name' => 'Office Rent Payable', 'account_type' => 'LIABILITY'],
                ['account_code' => '2023', 'account_name' => 'TDS Payable (Sec 194I)', 'account_type' => 'LIABILITY'],
                ['account_code' => '3001', 'account_name' => 'Share Capital', 'account_type' => 'EQUITY'],
                ['account_code' => '3002', 'account_name' => 'Reserves & Surplus', 'account_type' => 'EQUITY'],
                ['account_code' => '4101', 'account_name' => 'Marketing & Advertising Expenses', 'account_type' => 'EXPENSE'],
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

            // 3. Opening Balances as on 1-Apr-2023 (Balanced: Dr = 201,841,566.97 | Cr = 201,841,566.97)
            // Net Capital Account = 65,507,078.72 Dr - 43,867,800.00 Cr = 21,639,278.72 Dr
            $openingEntries = [
                // Capital Account (21,639,278.72 Dr Net)
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2023) - Paid Up Share Capital'],
                ['account_id' => '3002', 'debit' => 65507078.72, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Reserves and Surplus (Accumulated Loss)'],

                // Loans (Liability) (146,920,982.56 Cr)
                ['account_id' => '2209', 'debit' => 0.00,        'credit' => 89004413.94, 'narration' => 'Opening Balance (1-Apr-2023) - Secured Loans'],
                ['account_id' => '2207', 'debit' => 0.00,        'credit' => 57916568.62, 'narration' => 'Opening Balance (1-Apr-2023) - Unsecured Loans'],

                // Current Liabilities (11,052,784.13 Cr)
                ['account_id' => '2001', 'debit' => 0.00,        'credit' => 9982236.13,  'narration' => 'Opening Balance (1-Apr-2023) - Sundry Creditors'],
                ['account_id' => '2030', 'debit' => 0.00,        'credit' => 14000.00,    'narration' => 'Opening Balance (1-Apr-2023) - Advertisement Expense Payable'],
                ['account_id' => '2013', 'debit' => 0.00,        'credit' => 100000.00,   'narration' => 'Opening Balance (1-Apr-2023) - Audit Fee Payable'],
                ['account_id' => '2045', 'debit' => 0.00,        'credit' => 260534.00,   'narration' => 'Opening Balance (1-Apr-2023) - CGST Payable'],
                ['account_id' => '2047', 'debit' => 0.00,        'credit' => 190000.00,   'narration' => 'Opening Balance (1-Apr-2023) - Commission Payable'],
                ['account_id' => '2031', 'debit' => 0.00,        'credit' => 6249.00,     'narration' => 'Opening Balance (1-Apr-2023) - Electricity Charge Payable'],
                ['account_id' => '2042', 'debit' => 0.00,        'credit' => 350.00,      'narration' => 'Opening Balance (1-Apr-2023) - GST Late Fee Payable'],
                ['account_id' => '2048', 'debit' => 0.00,        'credit' => 3902.00,     'narration' => 'Opening Balance (1-Apr-2023) - Interest Payable on GST'],
                ['account_id' => '2012', 'debit' => 0.00,        'credit' => 9000.00,     'narration' => 'Opening Balance (1-Apr-2023) - Rent Payable'],
                ['account_id' => '2011', 'debit' => 0.00,        'credit' => 47500.00,    'narration' => 'Opening Balance (1-Apr-2023) - Salary Payable'],
                ['account_id' => '2046', 'debit' => 0.00,        'credit' => 260534.00,   'narration' => 'Opening Balance (1-Apr-2023) - SGST Payable'],
                ['account_id' => '2023', 'debit' => 0.00,        'credit' => 178479.00,   'narration' => 'Opening Balance (1-Apr-2023) - TDS Payable'],

                // Fixed Assets (266,083.72 Dr)
                ['account_id' => '1211', 'debit' => 22740.36,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 12281.98,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Computer'],
                ['account_id' => '1213', 'debit' => 38190.76,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 121627.06,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 71243.56,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Plant and Machinery'],

                // Current Assets (136,068,404.53 Dr)
                ['account_id' => '1014', 'debit' => 879425.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 147.89,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 41779566.40, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Bank Accounts'],
                ['account_id' => '1053', 'debit' => 26466938.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Advance Receivables'],
                ['account_id' => '1032', 'debit' => 59345.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Deferred Tax Asset'],
                ['account_id' => '1060', 'debit' => 645.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Electronic Cash Ledger Balance'],
                ['account_id' => '1056', 'debit' => 666123.12,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Input CGST Receivable - MKH (2%)'],
                ['account_id' => '1057', 'debit' => 666123.12,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - Input SGST Receivable - MKH (2%)'],
                ['account_id' => '1058', 'debit' => 13613.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - TCS'],
                ['account_id' => '1059', 'debit' => 4602.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - TDS Receivable'],
                ['account_id' => '1020', 'debit' => 65531876.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2023) - WIP (Work In Progress Inventory)'],

                // Difference in opening balances (0.28 Cr)
                ['account_id' => '1019', 'debit' => 0.00,        'credit' => 0.28,        'narration' => 'Opening Balance (1-Apr-2023) - Difference in opening balances (Credit)'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2023-24 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202324-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2023-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2023-24-OB',
                    'narration'       => 'Tabasco Hindustan FY 2023-24 — Audited Opening Balances as on 1-Apr-2023',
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

            // 4. Period Transactions for FY 2023-24 (1-Apr-2023 to 31-Mar-2024)
            // Exact Debit = 301,178,034.32 | Exact Credit = 301,178,034.32
            $txEntries = [
                // Loans (Liability) (17,088,316.65 Dr | 15,860,000.65 Cr)
                ['account_id' => '2209', 'debit' => 17088316.65,  'credit' => 9541954.00,   'narration' => 'Secured Loans Transactions (FY 2023-24)'],
                ['account_id' => '2207', 'debit' => 0.00,         'credit' => 6318046.65,   'narration' => 'Unsecured Loans Transactions (FY 2023-24)'],

                // Current Liabilities (100,275,052.49 Dr | 95,326,215.14 Cr)
                ['account_id' => '2029', 'debit' => 10448131.36,  'credit' => 6310849.08,   'narration' => 'Duties & Taxes Transactions (Closing -4,137,282.28) (FY 2023-24)'],
                ['account_id' => '2001', 'debit' => 86405739.13,  'credit' => 86444835.06,  'narration' => 'Sundry Creditors Transactions (FY 2023-24)'],
                ['account_id' => '2030', 'debit' => 22000.00,     'credit' => 8000.00,      'narration' => 'Advertisement Expense Payable Settled (FY 2023-24)'],
                ['account_id' => '2013', 'debit' => 100000.00,    'credit' => 0.00,         'narration' => 'Audit Fee Payable Settled (FY 2023-24)'],
                ['account_id' => '2045', 'debit' => 260534.00,    'credit' => 53572.00,     'narration' => 'CGST Payable Transactions (FY 2023-24)'],
                ['account_id' => '2047', 'debit' => 190000.00,    'credit' => 13435.00,     'narration' => 'Commission Payable Transactions (FY 2023-24)'],
                ['account_id' => '2031', 'debit' => 32331.00,     'credit' => 25606.00,     'narration' => 'Electricity Charge Payable Transactions (Closing -476.00) (FY 2023-24)'],
                ['account_id' => '2042', 'debit' => 350.00,       'credit' => 0.00,         'narration' => 'GST Late Fee Payable Settled (FY 2023-24)'],
                ['account_id' => '2048', 'debit' => 3902.00,      'credit' => 0.00,         'narration' => 'Interest Payable on GST Settled (FY 2023-24)'],
                ['account_id' => '2043', 'debit' => 3500.00,      'credit' => 3500.00,      'narration' => 'Jhancy Settled (FY 2023-24)'],
                ['account_id' => '2032', 'debit' => 121500.00,    'credit' => 143100.00,    'narration' => 'Professional Charge Payable Transactions (FY 2023-24)'],
                ['account_id' => '2012', 'debit' => 108000.00,    'credit' => 108000.00,    'narration' => 'Rent Payable Transactions (FY 2023-24)'],
                ['account_id' => '2011', 'debit' => 558000.00,    'credit' => 556000.00,    'narration' => 'Salary Payable Transactions (FY 2023-24)'],
                ['account_id' => '2046', 'debit' => 260534.00,    'credit' => 53572.00,     'narration' => 'SGST Payable Transactions (FY 2023-24)'],
                ['account_id' => '2023', 'debit' => 1748531.00,   'credit' => 1594746.00,   'narration' => 'TDS Payable Transactions (FY 2023-24)'],
                ['account_id' => '2033', 'debit' => 12000.00,     'credit' => 11000.00,     'narration' => 'Telephone Expense Payable Transactions (Closing -1,000.00) (FY 2023-24)'],

                // Fixed Assets (10,950.00 Dr)
                ['account_id' => '1214', 'debit' => 10950.00,     'credit' => 0.00,         'narration' => 'Fixed Asset - Furniture and Fittings Additions (FY 2023-24)'],

                // Current Assets (90,622,891.16 Dr | 128,775,367.48 Cr)
                ['account_id' => '1002', 'debit' => 415960.00,    'credit' => 411031.01,    'narration' => 'Cash-in-Hand Transactions (FY 2023-24)'],
                ['account_id' => '1001', 'debit' => 87567599.00,  'credit' => 128363691.47, 'narration' => 'Bank Accounts Transactions (FY 2023-24)'],
                ['account_id' => '1060', 'debit' => 0.00,         'credit' => 645.00,       'narration' => 'Electronic Cash Ledger Balance Cleared (FY 2023-24)'],
                ['account_id' => '1056', 'debit' => 1314561.08,   'credit' => 0.00,         'narration' => 'Input CGST Receivable - MKH (2%) Additions (FY 2023-24)'],
                ['account_id' => '1057', 'debit' => 1314561.08,   'credit' => 0.00,         'narration' => 'Input SGST Receivable - MKH (2%) Additions (FY 2023-24)'],
                ['account_id' => '1058', 'debit' => 10210.00,     'credit' => 0.00,         'narration' => 'TCS Receivable Additions (FY 2023-24)'],

                // Direct Incomes (21,429.00 Dr | 61,216,450.92 Cr -> Net 61,195,021.92)
                ['account_id' => '5025', 'debit' => 21429.00,     'credit' => 61216450.92,  'narration' => 'Direct Income - Advance From Clients (Revenue Recognised) (FY 2023-24)'],

                // Direct Expenses (82,089,187.98 Dr -> Gross Loss 20,894,166.06)
                ['account_id' => '4010', 'debit' => 82089187.98,  'credit' => 0.00,         'narration' => 'Direct Expense - Project Expense (Charged to P&L, No Closing WIP) (FY 2023-24)'],

                // Indirect Expenses (11,070,207.04 Dr | 0.13 Cr -> Net Indirect Expense 11,070,206.91; Nett Loss = 31,964,372.97)
                ['account_id' => '4143', 'debit' => 1949484.00,   'credit' => 0.00,         'narration' => 'Indirect Expense - Commission Paid (FY 2023-24)'],
                ['account_id' => '4161', 'debit' => 70903.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - Office and Administration Expenses (FY 2023-24)'],
                ['account_id' => '4133', 'debit' => 648500.00,    'credit' => 0.00,         'narration' => 'Indirect Expense - Professional Charge (FY 2023-24)'],
                ['account_id' => '4105', 'debit' => 608000.00,    'credit' => 0.00,         'narration' => 'Indirect Expense - Salary (FY 2023-24)'],
                ['account_id' => '4101', 'debit' => 8000.00,      'credit' => 0.00,         'narration' => 'Indirect Expense - Advertisement Expense (FY 2023-24)'],
                ['account_id' => '4111', 'debit' => 8630.31,      'credit' => 0.00,         'narration' => 'Indirect Expense - Bank Charge (FY 2023-24)'],
                ['account_id' => '4162', 'debit' => 1281254.00,   'credit' => 0.00,         'narration' => 'Indirect Expense - CGST Paid (FY 2023-24)'],
                ['account_id' => '4125', 'debit' => 235500.00,    'credit' => 0.00,         'narration' => 'Indirect Expense - Donation (FY 2023-24)'],
                ['account_id' => '4104', 'debit' => 25606.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - Electricity Charge (FY 2023-24)'],
                ['account_id' => '4145', 'debit' => 2028732.00,   'credit' => 0.00,         'narration' => 'Indirect Expense - GST (FY 2023-24)'],
                ['account_id' => '4146', 'debit' => 750.00,       'credit' => 0.00,         'narration' => 'Indirect Expense - GST Late Fee (FY 2023-24)'],
                ['account_id' => '4148', 'debit' => 2838.00,      'credit' => 0.00,         'narration' => 'Indirect Expense - Interest on GST (FY 2023-24)'],
                ['account_id' => '4129', 'debit' => 6081.00,      'credit' => 0.00,         'narration' => 'Indirect Expense - Interest on TDS (FY 2023-24)'],
                ['account_id' => '4150', 'debit' => 25004.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - MCA Filing Fee (FY 2023-24)'],
                ['account_id' => '4168', 'debit' => 2592720.00,   'credit' => 0.00,         'narration' => 'Indirect Expense - Permit Renewal Fee (FY 2023-24)'],
                ['account_id' => '4103', 'debit' => 15803.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - Printing & Stationery (FY 2023-24)'],
                ['account_id' => '4106', 'debit' => 108000.00,    'credit' => 0.00,         'narration' => 'Indirect Expense - Rent (FY 2023-24)'],
                ['account_id' => '4119', 'debit' => 15700.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - Repair & Maintenance (FY 2023-24)'],
                ['account_id' => '4160', 'debit' => 4.00,         'credit' => 0.13,         'narration' => 'Indirect Expense - Round Off (FY 2023-24)'],
                ['account_id' => '4166', 'debit' => 1281289.00,   'credit' => 0.00,         'narration' => 'Indirect Expense - SGST Paid (FY 2023-24)'],
                ['account_id' => '4169', 'debit' => 72025.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - SIB Term Loan Insurance (FY 2023-24)'],
                ['account_id' => '4170', 'debit' => 4023.73,      'credit' => 0.00,         'narration' => 'Indirect Expense - Tally Software Services (FY 2023-24)'],
                ['account_id' => '4167', 'debit' => 20000.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - Tax Paid - Appeal (FY 2023-24)'],
                ['account_id' => '4171', 'debit' => 60000.00,     'credit' => 0.00,         'narration' => 'Indirect Expense - TDS Fine Paid (FY 2023-24)'],
                ['account_id' => '4172', 'debit' => 860.00,       'credit' => 0.00,         'narration' => 'Indirect Expense - TDS Paid for Previous Year (FY 2023-24)'],
                ['account_id' => '4122', 'debit' => 500.00,       'credit' => 0.00,         'narration' => 'Indirect Expense - Travelling Expense (FY 2023-24)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2023-24 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202324-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2024-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2023-24',
                    'narration'       => 'Tabasco Hindustan FY 2023-24 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-23 to 31-Mar-24)',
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
