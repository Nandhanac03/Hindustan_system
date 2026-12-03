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

class Historical202122Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2021-22 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2021-22 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Air Conditioner', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture and Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1021', 'account_name' => 'Opening Stock (Carried WIP)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Opening Stock Carried on BS'],
                ['account_code' => '1043', 'account_name' => 'Rent Deposit', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1050', 'account_name' => 'CGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1051', 'account_name' => 'SGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1053', 'account_name' => 'Advance Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2021-22 Current Asset'],
                ['account_code' => '1054', 'account_name' => 'Input CGST Taken in FY 2021-22', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2021-22 Current Asset'],
                ['account_code' => '1055', 'account_name' => 'Input SGST Taken in FY 2021-22', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2021-22 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2037', 'account_name' => 'Flood Cess Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Current Liability'],
                ['account_code' => '2038', 'account_name' => 'Jacob and George (Payable)', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Current Liability'],
                ['account_code' => '2039', 'account_name' => 'MKH Infrastructure', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Current Liability'],
                ['account_code' => '2040', 'account_name' => 'Naseej C', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Current Liability'],
                ['account_code' => '2041', 'account_name' => 'NM Saleem - Professional Charges', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Current Liability'],

                // Loans & Non-Current Liabilities (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2208', 'account_name' => 'Bank OD A/c', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Bank Overdraft Liability'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Secured Loans Liability'],
                ['account_code' => '2210', 'account_name' => 'Deferred Tax Liabilities', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2021-22 Non-Current Liability'],

                // Direct & Indirect Income (5xxx)
                ['account_code' => '5025', 'account_name' => 'Advance From Clients (Direct Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2021-22 Direct Operating Revenue'],
                ['account_code' => '5026', 'account_name' => 'Other Income', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2021-22 Indirect Income'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],
                ['account_code' => '4011', 'account_name' => 'Project Expense - MKH Contractor', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2021-22 Direct Expense'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'Newspaper Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4124', 'account_name' => 'Cleaning Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4126', 'account_name' => 'Water Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4136', 'account_name' => 'Courier Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4140', 'account_name' => 'Interest & Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4143', 'account_name' => 'Commission Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4144', 'account_name' => 'Flood Cess', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4146', 'account_name' => 'GST Late Fee Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4150', 'account_name' => 'MCA Filing Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4156', 'account_name' => 'TDS Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct/Indirect Expense'],
                ['account_code' => '4160', 'account_name' => 'Round Off', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2021-22 Indirect Expense Rounding'],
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

            // 3. Opening Balances as on 1-Apr-2021 (Balanced: Dr = 204,505,296.26 | Cr = 204,505,296.26)
            // Net Capital Account = 52,248,653.87 Dr - 43,867,800.00 Cr = 8,380,853.87 Dr
            $openingEntries = [
                // Capital Account (8,380,853.87 Dr Net)
                ['account_id' => '3001', 'debit' => 0.00,         'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2021) - Share Capital'],
                ['account_id' => '3002', 'debit' => 52248653.87,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Reserves and Surplus (Accumulated Loss)'],

                // Loans (Liability) (151,389,331.46 Cr)
                ['account_id' => '2208', 'debit' => 0.00,         'credit' => 38377807.07, 'narration' => 'Opening Balance (1-Apr-2021) - Bank OD A/c'],
                ['account_id' => '2209', 'debit' => 0.00,         'credit' => 55134806.39, 'narration' => 'Opening Balance (1-Apr-2021) - Secured Loans'],
                ['account_id' => '2207', 'debit' => 0.00,         'credit' => 57876718.00, 'narration' => 'Opening Balance (1-Apr-2021) - Unsecured Loans'],

                // Non Current Liabilities (48,468.00 Cr)
                ['account_id' => '2210', 'debit' => 0.00,         'credit' => 48468.00,    'narration' => 'Opening Balance (1-Apr-2021) - Deferred Tax Liabilities'],

                // Current Liabilities (Net 9,170,873.00 Cr)
                ['account_id' => '2017', 'debit' => 0.00,         'credit' => 102550.00,   'narration' => 'Opening Balance (1-Apr-2021) - Provisions'],
                ['account_id' => '2030', 'debit' => 0.00,         'credit' => 35000.00,    'narration' => 'Opening Balance (1-Apr-2021) - Advertisement Expense Payable'],
                ['account_id' => '2015', 'debit' => 0.00,         'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2021) - C Sharadamma'],
                ['account_id' => '2037', 'debit' => 0.00,         'credit' => 56095.00,    'narration' => 'Opening Balance (1-Apr-2021) - Flood Cess Payable'],
                ['account_id' => '2038', 'debit' => 0.00,         'credit' => 28278.00,    'narration' => 'Opening Balance (1-Apr-2021) - Jacob and George'],
                ['account_id' => '2039', 'debit' => 0.00,         'credit' => 979407.00,   'narration' => 'Opening Balance (1-Apr-2021) - MKH Infrastructure'],
                ['account_id' => '2041', 'debit' => 28823.80,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - NM Saleem - Professional Charges (Debit)'],
                ['account_id' => '2011', 'debit' => 0.00,         'credit' => 39000.00,    'narration' => 'Opening Balance (1-Apr-2021) - Salary Payable'],
                ['account_id' => '2016', 'debit' => 0.00,         'credit' => 500000.00,   'narration' => 'Opening Balance (1-Apr-2021) - Security Deposit'],
                ['account_id' => '2023', 'debit' => 0.00,         'credit' => 59366.80,    'narration' => 'Opening Balance (1-Apr-2021) - TDS Payable'],

                // Fixed Assets (387,912.33 Dr)
                ['account_id' => '1211', 'debit' => 29425.81,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 19117.84,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Computer'],
                ['account_id' => '1213', 'debit' => 48756.87,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 202906.36,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 87705.45,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Plant and Machinery'],

                // Current Assets (151,839,906.26 Dr)
                ['account_id' => '1014', 'debit' => 1420293.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 21.89,        'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 316099.13,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Bank Accounts'],
                ['account_id' => '1053', 'debit' => 13266832.32,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Advance Receivable'],
                ['account_id' => '1050', 'debit' => 6519444.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - CGST Credit Ledger Balance'],
                ['account_id' => '1054', 'debit' => 721896.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Input CGST Taken in FY 2021-22'],
                ['account_id' => '1055', 'debit' => 721896.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Input SGST Taken in FY 2021-22'],
                ['account_id' => '1021', 'debit' => 122326980.92, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Opening Stock (Carried WIP)'],
                ['account_id' => '1043', 'debit' => 27000.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - Rent Deposit'],
                ['account_id' => '1051', 'debit' => 6519443.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2021) - SGST Credit Ledger Balance'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2021-22 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202122-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2021-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2021-22-OB',
                    'narration'       => 'Tabasco Hindustan 2021-22 — Audited Opening Balances as on 1-Apr-2021',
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

            // 4. Period Transactions for FY 2021-22 (1-Apr-2021 to 31-Mar-2022)
            // Exact Debit = 115,728,307.59 | Exact Credit = 115,728,307.59
            $txEntries = [
                // Loans (Liability) (15,473,600.30 Dr | 18,686,652.41 Cr)
                ['account_id' => '2208', 'debit' => 8372714.00,  'credit' => 12447548.93, 'narration' => 'Bank OD A/c Transactions (FY 2021-22)'],
                ['account_id' => '2209', 'debit' => 7087886.30,  'credit' => 5192103.48,  'narration' => 'Secured Loans Transactions (FY 2021-22)'],
                ['account_id' => '2207', 'debit' => 13000.00,    'credit' => 1047000.00,  'narration' => 'Unsecured Loans Transactions (FY 2021-22)'],

                // Current Liabilities (26,035,141.80 Dr | 25,470,839.30 Cr)
                ['account_id' => '2029', 'debit' => 3275406.80,  'credit' => 4033545.78,  'narration' => 'Duties & Taxes Transactions (FY 2021-22)'],
                ['account_id' => '2017', 'debit' => 102550.00,   'credit' => 0.00,        'narration' => 'Provisions Settled (FY 2021-22)'],
                ['account_id' => '2001', 'debit' => 4250.00,     'credit' => 4250.00,     'narration' => 'Sundry Creditors Settled (FY 2021-22)'],
                ['account_id' => '2030', 'debit' => 68720.00,    'credit' => 38440.00,    'narration' => 'Advertisement Expense Payable Transactions (FY 2021-22)'],
                ['account_id' => '2031', 'debit' => 13095.00,    'credit' => 19749.00,    'narration' => 'Electricity Charge Payable Transactions (FY 2021-22)'],
                ['account_id' => '2037', 'debit' => 56095.00,    'credit' => 0.00,        'narration' => 'Flood Cess Payable Settled (FY 2021-22)'],
                ['account_id' => '2038', 'debit' => 787587.00,   'credit' => 773738.00,   'narration' => 'Jacob and George Transactions (FY 2021-22)'],
                ['account_id' => '2039', 'debit' => 20808912.00, 'credit' => 19741957.32, 'narration' => 'MKH Infrastructure Transactions (Closing -87,547.68) (FY 2021-22)'],
                ['account_id' => '2040', 'debit' => 38360.00,    'credit' => 38360.00,    'narration' => 'Naseej C Settled (FY 2021-22)'],
                ['account_id' => '2011', 'debit' => 429000.00,   'credit' => 429000.00,   'narration' => 'Salary Payable Transactions (FY 2021-22)'],
                ['account_id' => '2023', 'debit' => 451166.00,   'credit' => 391799.20,   'narration' => 'TDS Payable Transactions (FY 2021-22)'],

                // Current Assets (44,436,625.00 Dr | 37,175,519.72 Cr)
                ['account_id' => '1014', 'debit' => 1404093.00,  'credit' => 0.00,        'narration' => 'Loans & Advances (Asset) Additions (FY 2021-22)'],
                ['account_id' => '1002', 'debit' => 169000.00,   'credit' => 168207.00,   'narration' => 'Cash-in-Hand Transactions (FY 2021-22)'],
                ['account_id' => '1001', 'debit' => 42863532.00, 'credit' => 37007312.72, 'narration' => 'Bank Accounts Transactions (FY 2021-22)'],

                // Direct Incomes (800,000.00 Dr | 33,612,986.22 Cr -> Net 32,812,986.22)
                ['account_id' => '5025', 'debit' => 800000.00,   'credit' => 33612986.22, 'narration' => 'Direct Income - Advance From Clients (Revenue Recognised) (FY 2021-22)'],

                // Direct Expenses (17,589,918.20 Dr -> Gross Profit 15,223,068.02)
                ['account_id' => '4010', 'debit' => 228000.00,   'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense (Charged to P&L, No Closing WIP) (FY 2021-22)'],
                ['account_id' => '4011', 'debit' => 17317507.00, 'credit' => 0.00,        'narration' => 'Direct Expense - Project Expense - MKH Contractor (FY 2021-22)'],
                ['account_id' => '4156', 'debit' => 44411.20,    'credit' => 0.00,        'narration' => 'Direct Expense - TDS Expense (FY 2021-22)'],

                // Indirect Incomes (692,700.12 Cr)
                ['account_id' => '5026', 'debit' => 0.00,        'credit' => 692700.12,   'narration' => 'Indirect Income - Other Income (FY 2021-22)'],

                // Indirect Expenses (11,393,022.29 Dr | 89,609.82 Cr -> Net Indirect Expense 11,303,412.47; Nett Profit = 4,612,355.67)
                ['account_id' => '4143', 'debit' => 287459.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Commission Paid (FY 2021-22)'],
                ['account_id' => '4140', 'debit' => 9684106.00,  'credit' => 89599.00,    'narration' => 'Indirect Expense - Interest & Bank Charge (FY 2021-22)'],
                ['account_id' => '4133', 'debit' => 120760.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charges (FY 2021-22)'],
                ['account_id' => '4105', 'debit' => 482868.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2021-22)'],
                ['account_id' => '4101', 'debit' => 170750.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2021-22)'],
                ['account_id' => '4111', 'debit' => 147280.59,   'credit' => 0.00,        'narration' => 'Indirect Expense - Bank Charge (FY 2021-22)'],
                ['account_id' => '4124', 'debit' => 30000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Cleaning Charge (FY 2021-22)'],
                ['account_id' => '4136', 'debit' => 14062.30,    'credit' => 0.00,        'narration' => 'Indirect Expense - Courier Expense (FY 2021-22)'],
                ['account_id' => '4125', 'debit' => 125200.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2021-22)'],
                ['account_id' => '4104', 'debit' => 29389.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charge (FY 2021-22)'],
                ['account_id' => '4144', 'debit' => 89391.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Flood Cess (FY 2021-22)'],
                ['account_id' => '4146', 'debit' => 2050.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - GST Late Fee (FY 2021-22)'],
                ['account_id' => '4150', 'debit' => 30900.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - MCA Filing Fee (FY 2021-22)'],
                ['account_id' => '4115', 'debit' => 2141.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Newspaper Expense (FY 2021-22)'],
                ['account_id' => '4116', 'debit' => 11431.70,    'credit' => 0.00,        'narration' => 'Indirect Expense - Office Expense (FY 2021-22)'],
                ['account_id' => '4103', 'debit' => 13348.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2021-22)'],
                ['account_id' => '4106', 'debit' => 108000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2021-22)'],
                ['account_id' => '4119', 'debit' => 25201.69,    'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2021-22)'],
                ['account_id' => '4160', 'debit' => 0.01,        'credit' => 10.82,       'narration' => 'Indirect Expense - Round Off (FY 2021-22)'],
                ['account_id' => '4121', 'debit' => 13724.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Telephone Expense (FY 2021-22)'],
                ['account_id' => '4122', 'debit' => 3490.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2021-22)'],
                ['account_id' => '4126', 'debit' => 1470.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Water Charge (FY 2021-22)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2021-22 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202122-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2022-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2021-22',
                    'narration'       => 'Tabasco Hindustan 2021-22 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-21 to 31-Mar-22)',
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
