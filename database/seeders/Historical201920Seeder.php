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

class Historical201920Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2019-20 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2019-20 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1218', 'account_name' => 'Printer & Scanner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2019-20 Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1018', 'account_name' => 'ADVANCES', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1019', 'account_name' => 'Difference in opening balances', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Opening Rounding Adjustment'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1043', 'account_name' => 'Rent Deposit', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1045', 'account_name' => 'Salim and Associates', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1048', 'account_name' => 'TDS Receivable From MKH', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1049', 'account_name' => 'Advance to Hari Narayanan', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2019-20 Current Asset'],
                ['account_code' => '1050', 'account_name' => 'CGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2019-20 Current Asset'],
                ['account_code' => '1051', 'account_name' => 'SGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2019-20 Current Asset'],
                ['account_code' => '1052', 'account_name' => 'Jacob and George (Receivable)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2019-20 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2013', 'account_name' => 'Audit Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2018', 'account_name' => 'Advance From Clients', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2019', 'account_name' => 'Payable Muhammed Rafeeque', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2020', 'account_name' => 'Payable - Suresh', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2034', 'account_name' => 'Advance From Client', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2019-20 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2208', 'account_name' => 'Bank OD A/c', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Bank Overdraft Liability'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Secured Loans Liability'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Income (5xxx)
                ['account_code' => '5023', 'account_name' => 'Miscellaneous Income', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2019-20 Indirect Income'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'Newspaper Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4120', 'account_name' => 'Security Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4124', 'account_name' => 'Cleaning Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4126', 'account_name' => 'Water Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4129', 'account_name' => 'Interest on TDS', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4136', 'account_name' => 'Courier Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4140', 'account_name' => 'Interest & Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4143', 'account_name' => 'Commission Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4144', 'account_name' => 'Flood Cess', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4145', 'account_name' => 'GST Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4146', 'account_name' => 'GST Late Fee Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4147', 'account_name' => 'GST Return Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4148', 'account_name' => 'Interest on GST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4149', 'account_name' => 'Legal Charge Appeal Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4150', 'account_name' => 'MCA Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4151', 'account_name' => 'Other Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4152', 'account_name' => 'Reverse Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4153', 'account_name' => 'Stamp Paper Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4154', 'account_name' => 'Professional Charges (Consultancy)', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4155', 'account_name' => 'Repair and Maintenance (Misc)', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4156', 'account_name' => 'TDS Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
                ['account_code' => '4157', 'account_name' => 'TDS Return Filing Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2019-20 Indirect Expense'],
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
                ['account_code' => '2011', 'account_name' => 'Salary Payable', 'account_type' => 'LIABILITY'],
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

            // 3. Opening Balances as on 1-Apr-2019 (Balanced: Dr = 170,341,248.52 | Cr = 170,341,248.52)
            // Net Capital Account = 43,867,800.00 - 28,030,188.71 = 15,837,611.29 Cr
            $openingEntries = [
                // Capital & Reserves & Surplus
                ['account_id' => '3001', 'debit' => 0.00,         'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2019) - Paid Up Share Capital'],
                ['account_id' => '3002', 'debit' => 28030188.71,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Reserves & Surplus (Accumulated Loss)'],

                // Loans (Liability) (118,070,621.62 Cr)
                ['account_id' => '2208', 'debit' => 0.00,         'credit' => 14612525.62, 'narration' => 'Opening Balance (1-Apr-2019) - Bank OD A/c'],
                ['account_id' => '2209', 'debit' => 0.00,         'credit' => 46495566.00, 'narration' => 'Opening Balance (1-Apr-2019) - Secured Loans'],
                ['account_id' => '2207', 'debit' => 0.00,         'credit' => 56962530.00, 'narration' => 'Opening Balance (1-Apr-2019) - Unsecured Loans'],

                // Current Liabilities (8,385,947.24 Cr)
                ['account_id' => '2034', 'debit' => 0.00,         'credit' => 31806.24,    'narration' => 'Opening Balance (1-Apr-2019) - Advance From Client'],
                ['account_id' => '2030', 'debit' => 0.00,         'credit' => 10000.00,    'narration' => 'Opening Balance (1-Apr-2019) - Advertisement Expense Payable'],
                ['account_id' => '2013', 'debit' => 0.00,         'credit' => 100000.00,   'narration' => 'Opening Balance (1-Apr-2019) - Audit Fee Payable'],
                ['account_id' => '2015', 'debit' => 0.00,         'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2019) - C Sharadhamma'],
                ['account_id' => '2019', 'debit' => 0.00,         'credit' => 64286.00,    'narration' => 'Opening Balance (1-Apr-2019) - Mohammed Rafeeque'],
                ['account_id' => '2020', 'debit' => 0.00,         'credit' => 21429.00,    'narration' => 'Opening Balance (1-Apr-2019) - Payable - Suresh'],
                ['account_id' => '2011', 'debit' => 0.00,         'credit' => 78000.00,    'narration' => 'Opening Balance (1-Apr-2019) - Salary Payable'],
                ['account_id' => '2016', 'debit' => 0.00,         'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2019) - Security Deposit'],
                ['account_id' => '2023', 'debit' => 0.00,         'credit' => 180426.00,   'narration' => 'Opening Balance (1-Apr-2019) - TDS Payable'],

                // Fixed Assets (433,450.71 Net Dr; Computer = 16,879.66 Cr)
                ['account_id' => '1211', 'debit' => 36111.27,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 0.00,         'credit' => 16879.66,    'narration' => 'Opening Balance (1-Apr-2019) - Computer (Credit Balance)'],
                ['account_id' => '1213', 'debit' => 59322.98,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 250728.79,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 104167.33,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Plant and Machinery'],

                // Current Assets (141,860,729.42 Dr)
                ['account_id' => '1020', 'debit' => 134928384.71, 'credit' => 0.00,        'narration' => 'Opening Stock (1-Apr-2019) - Work in Progress'],
                ['account_id' => '1002', 'debit' => 3323.76,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 591651.95,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Bank Accounts'],
                ['account_id' => '1049', 'debit' => 3000.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Advance to Hari Narayanan'],
                ['account_id' => '1050', 'debit' => 3099453.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - CGST Credit Ledger'],
                ['account_id' => '1032', 'debit' => 1913.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Deferred Tax Assets'],
                ['account_id' => '1043', 'debit' => 27000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Rent Deposits'],
                ['account_id' => '1045', 'debit' => 27000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Salim and Associates'],
                ['account_id' => '1051', 'debit' => 3099453.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - SGST Credit Ledger'],
                ['account_id' => '1048', 'debit' => 79550.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - TDS Receivable From MKH'],

                // Difference in opening balances (0.02 Dr)
                ['account_id' => '1019', 'debit' => 0.02,         'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2019) - Difference in opening balances'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2019-20 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201920-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2019-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2019-20-OB',
                    'narration'       => 'Tabasco Hindustan 2019-20 — Audited Opening Balances as on 1-Apr-2019',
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

            // 4. Period Transactions for FY 2019-20 (1-Apr-2019 to 31-Mar-2020)
            // Exact Debit = 132,875,729.66 | Exact Credit = 132,875,729.66
            $txEntries = [
                // Loans (Liability) (16,614,031.23 Dr | 42,441,682.77 Cr)
                ['account_id' => '2208', 'debit' => 6744792.00,  'credit' => 34885599.38, 'narration' => 'Bank OD A/c Transactions (FY 2019-20)'],
                ['account_id' => '2209', 'debit' => 5539827.23,  'credit' => 4931083.39,  'narration' => 'Secured Loans Transactions (FY 2019-20)'],
                ['account_id' => '2207', 'debit' => 4329412.00,  'credit' => 2625000.00,  'narration' => 'Unsecured Loans Transactions (FY 2019-20)'],

                // Current Liabilities (8,287,677.00 Dr | 31,723,444.00 Cr)
                ['account_id' => '2029', 'debit' => 5177669.00,  'credit' => 3045040.00,  'narration' => 'Duties & Taxes Transactions (Closing -2,132,629.00) (FY 2019-20)'],
                ['account_id' => '2018', 'debit' => 0.00,        'credit' => 25375333.00, 'narration' => 'Advance From Clients Received (FY 2019-20)'],
                ['account_id' => '2030', 'debit' => 110000.00,   'credit' => 110000.00,   'narration' => 'Advertisement Expense Payable Transactions (FY 2019-20)'],
                ['account_id' => '2013', 'debit' => 100000.00,   'credit' => 0.00,        'narration' => 'Audit Fee Payable Settled (FY 2019-20)'],
                ['account_id' => '2031', 'debit' => 18050.00,    'credit' => 21680.00,    'narration' => 'Electricity Charge Payable Transactions (FY 2019-20)'],
                ['account_id' => '2032', 'debit' => 1422000.00,  'credit' => 1857600.00,  'narration' => 'Professional Charge Payable Transactions (FY 2019-20)'],
                ['account_id' => '2011', 'debit' => 421000.00,   'credit' => 401000.00,   'narration' => 'Salary Payable Transactions (FY 2019-20)'],
                ['account_id' => '2023', 'debit' => 1035106.00,  'credit' => 909939.00,   'narration' => 'TDS Payable Transactions (FY 2019-20)'],
                ['account_id' => '2033', 'debit' => 3852.00,     'credit' => 2852.00,     'narration' => 'Telephone Expense Payable Transactions (Closing -1,000.00) (FY 2019-20)'],

                // Fixed Assets (19,600.00 Dr)
                ['account_id' => '1218', 'debit' => 19600.00,    'credit' => 0.00,        'narration' => 'Fixed Asset - Printer & Scanner Additions (FY 2019-20)'],

                // Current Assets (58,245,769.00 Dr | 58,709,358.89 Cr)
                ['account_id' => '1014', 'debit' => 1500.00,     'credit' => 1500.00,     'narration' => 'Loans & Advances (Asset) Settled (FY 2019-20)'],
                ['account_id' => '1002', 'debit' => 165224.00,   'credit' => 164762.65,   'narration' => 'Cash-in-Hand Transactions (FY 2019-20)'],
                ['account_id' => '1001', 'debit' => 56874805.00, 'credit' => 57373559.24, 'narration' => 'Bank Accounts Transactions (FY 2019-20)'],
                ['account_id' => '1018', 'debit' => 27000.00,    'credit' => 27000.00,    'narration' => 'Advances Settled (FY 2019-20)'],
                ['account_id' => '1052', 'debit' => 1177240.00,  'credit' => 1142537.00,  'narration' => 'Jacob and George (Receivable) Transactions (FY 2019-20)'],

                // Direct Expenses (38,614,599.00 Dr -> Gross Loss 38,614,599.00; Closing WIP stays at Opening Stock 134,928,384.71)
                ['account_id' => '4010', 'debit' => 38614599.00, 'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense (Charged to P&L Gross Loss, No Closing WIP) (FY 2019-20)'],

                // Indirect Incomes (1,224.00 Cr)
                ['account_id' => '5023', 'debit' => 0.00,        'credit' => 1224.00,     'narration' => 'Indirect Income - Miscellaneous Income (FY 2019-20)'],

                // Indirect Expenses (11,094,053.43 Dr | 20.00 Cr -> Net Indirect Expense 11,094,033.43; Nett Loss = 49,707,408.43)
                ['account_id' => '4143', 'debit' => 168520.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Commission Paid (FY 2019-20)'],
                ['account_id' => '4140', 'debit' => 8934846.00,  'credit' => 0.00,        'narration' => 'Indirect Expense - Interest & Bank Charges (FY 2019-20)'],
                ['account_id' => '4133', 'debit' => 237000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges (FY 2019-20)'],
                ['account_id' => '4105', 'debit' => 457000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2019-20)'],
                ['account_id' => '4101', 'debit' => 322075.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2019-20)'],
                ['account_id' => '4111', 'debit' => 37588.78,    'credit' => 18.00,       'narration' => 'Indirect Expense - Bank Charges (FY 2019-20)'],
                ['account_id' => '4124', 'debit' => 23100.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Cleaning Charge (FY 2019-20)'],
                ['account_id' => '4136', 'debit' => 400.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Courier Expense (FY 2019-20)'],
                ['account_id' => '4125', 'debit' => 278250.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2019-20)'],
                ['account_id' => '4104', 'debit' => 21680.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charge (FY 2019-20)'],
                ['account_id' => '4144', 'debit' => 157211.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Flood Cess (FY 2019-20)'],
                ['account_id' => '4145', 'debit' => 5170.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - GST Expense (FY 2019-20)'],
                ['account_id' => '4146', 'debit' => 1700.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - GST Late Fee Paid (FY 2019-20)'],
                ['account_id' => '4147', 'debit' => 15910.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - GST Return Filing Charge (FY 2019-20)'],
                ['account_id' => '4148', 'debit' => 3292.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Interest on GST (FY 2019-20)'],
                ['account_id' => '4129', 'debit' => 91814.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Interest on TDS (FY 2019-20)'],
                ['account_id' => '4149', 'debit' => 75000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Legal Charge Appeal Fee (FY 2019-20)'],
                ['account_id' => '4150', 'debit' => 14400.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - MCA Filing Charge (FY 2019-20)'],
                ['account_id' => '4115', 'debit' => 2530.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Newspaper Expense (FY 2019-20)'],
                ['account_id' => '4116', 'debit' => 8520.54,     'credit' => 0.00,        'narration' => 'Indirect Expense - Office Expense (FY 2019-20)'],
                ['account_id' => '4151', 'debit' => 17000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Other Donation (FY 2019-20)'],
                ['account_id' => '4103', 'debit' => 37391.11,    'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2019-20)'],
                ['account_id' => '4154', 'debit' => 30100.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges Consultancy (FY 2019-20)'],
                ['account_id' => '4106', 'debit' => 108000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2019-20)'],
                ['account_id' => '4155', 'debit' => 550.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Repair and Maintenance Misc (FY 2019-20)'],
                ['account_id' => '4119', 'debit' => 6690.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2019-20)'],
                ['account_id' => '4152', 'debit' => 0.00,        'credit' => 2.00,        'narration' => 'Indirect Expense - Reverse Charge Reversal (-2.00) (FY 2019-20)'],
                ['account_id' => '4120', 'debit' => 1100.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Security Charge (FY 2019-20)'],
                ['account_id' => '4153', 'debit' => 4950.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Stamp Paper Expense (FY 2019-20)'],
                ['account_id' => '4156', 'debit' => 6640.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - TDS Expense (FY 2019-20)'],
                ['account_id' => '4157', 'debit' => 6180.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - TDS Return Filing Fee (FY 2019-20)'],
                ['account_id' => '4121', 'debit' => 15875.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Expense (FY 2019-20)'],
                ['account_id' => '4122', 'debit' => 1400.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2019-20)'],
                ['account_id' => '4126', 'debit' => 2170.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Water Charge (FY 2019-20)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2019-20 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201920-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2020-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2019-20',
                    'narration'       => 'Tabasco Hindustan 2019-20 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-19 to 31-Mar-20)',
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
