<?php
declare(strict_types=1);

namespace App\Controllers\Admin\Cashflow;

final class HarianController
{
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
    }

    public function handle(): void
    {
        require_once $this->basePath . '/config/db.php';
        require_once $this->basePath . '/lib/auth.php';

        require_role('admin');
        db_ensure_cashflow_schema();

        $isPrint = (string)($_GET['print'] ?? '') === '1';

        $date = trim((string)($_GET['date'] ?? ''));
        $selectedDate = null;
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $selectedDate = $date;
        } else {
            $selectedDate = date('Y-m-d');
        }

        $tab = trim((string)($_GET['tab'] ?? ''));
        if (!in_array($tab, ['', 'harian', 'bulanan', 'tahunan'], true)) {
            $tab = '';
        }
        if ($tab === '') {
            $tab = 'harian';
        }

        $detailMode = false;
        $monthDetail = trim((string)($_GET['month'] ?? ''));
        $detailType = trim((string)($_GET['type'] ?? ''));
        $monthFirst = '';
        $monthLast = '';
        $detailTotal = 0.0;
        $detailRows = [];
        $detailExpenseGroups = [];
        $detailExpenseGroupTotals = [];
        $detailExpenseGroupKeys = [];
        $backHref = '';

        if (preg_match('/^\d{4}-\d{2}$/', $monthDetail) === 1 && in_array($detailType, ['income', 'expense'], true)) {
            $monthFirst = $monthDetail . '-01';
            $monthTs = strtotime($monthFirst);
            if ($monthTs !== false) {
                $monthLast = date('Y-m-t', $monthTs);

                $stmtSum = db()->prepare("SELECT COALESCE(SUM(amount), 0) AS total
                                          FROM cashflow
                                          WHERE flow_date >= ? AND flow_date <= ? AND flow_type = ?");
                $stmtSum->bind_param('sss', $monthFirst, $monthLast, $detailType);
                $stmtSum->execute();
                $sumRow = $stmtSum->get_result()->fetch_assoc() ?: ['total' => 0];
                $detailTotal = (float)($sumRow['total'] ?? 0);

                $stmtRows = db()->prepare("SELECT flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id, created_at
                                           FROM cashflow
                                           WHERE flow_date >= ? AND flow_date <= ? AND flow_type = ?
                                           ORDER BY flow_date DESC, created_at DESC, id DESC
                                           LIMIT 5000");
                $stmtRows->bind_param('sss', $monthFirst, $monthLast, $detailType);
                $stmtRows->execute();
                $detailRows = $stmtRows->get_result()->fetch_all(MYSQLI_ASSOC);

                $txCustomerById = [];
                foreach ($detailRows as &$r) {
                    if ($detailType === 'income') {
                        if (($r['ref_table'] ?? '') === 'transactions' && !empty($r['ref_id'])) {
                            $txId = (int)$r['ref_id'];
                            if ($txId > 0) {
                                if (!array_key_exists($txId, $txCustomerById)) {
                                    $stmtTx = db()->prepare('SELECT customer_name, customer_nik FROM transactions WHERE id = ? LIMIT 1');
                                    $stmtTx->bind_param('i', $txId);
                                    $stmtTx->execute();
                                    $txRow = $stmtTx->get_result()->fetch_assoc();
                                    $txCustomerById[$txId] = [
                                        'name' => trim((string)($txRow['customer_name'] ?? '')),
                                        'nik' => preg_replace('/\D+/', '', (string)($txRow['customer_nik'] ?? '')) ?? '',
                                    ];
                                }
                                $cust = (string)($txCustomerById[$txId]['name'] ?? '');
                                $custNik = (string)($txCustomerById[$txId]['nik'] ?? '');
                                $r['customer_name'] = $cust;
                                $r['customer_nik'] = $custNik;
                                $desc = (string)($r['description'] ?? '');
                                if ($cust !== '') {
                                    $descTrim = trim($desc);
                                    if (preg_match('/^Top\s*up/i', $descTrim) === 1) {
                                        $r['description'] = 'Top up';
                                    } elseif (stripos($descTrim, 'Pembayaran tunggakan') === 0) {
                                        $r['description'] = 'Bayar sewa';
                                    } elseif (stripos($descTrim, 'Cicilan transaksi') === 0) {
                                        $r['description'] = 'Bayar cicilan';
                                    } elseif (stripos($descTrim, 'Pendapatan sewa') === 0 || (($r['category'] ?? '') === 'rental')) {
                                        $r['description'] = 'Bayar sewa';
                                    } else {
                                        $descTrim = preg_replace('/\s*transaksi\s*#\s*\d+/i', '', $descTrim) ?? $descTrim;
                                        $descTrim = preg_replace('/\s*\([^)]*\)\s*$/', '', $descTrim) ?? $descTrim;
                                        $r['description'] = trim($descTrim);
                                    }
                                } else {
                                    $desc = preg_replace('/\s*transaksi\s*#\s*\d+/i', '', $desc);
                                    $r['description'] = trim($desc);
                                }
                            }
                        }
                    } else {
                        $desc = trim((string)($r['description'] ?? ''));
                        $desc = preg_replace('/^\[[^\]]+\]\s*/', '', $desc);
                        $r['description'] = $desc;
                    }
                }
                unset($r);

                if ($detailType === 'expense') {
                    $expenseIds = [];
                    foreach ($detailRows as $row) {
                        $cat = strtolower(trim((string)($row['category'] ?? '')));
                        if ($cat === '') {
                            $cat = 'lainnya';
                        }
                        if (!isset($detailExpenseGroups[$cat])) {
                            $detailExpenseGroups[$cat] = [];
                            $detailExpenseGroupTotals[$cat] = 0.0;
                        }
                        $detailExpenseGroups[$cat][] = $row;
                        $detailExpenseGroupTotals[$cat] += (float)($row['amount'] ?? 0);

                        $refTable = (string)($row['ref_table'] ?? '');
                        $refId = (int)($row['ref_id'] ?? 0);
                        if ($refTable === 'maintenance_expenses' && $refId > 0 && in_array($cat, ['cuci', 'servis'], true)) {
                            $expenseIds[] = $refId;
                        }
                    }

                    $expenseMotorByExpenseId = [];
                    $expenseIds = array_values(array_unique($expenseIds));
                    if ($expenseIds) {
                        $placeholders = implode(',', array_fill(0, count($expenseIds), '?'));
                        $sqlMe = "SELECT me.id, m.plate_number, m.model
                                  FROM maintenance_expenses me
                                  LEFT JOIN motors m ON m.id = me.motor_id
                                  WHERE me.id IN ($placeholders)";
                        $stmtMe = db()->prepare($sqlMe);
                        stmt_bind($stmtMe, str_repeat('i', count($expenseIds)), $expenseIds);
                        $stmtMe->execute();
                        $meRows = $stmtMe->get_result()->fetch_all(MYSQLI_ASSOC);
                        foreach ($meRows as $mr) {
                            $id = (int)($mr['id'] ?? 0);
                            if ($id <= 0) {
                                continue;
                            }
                            $expenseMotorByExpenseId[$id] = [
                                'plate' => trim((string)($mr['plate_number'] ?? '')),
                                'model' => trim((string)($mr['model'] ?? '')),
                            ];
                        }
                    }

                    if ($expenseMotorByExpenseId) {
                        foreach ($detailRows as &$r) {
                            $cat = strtolower(trim((string)($r['category'] ?? '')));
                            if (!in_array($cat, ['cuci', 'servis'], true)) {
                                continue;
                            }
                            $refTable = (string)($r['ref_table'] ?? '');
                            $refId = (int)($r['ref_id'] ?? 0);
                            if ($refTable !== 'maintenance_expenses' || $refId <= 0) {
                                continue;
                            }
                            $motor = $expenseMotorByExpenseId[$refId] ?? null;
                            if (is_array($motor)) {
                                $r['motor_plate'] = (string)($motor['plate'] ?? '');
                                $r['motor_model'] = (string)($motor['model'] ?? '');
                            }
                        }
                        unset($r);

                        foreach ($detailExpenseGroups as $catKey => &$groupRows) {
                            if (!in_array((string)$catKey, ['cuci', 'servis'], true)) {
                                continue;
                            }
                            foreach ($groupRows as &$gr) {
                                $refTable = (string)($gr['ref_table'] ?? '');
                                $refId = (int)($gr['ref_id'] ?? 0);
                                if ($refTable !== 'maintenance_expenses' || $refId <= 0) {
                                    continue;
                                }
                                $motor = $expenseMotorByExpenseId[$refId] ?? null;
                                if (is_array($motor)) {
                                    $gr['motor_plate'] = (string)($motor['plate'] ?? '');
                                    $gr['motor_model'] = (string)($motor['model'] ?? '');
                                }
                            }
                            unset($gr);
                        }
                        unset($groupRows);
                    }

                    $detailExpenseGroupKeys = array_keys($detailExpenseGroups);
                    $preferredOrder = ['operasional', 'servis', 'cuci'];
                    usort($detailExpenseGroupKeys, static function (string $a, string $b) use ($preferredOrder): int {
                        $ia = array_search($a, $preferredOrder, true);
                        $ib = array_search($b, $preferredOrder, true);
                        $ia = $ia === false ? 999 : $ia;
                        $ib = $ib === false ? 999 : $ib;
                        if ($ia !== $ib) {
                            return $ia <=> $ib;
                        }
                        return strcmp($a, $b);
                    });
                }

                $backStart = trim((string)($_GET['start'] ?? ''));
                $backEnd = trim((string)($_GET['end'] ?? ''));
                $back = ['tab' => 'bulanan'];
                if ($backStart !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $backStart) === 1) {
                    $back['start'] = $backStart;
                }
                if ($backEnd !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $backEnd) === 1) {
                    $back['end'] = $backEnd;
                }
                $backHref = '/pegi/admin/cashflow/harian.php?' . http_build_query($back);

                $detailMode = true;
            }
        }

        $sqlSummary = "SELECT
                            COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                            COALESCE(SUM(CASE WHEN flow_type = 'income' AND payment_method = 'cash' THEN amount ELSE 0 END), 0) AS total_income_cash,
                            COALESCE(SUM(CASE WHEN flow_type = 'income' AND payment_method = 'transfer' THEN amount ELSE 0 END), 0) AS total_income_transfer,
                            COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
                      FROM cashflow
                      WHERE flow_date = ?";
        $stmt = db()->prepare($sqlSummary);
        $stmt->bind_param('s', $selectedDate);
        $stmt->execute();
        $summaryDaily = $stmt->get_result()->fetch_assoc() ?: ['total_income' => 0, 'total_income_cash' => 0, 'total_income_transfer' => 0, 'total_expense' => 0];

        $sqlRows = "SELECT flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id, created_at
                    FROM cashflow
                    WHERE flow_date = ?
                    ORDER BY created_at DESC, id DESC
                    LIMIT 1000";
        $stmt2 = db()->prepare($sqlRows);
        $stmt2->bind_param('s', $selectedDate);
        $stmt2->execute();
        $rows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        $netDaily = (float)($summaryDaily['total_income'] ?? 0) - (float)($summaryDaily['total_expense'] ?? 0);
        $incomeRows = [];
        $expenseRows = [];
        $txCustomerNameById = [];
        foreach ($rows as $r) {
            if (($r['flow_type'] ?? '') === 'income') {
                $amount = (float)($r['amount'] ?? 0);
                if ($amount <= 0.00001) {
                    continue;
                }

                if (($r['ref_table'] ?? '') === 'transactions' && !empty($r['ref_id'])) {
                    $txId = (int)$r['ref_id'];
                    if ($txId > 0) {
                        if (!array_key_exists($txId, $txCustomerNameById)) {
                            $stmtTx = db()->prepare('SELECT customer_name FROM transactions WHERE id = ? LIMIT 1');
                            $stmtTx->bind_param('i', $txId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();
                            $txCustomerNameById[$txId] = trim((string)($txRow['customer_name'] ?? ''));
                        }
                        $cust = (string)($txCustomerNameById[$txId] ?? '');
                        $desc = (string)($r['description'] ?? '');
                        if ($cust !== '' && stripos($desc, 'Cicilan transaksi') === 0) {
                            $r['description'] = 'Bayar cicilan';
                        } elseif (preg_match('/^Top\s*up\s*sewa\s*transaksi/i', $desc) === 1) {
                            $r['description'] = 'Top-up Sewa Transaksi';
                        } elseif (preg_match('/^Pembayaran\s+tunggakan/i', $desc) === 1) {
                            $r['description'] = 'Pembayaran tunggakan';
                        }
                    }
                }

                $incomeRows[] = $r;
            } elseif (($r['flow_type'] ?? '') === 'expense') {
                $desc = trim((string)($r['description'] ?? ''));
                $desc = preg_replace('/^\[[^\]]+\]\s*/', '', $desc);
                $r['description'] = $desc;
                $expenseRows[] = $r;
            }
        }
        $incomeTotal = (float)($summaryDaily['total_income'] ?? 0);
        $expenseTotal = (float)($summaryDaily['total_expense'] ?? 0);

        $start = trim((string)($_GET['start'] ?? ''));
        $end = trim((string)($_GET['end'] ?? ''));
        $startDate = null;
        $endDate = null;
        if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $startDate = $start;
        }
        if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $endDate = $end;
        }

        $whereMonthly = '1=1';
        $typesMonthly = '';
        $paramsMonthly = [];
        if ($startDate) {
            $whereMonthly .= ' AND flow_date >= ?';
            $typesMonthly .= 's';
            $paramsMonthly[] = $startDate;
        }
        if ($endDate) {
            $whereMonthly .= ' AND flow_date <= ?';
            $typesMonthly .= 's';
            $paramsMonthly[] = $endDate;
        }

        $sqlSummaryMonthly = "SELECT
                            COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                            COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
                      FROM cashflow
                      WHERE $whereMonthly";
        $stmtMonthlySum = db()->prepare($sqlSummaryMonthly);
        stmt_bind($stmtMonthlySum, $typesMonthly, $paramsMonthly);
        $stmtMonthlySum->execute();
        $summaryMonthly = $stmtMonthlySum->get_result()->fetch_assoc() ?: ['total_income' => 0, 'total_expense' => 0];

        $sqlRowsMonthly = "SELECT
                        YEAR(flow_date) AS y,
                        MONTH(flow_date) AS m,
                        COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                        COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
                    FROM cashflow
                    WHERE $whereMonthly
                    GROUP BY YEAR(flow_date), MONTH(flow_date)
                    ORDER BY y DESC, m DESC
                    LIMIT 240";
        $stmtMonthlyRows = db()->prepare($sqlRowsMonthly);
        stmt_bind($stmtMonthlyRows, $typesMonthly, $paramsMonthly);
        $stmtMonthlyRows->execute();
        $rowsMonthly = $stmtMonthlyRows->get_result()->fetch_all(MYSQLI_ASSOC);

        $netMonthly = (float)($summaryMonthly['total_income'] ?? 0) - (float)($summaryMonthly['total_expense'] ?? 0);
        $incomeTotalMonthly = (float)($summaryMonthly['total_income'] ?? 0);
        $expenseTotalMonthly = (float)($summaryMonthly['total_expense'] ?? 0);

        $startYear = trim((string)($_GET['start_year'] ?? ''));
        $endYear = trim((string)($_GET['end_year'] ?? ''));
        $startY = null;
        $endY = null;
        if ($startYear !== '' && preg_match('/^\d{4}$/', $startYear)) {
            $startY = (int)$startYear;
        }
        if ($endYear !== '' && preg_match('/^\d{4}$/', $endYear)) {
            $endY = (int)$endYear;
        }

        $whereYearly = '1=1';
        $typesYearly = '';
        $paramsYearly = [];
        if ($startY !== null) {
            $whereYearly .= ' AND YEAR(flow_date) >= ?';
            $typesYearly .= 'i';
            $paramsYearly[] = $startY;
        }
        if ($endY !== null) {
            $whereYearly .= ' AND YEAR(flow_date) <= ?';
            $typesYearly .= 'i';
            $paramsYearly[] = $endY;
        }

        $sqlSummaryYearly = "SELECT
                            COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                            COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
                      FROM cashflow
                      WHERE $whereYearly";
        $stmtYearlySum = db()->prepare($sqlSummaryYearly);
        stmt_bind($stmtYearlySum, $typesYearly, $paramsYearly);
        $stmtYearlySum->execute();
        $summaryYearly = $stmtYearlySum->get_result()->fetch_assoc() ?: ['total_income' => 0, 'total_expense' => 0];

        $sqlRowsYearly = "SELECT
                        YEAR(flow_date) AS y,
                        COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                        COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
                    FROM cashflow
                    WHERE $whereYearly
                    GROUP BY YEAR(flow_date)
                    ORDER BY y DESC
                    LIMIT 50";
        $stmtYearlyRows = db()->prepare($sqlRowsYearly);
        stmt_bind($stmtYearlyRows, $typesYearly, $paramsYearly);
        $stmtYearlyRows->execute();
        $rowsYearly = $stmtYearlyRows->get_result()->fetch_all(MYSQLI_ASSOC);

        $netYearly = (float)($summaryYearly['total_income'] ?? 0) - (float)($summaryYearly['total_expense'] ?? 0);
        $incomeTotalYearly = (float)($summaryYearly['total_income'] ?? 0);
        $expenseTotalYearly = (float)($summaryYearly['total_expense'] ?? 0);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/cashflow/harian.php';
    }
}
