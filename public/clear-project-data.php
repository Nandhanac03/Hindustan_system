<?php
/**
 * HINDUSTAN ERP — PROJECT-WISE DATA CLEAR UTILITY
 * -----------------------------------------------------------------------------
 * Clears ONLY rows belonging to ONE selected project across all related tables
 * (INCLUDING that project's row in `hindustansystem_projects`, its floors,
 * units, sales, bookings, receipts, RA bills, site expenses, loans, petty cash,
 * partner allocations/contributions, linked vouchers/journal entries, DMS docs).
 *
 * - NEVER truncates tables or drops structure/columns.
 * - NEVER clears master tables, users, roles/permissions, or OTHER projects' data.
 * - Verifies password against DB table `hindustansystem_data_clear_passwords`
 *   (and `hindustansystem_users`).
 * - Records every clear operation in DB table `hindustansystem_data_clear_logs`.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

// Load database credentials from .env
$parseEnvFile = static function (string $envPath): array {
    $vars = [];
    if (!is_readable($envPath)) {
        return $vars;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $vars[$key] = $val;
    }
    return $vars;
};

/**
 * Clear all data belonging to a single project (including its `projects` row),
 * while preserving all master tables, users, roles/permissions, and other projects.
 *
 * @return array{
 *   project: array<string, mixed>,
 *   deleted_counts: array<string, int>,
 *   total_rows_deleted: int,
 *   bank_adjustments: array<int, float>,
 *   activated_project_id: int|null
 * }
 */
