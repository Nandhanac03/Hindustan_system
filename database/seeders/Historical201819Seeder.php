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

class Historical201819Seeder extends Seeder
{
    /**
     * Seed Tabasco FY 2018-19 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2018-19 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1018', 'account_name' => 'Advances', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1021', 'account_name' => 'Opening Stock (Carried WIP)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Opening Stock Carried on BS'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1041', 'account_name' => 'Govardhan Group - Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1042', 'account_name' => 'Ramya - Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1043', 'account_name' => 'Rent Deposit', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1044', 'account_name' => 'Reshma Gst Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1045', 'account_name' => 'Salim and Associates', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1046', 'account_name' => 'Shivasankaran Nair-Gst Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1047', 'account_name' => 'Advance to N M Salim', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2018-19 Current Asset'],
                ['account_code' => '1048', 'account_name' => 'TDS Receivable From MKH', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2018-19 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2018', 'account_name' => 'Advance From Clients', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2019', 'account_name' => 'Payable Muhammed Rafeeque', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2020', 'account_name' => 'Payable - Suresh', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2208', 'account_name' => 'Bank OD A/c', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Bank Overdraft Liability'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2018-19 Secured Loans Liability'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4140', 'account_name' => 'Interest & Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2018-19 Indirect Expense'],
                ['account_code' => '4141', 'account_name' => 'Late Fee and Interest', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2018-19 Indirect Expense'],
                ['account_code' => '4142', 'account_name' => 'Other Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2018-19 Indirect Expense'],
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
                ['account_code' => '2001', 'account_name' => 'Sundry Creditors (Material & Service Vendors)', 'account_type' => 'LIABILITY'],
                ['account_code' => '2011', 'account_name' => 'Salary Payable', 'account_type' => 'LIABILITY'],
                ['account_code' => '2023', 'account_name' => 'TDS Payable (Sec 194I)', 'account_type' => 'LIABILITY'],
                ['account_code' => '3001', 'account_name' => 'Share Capital', 'account_type' => 'EQUITY'],
                ['account_code' => '3002', 'account_name' => 'Reserves & Surplus', 'account_type' => 'EQUITY'],
                ['account_code' => '4101', 'account_name' => 'Marketing & Advertising Expenses', 'account_type' => 'EXPENSE'],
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

            // 3. Opening Balances as on 1-Apr-2018 (Balanced: Dr = 130,857,761.00 | Cr = 130,857,761.00)
            // Net Capital Account = 43,867,800.00 - 7,455,727.04 = 36,412,072.96 Cr
            $openingEntries = [
                // Capital & Reserves & Surplus
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2018) - Share Capital'],
                ['account_id' => '3002', 'debit' => 7455727.04,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Reserves & Surplus (Accumulated Loss)'],

                // Loans (Liability) (56,362,530.00 Cr)
                ['account_id' => '2207', 'debit' => 0.00,        'credit' => 56362530.00, 'narration' => 'Opening Balance (1-Apr-2018) - Unsecured Loans'],

                // Current Liabilities (30,627,431.00 Cr)
                ['account_id' => '2029', 'debit' => 0.00,        'credit' => 2185336.00,  'narration' => 'Opening Balance (1-Apr-2018) - Duties & Taxes'],
                ['account_id' => '2017', 'debit' => 0.00,        'credit' => 60000.00,    'narration' => 'Opening Balance (1-Apr-2018) - Provisions'],
                ['account_id' => '2018', 'debit' => 0.00,        'credit' => 20237880.00, 'narration' => 'Opening Balance (1-Apr-2018) - Advance From Clients'],
                ['account_id' => '2015', 'debit' => 0.00,        'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2018) - C Sharadamma'],
                ['account_id' => '2019', 'debit' => 0.00,        'credit' => 64286.00,    'narration' => 'Opening Balance (1-Apr-2018) - Muhammed Rafeeque - Customer'],
                ['account_id' => '2016', 'debit' => 0.00,        'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2018) - Security Deposit'],
                ['account_id' => '2020', 'debit' => 0.00,        'credit' => 21429.00,    'narration' => 'Opening Balance (1-Apr-2018) - Suresh - Customer'],
                ['account_id' => '2023', 'debit' => 0.00,        'credit' => 158500.00,   'narration' => 'Opening Balance (1-Apr-2018) - TDS Payable'],

                // Fixed Assets (585,204.51 Dr)
                ['account_id' => '1211', 'debit' => 40747.27,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 73370.34,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Computer'],
                ['account_id' => '1213', 'debit' => 66070.14,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 300566.01,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 104450.75,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Plant and Machinery'],

                // Current Assets (122,816,829.45 Dr)
                ['account_id' => '1014', 'debit' => 22848000.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 3977.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Cash-in-hand'],
                ['account_id' => '1001', 'debit' => 1490263.45,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Bank Accounts'],
                ['account_id' => '1018', 'debit' => 3000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Advances'],
                ['account_id' => '1032', 'debit' => 1913.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Defered Tax Asset'],
                ['account_id' => '1041', 'debit' => 1320000.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Gst Receivable - Govardhan Group'],
                ['account_id' => '1042', 'debit' => 62780.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Gst Receivable - Ramya'],
                ['account_id' => '1044', 'debit' => 52520.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Gst Receivable - Reshma'],
                ['account_id' => '1046', 'debit' => 117572.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Gst Receivable - Shivashankaran'],
                ['account_id' => '1021', 'debit' => 96862804.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Opening Stock (Carried WIP)'],
                ['account_id' => '1043', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Rent Deposit'],
                ['account_id' => '1045', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2018) - Salim and Associates'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2018-19 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201819-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2018-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2018-19-OB',
                    'narration'       => 'Tabasco Hindustan Infra Developers Pvt Ltd FY 2018-19 — Audited Opening Balances as on 1-Apr-2018',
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

            // 4. Period Transactions for FY 2018-19 (1-Apr-2018 to 31-Mar-2019)
            // Exact Debit = 256,957,908.56 | Exact Credit = 256,957,908.56
            $txEntries = [
                // Loans (Liability) (62,087,555.00 Dr | 123,795,646.62 Cr)
                ['account_id' => '2208', 'debit' => 56592000.00, 'credit' => 71204525.62, 'narration' => 'Bank OD A/c Transactions (FY 2018-19)'],
                ['account_id' => '2209', 'debit' => 4495555.00,  'credit' => 50991121.00, 'narration' => 'Secured Loans Transactions (FY 2018-19)'],
                ['account_id' => '2207', 'debit' => 1000000.00,  'credit' => 1600000.00,  'narration' => 'Unsecured Loans Transactions (FY 2018-19)'],

                // Current Liabilities (24,824,797.20 Dr | 36,938,859.20 Cr)
                ['account_id' => '2029', 'debit' => 21847980.00, 'credit' => 13423238.00, 'narration' => 'Duties & Taxes Transactions (Closing -6,239,406.00) (FY 2018-19)'],
                ['account_id' => '2017', 'debit' => 60000.00,    'credit' => 0.00,        'narration' => 'Provisions Settled (FY 2018-19)'],
                ['account_id' => '2001', 'debit' => 25000.00,    'credit' => 25000.00,    'narration' => 'Sundry Creditors Settled (FY 2018-19)'],
                ['account_id' => '2018', 'debit' => 0.00,        'credit' => 20488878.00, 'narration' => 'Advance From Clients Received (FY 2018-19)'],
                ['account_id' => '2030', 'debit' => 120000.00,   'credit' => 130000.00,   'narration' => 'Advertisement Expense Payable Transactions (FY 2018-19)'],
                ['account_id' => '2031', 'debit' => 16546.00,    'credit' => 16546.00,    'narration' => 'Electricity Charge Payable Settled (FY 2018-19)'],
                ['account_id' => '2032', 'debit' => 918000.00,   'credit' => 918000.00,   'narration' => 'Professional Charges Payable Settled (FY 2018-19)'],
                ['account_id' => '2011', 'debit' => 419600.00,   'credit' => 497600.00,   'narration' => 'Salary Payable Transactions (FY 2018-19)'],
                ['account_id' => '2023', 'debit' => 1413392.00,  'credit' => 1435318.00,  'narration' => 'TDS Payable Transactions (FY 2018-19)'],
                ['account_id' => '2033', 'debit' => 4279.20,     'credit' => 4279.20,     'narration' => 'Telephone Expense Payable Settled (FY 2018-19)'],

                // Fixed Assets (18,310.00 Dr)
                ['account_id' => '1214', 'debit' => 9500.00,     'credit' => 0.00,        'narration' => 'Fixed Asset - Furniture and Fittings Additions (FY 2018-19)'],
                ['account_id' => '1217', 'debit' => 8810.00,     'credit' => 0.00,        'narration' => 'Fixed Asset - Plant and Machinery Additions (FY 2018-19)'],

                // Current Assets (160,308,195.00 Dr | 96,214,902.74 Cr)
                ['account_id' => '1014', 'debit' => 66765879.00, 'credit' => 300000.00,   'narration' => 'Loans & Advances (Asset) Transactions (FY 2018-19)'],
                ['account_id' => '1002', 'debit' => 430500.00,   'credit' => 431153.24,   'narration' => 'Cash-in-hand Transactions (FY 2018-19)'],
                ['account_id' => '1001', 'debit' => 92883266.00, 'credit' => 93781877.50, 'narration' => 'Bank Accounts Transactions (FY 2018-19)'],
                ['account_id' => '1018', 'debit' => 49000.00,    'credit' => 49000.00,    'narration' => 'Advances Transactions (FY 2018-19)'],
                ['account_id' => '1047', 'debit' => 100000.00,   'credit' => 100000.00,   'narration' => 'Advance to N M Salim Cleared (FY 2018-19)'],
                ['account_id' => '1041', 'debit' => 0.00,        'credit' => 1320000.00,  'narration' => 'Gst Receivable - Govardhan Group Cleared (FY 2018-19)'],
                ['account_id' => '1042', 'debit' => 0.00,        'credit' => 62780.00,    'narration' => 'Gst Receivable - Ramya Cleared (FY 2018-19)'],
                ['account_id' => '1044', 'debit' => 0.00,        'credit' => 52520.00,    'narration' => 'Gst Receivable - Reshma Cleared (FY 2018-19)'],
                ['account_id' => '1046', 'debit' => 0.00,        'credit' => 117572.00,   'narration' => 'Gst Receivable - Shivashankaran Cleared (FY 2018-19)'],
                ['account_id' => '1048', 'debit' => 79550.00,    'credit' => 0.00,        'narration' => 'TDS Receivable From MKH (FY 2018-19)'],

                // Direct Expenses (3,272,318.00 Dr | 5,500.00 Cr -> Net Gross Loss 3,266,818.00, No Closing WIP)
                ['account_id' => '4010', 'debit' => 3272318.00,  'credit' => 5500.00,     'narration' => 'Direct Expense - Project Expense (Charged to P&L Gross Loss, No Closing WIP) (FY 2018-19)'],

                // Indirect Expenses (6,446,733.36 Dr | 3,000.00 Cr -> Net Indirect Expense 6,443,733.36; Nett Loss = 9,710,551.36)
                ['account_id' => '4125', 'debit' => 308750.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2018-19)'],
                ['account_id' => '4140', 'debit' => 4310281.12,  'credit' => 3000.00,     'narration' => 'Indirect Expense - Interest & Bank Charges (FY 2018-19)'],
                ['account_id' => '4141', 'debit' => 276314.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Late Fee and Interest (FY 2018-19)'],
                ['account_id' => '4142', 'debit' => 83068.03,    'credit' => 0.00,        'narration' => 'Indirect Expense - Other Expenses (FY 2018-19)'],
                ['account_id' => '4133', 'debit' => 314005.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges (FY 2018-19)'],
                ['account_id' => '4119', 'debit' => 17350.01,    'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2018-19)'],
                ['account_id' => '4105', 'debit' => 626700.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2018-19)'],
                ['account_id' => '4101', 'debit' => 368000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2018-19)'],
                ['account_id' => '4104', 'debit' => 16546.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charges (FY 2018-19)'],
                ['account_id' => '4106', 'debit' => 108000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2018-19)'],
                ['account_id' => '4121', 'debit' => 17719.20,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Expense (FY 2018-19)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2018-19 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201819-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2019-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2018-19',
                    'narration'       => 'Tabasco Hindustan Infra Developers Pvt Ltd FY 2018-19 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-18 to 31-Mar-19)',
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
