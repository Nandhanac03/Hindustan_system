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

class Historical201617Seeder extends Seeder
{
    /**
     * Seed Tabasco FY 2016-17 historical Trial Balance, P&L, and Balance Sheet data.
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

            // 2. Ensure all historical-only Chart of Accounts heads for FY 2016-17 exist (Read-Only).
            $historicalAccounts = [
                // Fixed Assets (>= 1200)
                ['account_code' => '1211', 'account_name' => 'Aircondition', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1212', 'account_name' => 'Computer', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1213', 'account_name' => 'Electrical Fittings', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1214', 'account_name' => 'Furniture', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Fixed Asset'],
                ['account_code' => '1217', 'account_name' => 'Plant and Machinery', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2016-17 Fixed Asset'],

                // Current Assets (< 1200)
                ['account_code' => '1014', 'account_name' => 'Loans & Advances (Asset)', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],
                ['account_code' => '1015', 'account_name' => 'Advance for Software', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2016-17 Current Asset'],
                ['account_code' => '1016', 'account_name' => 'Advance Salary', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2016-17 Current Asset'],
                ['account_code' => '1017', 'account_name' => 'Payment to Contractor', 'account_type' => 'ASSET', 'remarks' => 'Tabasco FY 2016-17 Current Asset'],
                ['account_code' => '1032', 'account_name' => 'Deferred Tax Assets', 'account_type' => 'ASSET', 'remarks' => 'Tabasco Historical Current Asset'],

                // Current Liabilities (< 2200)
                ['account_code' => '2013', 'account_name' => 'Audit Fee Payable', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Current Liability'],
                ['account_code' => '2014', 'account_name' => 'Advance for Flat', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2016-17 Current Liability'],
                ['account_code' => '2015', 'account_name' => 'C Sharadamma', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2016-17 Current Liability (Creditor)'],
                ['account_code' => '2016', 'account_name' => 'Security Deposit', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco FY 2016-17 Current Liability'],

                // Loans (Liability) (>= 2200)
                ['account_code' => '2205', 'account_name' => 'Loan - Basheer Madathil', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loan'],
                ['account_code' => '2206', 'account_name' => 'Loan - Mohammed Ibrahim M', 'account_type' => 'LIABILITY', 'remarks' => 'Tabasco Historical Unsecured Loan'],

                // Direct Expenses (4xxx)
                ['account_code' => '4010', 'account_name' => 'Project Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Direct Expense'],

                // Indirect / Trading Incomes (5xxx)
                ['account_code' => '5020', 'account_name' => 'Deferred Tax (Indirect Income)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco Historical Indirect Income'],
                ['account_code' => '5021', 'account_name' => 'Gross Profit on Closing WIP (Trading A/c)', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2016-17 Closing WIP Gross Profit'],
                ['account_code' => '5022', 'account_name' => 'Tender Fee', 'account_type' => 'REVENUE', 'remarks' => 'Tabasco FY 2016-17 Indirect Income'],

                // Indirect Expenses (4xxx)
                ['account_code' => '4110', 'account_name' => 'Audit Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4111', 'account_name' => 'Bank Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4113', 'account_name' => 'Depreciation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4115', 'account_name' => 'News Paper & Periodicals', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4116', 'account_name' => 'Office Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4119', 'account_name' => 'Repairs and Maintenance', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4120', 'account_name' => 'Security Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4121', 'account_name' => 'Telephone Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4122', 'account_name' => 'Travelling Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4123', 'account_name' => 'Rates and Taxes', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4124', 'account_name' => 'Cleaning Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4125', 'account_name' => 'Donation', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4126', 'account_name' => 'Water Expenses', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco Historical Indirect Expense'],
                ['account_code' => '4127', 'account_name' => 'Jacob and George', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense Ledger'],
                ['account_code' => '4128', 'account_name' => 'Event Management', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4129', 'account_name' => 'Interest on TDS', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4130', 'account_name' => 'Labour Charges', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4131', 'account_name' => 'License Fee', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4132', 'account_name' => 'Postage and Courier', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4133', 'account_name' => 'Professional Charge', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4134', 'account_name' => 'Site Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
                ['account_code' => '4135', 'account_name' => 'Site Launching Expense', 'account_type' => 'EXPENSE', 'remarks' => 'Tabasco FY 2016-17 Indirect Expense'],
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

            // 3. Opening Balances as on 1-Apr-2016 (Balanced: Dr = 78,748,870.00 | Cr = 78,748,870.00)
            $openingEntries = [
                // Capital & Reserves (Net 41,255,784.85 Cr)
                ['account_id' => '3002', 'debit' => 2612015.15,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Reserves & Surplus (Accumulated Losses)'],
                ['account_id' => '3001', 'debit' => 0.00,        'credit' => 43867800.00, 'narration' => 'Opening Balance (1-Apr-2016) - Share Capital'],

                // Loans (Liability) (27,423,570.00 Cr)
                ['account_id' => '2205', 'debit' => 0.00,        'credit' => 17212585.00, 'narration' => 'Opening Balance (1-Apr-2016) - Loan - Basheer Malikayil'],
                ['account_id' => '2206', 'debit' => 0.00,        'credit' => 10210985.00, 'narration' => 'Opening Balance (1-Apr-2016) - Loan - Mohammed Ibrahim M'],

                // Current Liabilities (7,457,500.00 Cr)
                ['account_id' => '2013', 'debit' => 0.00,        'credit' => 57500.00,    'narration' => 'Opening Balance (1-Apr-2016) - Audit Fee Payable'],
                ['account_id' => '2015', 'debit' => 0.00,        'credit' => 7400000.00,  'narration' => 'Opening Balance (1-Apr-2016) - C Sharadamma'],

                // Fixed Assets (535,764.85 Dr)
                ['account_id' => '1211', 'debit' => 48919.71,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Air Conditioner'],
                ['account_id' => '1212', 'debit' => 23115.75,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Computer'],
                ['account_id' => '1213', 'debit' => 41559.19,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Electrical Fittings'],
                ['account_id' => '1214', 'debit' => 379803.51,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Furniture'],
                ['account_id' => '1217', 'debit' => 42366.69,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Plant and Machinery'],

                // Current Assets & Opening Stock (75,601,090.00 Dr)
                ['account_id' => '1020', 'debit' => 73691290.00, 'credit' => 0.00,        'narration' => 'Opening Stock (1-Apr-2016) - Closing WIP'],
                ['account_id' => '1014', 'debit' => 27000.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Loans & Advances (Asset)'],
                ['account_id' => '1002', 'debit' => 1667269.00,  'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Cash-in-hand'],
                ['account_id' => '1001', 'debit' => 95579.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Bank Accounts'],
                ['account_id' => '1015', 'debit' => 100000.00,   'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Advance for Software'],
                ['account_id' => '1032', 'debit' => 19952.00,    'credit' => 0.00,        'narration' => 'Opening Balance (1-Apr-2016) - Deferred Tax Asset'],
            ];

            $obDr = round(array_sum(array_column($openingEntries, 'debit')), 2);
            $obCr = round(array_sum(array_column($openingEntries, 'credit')), 2);
            if (abs($obDr - $obCr) > 0.01) {
                throw new RuntimeException("Historical 2016-17 Opening Balance is unbalanced: Dr={$obDr}, Cr={$obCr}");
            }

            $obVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201617-OB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2016-04-01',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2016-17-OB',
                    'narration'       => 'Tabasco FY 2016-17 — Audited Opening Balances as on 1-Apr-2016',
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

            // 4. Period Transactions for FY 2016-17 (1-Apr-2016 to 31-Mar-2017)
            // Exact Debit = 16,188,254.01 | Exact Credit = 16,188,254.01
            $txEntries = [
                // Loans (Liability) (5,024,460.00 Cr)
                ['account_id' => '2205', 'debit' => 0.00,       'credit' => 3154460.00, 'narration' => 'Loan Transactions - Basheer Malikayil (FY 2016-17)'],
                ['account_id' => '2206', 'debit' => 0.00,       'credit' => 1870000.00, 'narration' => 'Loan Transactions - Mohammed Ibrahim M (FY 2016-17)'],

                // Current Liabilities (159,400.00 Dr | 1,345,600.00 Cr)
                ['account_id' => '2014', 'debit' => 0.00,       'credit' => 700000.00,  'narration' => 'Advance for Flat Received (FY 2016-17)'],
                ['account_id' => '2013', 'debit' => 57500.00,   'credit' => 47200.00,   'narration' => 'Audit Fee Payable Settled & Accrued (FY 2016-17)'],
                ['account_id' => '2016', 'debit' => 0.00,       'credit' => 500000.00,  'narration' => 'Security Deposit Received (FY 2016-17)'],
                ['account_id' => '2023', 'debit' => 101900.00,  'credit' => 98400.00,   'narration' => 'TDS Payable Transactions (Closing -3,500.00) (FY 2016-17)'],

                // Fixed Assets (293,700.00 Dr | 112,113.01 Cr)
                ['account_id' => '1211', 'debit' => 0.00,       'credit' => 3922.77,    'narration' => 'Fixed Asset - Air Conditioner Depreciation (FY 2016-17)'],
                ['account_id' => '1212', 'debit' => 170000.00,  'credit' => 50618.52,   'narration' => 'Fixed Asset - Computer Additions & Depreciation (FY 2016-17)'],
                ['account_id' => '1213', 'debit' => 35700.00,   'credit' => 4986.03,    'narration' => 'Fixed Asset - Electrical Fittings Additions & Depreciation (FY 2016-17)'],
                ['account_id' => '1214', 'debit' => 18000.00,   'credit' => 45652.49,   'narration' => 'Fixed Asset - Furniture Additions & Depreciation (FY 2016-17)'],
                ['account_id' => '1217', 'debit' => 70000.00,   'credit' => 6933.20,    'narration' => 'Fixed Asset - Plant and Machinery Additions & Depreciation (FY 2016-17)'],

                // Current Assets (8,813,448.75 Dr | 9,615,065.25 Cr)
                ['account_id' => '1002', 'debit' => 1477800.00, 'credit' => 3141385.00, 'narration' => 'Cash-in-hand Transactions (FY 2016-17)'],
                ['account_id' => '1001', 'debit' => 6292732.75, 'credit' => 6341947.25, 'narration' => 'Bank Accounts Transactions (FY 2016-17)'],
                ['account_id' => '1015', 'debit' => 0.00,       'credit' => 100000.00,  'narration' => 'Advance for Software Adjusted (FY 2016-17)'],
                ['account_id' => '1016', 'debit' => 39733.00,   'credit' => 31733.00,   'narration' => 'Advance Salary Transactions (FY 2016-17)'],
                ['account_id' => '1032', 'debit' => 3183.00,    'credit' => 0.00,       'narration' => 'Deferred Tax Asset Recognized (FY 2016-17)'],
                ['account_id' => '1017', 'debit' => 1000000.00, 'credit' => 0.00,       'narration' => 'Payment to Contractor (FY 2016-17)'],

                // Direct Expenses (317,000.00 Dr)
                ['account_id' => '4010', 'debit' => 317000.00,  'credit' => 0.00,       'narration' => 'Direct Expense - Project Expense (FY 2016-17)'],

                // Indirect Incomes (9,183.00 Cr)
                ['account_id' => '5020', 'debit' => 0.00,       'credit' => 3183.00,    'narration' => 'Indirect Income - Deferred Tax (FY 2016-17)'],
                ['account_id' => '5022', 'debit' => 0.00,       'credit' => 6000.00,    'narration' => 'Indirect Income - Tender Fee (FY 2016-17)'],

                // Indirect Expenses (6,604,705.26 Dr | 81,832.75 Cr -> Net 6,522,872.51)
                ['account_id' => '4101', 'debit' => 561800.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Advertisement Expense (FY 2016-17)'],
                ['account_id' => '4110', 'debit' => 47200.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Audit Fee (FY 2016-17)'],
                ['account_id' => '4111', 'debit' => 11079.25,   'credit' => 5272.75,    'narration' => 'Indirect Expense - Bank Charges (FY 2016-17)'],
                ['account_id' => '4124', 'debit' => 13750.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Cleaning Expense (FY 2016-17)'],
                ['account_id' => '4113', 'debit' => 112113.01,  'credit' => 0.00,       'narration' => 'Indirect Expense - Depreciation (FY 2016-17)'],
                ['account_id' => '4125', 'debit' => 1201000.00, 'credit' => 0.00,       'narration' => 'Indirect Expense - Donation (FY 2016-17)'],
                ['account_id' => '4104', 'debit' => 21181.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Electricity Charges (FY 2016-17)'],
                ['account_id' => '4128', 'debit' => 505000.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Event Management (FY 2016-17)'],
                ['account_id' => '4129', 'debit' => 6235.00,    'credit' => 0.00,       'narration' => 'Indirect Expense - Interest on TDS (FY 2016-17)'],
                ['account_id' => '4127', 'debit' => 75560.00,   'credit' => 75560.00,   'narration' => 'Indirect Expense - Jacob and George (FY 2016-17)'],
                ['account_id' => '4130', 'debit' => 45250.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Labour Charges (FY 2016-17)'],
                ['account_id' => '4131', 'debit' => 296500.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - License Fee (FY 2016-17)'],
                ['account_id' => '4115', 'debit' => 1755.00,    'credit' => 0.00,       'narration' => 'Indirect Expense - Newspaper and Periodicals (FY 2016-17)'],
                ['account_id' => '4116', 'debit' => 73907.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Office Expense (FY 2016-17)'],
                ['account_id' => '4132', 'debit' => 1199.00,    'credit' => 0.00,       'narration' => 'Indirect Expense - Postage and Courier (FY 2016-17)'],
                ['account_id' => '4103', 'debit' => 136750.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Printing and Stationery (FY 2016-17)'],
                ['account_id' => '4133', 'debit' => 988995.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Professional Charge (FY 2016-17)'],
                ['account_id' => '4123', 'debit' => 190.00,     'credit' => 0.00,       'narration' => 'Indirect Expense - Rates and Taxes (FY 2016-17)'],
                ['account_id' => '4106', 'debit' => 108000.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Rent (FY 2016-17)'],
                ['account_id' => '4119', 'debit' => 53100.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Repairs and Maintenance (FY 2016-17)'],
                ['account_id' => '4105', 'debit' => 183866.00,  'credit' => 1000.00,    'narration' => 'Indirect Expense - Salary and Allowance (FY 2016-17)'],
                ['account_id' => '4120', 'debit' => 1000.00,    'credit' => 0.00,       'narration' => 'Indirect Expense - Security Charges (FY 2016-17)'],
                ['account_id' => '4134', 'debit' => 1890726.00, 'credit' => 0.00,       'narration' => 'Indirect Expense - Site Expense (FY 2016-17)'],
                ['account_id' => '4135', 'debit' => 194445.00,  'credit' => 0.00,       'narration' => 'Indirect Expense - Site Launching Expense (FY 2016-17)'],
                ['account_id' => '4121', 'debit' => 9295.00,    'credit' => 0.00,       'narration' => 'Indirect Expense - Telephone Charges (FY 2016-17)'],
                ['account_id' => '4122', 'debit' => 63929.00,   'credit' => 0.00,       'narration' => 'Indirect Expense - Travelling Expense (FY 2016-17)'],
                ['account_id' => '4126', 'debit' => 880.00,     'credit' => 0.00,       'narration' => 'Indirect Expense - Water Charges (FY 2016-17)'],
            ];

            $totalDr = round(array_sum(array_column($txEntries, 'debit')), 2);
            $totalCr = round(array_sum(array_column($txEntries, 'credit')), 2);
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new RuntimeException("Historical 2016-17 Trial Balance is unbalanced: Dr={$totalDr}, Cr={$totalCr}");
            }

            $txVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201617-TB'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2017-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2016-17',
                    'narration'       => 'Tabasco FY 2016-17 — Audited Trial Balance, P&L & Balance Sheet (1-Apr-16 to 31-Mar-17)',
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

            // 5. Closing Stock / WIP Revaluation Entry (Trading Gross Profit = 76,940,211 - 73,691,290 - 317,000 = 2,931,921.00)
            // Kept in a separate -WIP voucher so Trial Balance transactions remain 16,188,254.01 while Balance Sheet Closing Stock = 76,940,211.00 and P&L Nett Loss = -3,581,768.51.
            $wipVoucher = JournalVoucher::updateOrCreate(
                ['voucher_no' => 'JV-HIST-201617-WIP'],
                [
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => '2017-03-31',
                    'reference_id'    => null,
                    'reference_no'    => 'TABASCO-FY-2016-17-WIP',
                    'narration'       => 'Tabasco FY 2016-17 — Closing WIP Valuation / Trading Gross Profit Adjustment (76,940,211.00)',
                    'status'          => 'Posted',
                    'is_historical'   => true,
                    'is_editable'     => false,
                    'is_active'       => true,
                ]
            );

            JournalEntry::where('voucher_id', $wipVoucher->id)->delete();
            JournalEntry::create([
                'voucher_id'     => $wipVoucher->id,
                'account_id'     => '1020',
                'debit_amount'   => 2931921.00,
                'credit_amount'  => 0.00,
                'line_narration' => 'Closing WIP Appreciation / Gross Profit Adjustment (FY 2016-17)',
                'entity_type'    => null,
                'entity_id'      => null,
                'is_historical'  => true,
                'is_editable'    => false,
            ]);
            JournalEntry::create([
                'voucher_id'     => $wipVoucher->id,
                'account_id'     => '5021',
                'debit_amount'   => 0.00,
                'credit_amount'  => 2931921.00,
                'line_narration' => 'Gross Profit c/o from Closing WIP (76,940,211 - 73,691,290 - 317,000) (FY 2016-17)',
                'entity_type'    => null,
                'entity_id'      => null,
                'is_historical'  => true,
                'is_editable'    => false,
            ]);
        });
    }
}
