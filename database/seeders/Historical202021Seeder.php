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

class Historical202021Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2020-21 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2020-21 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1018', 'account_name' => 'ADVANCES', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1019', 'account_name' => 'Difference in opening balances', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Opening Rounding Adjustment'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1045', 'account_name' => 'Salim and Associates', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1048', 'account_name' => 'TDS Receivable From MKH', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1052', 'account_name' => 'Jacob and George (Receivable)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2018', 'account_name' => 'Advance From Clients', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2019', 'account_name' => 'Payable Muhammed Rafeeque', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2020', 'account_name' => 'Payable - Suresh', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2035', 'account_name' => 'Interest Payable on Reverse Tax GST', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2020-21 Current Liability'],
                ['account_code' => '2036', 'account_name' => 'Interest Payable on TDS', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2020-21 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2208', 'account_name' => 'Bank OD A/c', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Bank Overdraft Liability'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Secured Loans Liability'],

                // Direct Income (5xxx)
                ['account_code' => '5024', 'account_name' => 'Contract Revenue', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2020-21 Direct Operating Revenue'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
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
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4136', 'account_name' => 'Courier Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4140', 'account_name' => 'Interest & Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4142', 'account_name' => 'Other Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4143', 'account_name' => 'Commission Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4144', 'account_name' => 'Flood Cess', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4146', 'account_name' => 'GST Late Fee Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4147', 'account_name' => 'GST Return Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4153', 'account_name' => 'Stamp Paper Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4158', 'account_name' => 'Interest on Cess', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2020-21 Indirect Expense'],
                ['account_code' => '4159', 'account_name' => 'Service Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2020-21 Indirect Expense'],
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

            // 3. Opening Balances as on 1-Apr-2020 (Balanced: Dr = 140,639,550.16 | Cr = 140,639,550.16)
            $openingEntries = [
                // Capital Account (43,867,800.00 Cr)
                ['account_id' => '3001', 'debit' => 0.00,         'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2020) - Share Capital'],

                // Loans (Liability) (88,640,155.16 Cr)
                ['account_id' => '2208', 'debit' => 0.00,         'credit' => 42753333.00, 'narration' => 'Opening Balance (1-Apr-2020) - Bank OD A/c'],
                ['account_id' => '2209', 'debit' => 0.00,         'credit' => 45886822.16, 'narration' => 'Opening Balance (1-Apr-2020) - Secured Loans'],

                // Current Liabilities (8,131,595.00 Cr)
                ['account_id' => '2017', 'debit' => 0.00,         'credit' => 100000.00,   'narration' => 'Opening Balance (1-Apr-2020) - Provisions'],
                ['account_id' => '2015', 'debit' => 0.00,         'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2020) - C Sharadamma'],
                ['account_id' => '2031', 'debit' => 0.00,         'credit' => 3630.00,     'narration' => 'Opening Balance (1-Apr-2020) - Electricity Charge Payable'],
                ['account_id' => '2035', 'debit' => 0.00,         'credit' => 7664.00,     'narration' => 'Opening Balance (1-Apr-2020) - Interest Payable on Reverse Tax GST'],
                ['account_id' => '2036', 'debit' => 0.00,         'credit' => 10086.00,    'narration' => 'Opening Balance (1-Apr-2020) - Interest Payable on TDS'],
                ['account_id' => '2019', 'debit' => 0.00,         'credit' => 64286.00,    'narration' => 'Opening Balance (1-Apr-2020) - Muhammed Rafeeque - Customer'],
                ['account_id' => '2011', 'debit' => 0.00,         'credit' => 24500.00,    'narration' => 'Opening Balance (1-Apr-2020) - Salary Payable'],
                ['account_id' => '2016', 'debit' => 0.00,         'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2020) - Security Deposit'],
                ['account_id' => '2020', 'debit' => 0.00,         'credit' => 21429.00,    'narration' => 'Opening Balance (1-Apr-2020) - Suresh - Customer'],

                // Fixed Assets (421,701.95 Dr)
                ['account_id' => '1211', 'debit' => 32768.54,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 25953.68,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Computer'],
                ['account_id' => '1213', 'debit' => 54039.92,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 213003.41,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 95936.40,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Plant and Machinery'],

                // Current Assets (132,381,213.16 Dr)
                ['account_id' => '1002', 'debit' => 3785.11,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 92897.71,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Bank Accounts'],
                ['account_id' => '1018', 'debit' => 3000.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Advances'],
                ['account_id' => '1020', 'debit' => 132160164.34, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Closing Stock (WIP Inventory)'],
                ['account_id' => '1032', 'debit' => 1913.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Deferred Tax Asset'],
                ['account_id' => '1052', 'debit' => 12903.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Jacob And George'],
                ['account_id' => '1045', 'debit' => 27000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Salim and Associates'],
                ['account_id' => '1048', 'debit' => 79550.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - TDS Receivable From MKH'],

                // Indirect Expense OB (1,100.00 Dr)
                ['account_id' => '4120', 'debit' => 1100.00,      'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Security Charge'],

                // Difference in opening balances (7,835,535.05 Dr)
                ['account_id' => '1019', 'debit' => 7835535.05,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2020) - Difference in opening balances'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2020-21 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202021-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2020-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2020-21-OB',
                    'narration'       => 'Tabasco Hindustan 2020-21 — Audited Opening Balances as on 1-Apr-2020',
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

            // 4. Period Transactions for FY 2020-21 (1-Apr-2020 to 31-Mar-2021)
            // Exact Debit = 121,204,510.40 | Exact Credit = 121,204,510.40
            $txEntries = [
                // Loans (Liability) (12,375,261.46 Dr | 20,534,202.03 Cr)
                ['account_id' => '2208', 'debit' => 6365000.00,  'credit' => 10580096.34, 'narration' => 'Bank OD A/c Transactions (FY 2020-21)'],
                ['account_id' => '2209', 'debit' => 3623861.46,  'credit' => 4519105.69,  'narration' => 'Secured Loans Transactions (FY 2020-21)'],
                ['account_id' => '2207', 'debit' => 2386400.00,  'credit' => 5435000.00,  'narration' => 'Unsecured Loans Transactions (FY 2020-21)'],

                // Current Liabilities (50,620,475.57 Dr | 32,228,321.50 Cr)
                ['account_id' => '2029', 'debit' => 11577839.00, 'credit' => 11515005.50, 'narration' => 'Duties & Taxes Transactions (FY 2020-21)'],
                ['account_id' => '2017', 'debit' => 59000.00,    'credit' => 100000.00,   'narration' => 'Provisions Transactions (FY 2020-21)'],
                ['account_id' => '2018', 'debit' => 37369111.57, 'credit' => 19431565.00, 'narration' => 'Advance From Clients Transactions (FY 2020-21)'],
                ['account_id' => '2030', 'debit' => 17500.00,    'credit' => 152500.00,   'narration' => 'Advertisement Expense Payable Transactions (FY 2020-21)'],
                ['account_id' => '2031', 'debit' => 18947.00,    'credit' => 18945.00,    'narration' => 'Electricity Charge Payable Transactions (FY 2020-21)'],
                ['account_id' => '2032', 'debit' => 839000.00,   'credit' => 374576.20,   'narration' => 'Professional Charge Payable Transactions (FY 2020-21)'],
                ['account_id' => '2011', 'debit' => 400500.00,   'credit' => 400500.00,   'narration' => 'Salary Payable Transactions (FY 2020-21)'],
                ['account_id' => '2023', 'debit' => 335028.00,   'credit' => 232379.80,   'narration' => 'TDS Payable Transactions (FY 2020-21)'],
                ['account_id' => '2033', 'debit' => 3550.00,     'credit' => 2850.00,     'narration' => 'Telephone Expense Payable Transactions (FY 2020-21)'],

                // Current Assets (31,233,313.50 Dr | 31,072,875.30 Cr)
                ['account_id' => '1002', 'debit' => 192000.00,   'credit' => 195763.22,   'narration' => 'Cash-in-Hand Transactions (FY 2020-21)'],
                ['account_id' => '1001', 'debit' => 30348774.50, 'credit' => 30125573.08, 'narration' => 'Bank Accounts Transactions (FY 2020-21)'],
                ['account_id' => '1052', 'debit' => 692539.00,   'credit' => 751539.00,   'narration' => 'Jacob And George Transactions (Closing -46,097.00) (FY 2020-21)'],

                // Direct Income (37,369,111.57 Cr)
                ['account_id' => '5024', 'debit' => 0.00,        'credit' => 37369111.57, 'narration' => 'Direct Income - Contract Revenue (FY 2020-21)'],

                // Direct Expense (13,505,319.00 Dr -> Gross Profit 23,863,792.57)
                ['account_id' => '4010', 'debit' => 13505319.00, 'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense (Charged to P&L, No Closing WIP) (FY 2020-21)'],

                // Indirect Expenses (13,470,140.87 Dr + 1,100.00 OB = 13,471,240.87; Nett Profit = 10,392,551.70)
                ['account_id' => '4143', 'debit' => 207595.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Commission Paid (FY 2020-21)'],
                ['account_id' => '4140', 'debit' => 9454122.00,  'credit' => 0.00,        'narration' => 'Indirect Expense - Interest & Bank Charge (FY 2020-21)'],
                ['account_id' => '4105', 'debit' => 400500.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2020-21)'],
                ['account_id' => '4101', 'debit' => 402125.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2020-21)'],
                ['account_id' => '4110', 'debit' => 100000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Audit Fee (FY 2020-21)'],
                ['account_id' => '4111', 'debit' => 529767.65,   'credit' => 0.00,        'narration' => 'Indirect Expense - Bank Charge (FY 2020-21)'],
                ['account_id' => '4124', 'debit' => 24500.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Cleaning Charge (FY 2020-21)'],
                ['account_id' => '4136', 'debit' => 12593.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Courier Expense (FY 2020-21)'],
                ['account_id' => '4125', 'debit' => 205620.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2020-21)'],
                ['account_id' => '4104', 'debit' => 18945.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charge (FY 2020-21)'],
                ['account_id' => '4144', 'debit' => 162839.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Flood Cess (FY 2020-21)'],
                ['account_id' => '4146', 'debit' => 48932.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - GST Late Fee Paid (FY 2020-21)'],
                ['account_id' => '4147', 'debit' => 134520.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - GST Return Filing Charge (FY 2020-21)'],
                ['account_id' => '4158', 'debit' => 11220.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Interest on Cess (FY 2020-21)'],
                ['account_id' => '4115', 'debit' => 2240.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Newspaper Expense (FY 2020-21)'],
                ['account_id' => '4116', 'debit' => 30549.23,    'credit' => 0.00,        'narration' => 'Indirect Expense - Office Expense (FY 2020-21)'],
                ['account_id' => '4142', 'debit' => 1501748.00,  'credit' => 0.00,        'narration' => 'Indirect Expense - Other Expense (FY 2020-21)'],
                ['account_id' => '4103', 'debit' => 12479.06,    'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2020-21)'],
                ['account_id' => '4133', 'debit' => 21000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges (FY 2020-21)'],
                ['account_id' => '4106', 'debit' => 99000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2020-21)'],
                ['account_id' => '4119', 'debit' => 55700.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2020-21)'],
                ['account_id' => '4159', 'debit' => 300.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - Service Charge (FY 2020-21)'],
                ['account_id' => '4153', 'debit' => 4700.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Stamp Paper Expense (FY 2020-21)'],
                ['account_id' => '4121', 'debit' => 16335.93,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Expense (FY 2020-21)'],
                ['account_id' => '4122', 'debit' => 11550.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2020-21)'],
                ['account_id' => '4126', 'debit' => 1260.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Water Charge (FY 2020-21)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2020-21 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202021-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2021-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2020-21',
                    'narration'       => 'Tabasco Hindustan 2020-21 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-20 to 31-Mar-21)',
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