function clearProjectWiseData(PDO $pdo, int $projectId, string $prefix = 'hindustansystem_', string $dbName = ''): array
{
    if ($projectId <= 0) {
        throw new InvalidArgumentException('Please select a valid project.');
    }

    if ($dbName === '') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    }

    $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $existingMap = array_flip($existingTables);
    $tableExists = static fn (string $baseTable): bool => isset($existingMap[$prefix . $baseTable]);
    $tbl = static fn (string $baseTable): string => '`' . $prefix . $baseTable . '`';

    // Cache columns per table to avoid SQL errors on optional/migrated columns
    $colStmt = $pdo->prepare('
        SELECT TABLE_NAME, COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = :schema
    ');
    $colStmt->execute([':schema' => $dbName]);
    $tableCols = [];
    foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $tableCols[$row['TABLE_NAME']][$row['COLUMN_NAME']] = true;
    }
    $hasCol = static fn (string $baseTable, string $col): bool => isset($tableCols[$prefix . $baseTable][$col]);

    if (!$tableExists('projects')) {
        throw new RuntimeException("Projects table {$prefix}projects does not exist.");
    }

    // Verify selected project exists
    $projStmt = $pdo->prepare("SELECT * FROM {$tbl('projects')} WHERE `id` = :pid LIMIT 1");
    $projStmt->execute([':pid' => $projectId]);
    $project = $projStmt->fetch(PDO::FETCH_ASSOC);
    if (!$project) {
        throw new RuntimeException("Project ID #{$projectId} not found.");
    }

    // Helper: fetch integer IDs safely
    $fetchIds = static function (string $sql, array $params = []) use ($pdo): array {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    };

    // Helper: fetch integer IDs WHERE column IN (...)
    $fetchIdsWhereIn = static function (string $baseTable, string $selectCol, string $whereCol, array $ids) use ($pdo, $tableExists, $hasCol, $tbl): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if (empty($ids) || !$tableExists($baseTable) || !$hasCol($baseTable, $selectCol) || !$hasCol($baseTable, $whereCol)) {
            return [];
        }
        $result = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $pdo->prepare("SELECT `{$selectCol}` FROM {$tbl($baseTable)} WHERE `{$whereCol}` IN ({$placeholders}) AND `{$selectCol}` IS NOT NULL");
            $stmt->execute($chunk);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $val) {
                $intVal = (int) $val;
                if ($intVal > 0) {
                    $result[] = $intVal;
                }
            }
        }
        return array_values(array_unique($result));
    };

    // Helper: delete rows WHERE column IN (...) and record deleted count
    $deletedCounts = [];
    $recordDelete = static function (string $baseTable, int $count) use (&$deletedCounts, $prefix): void {
        if ($count > 0) {
            $full = $prefix . $baseTable;
            $deletedCounts[$full] = ($deletedCounts[$full] ?? 0) + $count;
        }
    };

    $deleteWhereIn = static function (string $baseTable, string $whereCol, array $ids) use ($pdo, $tableExists, $hasCol, $tbl, $recordDelete): int {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if (empty($ids) || !$tableExists($baseTable) || !$hasCol($baseTable, $whereCol)) {
            return 0;
        }
        $total = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $pdo->prepare("DELETE FROM {$tbl($baseTable)} WHERE `{$whereCol}` IN ({$placeholders})");
            $stmt->execute($chunk);
            $total += $stmt->rowCount();
        }
        $recordDelete($baseTable, $total);
        return $total;
    };

    $deleteByProjectId = static function (string $baseTable) use ($pdo, $tableExists, $hasCol, $tbl, $projectId, $recordDelete): int {
        if (!$tableExists($baseTable) || !$hasCol($baseTable, 'project_id')) {
            return 0;
        }
        $stmt = $pdo->prepare("DELETE FROM {$tbl($baseTable)} WHERE `project_id` = :pid");
        $stmt->execute([':pid' => $projectId]);
        $count = $stmt->rowCount();
        $recordDelete($baseTable, $count);
        return $count;
    };

    $deleteMorphRecords = static function (string $baseTable, string $typeCol, string $idCol, array $typeToIds) use ($pdo, $tableExists, $hasCol, $tbl, $recordDelete): int {
        if (!$tableExists($baseTable) || !$hasCol($baseTable, $typeCol) || !$hasCol($baseTable, $idCol)) {
            return 0;
        }
        $total = 0;
        foreach ($typeToIds as $morphType => $ids) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
            if (empty($ids)) {
                continue;
            }
            foreach (array_chunk($ids, 500) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $stmt = $pdo->prepare("DELETE FROM {$tbl($baseTable)} WHERE `{$typeCol}` = ? AND `{$idCol}` IN ({$placeholders})");
                $stmt->execute(array_merge([$morphType], $chunk));
                $total += $stmt->rowCount();
            }
        }
        $recordDelete($baseTable, $total);
        return $total;
    };

    $pdo->beginTransaction();
    $fkDisabled = false;

    try {
        // ---------------------------------------------------------------------
        // 1. Collect all IDs belonging strictly to $projectId BEFORE deleting
        // ---------------------------------------------------------------------
        $unitIds = ($tableExists('hindustan_units') && $hasCol('hindustan_units', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('hindustan_units')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];

        $saleIds = ($tableExists('sales') && $hasCol('sales', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('sales')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        if (!empty($unitIds)) {
            $saleIds = array_values(array_unique(array_merge($saleIds, $fetchIdsWhereIn('sales', 'id', 'unit_id', $unitIds))));
        }

        $saleUnitIds = array_values(array_unique(array_merge(
            $fetchIdsWhereIn('sale_units', 'id', 'sale_id', $saleIds),
            $fetchIdsWhereIn('sale_units', 'id', 'unit_id', $unitIds)
        )));

        $bookingIds = ($tableExists('bookings') && $hasCol('bookings', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('bookings')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        if (!empty($unitIds)) {
            $bookingIds = array_values(array_unique(array_merge($bookingIds, $fetchIdsWhereIn('bookings', 'id', 'unit_id', $unitIds))));
        }

        $dealIds = ($tableExists('deals') && $hasCol('deals', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('deals')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        if (!empty($bookingIds)) {
            $dealIds = array_values(array_unique(array_merge($dealIds, $fetchIdsWhereIn('deals', 'id', 'booking_id', $bookingIds))));
        }

        $receiptIds = ($tableExists('receipts') && $hasCol('receipts', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('receipts')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        $receiptIds = array_values(array_unique(array_merge(
            $receiptIds,
            $fetchIdsWhereIn('receipts', 'id', 'sale_id', $saleIds),
            $fetchIdsWhereIn('receipts', 'id', 'unit_id', $unitIds)
        )));

        $raBillIds = ($tableExists('ra_bills') && $hasCol('ra_bills', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('ra_bills')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        $raBillIds = array_values(array_unique(array_merge(
            $raBillIds,
            $fetchIdsWhereIn('ra_bills', 'id', 'unit_id', $unitIds)
        )));
        $raPaymentIds = $fetchIdsWhereIn('ra_bill_payments', 'id', 'ra_bill_id', $raBillIds);

        $siteExpenseIds = ($tableExists('site_expenses') && $hasCol('site_expenses', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('site_expenses')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        $siteExpPaymentIds = $fetchIdsWhereIn('site_expense_payments', 'id', 'site_expense_id', $siteExpenseIds);

        $billIds = ($tableExists('bills') && $hasCol('bills', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('bills')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        $billPaymentIds = $fetchIdsWhereIn('bill_payments', 'id', 'bill_id', $billIds);

        $pettyBoxIds = ($tableExists('petty_cash_boxes') && $hasCol('petty_cash_boxes', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('petty_cash_boxes')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];
        $pettyTxnIds = $fetchIdsWhereIn('petty_cash_transactions', 'id', 'petty_cash_box_id', $pettyBoxIds);

        $pcaIds = ($tableExists('petty_cash_accounts') && $hasCol('petty_cash_accounts', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('petty_cash_accounts')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];

        $loanIds = ($tableExists('loans') && $hasCol('loans', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('loans')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];

        $partnerAllocIds = ($tableExists('partner_allocations') && $hasCol('partner_allocations', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('partner_allocations')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];

        $partnerContribIds = ($tableExists('partner_contributions') && $hasCol('partner_contributions', 'project_id'))
            ? $fetchIds("SELECT `id` FROM {$tbl('partner_contributions')} WHERE `project_id` = :pid", [':pid' => $projectId])
            : [];

        // Customers linked to this project's transactions (to clean up project-only orphan customers later)
        $linkedCustomerIds = array_values(array_unique(array_merge(
            $fetchIdsWhereIn('sales', 'customer_id', 'id', $saleIds),
            $fetchIdsWhereIn('bookings', 'customer_id', 'id', $bookingIds),
            $fetchIdsWhereIn('receipts', 'customer_id', 'id', $receiptIds)
        )));

        // Brokers linked to this project's sales/bookings/brokerages/deals & whether they belong ONLY to this project
        $saleNumbers = [];
        if (!empty($saleIds) && $tableExists('sales') && $hasCol('sales', 'sale_number')) {
            foreach (array_chunk($saleIds, 500) as $chunk) {
                $ph = implode(',', array_fill(0, count($chunk), '?'));
                $stmtSn = $pdo->prepare("SELECT `sale_number` FROM {$tbl('sales')} WHERE `id` IN ({$ph}) AND `sale_number` IS NOT NULL");
                $stmtSn->execute($chunk);
                foreach ($stmtSn->fetchAll(PDO::FETCH_COLUMN) as $sn) {
                    if ((string) $sn !== '') {
                        $saleNumbers[] = (string) $sn;
                    }
                }
            }
            $saleNumbers = array_values(array_unique($saleNumbers));
        }

        $linkedBrokerIds = array_values(array_unique(array_merge(
            $fetchIdsWhereIn('sales', 'broker_id', 'id', $saleIds),
            $fetchIdsWhereIn('bookings', 'broker_id', 'id', $bookingIds),
            $fetchIdsWhereIn('brokerages', 'broker_id', 'sale_id', $saleIds),
            $fetchIdsWhereIn('brokerages', 'broker_id', 'sale_unit_id', $saleUnitIds),
            $fetchIdsWhereIn('deals', 'broker_id', 'id', $dealIds)
        )));

        $orphanBrokerIds = [];
        $sharedBrokerIds = [];
        $brokerStillUsedInOtherProject = static function (int $brokerId, string $tblName, string $colName, array $excludedIds) use ($pdo, $tableExists, $hasCol, $tbl): bool {
            if (!$tableExists($tblName) || !$hasCol($tblName, 'broker_id')) {
                return false;
            }
            if (empty($excludedIds)) {
                $stmt = $pdo->prepare("SELECT 1 FROM {$tbl($tblName)} WHERE `broker_id` = ? LIMIT 1");
                $stmt->execute([$brokerId]);
                return $stmt->fetchColumn() !== false;
            }
            $ph = implode(',', array_fill(0, count($excludedIds), '?'));
            $stmt = $pdo->prepare("SELECT 1 FROM {$tbl($tblName)} WHERE `broker_id` = ? AND `{$colName}` NOT IN ({$ph}) LIMIT 1");
            $stmt->execute(array_merge([$brokerId], $excludedIds));
            return $stmt->fetchColumn() !== false;
        };

        foreach ($linkedBrokerIds as $bId) {
            $usedElsewhere =
                $brokerStillUsedInOtherProject($bId, 'sales', 'id', $saleIds) ||
                $brokerStillUsedInOtherProject($bId, 'bookings', 'id', $bookingIds) ||
                $brokerStillUsedInOtherProject($bId, 'brokerages', 'sale_id', $saleIds) ||
                $brokerStillUsedInOtherProject($bId, 'deals', 'id', $dealIds);

            if ($usedElsewhere) {
                $sharedBrokerIds[] = $bId;
            } else {
                $orphanBrokerIds[] = $bId;
            }
        }

        // Collect all Vouchers (primary ledger) tied to this project's transactions
        $pettyCashVoucherIds = $fetchIdsWhereIn('petty_cash_transactions', 'voucher_id', 'id', $pettyTxnIds);
        $voucherIds = array_values(array_unique(array_merge(
            $fetchIdsWhereIn('ra_bill_payments', 'voucher_id', 'id', $raPaymentIds),
            $fetchIdsWhereIn('site_expense_payments', 'voucher_id', 'id', $siteExpPaymentIds),
            $fetchIdsWhereIn('bill_payments', 'voucher_id', 'id', $billPaymentIds),
            $pettyCashVoucherIds,
            $fetchIdsWhereIn('petty_cash_entries', 'voucher_id', 'petty_cash_account_id', $pcaIds),
            $fetchIdsWhereIn('replenishment_requests', 'voucher_id', 'petty_cash_account_id', $pcaIds),
            $fetchIdsWhereIn('partner_allocations', 'voucher_id', 'id', $partnerAllocIds),
            $fetchIdsWhereIn('commission_entries', 'voucher_id', 'deal_id', $dealIds)
        )));

        if ($tableExists('vouchers') && $hasCol('vouchers', 'voucher_number')) {
            // Site expense bill vouchers: BILL-<site_expenses.voucher_number>
            if (!empty($siteExpenseIds) && $hasCol('site_expenses', 'voucher_number')) {
                foreach (array_chunk($siteExpenseIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtV = $pdo->prepare("
                        SELECT v.`id` FROM {$tbl('vouchers')} v
                        INNER JOIN {$tbl('site_expenses')} se ON v.`voucher_number` = CONCAT('BILL-', se.`voucher_number`)
                        WHERE se.`id` IN ({$ph})
                    ");
                    $stmtV->execute($chunk);
                    foreach ($stmtV->fetchAll(PDO::FETCH_COLUMN) as $vid) {
                        if ((int) $vid > 0) {
                            $voucherIds[] = (int) $vid;
                        }
                    }
                }
            }

            // Partner contribution vouchers: PRTC/<5-digit padded id>
            if (!empty($partnerContribIds)) {
                foreach ($partnerContribIds as $pcId) {
                    $vNo = 'PRTC/' . str_pad((string) $pcId, 5, '0', STR_PAD_LEFT);
                    $voucherIds = array_merge($voucherIds, $fetchIds("SELECT `id` FROM {$tbl('vouchers')} WHERE `voucher_number` = :vno", [':vno' => $vNo]));
                }
            }

            // Loan EMI & Prepayment/Foreclosure vouchers: PAY-LOAN-<loan_id>-% & PAY-LOAN-PAYOFF-<loan_id>-%
            foreach ($loanIds as $lId) {
                $voucherIds = array_merge(
                    $voucherIds,
                    $fetchIds("SELECT `id` FROM {$tbl('vouchers')} WHERE `voucher_number` LIKE :p1 OR `voucher_number` LIKE :p2", [
                        ':p1' => "PAY-LOAN-{$lId}-%",
                        ':p2' => "PAY-LOAN-PAYOFF-{$lId}-%",
                    ])
                );
            }

            // Customer cancellation refund vouchers: PY-REF-% with reference_no JSON target_id matching $saleIds
            if (!empty($saleIds) && $hasCol('vouchers', 'reference_no')) {
                $saleIdSet = array_flip($saleIds);
                $refundRows = $pdo->query("SELECT `id`, `reference_no` FROM {$tbl('vouchers')} WHERE `voucher_number` LIKE 'PY-REF-%'")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($refundRows as $rRow) {
                    $decoded = json_decode((string) ($rRow['reference_no'] ?? ''), true);
                    if (!is_array($decoded) || empty($decoded['allocations'])) {
                        continue;
                    }
                    foreach ($decoded['allocations'] as $allocItem) {
                        if (($allocItem['type'] ?? '') === 'refund' && isset($saleIdSet[(int) ($allocItem['target_id'] ?? 0)])) {
                            $voucherIds[] = (int) $rRow['id'];
                            break;
                        }
                    }
                }
            }

            // Broker payout vouchers (PV-BROKER-<broker_id>-%) for project-only brokers
            foreach ($orphanBrokerIds as $obId) {
                $voucherIds = array_merge(
                    $voucherIds,
                    $fetchIds("SELECT `id` FROM {$tbl('vouchers')} WHERE `voucher_number` LIKE :bp", [':bp' => "PV-BROKER-{$obId}-%"])
                );
            }

            $voucherIds = array_values(array_unique(array_filter($voucherIds, static fn (int $v): bool => $v > 0)));
        }

        // Collect all Double-Entry Journal Vouchers tied to this project's records
        $journalVoucherIds = [];
        if ($tableExists('journal_vouchers') && $tableExists('voucher_types')) {
            $vtRows = $pdo->query("SELECT `id`, `code` FROM {$tbl('voucher_types')}")->fetchAll(PDO::FETCH_ASSOC);
            $vtCodeToId = [];
            foreach ($vtRows as $vtRow) {
                $vtCodeToId[(string) $vtRow['code']] = (int) $vtRow['id'];
            }

            $jvTargets = [
                'SALES_BOOKING'        => $saleIds,
                'CUSTOMER_REFUND'      => $saleIds,
                'CUSTOMER_RECEIPT'     => $receiptIds,
                'LOAN_EMI_PAYMENT'     => $loanIds,
                'CONTRACTOR_RA_BILL'   => $raBillIds,
                'CONTRACTOR_PAYMENT'   => $raPaymentIds,
                'SITE_EXPENSE_BILL'    => $siteExpenseIds,
                'SITE_EXPENSE_PAYMENT' => $siteExpPaymentIds,
                'PARTNER_SHARE'        => $partnerAllocIds,
                'PARTNER_CONTRIBUTION' => $partnerContribIds,
                'PETTY_CASH_CONTRA'    => $pettyCashVoucherIds,
                'AGENT_PAYMENT'        => $orphanBrokerIds,
            ];

            foreach ($jvTargets as $vtCode => $refIds) {
                if (!isset($vtCodeToId[$vtCode]) || empty($refIds)) {
                    continue;
                }
                $vtId = $vtCodeToId[$vtCode];
                foreach (array_chunk($refIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtJv = $pdo->prepare("SELECT `id` FROM {$tbl('journal_vouchers')} WHERE `voucher_type_id` = ? AND `reference_id` IN ({$ph})");
                    $stmtJv->execute(array_merge([$vtId], $chunk));
                    foreach ($stmtJv->fetchAll(PDO::FETCH_COLUMN) as $jvId) {
                        if ((int) $jvId > 0) {
                            $journalVoucherIds[] = (int) $jvId;
                        }
                    }
                }
            }

            // Shared brokers (used across multiple projects): clear ONLY JV-AP & PV-BROKER vouchers mentioning this project's sale numbers
            if (!empty($sharedBrokerIds) && !empty($saleNumbers) && isset($vtCodeToId['AGENT_PAYMENT'])) {
                $apVtId = $vtCodeToId['AGENT_PAYMENT'];
                $matchedCreatedAts = [];
                foreach ($sharedBrokerIds as $sbId) {
                    $stmtAp = $pdo->prepare("SELECT `id`, `narration`, `created_at` FROM {$tbl('journal_vouchers')} WHERE `voucher_type_id` = :vtid AND `reference_id` = :bid");
                    $stmtAp->execute([':vtid' => $apVtId, ':bid' => $sbId]);
                    foreach ($stmtAp->fetchAll(PDO::FETCH_ASSOC) as $apRow) {
                        $narr = (string) ($apRow['narration'] ?? '');
                        foreach ($saleNumbers as $sn) {
                            if (stripos($narr, $sn) !== false) {
                                $journalVoucherIds[] = (int) $apRow['id'];
                                if (!empty($apRow['created_at'])) {
                                    $matchedCreatedAts[$sbId][] = (string) $apRow['created_at'];
                                }
                                break;
                            }
                        }
                    }

                    if ($tableExists('vouchers') && $hasCol('vouchers', 'voucher_number')) {
                        $stmtPv = $pdo->prepare("SELECT `id`, `narration`, `created_at` FROM {$tbl('vouchers')} WHERE `voucher_number` LIKE :bp");
                        $stmtPv->execute([':bp' => "PV-BROKER-{$sbId}-%"]);
                        $tsSet = array_flip($matchedCreatedAts[$sbId] ?? []);
                        foreach ($stmtPv->fetchAll(PDO::FETCH_ASSOC) as $pvRow) {
                            $pvNarr = (string) ($pvRow['narration'] ?? '');
                            $matched = isset($tsSet[(string) ($pvRow['created_at'] ?? '')]);
                            if (!$matched) {
                                foreach ($saleNumbers as $sn) {
                                    if (stripos($pvNarr, $sn) !== false) {
                                        $matched = true;
                                        break;
                                    }
                                }
                            }
                            if ($matched) {
                                $voucherIds[] = (int) $pvRow['id'];
                            }
                        }
                    }
                }
                $voucherIds = array_values(array_unique(array_filter($voucherIds, static fn (int $v): bool => $v > 0)));
            }

            $journalVoucherIds = array_values(array_unique($journalVoucherIds));
        }

        // ---------------------------------------------------------------------
        // 2. Compute Company Bank Account balance adjustments for this project
        // ---------------------------------------------------------------------
        $bankAdjustments = []; // [company_bank_account_id => delta]
        $addBankDelta = static function (int $bankId, float $delta) use (&$bankAdjustments): void {
            if ($bankId > 0 && abs($delta) > 0.0001) {
                $bankAdjustments[$bankId] = ($bankAdjustments[$bankId] ?? 0.0) + $delta;
            }
        };

        if ($tableExists('company_bank_accounts')) {
            // Inflows to revert (subtract): realized receipts
            if (!empty($receiptIds) && $tableExists('receipts') && $hasCol('receipts', 'company_bank_account_id')) {
                $realizedCond = $hasCol('receipts', 'realization_status') ? "AND `realization_status` = 'realized'" : '';
                foreach (array_chunk($receiptIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtR = $pdo->prepare("
                        SELECT `company_bank_account_id`, SUM(`amount`) AS total_amt
                        FROM {$tbl('receipts')}
                        WHERE `id` IN ({$ph}) AND `company_bank_account_id` IS NOT NULL {$realizedCond}
                        GROUP BY `company_bank_account_id`
                    ");
                    $stmtR->execute($chunk);
                    foreach ($stmtR->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $addBankDelta((int) $r['company_bank_account_id'], -1.0 * (float) $r['total_amt']);
                    }
                }
            }

            // Inflows to revert (subtract): non-historical partner contributions
            if (!empty($partnerContribIds) && $tableExists('partner_contributions') && $hasCol('partner_contributions', 'company_bank_account_id')) {
                $histCond = $hasCol('partner_contributions', 'is_historical') ? 'AND (`is_historical` = 0 OR `is_historical` IS NULL)' : '';
                foreach (array_chunk($partnerContribIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtPc = $pdo->prepare("
                        SELECT `company_bank_account_id`, SUM(`amount`) AS total_amt
                        FROM {$tbl('partner_contributions')}
                        WHERE `id` IN ({$ph}) AND `company_bank_account_id` IS NOT NULL {$histCond}
                        GROUP BY `company_bank_account_id`
                    ");
                    $stmtPc->execute($chunk);
                    foreach ($stmtPc->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $addBankDelta((int) $r['company_bank_account_id'], -1.0 * (float) $r['total_amt']);
                    }
                }
            }

            // Outflows to revert (add back): non-historical RA bill payments
            if (!empty($raPaymentIds) && $tableExists('ra_bill_payments') && $hasCol('ra_bill_payments', 'company_bank_account_id')) {
                $histCond = $hasCol('ra_bill_payments', 'is_historical') ? 'AND (`is_historical` = 0 OR `is_historical` IS NULL)' : '';
                foreach (array_chunk($raPaymentIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtRa = $pdo->prepare("
                        SELECT `company_bank_account_id`, SUM(`paid_amount`) AS total_amt
                        FROM {$tbl('ra_bill_payments')}
                        WHERE `id` IN ({$ph}) AND `company_bank_account_id` IS NOT NULL {$histCond}
                        GROUP BY `company_bank_account_id`
                    ");
                    $stmtRa->execute($chunk);
                    foreach ($stmtRa->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $addBankDelta((int) $r['company_bank_account_id'], (float) $r['total_amt']);
                    }
                }
            }

            // Outflows to revert (add back): non-historical site expense bank payments
            if (!empty($siteExpPaymentIds) && $tableExists('site_expense_payments') && $hasCol('site_expense_payments', 'company_bank_account_id')) {
                $histCond = $hasCol('site_expense_payments', 'is_historical') ? 'AND (`is_historical` = 0 OR `is_historical` IS NULL)' : '';
                $srcCond  = $hasCol('site_expense_payments', 'payment_source_type') ? "AND `payment_source_type` = 'bank'" : '';
                foreach (array_chunk($siteExpPaymentIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtSe = $pdo->prepare("
                        SELECT `company_bank_account_id`, SUM(`paid_amount`) AS total_amt
                        FROM {$tbl('site_expense_payments')}
                        WHERE `id` IN ({$ph}) AND `company_bank_account_id` IS NOT NULL {$srcCond} {$histCond}
                        GROUP BY `company_bank_account_id`
                    ");
                    $stmtSe->execute($chunk);
                    foreach ($stmtSe->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $addBankDelta((int) $r['company_bank_account_id'], (float) $r['total_amt']);
                    }
                }
            }

            // Outflows to revert (add back): non-historical partner allocations
            if (!empty($partnerAllocIds) && $tableExists('partner_allocations') && $hasCol('partner_allocations', 'company_bank_account_id')) {
                $histCond = $hasCol('partner_allocations', 'is_historical') ? 'AND (`is_historical` = 0 OR `is_historical` IS NULL)' : '';
                foreach (array_chunk($partnerAllocIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtPa = $pdo->prepare("
                        SELECT pa.`company_bank_account_id`, SUM(pa.`allocated_amount`) AS total_amt
                        FROM {$tbl('partner_allocations')} pa
                        LEFT JOIN {$tbl('vouchers')} v ON v.`id` = pa.`voucher_id`
                        WHERE pa.`id` IN ({$ph})
                          AND pa.`company_bank_account_id` IS NOT NULL
                          {$histCond}
                          AND (v.`id` IS NULL OR v.`narration` NOT LIKE '%[Historical]%')
                        GROUP BY pa.`company_bank_account_id`
                    ");
                    $stmtPa->execute($chunk);
                    foreach ($stmtPa->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $addBankDelta((int) $r['company_bank_account_id'], (float) $r['total_amt']);
                    }
                }
            }

            // Outflows to revert (add back): non-historical refund / loan vouchers tied to company_bank_account_id
            if (!empty($voucherIds) && $tableExists('vouchers') && $hasCol('vouchers', 'company_bank_account_id') && $tableExists('voucher_lines')) {
                foreach (array_chunk($voucherIds, 500) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $stmtLv = $pdo->prepare("
                        SELECT v.`company_bank_account_id`,
                               SUM(CASE WHEN vl.`credit` > 0 THEN vl.`credit` ELSE 0 END) AS bank_outflow
                        FROM {$tbl('vouchers')} v
                        INNER JOIN {$tbl('voucher_lines')} vl ON vl.`voucher_id` = v.`id`
                        WHERE v.`id` IN ({$ph})
                          AND v.`company_bank_account_id` IS NOT NULL
                          AND (v.`voucher_number` LIKE 'PY-REF-%' OR v.`voucher_number` LIKE 'PAY-LOAN-%' OR v.`voucher_number` LIKE 'PV-BROKER-%' OR v.`type` = 'Contra')
                          AND (v.`narration` IS NULL OR v.`narration` NOT LIKE '%[Historical]%')
                        GROUP BY v.`id`, v.`company_bank_account_id`
                    ");
                    $stmtLv->execute($chunk);
                    foreach ($stmtLv->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        // In a single-bank payment/contra voucher, total bank credit equals total voucher outflow
                        $addBankDelta((int) $r['company_bank_account_id'], (float) $r['bank_outflow']);
                    }
                }
            }
        }

        // ---------------------------------------------------------------------
        // 3. Execute Project-Wise Deletes (FK checks disabled inside transaction)
        // ---------------------------------------------------------------------
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
        $fkDisabled = true;

        // 3a. Sales, Bookings & Customer Installments
        $deleteWhereIn('collection_reminders', 'sale_id', $saleIds);
        $deleteWhereIn('emi_reschedule_logs', 'sale_id', $saleIds);
        $deleteWhereIn('customer_installments', 'sale_id', $saleIds);
        $deleteWhereIn('sale_status_logs', 'sale_id', $saleIds);
        $deleteWhereIn('sale_extra_works', 'sale_id', $saleIds);
        $deleteWhereIn('brokerages', 'sale_id', $saleIds);
        if (!empty($saleUnitIds)) {
            $deleteWhereIn('brokerages', 'sale_unit_id', $saleUnitIds);
        }
        $deleteWhereIn('sale_units', 'id', $saleUnitIds);
        $deleteWhereIn('commission_entries', 'deal_id', $dealIds);
        $deleteWhereIn('deals', 'id', $dealIds);
        $deleteWhereIn('payments', 'booking_id', $bookingIds);
        $deleteWhereIn('bookings', 'id', $bookingIds);
        $deleteWhereIn('sales', 'id', $saleIds);

        // 3b. Receipts & Cheque Realizations
        $deleteWhereIn('receipt_realization_logs', 'receipt_id', $receiptIds);
        if ($tableExists('receipt_stores')) {
            $rsIds = array_values(array_unique(array_merge(
                $hasCol('receipt_stores', 'project_id')
                    ? $fetchIds("SELECT `id` FROM {$tbl('receipt_stores')} WHERE `project_id` = :pid", [':pid' => $projectId])
                    : [],
                $fetchIdsWhereIn('receipt_stores', 'id', 'receipt_id', $receiptIds),
                $fetchIdsWhereIn('receipt_stores', 'id', 'unit_id', $unitIds)
            )));
            $deleteWhereIn('receipt_stores', 'id', $rsIds);
        }
        $deleteWhereIn('receipts', 'id', $receiptIds);

        // 3c. Contractor RA Bills, Site Expenses & Vendor Bills
        $deleteWhereIn('ra_bill_payments', 'id', $raPaymentIds);
        $deleteWhereIn('ra_bills', 'id', $raBillIds);
        $deleteWhereIn('site_expense_payments', 'id', $siteExpPaymentIds);
        $deleteWhereIn('site_expenses', 'id', $siteExpenseIds);
        $deleteWhereIn('bill_payments', 'id', $billPaymentIds);
        $deleteWhereIn('bills', 'id', $billIds);

        // 3d. Petty Cash Boxes, Accounts & Transactions
        $deleteWhereIn('petty_cash_transactions', 'id', $pettyTxnIds);
        $deleteWhereIn('petty_cash_boxes', 'id', $pettyBoxIds);
        $deleteWhereIn('petty_cash_entries', 'petty_cash_account_id', $pcaIds);
        $deleteWhereIn('replenishment_requests', 'petty_cash_account_id', $pcaIds);
        $deleteWhereIn('petty_cash_accounts', 'id', $pcaIds);

        // 3e. Loans, Partner Allocations, Contributions & Project Partner Shares
        $deleteWhereIn('loan_prepayments', 'loan_id', $loanIds);
        $deleteWhereIn('loan_disbursals', 'loan_id', $loanIds);
        $deleteWhereIn('loan_interest_logs', 'loan_id', $loanIds);
        $deleteWhereIn('emi_schedules', 'loan_id', $loanIds);
        $deleteWhereIn('loans', 'id', $loanIds);
        $deleteWhereIn('partner_allocations', 'id', $partnerAllocIds);
        $deleteWhereIn('partner_contributions', 'id', $partnerContribIds);
        $deleteByProjectId('partner_shares');

        // 3f. Project-Linked Vouchers & Journal Vouchers
        $deleteWhereIn('ledger_entries', 'voucher_id', $voucherIds);
        $deleteWhereIn('voucher_lines', 'voucher_id', $voucherIds);
        $deleteWhereIn('vouchers', 'id', $voucherIds);
        $deleteWhereIn('journal_entries', 'voucher_id', $journalVoucherIds);
        $deleteWhereIn('journal_vouchers', 'id', $journalVoucherIds);

        // 3g. DMS Documents, Approvals & Activity Logs linked to this project or its records
        if ($tableExists('dms_documents')) {
            if ($hasCol('dms_documents', 'reference_project_id')) {
                $stmtDms = $pdo->prepare("DELETE FROM {$tbl('dms_documents')} WHERE `reference_project_id` = :pid");
                $stmtDms->execute([':pid' => $projectId]);
                $recordDelete('dms_documents', $stmtDms->rowCount());
            }
            $deleteMorphRecords('dms_documents', 'documentable_type', 'documentable_id', [
                'App\\Models\\Project'     => [$projectId],
                'App\\Models\\Unit'        => $unitIds,
                'App\\Models\\Sale'        => $saleIds,
                'App\\Models\\Booking'     => $bookingIds,
                'App\\Models\\SiteExpense' => $siteExpenseIds,
                'App\\Models\\RaBill'      => $raBillIds,
                'App\\Models\\Loan'        => $loanIds,
            ]);
        }

        $deleteMorphRecords('approvals', 'approvable_type', 'approvable_id', [
            'App\\Models\\Project'     => [$projectId],
            'App\\Models\\Unit'        => $unitIds,
            'App\\Models\\Sale'        => $saleIds,
            'App\\Models\\Booking'     => $bookingIds,
            'App\\Models\\SiteExpense' => $siteExpenseIds,
            'App\\Models\\RaBill'      => $raBillIds,
            'App\\Models\\Loan'        => $loanIds,
        ]);

        $deleteMorphRecords('activity_logs', 'subject_type', 'subject_id', [
            'App\\Models\\Project'             => [$projectId],
            'App\\Models\\Unit'                => $unitIds,
            'App\\Models\\Sale'                => $saleIds,
            'App\\Models\\Booking'             => $bookingIds,
            'App\\Models\\Receipt'             => $receiptIds,
            'App\\Models\\SiteExpense'         => $siteExpenseIds,
            'App\\Models\\RaBill'              => $raBillIds,
            'App\\Models\\Loan'                => $loanIds,
            'App\\Models\\PartnerAllocation'   => $partnerAllocIds,
            'App\\Models\\PartnerContribution' => $partnerContribIds,
            'App\\Models\\Broker'              => $orphanBrokerIds,
        ]);

        // 3h. Clean up orphan customers & project-only brokers that ONLY belonged to this cleared project
        $deleteWhereIn('brokers', 'id', $orphanBrokerIds);
        if (!empty($linkedCustomerIds) && $tableExists('customers')) {
            $orphanCustomerIds = [];
            foreach ($linkedCustomerIds as $custId) {
                $stillUsed = false;
                foreach ([['sales', 'customer_id'], ['bookings', 'customer_id'], ['receipts', 'customer_id'], ['receipt_stores', 'customer_id']] as [$tblCheck, $colCheck]) {
                    if ($tableExists($tblCheck) && $hasCol($tblCheck, $colCheck)) {
                        $stmtChk = $pdo->prepare("SELECT 1 FROM {$tbl($tblCheck)} WHERE `{$colCheck}` = :cid LIMIT 1");
                        $stmtChk->execute([':cid' => $custId]);
                        if ($stmtChk->fetchColumn() !== false) {
                            $stillUsed = true;
                            break;
                        }
                    }
                }
                if (!$stillUsed) {
                    $orphanCustomerIds[] = $custId;
                }
            }
            $deleteWhereIn('customers', 'id', $orphanCustomerIds);
        }

        // 3i. Detach nullable project_id on preserved global master tables (never delete masters!)
        foreach (['engineers', 'chart_of_accounts', 'site_expense_categories', 'categories'] as $masterWithProj) {
            if ($tableExists($masterWithProj) && $hasCol($masterWithProj, 'project_id')) {
                $stmtNull = $pdo->prepare("UPDATE {$tbl($masterWithProj)} SET `project_id` = NULL WHERE `project_id` = :pid");
                $stmtNull->execute([':pid' => $projectId]);
            }
        }

        // 3j. Units, Unit Logs, Floors, Project-Scoped Unit Types & the Project row itself
        $deleteWhereIn('unit_rate_logs', 'unit_id', $unitIds);
        $deleteWhereIn('unit_status_logs', 'unit_id', $unitIds);
        $deleteWhereIn('hindustan_units', 'id', $unitIds);
        $deleteByProjectId('floors');
        // Preserve global unit_types (project_id IS NULL); delete only unit_types bound to this project
        $deleteByProjectId('unit_types');

        // Delete the selected project record itself from `projects`
        $stmtDelProj = $pdo->prepare("DELETE FROM {$tbl('projects')} WHERE `id` = :pid");
        $stmtDelProj->execute([':pid' => $projectId]);
        $recordDelete('projects', $stmtDelProj->rowCount());

        // ---------------------------------------------------------------------
        // 4. Adjust Company Bank Account balances & ensure an active project remains
        // ---------------------------------------------------------------------
        foreach ($bankAdjustments as $bankId => $delta) {
            $stmtBank = $pdo->prepare("
                UPDATE {$tbl('company_bank_accounts')}
                SET `current_balance` = ROUND(COALESCE(`current_balance`, 0) + :delta, 2)
                WHERE `id` = :bid
            ");
            $stmtBank->execute([':delta' => $delta, ':bid' => $bankId]);
        }

        $activatedProjectId = null;
        if (!empty($project['is_active']) && $hasCol('projects', 'is_active')) {
            $nextId = $pdo->query("SELECT `id` FROM {$tbl('projects')} ORDER BY `id` ASC LIMIT 1")->fetchColumn();
            if ($nextId !== false) {
                $activatedProjectId = (int) $nextId;
                $stmtAct = $pdo->prepare("UPDATE {$tbl('projects')} SET `is_active` = 1 WHERE `id` = :nid");
                $stmtAct->execute([':nid' => $activatedProjectId]);
            }
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
        $fkDisabled = false;
        $pdo->commit();

        return [
            'project'              => $project,
            'deleted_counts'       => $deletedCounts,
            'total_rows_deleted'   => array_sum($deletedCounts),
            'bank_adjustments'     => $bankAdjustments,
            'activated_project_id' => $activatedProjectId,
        ];
    } catch (Throwable $e) {
        if ($fkDisabled) {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
            } catch (Throwable $ignore) {}
        }
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$env = $parseEnvFile($envPath);

$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? 'hindustansystem';
$dbUser = $env['DB_USERNAME'] ?? 'root';
$dbPass = $env['DB_PASSWORD'] ?? '';
$prefix = ($env['DB_PREFIX'] ?? '') !== '' ? $env['DB_PREFIX'] : 'hindustansystem_';

$pdo = null;
$dbConnectionError = null;

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 1. Ensure password table exists in DB
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `{$prefix}data_clear_passwords` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `password_key` VARCHAR(255) NOT NULL,
            `description` VARCHAR(255) DEFAULT 'Master password to clear transactional data',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $countPwd = (int) $pdo->query("SELECT COUNT(*) FROM `{$prefix}data_clear_passwords`")->fetchColumn();
    if ($countPwd === 0) {
        $stmtSeed = $pdo->prepare("
            INSERT INTO `{$prefix}data_clear_passwords` (`password_key`, `description`, `is_active`, `created_at`, `updated_at`)
            VALUES (:pwd, :desc, 1, NOW(), NOW())
        ");
        $stmtSeed->execute([
            ':pwd'  => 'admin@123',
            ':desc' => 'Default Data Clear Password (editable in DB table hindustansystem_data_clear_passwords)',
        ]);
    }

    // 2. Ensure clear data logs table exists in DB
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `{$prefix}data_clear_logs` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `cleared_by` VARCHAR(150) NOT NULL,
            `ip_address` VARCHAR(64) DEFAULT NULL,
            `tables_cleared_count` INT NOT NULL DEFAULT 0,
            `tables_cleared` TEXT DEFAULT NULL,
            `status` VARCHAR(50) NOT NULL DEFAULT 'SUCCESS',
            `cleared_at` DATETIME NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (Throwable $e) {
    $dbConnectionError = $e->getMessage();
}

// Preserved Master, Users, Roles & Other Projects' Data (NEVER cleared)
$preservedMasterTables = [
    'users, roles, permissions & model_has_roles',
    'systems & erp_modules / erp_sub_modules',
    'other projects & all their data',
    'payment_modes, banks & cheque_statuses',
    'company_bank_accounts (master preserved, balance adjusted)',
    'accounts, chart_of_accounts & voucher_types',
    'engineers, employees & payroll tables',
    'payees, vendors & other-project brokers',
    'dms_categories & dms_document_types',
    'categories & site_expense_categories (master)',
    'global unit_types (without project_id)',
    'approval_rules & lock_in_periods',
    'data_clear_passwords & data_clear_logs',
];

// Project-Wise Data Cleared (ONLY rows matching selected project_id; NO table truncation)
$projectWiseDataTargets = [
    'projects (ONLY selected project row)',
    'floors & hindustan_units (for selected project)',
    'unit_rate_logs & unit_status_logs',
    'unit_types (ONLY project-specific rows)',
    'partner_shares, partner_allocations & partner_contributions',
    'sales, sale_units, sale_extra_works & sale_status_logs',
    'customer_installments, emi_reschedule_logs & collection_reminders',
    'bookings, payments, deals, brokerages, commission_entries & project-only brokers',
    'receipts, receipt_stores & receipt_realization_logs',
    'ra_bills & ra_bill_payments',
    'site_expenses & site_expense_payments',
    'bills & bill_payments',
    'petty_cash_boxes, petty_cash_transactions, petty_cash_accounts & entries',
    'loans, emi_schedules, loan_disbursals, prepayments & interest_logs',
    'linked vouchers, voucher_lines & ledger_entries',
    'linked journal_vouchers & journal_entries',
    'linked dms_documents, approvals, activity_logs & orphan customers',
];

$alertType = null;
$alertMessage = null;
$deletedSummary = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    $selectedProjectId = (int) ($_POST['project_id'] ?? 0);
    $enteredPassword = trim((string) ($_POST['password'] ?? ''));

    if ($selectedProjectId <= 0) {
        $alertType = 'error';
        $alertMessage = 'Please select a project to clear.';
    } elseif ($enteredPassword === '') {
        $alertType = 'error';
        $alertMessage = 'Please enter the database password to clear project data.';
    } else {
        $isValidPassword = false;
        $matchedActor = 'Database Admin';

        // Check 1: Verify against `hindustansystem_data_clear_passwords` table
        $stmtPwd = $pdo->query("SELECT `password_key`, `description` FROM `{$prefix}data_clear_passwords` WHERE `is_active` = 1");
        foreach ($stmtPwd->fetchAll() as $pRow) {
            $storedKey = (string) $pRow['password_key'];
            if (
                hash_equals($storedKey, $enteredPassword) ||
                (str_starts_with($storedKey, '$2y$') && password_verify($enteredPassword, $storedKey))
            ) {
                $isValidPassword = true;
                $matchedActor = 'DB Password Table (' . ($pRow['description'] ?: 'Master Key') . ')';
                break;
            }
        }

        // Check 2: Also allow active user passwords from `hindustansystem_users` table
        if (!$isValidPassword) {
            try {
                $stmtUsers = $pdo->query("SELECT `name`, `email`, `password` FROM `{$prefix}users` WHERE `status` = 'active'");
                foreach ($stmtUsers->fetchAll() as $uRow) {
                    $uHash = (string) ($uRow['password'] ?? '');
                    if ($uHash !== '' && (password_verify($enteredPassword, $uHash) || hash_equals($uHash, $enteredPassword))) {
                        $isValidPassword = true;
                        $matchedActor = ($uRow['name'] ?? 'User') . ' (' . ($uRow['email'] ?? '') . ')';
                        break;
                    }
                }
            } catch (Throwable $ignore) {}
        }

        if (!$isValidPassword) {
            $alertType = 'error';
            $alertMessage = 'Invalid Password! Password did not match any active record in hindustansystem_data_clear_passwords or hindustansystem_users.';
        } else {
            try {
                $result = clearProjectWiseData($pdo, $selectedProjectId, $prefix, $dbName);
                $deletedSummary = $result['deleted_counts'];
                $projName = (string) ($result['project']['name'] ?? ('Project #' . $selectedProjectId));

                $nowFormatted = date('Y-m-d H:i:s');
                $displayTime  = date('d M Y, h:i:s A');
                $ipAddress    = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

                $tableDetails = [];
                foreach ($deletedSummary as $tblName => $cnt) {
                    $tableDetails[] = "{$tblName} ({$cnt} rows)";
                }

                $stmtLog = $pdo->prepare("
                    INSERT INTO `{$prefix}data_clear_logs`
                        (`cleared_by`, `ip_address`, `tables_cleared_count`, `tables_cleared`, `status`, `cleared_at`, `created_at`)
                    VALUES
                        (:cleared_by, :ip_address, :cnt, :tables_list, 'PROJECT_CLEAR', :cleared_at, :created_at)
                ");
                $stmtLog->execute([
                    ':cleared_by'  => $matchedActor . " [Project #{$selectedProjectId}: {$projName}]",
                    ':ip_address'  => $ipAddress,
                    ':cnt'         => count($deletedSummary),
                    ':tables_list' => implode(', ', $tableDetails),
                    ':cleared_at'  => $nowFormatted,
                    ':created_at'  => $nowFormatted,
                ]);

                $alertType = 'success';
                $alertMessage = "Project \"{$projName}\" (#{$selectedProjectId}) data cleared successfully on {$displayTime}! ({$result['total_rows_deleted']} rows deleted across " . count($deletedSummary) . " tables; master tables, users, roles, and other projects preserved.)";
            } catch (Throwable $ex) {
                $alertType = 'error';
                $alertMessage = 'Error while clearing project data: ' . $ex->getMessage();
            }
        }
    }
}

// Fetch available projects with quick record counts
$projects = [];
if ($pdo !== null) {
    try {
        $projects = $pdo->query("
            SELECT p.`id`, p.`name`, p.`code`, p.`status`, p.`is_active`,
                   (SELECT COUNT(*) FROM `{$prefix}hindustan_units` u WHERE u.`project_id` = p.`id`) AS units_count,
                   (SELECT COUNT(*) FROM `{$prefix}sales` s WHERE s.`project_id` = p.`id`) AS sales_count
            FROM `{$prefix}projects` p
            ORDER BY p.`id` ASC
        ")->fetchAll();
    } catch (Throwable $ignore) {
        try {
            $projects = $pdo->query("SELECT `id`, `name`, `code`, `status`, `is_active` FROM `{$prefix}projects` ORDER BY `id` ASC")->fetchAll();
        } catch (Throwable $ignore2) {}
    }
}

// Fetch recent clear logs
$clearLogs = [];
if ($pdo !== null) {
    try {
        $clearLogs = $pdo->query("SELECT * FROM `{$prefix}data_clear_logs` ORDER BY `id` DESC LIMIT 25")->fetchAll();
    } catch (Throwable $ignore) {}
}
$formAction = htmlspecialchars((string) ($_SERVER['REQUEST_URI'] ?? '/clear-project-data'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hindustan ERP — Project-Wise Data Clear Utility</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            padding: 32px 16px;
            line-height: 1.5;
        }
        .container { max-width: 980px; margin: 0 auto; }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }
        .header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .title { font-size: 18px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.04em; }
        .subtitle { font-size: 12px; color: #64748b; margin-top: 2px; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .alert-warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 5px solid #d97706;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 13px;
            color: #92400e;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-left: 5px solid #059669;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #065f46;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 5px solid #dc2626;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #991b1b;
            margin-bottom: 20px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
        }
        .box h4 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 8px;
            font-weight: 800;
        }
        .tag-list { display: flex; flex-wrap: wrap; gap: 6px; }
        .tag {
            font-family: monospace;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 600;
        }
        .tag-keep { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .tag-clear { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .form-row {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
            background: #f8fafc;
            padding: 18px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        .form-group { flex: 1; min-width: 240px; }
        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 6px;
            letter-spacing: 0.05em;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            font-size: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            outline: none;
            background: #ffffff;
        }
        .form-group input:focus,
        .form-group select:focus { border-color: #a38c29; box-shadow: 0 0 0 3px rgba(163, 140, 41, 0.15); }
        .btn-danger {
            background: #dc2626;
            color: #ffffff;
            border: none;
            padding: 11px 22px;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-danger:hover { background: #b91c1c; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th {
            background: #1e293b;
            color: #ffffff;
            text-align: left;
            padding: 10px 12px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        tr:hover td { background: #f8fafc; }
        .mono { font-family: monospace; font-weight: 700; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="header-bar">
            <div>
                <div class="title">Hindustan ERP — Project-Wise Data Clear</div>
                <div class="subtitle">Deletes data ONLY for the selected project (including that project's row in <code>projects</code>). Tables are NOT truncated; Master, Users, Roles &amp; other projects remain untouched.</div>
            </div>
            <span class="badge">DB: <?= htmlspecialchars($dbName) ?> | Projects Found: <?= count($projects) ?></span>
        </div>

        <?php if ($dbConnectionError): ?>
            <div class="alert-error">
                Database Connection Error: <?= htmlspecialchars($dbConnectionError) ?>
            </div>
        <?php endif; ?>

        <?php if ($alertMessage): ?>
            <div class="<?= $alertType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($alertMessage) ?>
            </div>
            <script>
                window.addEventListener('DOMContentLoaded', function () {
                    alert(<?= json_encode($alertMessage) ?>);
                });
            </script>
        <?php endif; ?>

        <?php if (!empty($deletedSummary)): ?>
            <div class="box" style="margin-bottom: 20px;">
                <h4 style="color:#0f172a;">Deleted Row Summary (Selected Project Only)</h4>
                <div class="tag-list">
                    <?php foreach ($deletedSummary as $tblName => $cnt): ?>
                        <span class="tag tag-clear"><?= htmlspecialchars($tblName) ?>: <?= (int) $cnt ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="alert-warning">
            <strong>⚠️ ALERT:</strong> This removes all records linked to the <strong>selected project only</strong> (including its <code>projects</code> entry, floors, units, sales, bookings, receipts, RA bills, site expenses, loans, petty cash, partner records, and linked vouchers). All other projects, Master tables, Users, and Roles/Permissions will <strong>NOT</strong> be cleared.
        </div>

        <div class="grid-2">
            <div class="box">
                <h4 style="color:#166534;">✅ Preserved (Master, Users, Roles &amp; Other Projects)</h4>
                <div class="tag-list">
                    <?php foreach ($preservedMasterTables as $t): ?>
                        <span class="tag tag-keep"><?= htmlspecialchars($t) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="box">
                <h4 style="color:#991b1b;">🗑️ Cleared For Selected Project Only (Rows Deleted)</h4>
                <div class="tag-list">
                    <?php foreach ($projectWiseDataTargets as $t): ?>
                        <span class="tag tag-clear"><?= htmlspecialchars($t) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= $formAction ?>" onsubmit="const sel = document.getElementById('project_id'); const label = sel.options[sel.selectedIndex]?.text || 'selected project'; return confirm('⚠️ ALERT: Are you sure you want to permanently delete ALL data (including the projects row) for ' + label + '? Master tables, users, roles, and other projects will NOT be affected.');">
            <div class="form-row">
                <div class="form-group">
                    <label for="project_id">Select Project To Clear</label>
                    <select id="project_id" name="project_id" required>
                        <option value="">-- Choose Project --</option>
                        <?php foreach ($projects as $proj): ?>
                            <?php
                            $pId = (int) $proj['id'];
                            $pName = (string) ($proj['name'] ?? 'Project');
                            $pCode = (string) ($proj['code'] ?? '');
                            $uCnt = isset($proj['units_count']) ? (int) $proj['units_count'] : null;
                            $sCnt = isset($proj['sales_count']) ? (int) $proj['sales_count'] : null;
                            $activeTag = !empty($proj['is_active']) ? ' [ACTIVE]' : '';
                            $meta = $uCnt !== null ? " — Units: {$uCnt}, Sales: {$sCnt}" : '';
                            ?>
                            <option value="<?= $pId ?>">
                                #<?= $pId ?> — <?= htmlspecialchars($pName) ?><?= $pCode !== '' ? ' (' . htmlspecialchars($pCode) . ')' : '' ?><?= htmlspecialchars($activeTag . $meta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="password">Enter Database Clear Password (from <code><?= htmlspecialchars($prefix) ?>data_clear_passwords</code> or Active User Password)</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password to authorize project clear..." autocomplete="off">
                </div>
                <button type="submit" class="btn-danger">Clear Selected Project Data</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="header-bar" style="margin-bottom: 12px;">
            <div>
                <div class="title" style="font-size: 14px;">Clear Data Execution Logs (Stored in <code><?= htmlspecialchars($prefix) ?>data_clear_logs</code>)</div>
                <div class="subtitle">Audit history of full and project-wise data clear operations.</div>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date &amp; Time (IST)</th>
                        <th>Authorized By</th>
                        <th>IP Address</th>
                        <th>Tables Affected</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clearLogs)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center; color:#94a3b8; padding: 20px;">No data clear logs recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clearLogs as $log): ?>
                            <tr>
                                <td class="mono"><?= (int) $log['id'] ?></td>
                                <td class="mono"><?= htmlspecialchars(date('d M Y, h:i:s A', strtotime((string) $log['cleared_at']))) ?></td>
                                <td><?= htmlspecialchars((string) $log['cleared_by']) ?></td>
                                <td class="mono"><?= htmlspecialchars((string) ($log['ip_address'] ?? '—')) ?></td>
                                <td class="mono"><?= (int) $log['tables_cleared_count'] ?> tables</td>
                                <td><span class="tag tag-keep"><?= htmlspecialchars((string) $log['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
