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

class Historical202425Seeder extends Seeder
{
    /**
     * Seed Tabasco Hindustan FY 2024-25 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2024-25 exist (Read-Only).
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
                ['account_code' => '1050', 'account_name' => 'CGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1051', 'account_name' => 'SGST Credit Ledger', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1053', 'account_name' => 'Advance Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1056', 'account_name' => 'Input CGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1057', 'account_name' => 'Input SGST Receivable - MKH (2%)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1059', 'account_name' => 'TDS Receivable', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1060', 'account_name' => 'Electronic Cash Ledger Balance', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1061', 'account_name' => 'IGST Credit Ledger Balance', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2024-25 Current Asset'],
                ['account_code' => '1062', 'account_name' => 'Income Tax Appeal Deposit', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2024-25 Current Asset'],
                ['account_code' => '1063', 'account_name' => 'Jancy (Receivable)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2024-25 Current Asset'],
                ['account_code' => '1064', 'account_name' => 'TDS Credit to Be Taken in FY 25-26', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2024-25 Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2017', 'account_name' => 'Provisions', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2029', 'account_name' => 'Duties & Taxes', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2030', 'account_name' => 'Advertisement Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2031', 'account_name' => 'Electricity Charge Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2032', 'account_name' => 'Professional Charges Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2033', 'account_name' => 'Telephone Expense Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2042', 'account_name' => 'GST Late Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2045', 'account_name' => 'CGST Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2046', 'account_name' => 'SGST Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2049', 'account_name' => 'CGST ITC to Be Reversed in 25-26', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],
                ['account_code' => '2050', 'account_name' => 'Deposit Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],
                ['account_code' => '2051', 'account_name' => 'GST Interest Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],
                ['account_code' => '2052', 'account_name' => 'RCM Payable - CGST', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],
                ['account_code' => '2053', 'account_name' => 'RCM Payable - SGST', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],
                ['account_code' => '2054', 'account_name' => 'SGST ITC to Be Reversed in FY 25-26', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2024-25 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2207', 'account_name' => 'Unsecured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loans'],
                ['account_code' => '2209', 'account_name' => 'Secured Loans', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Secured Loans Liability'],

                // Direct & Indirect Income (5xxx)
                ['account_code' => '5025', 'account_name' => 'Advance From Clients (Direct Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco Historical Direct Operating Revenue'],
                ['account_code' => '5027', 'account_name' => 'Output Tax Collected', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2024-25 Indirect Income'],
                ['account_code' => '5028', 'account_name' => 'CGST ITC Reversed', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2024-25 Indirect Income'],
                ['account_code' => '5029', 'account_name' => 'Interest on IT Refund', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2024-25 Indirect Income'],
                ['account_code' => '5030', 'account_name' => 'SGST ITC Reversed', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2024-25 Indirect Income'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4143', 'account_name' => 'Commission Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4145', 'account_name' => 'GST Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4150', 'account_name' => 'MCA Filing Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4160', 'account_name' => 'Round Off', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense Rounding'],
                ['account_code' => '4161', 'account_name' => 'Office and Administration Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4169', 'account_name' => 'SIB Term Loan Insurance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4173', 'account_name' => 'Input Tax Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4174', 'account_name' => 'Interest & Late Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4175', 'account_name' => 'ITC Not in 2B', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4176', 'account_name' => 'Rates & Taxes Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4177', 'account_name' => 'GST Appeal Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4178', 'account_name' => 'Income Tax', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4179', 'account_name' => 'ITC Reversed CGST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4180', 'account_name' => 'ITC Reversed - SGST', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
                ['account_code' => '4181', 'account_name' => 'TDS Paid', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2024-25 Indirect Expense'],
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

            // 3. Opening Balances as on 1-Apr-2024 (Balanced: Dr = 199,893,190.62 | Cr = 199,893,190.62)
            // Net Capital Account = 95,453,127.30 Dr - 43,867,800.00 Cr = 51,585,327.30 Dr
            $openingEntries = [
                // Capital Account (51,585,327.30 Dr Net)
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2024) - Paid Up Share Capital'],
                ['account_id' => '3002', 'debit' => 95453127.30, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Reserves and Surplus (Accumulated Loss)'],

                // Loans (Liability) (145,692,666.56 Cr)
                ['account_id' => '2209', 'debit' => 0.00,        'credit' => 81458051.29, 'narration' => 'Opening Balance (1-Apr-2024) - Secured Loans'],
                ['account_id' => '2207', 'debit' => 0.00,        'credit' => 64234615.27, 'narration' => 'Opening Balance (1-Apr-2024) - Unsecured Loans'],

                // Current Liabilities (10,332,724.06 Cr)
                ['account_id' => '2017', 'debit' => 0.00,        'credit' => 100000.00,   'narration' => 'Opening Balance (1-Apr-2024) - Provisions'],
                ['account_id' => '2001', 'debit' => 0.00,        'credit' => 10021332.06, 'narration' => 'Opening Balance (1-Apr-2024) - Sundry Creditors'],
                ['account_id' => '2045', 'debit' => 0.00,        'credit' => 53571.00,    'narration' => 'Opening Balance (1-Apr-2024) - CGST Payable'],
                ['account_id' => '2031', 'debit' => 0.00,        'credit' => 3456.00,     'narration' => 'Opening Balance (1-Apr-2024) - Electricity Charge Payable'],
                ['account_id' => '2032', 'debit' => 0.00,        'credit' => 21600.00,    'narration' => 'Opening Balance (1-Apr-2024) - Professional Charge Payable'],
                ['account_id' => '2012', 'debit' => 0.00,        'credit' => 9000.00,     'narration' => 'Opening Balance (1-Apr-2024) - Rent Payable'],
                ['account_id' => '2011', 'debit' => 0.00,        'credit' => 45500.00,    'narration' => 'Opening Balance (1-Apr-2024) - Salary Payable'],
                ['account_id' => '2046', 'debit' => 0.00,        'credit' => 53571.00,    'narration' => 'Opening Balance (1-Apr-2024) - SGST Payable'],
                ['account_id' => '2023', 'debit' => 0.00,        'credit' => 24694.00,    'narration' => 'Opening Balance (1-Apr-2024) - TDS Payable'],

                // Fixed Assets (219,386.29 Dr)
                ['account_id' => '1211', 'debit' => 19397.63,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 12281.98,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Computer'],
                ['account_id' => '1213', 'debit' => 32907.70,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 91786.36,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Furniture and Fittings'],
                ['account_id' => '1217', 'debit' => 63012.62,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Plant and Machinery'],

                // Current Assets (104,220,677.02 Dr)
                ['account_id' => '1014', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 5076.89,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Cash-in-Hand'],
                ['account_id' => '1001', 'debit' => 983473.93,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Bank Accounts'],
                ['account_id' => '1053', 'debit' => 24117112.80, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Advance Receivable'],
                ['account_id' => '1050', 'debit' => 1057972.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - CGST Credit Ledger Balance'],
                ['account_id' => '1032', 'debit' => 4486.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Deferred Tax Asset'],
                ['account_id' => '1060', 'debit' => 5200.00,     'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Electronic Cash Ledger'],
                ['account_id' => '1062', 'debit' => 672425.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Income Tax Appeal Deposit'],
                ['account_id' => '1056', 'debit' => 1980684.20,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Input CGST Receivable - MKH (2%)'],
                ['account_id' => '1057', 'debit' => 1980684.20,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Input SGST Receivable - MKH (2%)'],
                ['account_id' => '1063', 'debit' => 60000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Jancy'],
                ['account_id' => '1051', 'debit' => 1052841.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - SGST Credit Ledger Balance'],
                ['account_id' => '1059', 'debit' => 10210.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - TDS'],
                ['account_id' => '1020', 'debit' => 72263511.00, 'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - WIP (Work In Progress Inventory)'],

                // Difference in opening balances (0.01 Dr)
                ['account_id' => '1019', 'debit' => 0.01,        'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2024) - Difference in opening balances'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2024-25 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202425-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2024-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2024-25-OB',
                    'narration'       => 'Tabasco Hindustan FY 2024-25 — Audited Opening Balances as on 1-Apr-2024',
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

            // 4. Period Transactions for FY 2024-25 (1-Apr-2024 to 31-Mar-2025)
            // Exact Debit = 220,591,240.91 | Exact Credit = 220,591,240.91
            $txEntries = [
                // Loans (Liability) (16,804,611.01 Dr | 27,996,658.24 Cr)
                ['account_id' => '2209', 'debit' => 15474746.01, 'credit' => 8954751.23,  'narration' => 'Secured Loans Transactions (FY 2024-25)'],
                ['account_id' => '2207', 'debit' => 1329865.00,  'credit' => 19041907.01, 'narration' => 'Unsecured Loans Transactions (FY 2024-25)'],

                // Current Liabilities (57,698,060.75 Dr | 55,176,565.33 Cr)
                ['account_id' => '2029', 'debit' => 9429097.62,  'credit' => 9429097.62,  'narration' => 'Duties & Taxes Settled (FY 2024-25)'],
                ['account_id' => '2017', 'debit' => 100000.00,   'credit' => 90000.00,    'narration' => 'Provisions Transactions (FY 2024-25)'],
                ['account_id' => '2001', 'debit' => 45974985.13, 'credit' => 43306819.19, 'narration' => 'Sundry Creditors Transactions (FY 2024-25)'],
                ['account_id' => '2030', 'debit' => 163513.00,   'credit' => 163513.00,   'narration' => 'Advertisement Expense Payable Settled (FY 2024-25)'],
                ['account_id' => '2049', 'debit' => 0.00,        'credit' => 3687.26,     'narration' => 'CGST ITC to Be Reversed in 25-26 (FY 2024-25)'],
                ['account_id' => '2045', 'debit' => 53571.00,    'credit' => 8808.00,     'narration' => 'CGST Payable Transactions (FY 2024-25)'],
                ['account_id' => '2050', 'debit' => 0.00,        'credit' => 200000.00,   'narration' => 'Deposit Payable Received (FY 2024-25)'],
                ['account_id' => '2031', 'debit' => 23144.00,    'credit' => 24036.00,    'narration' => 'Electricity Charge Payable Transactions (FY 2024-25)'],
                ['account_id' => '2051', 'debit' => 0.00,        'credit' => 18.00,       'narration' => 'GST Interest Payable (FY 2024-25)'],
                ['account_id' => '2042', 'debit' => 0.00,        'credit' => 50.00,       'narration' => 'GST Late Fee Payable (FY 2024-25)'],
                ['account_id' => '2032', 'debit' => 306200.00,   'credit' => 284600.00,   'narration' => 'Professional Charge Payable Settled (FY 2024-25)'],
                ['account_id' => '2052', 'debit' => 0.00,        'credit' => 6810.00,     'narration' => 'RCM Payable - CGST (FY 2024-25)'],
                ['account_id' => '2053', 'debit' => 0.00,        'credit' => 6810.00,     'narration' => 'RCM Payable - SGST (FY 2024-25)'],
                ['account_id' => '2012', 'debit' => 108000.00,   'credit' => 108000.00,   'narration' => 'Rent Payable Transactions (FY 2024-25)'],
                ['account_id' => '2011', 'debit' => 613666.00,   'credit' => 617466.00,   'narration' => 'Salary Payable Transactions (FY 2024-25)'],
                ['account_id' => '2054', 'debit' => 0.00,        'credit' => 3687.26,     'narration' => 'SGST ITC to Be Reversed in FY 25-26 (FY 2024-25)'],
                ['account_id' => '2046', 'debit' => 53571.00,    'credit' => 8808.00,     'narration' => 'SGST Payable Transactions (FY 2024-25)'],
                ['account_id' => '2023', 'debit' => 860313.00,   'credit' => 902355.00,   'narration' => 'TDS Payable Transactions (FY 2024-25)'],
                ['account_id' => '2033', 'debit' => 12000.00,    'credit' => 12000.00,    'narration' => 'Telephone Expense Payable Settled (FY 2024-25)'],

                // Fixed Assets (4,915.26 Dr)
                ['account_id' => '1214', 'debit' => 4915.26,     'credit' => 0.00,        'narration' => 'Fixed Asset - Furniture and Fittings Additions (FY 2024-25)'],

                // Current Assets (78,729,992.52 Dr | 76,426,844.73 Cr)
                ['account_id' => '1014', 'debit' => 23600.00,    'credit' => 23600.00,    'narration' => 'Loans & Advances (Asset) Settled (FY 2024-25)'],
                ['account_id' => '1002', 'debit' => 159319.00,   'credit' => 160108.19,   'narration' => 'Cash-in-Hand Transactions (FY 2024-25)'],
                ['account_id' => '1001', 'debit' => 74109709.00, 'credit' => 69682535.76, 'narration' => 'Bank Accounts Transactions (FY 2024-25)'],
                ['account_id' => '1050', 'debit' => 1467797.00,  'credit' => 1950603.00,  'narration' => 'CGST Credit Ledger Transactions (FY 2024-25)'],
                ['account_id' => '1060', 'debit' => 0.00,        'credit' => 4209.00,     'narration' => 'Electronic Cash Ledger Utilised (FY 2024-25)'],
                ['account_id' => '1061', 'debit' => 15600.64,    'credit' => 15535.64,    'narration' => 'IGST Credit Ledger Transactions (FY 2024-25)'],
                ['account_id' => '1056', 'debit' => 726594.94,   'credit' => 1312752.57,  'narration' => 'Input CGST Receivable - MKH (2%) Transactions (FY 2024-25)'],
                ['account_id' => '1057', 'debit' => 726594.94,   'credit' => 1312752.57,  'narration' => 'Input SGST Receivable - MKH (2%) Transactions (FY 2024-25)'],
                ['account_id' => '1051', 'debit' => 1467797.00,  'credit' => 1954538.00,  'narration' => 'SGST Credit Ledger Transactions (FY 2024-25)'],
                ['account_id' => '1059', 'debit' => 0.00,        'credit' => 10210.00,    'narration' => 'TDS Cleared (FY 2024-25)'],
                ['account_id' => '1064', 'debit' => 32980.00,    'credit' => 0.00,        'narration' => 'TDS Credit to Be Taken in FY 25-26 (FY 2024-25)'],

                // Direct Incomes (2,811,865.00 Dr | 49,234,490.85 Cr -> Net 46,422,625.85)
                ['account_id' => '5025', 'debit' => 2811865.00,  'credit' => 49234490.85, 'narration' => 'Direct Income - Advance From Clients (Revenue Recognised) (FY 2024-25)'],

                // Direct Expenses (45,670,411.75 Dr | 4,231,503.00 Cr -> Net 41,438,908.75; Gross Profit = 4,983,717.10)
                ['account_id' => '4010', 'debit' => 45670411.75, 'credit' => 4231503.00,  'narration' => 'Direct Expense - Project Expense (Charged to P&L, No Closing WIP) (FY 2024-25)'],

                // Indirect Incomes (4,287,532.74 Cr)
                ['account_id' => '5027', 'debit' => 0.00,        'credit' => 4229340.16,  'narration' => 'Indirect Income - Output Tax Collected (FY 2024-25)'],
                ['account_id' => '5028', 'debit' => 0.00,        'credit' => 28941.29,    'narration' => 'Indirect Income - CGST ITC Reversed (FY 2024-25)'],
                ['account_id' => '5029', 'debit' => 0.00,        'credit' => 310.00,      'narration' => 'Indirect Income - Interest on IT Refund (FY 2024-25)'],
                ['account_id' => '5030', 'debit' => 0.00,        'credit' => 28941.29,    'narration' => 'Indirect Income - SGST ITC Reversed (FY 2024-25)'],

                // Indirect Expenses (18,871,384.62 Dr | 3,237,646.02 Cr -> Net 15,633,738.60; Nett Loss = 6,362,488.76)
                ['account_id' => '4143', 'debit' => 1517565.00,  'credit' => 0.00,        'narration' => 'Indirect Expense - Commission Paid (FY 2024-25)'],
                ['account_id' => '4173', 'debit' => 3233452.00,  'credit' => 69720.00,    'narration' => 'Indirect Expense - Input Tax Paid (FY 2024-25)'],
                ['account_id' => '4174', 'debit' => 20572.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Interest & Late Fee (FY 2024-25)'],
                ['account_id' => '4175', 'debit' => 12252.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - ITC Not in 2B (FY 2024-25)'],
                ['account_id' => '4161', 'debit' => 96500.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Office and Administration Expenses (FY 2024-25)'],
                ['account_id' => '4133', 'debit' => 256171.18,   'credit' => 0.00,        'narration' => 'Indirect Expense - Professional Charge (FY 2024-25)'],
                ['account_id' => '4176', 'debit' => 6099745.90,  'credit' => 0.00,        'narration' => 'Indirect Expense - Rates & Taxes Paid (FY 2024-25)'],
                ['account_id' => '4106', 'debit' => 441330.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Rent (FY 2024-25)'],
                ['account_id' => '4119', 'debit' => 5123.73,     'credit' => 0.00,        'narration' => 'Indirect Expense - Repairs & Maintenance (FY 2024-25)'],
                ['account_id' => '4105', 'debit' => 681466.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Salary (FY 2024-25)'],
                ['account_id' => '4101', 'debit' => 159294.78,   'credit' => 0.00,        'narration' => 'Indirect Expense - Advertisement Expense (FY 2024-25)'],
                ['account_id' => '4110', 'debit' => 100000.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Audit Fee (FY 2024-25)'],
                ['account_id' => '4111', 'debit' => 29796.23,    'credit' => 673.10,      'narration' => 'Indirect Expense - Bank Charge (FY 2024-25)'],
                ['account_id' => '4125', 'debit' => 276300.00,   'credit' => 0.00,        'narration' => 'Indirect Expense - Donation (FY 2024-25)'],
                ['account_id' => '4104', 'debit' => 24036.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Electricity Charge (FY 2024-25)'],
                ['account_id' => '4145', 'debit' => 3167230.00,  'credit' => 3167230.00,  'narration' => 'Indirect Expense - GST Settled (FY 2024-25)'],
                ['account_id' => '4177', 'debit' => 10000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - GST Appeal Fee (FY 2024-25)'],
                ['account_id' => '4178', 'debit' => 10520.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Income Tax (FY 2024-25)'],
                ['account_id' => '4179', 'debit' => 1312752.57,  'credit' => 0.00,        'narration' => 'Indirect Expense - ITC Reversed CGST (FY 2024-25)'],
                ['account_id' => '4180', 'debit' => 1312752.57,  'credit' => 0.00,        'narration' => 'Indirect Expense - ITC Reversed - SGST (FY 2024-25)'],
                ['account_id' => '4150', 'debit' => 1808.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - MCA Filing Fee (FY 2024-25)'],
                ['account_id' => '4103', 'debit' => 14885.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - Printing & Stationery (FY 2024-25)'],
                ['account_id' => '4160', 'debit' => 0.66,        'credit' => 22.92,       'narration' => 'Indirect Expense - Round Off (-22.26) (FY 2024-25)'],
                ['account_id' => '4169', 'debit' => 85000.00,    'credit' => 0.00,        'narration' => 'Indirect Expense - SIB Term Loan Insurance (FY 2024-25)'],
                ['account_id' => '4181', 'debit' => 581.00,      'credit' => 0.00,        'narration' => 'Indirect Expense - TDS Paid (FY 2024-25)'],
                ['account_id' => '4122', 'debit' => 2250.00,     'credit' => 0.00,        'narration' => 'Indirect Expense - Travelling Expense (FY 2024-25)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2024-25 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-202425-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2025-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2024-25',
                    'narration'       => 'Tabasco Hindustan FY 2024-25 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-24 to 31-Mar-25)',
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
