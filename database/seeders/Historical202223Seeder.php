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

class Historical202223Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2022-23 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2022-23 exist (Read-Only).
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
                ['account_code' => '1056', 'account_name' => 'Input CGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2022-23 Current Asset'],
                ['account_code' => '1057', 'account_name' => 'Input SGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2022-23 Current Asset'],
                ['account_code' => '1058', 'account_name' => 'TCS Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2022-23 Current Asset'],
                ['account_code' => '1059', 'account_name' => 'TDS Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2022-23 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2042', 'account_name' => 'GST Late Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2022-23 Current Liability'],
                ['account_code' => '2043', 'account_name' => 'Jhancy', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2022-23 Current Liability'],
                ['account_code' => '2044', 'account_name' => 'Vineesh', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2022-23 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2208', 'account_name' => 'Bank OD A/c', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Bank Overdraft Liability'],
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
                ['account_code' => '4150', 'account_name' => 'MCA Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4160', 'account_name' => 'Round Off', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense Rounding'],
                ['account_code' => '4161', 'account_name' => 'Office and Administration Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4162', 'account_name' => 'CGST Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4163', 'account_name' => 'GST Paid - GST Audit', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4164', 'account_name' => 'Ineligible CGST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4165', 'account_name' => 'Ineligible SGST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4166', 'account_name' => 'SGST Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
                ['account_code' => '4167', 'account_name' => 'Tax Paid - Appeal', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2022-23 Indirect Expense'],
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

            // 3. Opening Balances as on 1-Apr-2022 (Balanced: Dr = 207,422,146.60 | Cr = 207,422,146.60)
            // Net Capital Account = 73,816,585.77 Dr - 43,867,800.00 Cr = 29,948,785.77 Dr
            $openingEntries = [
                // Capital Account (29,948,785.77 Dr Net)
                ['account_id' => '3001', 'debit' => 0.00,         'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2022) - Paid Up Share Capital'],
                ['account_id' => '3002', 'debit' => 73816585.77,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Reserves and Surplus (Accumulated Loss)'],

                // Loans (Liability) (154,602,265.57 Cr)
                ['account_id' => '2208', 'debit' => 0.00,         'credit' => 42452642.00, 'narration' => 'Opening Balance (1-Apr-2022) - Bank OD A/c'],
                ['account_id' => '2209', 'debit' => 0.00,         'credit' => 53238905.57, 'narration' => 'Opening Balance (1-Apr-2022) - Secured Loans'],
                ['account_id' => '2207', 'debit' => 0.00,         'credit' => 58910718.00, 'narration' => 'Opening Balance (1-Apr-2022) - Unsecured Loans'],

                // Current Liabilities (Net -5,881,445.00 Cr => +5,881,445.00 Dr due to Duties & Taxes 13,620,752.00 Dr)
                ['account_id' => '2029', 'debit' => 13620752.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Duties & Taxes (Debit)'],
                ['account_id' => '2017', 'debit' => 0.00,         'credit' => 100000.00,   'narration' => 'Opening Balance (1-Apr-2022) - Provisions'],
                ['account_id' => '2001', 'debit' => 0.00,         'credit' => 7574683.00,  'narration' => 'Opening Balance (1-Apr-2022) - Sundry Creditors'],
                ['account_id' => '2030', 'debit' => 0.00,         'credit' => 18720.00,    'narration' => 'Opening Balance (1-Apr-2022) - Advertisement Expense Payable'],
                ['account_id' => '2031', 'debit' => 0.00,         'credit' => 6654.00,     'narration' => 'Opening Balance (1-Apr-2022) - Electricity Charge Payable'],
                ['account_id' => '2042', 'debit' => 0.00,         'credit' => 250.00,      'narration' => 'Opening Balance (1-Apr-2022) - GST Late Fee Payable'],
                ['account_id' => '2011', 'debit' => 0.00,         'credit' => 39000.00,    'narration' => 'Opening Balance (1-Apr-2022) - Salary Payable'],

                // Fixed Assets (323,580.08 Dr)
                ['account_id' => '1211', 'debit' => 26083.08,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 12281.98,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Computer'],
                ['account_id' => '1213', 'debit' => 43473.82,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 162266.70,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 79474.50,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Plant and Machinery'],

                // Current Assets (118,448,455.49 Dr Net; Advance Receivable = 1,212,773.26 Cr)
                ['account_id' => '1014', 'debit' => 27000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 214.89,       'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 6172318.41,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Bank Accounts'],
                ['account_id' => '1053', 'debit' => 0.00,         'credit' => 1212773.26,  'narration' => 'Opening Balance (1-Apr-2022) - Advance Receivable (Credit)'],
                ['account_id' => '1032', 'debit' => 34150.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - Deferred Tax Asset'],
                ['account_id' => '1020', 'debit' => 113427545.45, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2022) - WIP (Work In Progress Inventory)'],

                // Difference in opening balances (0.77 Cr)
                ['account_id' => '1019', 'debit' => 0.00,         'credit' => 0.77,        'narration' => 'Opening Balance (1-Apr-2022) - Difference in opening balances (Credit)'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2022-23 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202223-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2022-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2022-23-OB',
                    'narration'       => 'Tabasco Hindustan FY 2022-23 — Audited Opening Balances as on 1-Apr-2022',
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

            // 4. Period Transactions for FY 2022-23 (1-Apr-2022 to 31-Mar-2023)
            // Exact Debit = 279,533,583.91 | Exact Credit = 279,533,583.91
            $txEntries = [
                // Loans (Liability) (63,419,359.11 Dr | 55,738,076.10 Cr)
                ['account_id' => '2208', 'debit' => 45171193.00,  'credit' => 2718551.00,  'narration' => 'Bank OD A/c Transactions (Closing 0.00) (FY 2022-23)'],
                ['account_id' => '2209', 'debit' => 14758163.11,  'credit' => 50523671.48, 'narration' => 'Secured Loans Transactions (FY 2022-23)'],
                ['account_id' => '2207', 'debit' => 3490003.00,   'credit' => 2495853.62,  'narration' => 'Unsecured Loans Transactions (FY 2022-23)'],

                // Current Liabilities (44,840,511.60 Dr | 65,666,914.80 Cr)
                ['account_id' => '2029', 'debit' => 4752037.60,   'credit' => 23152685.00, 'narration' => 'Duties & Taxes Transactions (FY 2022-23)'],
                ['account_id' => '2017', 'debit' => 125000.00,    'credit' => 0.00,        'narration' => 'Provisions Settled (Closing -25,000.00) (FY 2022-23)'],
                ['account_id' => '2001', 'debit' => 37927187.00,  'credit' => 40397209.13, 'narration' => 'Sundry Creditors Transactions (FY 2022-23)'],
                ['account_id' => '2030', 'debit' => 231600.00,    'credit' => 226880.00,   'narration' => 'Advertisement Expense Payable Transactions (FY 2022-23)'],
                ['account_id' => '2031', 'debit' => 43698.00,     'credit' => 43293.00,    'narration' => 'Electricity Charge Payable Transactions (FY 2022-23)'],
                ['account_id' => '2042', 'debit' => 250.00,       'credit' => 0.00,        'narration' => 'GST Late Fee Payable Settled (FY 2022-23)'],
                ['account_id' => '2043', 'debit' => 10850.00,     'credit' => 10850.00,    'narration' => 'Jhancy Transactions Settled (FY 2022-23)'],
                ['account_id' => '2032', 'debit' => 367015.00,    'credit' => 345415.00,   'narration' => 'Professional Charge Payable Transactions (Closing -21,600.00) (FY 2022-23)'],
                ['account_id' => '2012', 'debit' => 108000.00,    'credit' => 117000.00,   'narration' => 'Rent Payable Transactions (FY 2022-23)'],
                ['account_id' => '2011', 'debit' => 539500.00,    'credit' => 548000.00,   'narration' => 'Salary Payable Transactions (FY 2022-23)'],
                ['account_id' => '2023', 'debit' => 705374.00,    'credit' => 795582.67,   'narration' => 'TDS Payable Transactions (FY 2022-23)'],
                ['account_id' => '2033', 'debit' => 12000.00,     'credit' => 12000.00,    'narration' => 'Telephone Expense Payable Settled (FY 2022-23)'],
                ['account_id' => '2044', 'debit' => 18000.00,     'credit' => 18000.00,    'narration' => 'Vineesh Transactions Settled (FY 2022-23)'],

                // Current Assets (104,380,949.24 Dr | 67,244,907.01 Cr)
                ['account_id' => '1014', 'debit' => 200000.00,    'credit' => 0.00,        'narration' => 'Loans & Advances (Asset) Additions (FY 2022-23)'],
                ['account_id' => '1002', 'debit' => 883850.00,    'credit' => 883917.00,   'narration' => 'Cash-in-Hand Transactions (FY 2022-23)'],
                ['account_id' => '1001', 'debit' => 101946638.00, 'credit' => 66360990.01, 'narration' => 'Bank Accounts Transactions (FY 2022-23)'],
                ['account_id' => '1056', 'debit' => 666123.12,    'credit' => 0.00,        'narration' => 'Input CGST Receivable - MKH (2%) (FY 2022-23)'],
                ['account_id' => '1057', 'debit' => 666123.12,    'credit' => 0.00,        'narration' => 'Input SGST Receivable - MKH (2%) (FY 2022-23)'],
                ['account_id' => '1058', 'debit' => 13613.00,     'credit' => 0.00,        'narration' => 'TCS Receivable (FY 2022-23)'],
                ['account_id' => '1059', 'debit' => 4602.00,      'credit' => 0.00,        'narration' => 'TDS Receivable (FY 2022-23)'],

                // Direct Incomes (678,571.00 Dr | 90,883,682.00 Cr -> Net 90,205,111.00)
                ['account_id' => '5025', 'debit' => 678571.00,    'credit' => 90883682.00, 'narration' => 'Direct Income - Advance From Clients (Revenue Recognised) (FY 2022-23)'],

                // Direct Expenses (43,337,227.51 Dr | 1.00 Cr -> Net 43,337,226.51; Gross Profit = 46,867,884.49)
                ['account_id' => '4010', 'debit' => 43337227.51,  'credit' => 1.00,        'narration' => 'Direct Expense - Project Expense (Charged to P&L, No Closing WIP) (FY 2022-23)'],

                // Indirect Expenses (22,876,965.45 Dr | 3.00 Cr -> Net 22,876,962.45; Nett Profit = 23,990,922.04)
                ['account_id' => '4143', 'debit' => 2230944.47,   'credit' => 0.00,        'narration' => 'Indirect Expense - Commission Paid (FY 2022-23)'],
                ['account_id' => '4161', 'debit' => 76575.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Office and Administration Expenses (FY 2022-23)'],
                ['account_id' => '4133', 'debit' => 120000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charge (FY 2022-23)'],
                ['account_id' => '4105', 'debit' => 584000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2022-23)'],
                ['account_id' => '4101', 'debit' => 224000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2022-23)'],
                ['account_id' => '4111', 'debit' => 387855.49,    'credit' => 3.00,        'narration' => 'Indirect Expense - Bank Charge (FY 2022-23)'],
                ['account_id' => '4162', 'debit' => 78052.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - CGST Paid (FY 2022-23)'],
                ['account_id' => '4125', 'debit' => 264200.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2022-23)'],
                ['account_id' => '4104', 'debit' => 43293.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charge (FY 2022-23)'],
                ['account_id' => '4145', 'debit' => 4419870.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - GST (FY 2022-23)'],
                ['account_id' => '4146', 'debit' => 1050.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - GST Late Fee (FY 2022-23)'],
                ['account_id' => '4163', 'debit' => 12368870.00,  'credit' => 0.00,        'narration' => 'Indirect Expense - GST Paid - GST Audit (FY 2022-23)'],
                ['account_id' => '4164', 'debit' => 582659.50,    'credit' => 0.00,        'narration' => 'Indirect Expense - Ineligible CGST (FY 2022-23)'],
                ['account_id' => '4165', 'debit' => 582659.50,    'credit' => 0.00,        'narration' => 'Indirect Expense - Ineligible SGST (FY 2022-23)'],
                ['account_id' => '4129', 'debit' => 18063.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Interest on TDS (FY 2022-23)'],
                ['account_id' => '4150', 'debit' => 14904.13,     'credit' => 0.00,        'narration' => 'Indirect Expense - MCA Filing Fee (FY 2022-23)'],
                ['account_id' => '4103', 'debit' => 16632.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2022-23)'],
                ['account_id' => '4106', 'debit' => 117000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2022-23)'],
                ['account_id' => '4119', 'debit' => 8320.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Repair & Maintenance (FY 2022-23)'],
                ['account_id' => '4160', 'debit' => 0.36,         'credit' => 0.00,        'narration' => 'Indirect Expense - Round Off (FY 2022-23)'],
                ['account_id' => '4166', 'debit' => 78052.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - SGST Paid (FY 2022-23)'],
                ['account_id' => '4167', 'debit' => 652425.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Tax Paid - Appeal (FY 2022-23)'],
                ['account_id' => '4122', 'debit' => 7540.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2022-23)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2022-23 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202223-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2023-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2022-23',
                    'narration'       => 'Tabasco Hindustan FY 2022-23 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-22 to 31-Mar-23)',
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
