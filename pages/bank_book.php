<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

// ─── FILTERS ─────────────────────────────────────────────────────────────────
$selected_bank_id = isset($_GET['bank_id']) ? intval($_GET['bank_id']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date   = isset($_GET['to_date'])   ? $_GET['to_date']   : date('Y-m-d');

// ─── ALL BANK ACCOUNTS ───────────────────────────────────────────────────────
$banks_sql    = "SELECT * FROM bank_accounts ORDER BY bank_name";
$banks_result = mysqli_query($conn, $banks_sql);

// ─── SELECTED BANK DETAILS ───────────────────────────────────────────────────
$bank_data = null;
if ($selected_bank_id) {
    $bd = mysqli_query($conn, "SELECT * FROM bank_accounts WHERE id='$selected_bank_id'");
    $bank_data = mysqli_fetch_assoc($bd);
}

// ─── RUNNING BALANCE LEDGER ──────────────────────────────────────────────────
$opening_balance = 0;
$entries         = [];
$total_credit    = 0;
$total_debit     = 0;

if ($selected_bank_id && $bank_data) {
    // Get opening balance from bank_book or fallback to bank_accounts.balance
    $opening_sql = "SELECT amount FROM bank_book 
                    WHERE bank_id = '$selected_bank_id' 
                    AND entry_type = 'Opening Balance' 
                    ORDER BY id ASC LIMIT 1";
    $opening_res = mysqli_query($conn, $opening_sql);
    if ($opening_row = mysqli_fetch_assoc($opening_res)) {
        $opening_balance = floatval($opening_row['amount']);
    } else {
        $opening_balance = floatval($bank_data['balance']);
        $ins = "INSERT INTO bank_book (bank_id, entry_type, amount, description, date_time)
                VALUES ('$selected_bank_id', 'Opening Balance', '$opening_balance', 'Opening balance from account setup', NOW())";
        mysqli_query($conn, $ins);
    }
    
    $tx_sql = "SELECT * FROM bank_book
               WHERE bank_id = '$selected_bank_id'
               AND DATE(date_time) BETWEEN '$from_date' AND '$to_date'
               AND entry_type != 'Opening Balance'
               ORDER BY date_time ASC, id ASC";
    $tx_res = mysqli_query($conn, $tx_sql);
    
    while ($row = mysqli_fetch_assoc($tx_res)) {
        $entries[] = $row;
        if (in_array($row['entry_type'], ['Deposit', 'Online Receive'])) {
            $total_credit += $row['amount'];
        } else if (in_array($row['entry_type'], ['Withdrawal', 'Bank Expense'])) {
            $total_debit += $row['amount'];
        }
    }
}

$closing_balance = $opening_balance + $total_credit - $total_debit;

// ─── BADGE HELPER ─────────────────────────────────────────────────────────────
function entry_badge($type) {
    $map = [
        'Deposit'        => ['#22c55e', 'fas fa-arrow-down',    'Deposit'],
        'Online Receive' => ['#3b82f6', 'fas fa-mobile-alt',    'Online Receive'],
        'Withdrawal'     => ['#ef4444', 'fas fa-arrow-up',      'Withdrawal'],
        'Bank Expense'   => ['#f97316', 'fas fa-receipt',       'Bank Expense'],
    ];
    $b = $map[$type] ?? ['#6b7280', 'fas fa-circle', $type];
    return "<span class='entry-badge' style='background:{$b[0]}'><i class='{$b[1]}'></i> {$b[2]}</span>";
}
?>
<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bank Book Ledger</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
*{font-family:'Poppins',sans-serif;}
h1,h2,h3,h4,h5,h6{font-family:'Poppins',sans-serif;}
body{background:#f0f2f5;}

/* ── Page Header ── */
.page-header{
    background:linear-gradient(135deg,#A04657 0%,#6b2a36 100%);
    border-radius:16px;padding:26px 32px;margin-bottom:28px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;
}
.page-header h2{margin:0;font-size:26px;color:#fff;}
.page-header p{margin:4px 0 0;opacity:.9;font-size:13px;}
.btn-back{background:rgba(255,255,255,.18);color:#fff;padding:9px 20px;border-radius:9px;
    text-decoration:none;font-weight:600;font-size:13px;border:1px solid rgba(255,255,255,.3);transition:.2s;}
.btn-back:hover{background:rgba(255,255,255,.3);color:#fff;}

/* ── Cards ── */
.card-box{background:#fff;border-radius:15px;box-shadow:0 2px 12px rgba(0,0,0,.06);overflow:hidden;margin-bottom:24px;}
.card-head{background:linear-gradient(135deg,#A04657 0%,#6b2a36 100%);padding:15px 22px;color:#fff;}
.card-head h4{margin:0;font-size:17px;color:#fff;}
.card-head i{margin-right:9px;}
.card-body{padding:22px;}

/* ── Filter bar ── */
.filter-bar{background:#fff;border-radius:14px;padding:18px 22px;
    box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:22px;
    display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;}
.filter-bar label{font-size:12px;font-weight:600;color:#555;margin-bottom:5px;display:block;}
.filter-bar .form-control,.filter-bar .form-select{
    border:2px solid #e5e7eb;border-radius:9px;padding:9px 14px;
    font-size:13px;font-weight:500;min-width:160px;}
.filter-bar .form-control:focus,.filter-bar .form-select:focus{
    border-color:#A04657;box-shadow:0 0 0 3px rgba(160,70,87,.1);}
.btn-filter{background:linear-gradient(135deg,#A04657,#6b2a36);color:#fff;
    border:none;padding:10px 22px;border-radius:9px;font-weight:600;font-size:13px;cursor:pointer;}
.btn-filter:hover{opacity:.9;}
.btn-reset{background:#6c757d;color:#fff;border:none;padding:10px 18px;
    border-radius:9px;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.btn-reset:hover{background:#5a6268;color:#fff;}

/* ── Summary cards ── */
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px;margin-bottom:22px;}
.sum-card{border-radius:13px;padding:18px;text-align:center;}
.sum-card.opening{background:linear-gradient(135deg,#f0f4ff,#dbeafe);border-left:4px solid #3b82f6;}
.sum-card.credit {background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-left:4px solid #22c55e;}
.sum-card.debit  {background:linear-gradient(135deg,#fff5f5,#fee2e2);border-left:4px solid #ef4444;}
.sum-card.closing{background:linear-gradient(135deg,#fdf4ff,#f3e8ff);border-left:4px solid #a855f7;}
.sum-label{font-size:11px;font-weight:600;letter-spacing:.4px;text-transform:uppercase;margin-bottom:8px;}
.sum-amount{font-size:20px;font-weight:800;}
.sum-count{font-size:11px;margin-top:4px;opacity:.7;}

/* ── Bank info strip ── */
.bank-strip{background:linear-gradient(135deg,#e8f5e9,#c8e6c9);
    border-radius:11px;padding:14px 18px;margin-bottom:18px;
    display:flex;flex-wrap:wrap;gap:18px;align-items:center;border-left:4px solid #28a745;}
.bank-strip-item{font-size:13px;color:#1b5e20;font-weight:500;}
.bank-strip-item strong{color:#145a32;font-weight:700;}

/* ── Ledger Table ── */
.ledger-table{width:100%;border-collapse:separate;border-spacing:0;}
.ledger-table thead tr th{
    background:#f8f9fa;font-weight:700;font-size:12px;color:#444;
    padding:12px 14px;border-bottom:2px solid #e5e7eb;
    text-transform:uppercase;white-space:nowrap;}
.ledger-table tbody tr td{
    padding:11px 14px;font-weight:500;font-size:13px;
    border-bottom:1px solid #f0f2f5;vertical-align:middle;}
.ledger-table tbody tr:hover{background:#fafbff;}
.row-opening td{background:#eff6ff !important;font-weight:700 !important;color:#1d4ed8;}
.row-closing td{background:#f5f3ff !important;font-weight:700 !important;color:#6d28d9;border-top:2px solid #c4b5fd !important;}
.sr-num{font-weight:700;color:#A04657;font-size:13px;}

.entry-badge{display:inline-flex;align-items:center;gap:5px;
    padding:4px 11px;border-radius:20px;font-size:11px;font-weight:700;color:#fff;white-space:nowrap;}
.credit-amt{color:#16a34a;font-weight:700;}
.debit-amt {color:#dc2626;font-weight:700;}
.balance-amt{font-weight:800;}
.balance-pos{color:#1d4ed8;}
.balance-neg{color:#dc2626;}

.empty-state{text-align:center;padding:50px 20px;color:#777;}
.empty-state i{font-size:52px;display:block;margin-bottom:14px;opacity:.25;}

/* Buttons for PDF/Print (screen only) */
.btn-print, .btn-pdf-download{background:#fff;color:#A04657;border:2px solid #A04657;
    padding:8px 18px;border-radius:9px;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:7px;}
.btn-print:hover, .btn-pdf-download:hover{background:#A04657;color:#fff;}

/* PDF-only header (hidden by default, shown during PDF generation) */
.pdf-header-only {
    display: none;
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    border-radius: 20px;
    color: white;
}
.pdf-header-only .logo-img {
    width: 60px;
    height: auto;
    margin-bottom: 10px;
}
.pdf-header-only h1 { margin: 0; font-size: 24px; }
.pdf-header-only p { margin: 5px 0 0; opacity: 0.9; }

/* ── Print styles (screen only, for the old direct print ─ we'll replace with new window print) ── */
@media print {
    #sidebar, .page-header .btn-back, .filter-bar, .card-head .btn-print, .card-head .btn-pdf-download,
    nav, footer, .mobile-bottom-nav { display: none !important; }
    body { background: #fff !important; margin: 0; padding: 0; }
    .container-fluid { padding: 0 !important; margin: 0 !important; }
    .card-box { box-shadow: none !important; border: 1px solid #ddd; break-inside: avoid; page-break-inside: avoid; }
    .page-header { background: #A04657 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .bank-strip, .summary-grid, .ledger-table { break-inside: avoid; }
    .ledger-table thead { display: table-header-group; }
    .ledger-table tr { break-inside: avoid; page-break-inside: avoid; }
}
</style>
</head>
<body>
<div class="container-fluid">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2><i class="fas fa-university"></i> Bank Book Ledger</h2>
            <p>Complete bank transaction history with running balance — all modules</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if($selected_bank_id): ?>
            <a href="#" class="btn-print" onclick="printBankBook(); return false;">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="#" class="btn-pdf-download" onclick="downloadPDF(); return false;">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
            <?php endif; ?>
            <a href="bank_accounts.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Bank Accounts
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="" id="filterForm">
        <div class="filter-bar">
            <div>
                <label><i class="fas fa-university"></i> Bank Account</label>
                <select name="bank_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Select Bank --</option>
                    <?php
                    mysqli_data_seek($banks_result, 0);
                    while ($b = mysqli_fetch_assoc($banks_result)):
                        $sel = ($selected_bank_id == $b['id']) ? 'selected' : '';
                    ?>
                    <option value="<?php echo $b['id']; ?>" <?php echo $sel; ?>>
                        <?php echo htmlspecialchars($b['bank_name'].' — '.$b['account_title']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label><i class="fas fa-calendar"></i> From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?php echo $from_date; ?>">
            </div>
            <div>
                <label><i class="fas fa-calendar-check"></i> To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?php echo $to_date; ?>">
            </div>
            <?php if($selected_bank_id): ?>
            <input type="hidden" name="bank_id" value="<?php echo $selected_bank_id; ?>">
            <?php endif; ?>
            <div>
                <label>&nbsp;</label>
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
            </div>
            <div>
                <label>&nbsp;</label>
                <a href="bank_book.php" class="btn-reset"><i class="fas fa-undo"></i> Reset</a>
            </div>
        </div>
    </form>

    <!-- Visible Report Content (screen view) -->
    <div id="reportContent" style="background:#fff; padding:20px; border-radius:15px;">
        <?php if($selected_bank_id && $bank_data): ?>
            <!-- Bank Strip -->
            <div class="bank-strip">
                <div class="bank-strip-item"><i class="fas fa-university"></i> <strong><?php echo htmlspecialchars($bank_data['bank_name']); ?></strong></div>
                <div class="bank-strip-item"><i class="fas fa-user"></i> <strong><?php echo htmlspecialchars($bank_data['account_title']); ?></strong></div>
                <div class="bank-strip-item"><i class="fas fa-credit-card"></i> <strong><?php echo htmlspecialchars($bank_data['account_number'] ?? '—'); ?></strong></div>
                <div class="bank-strip-item"><i class="fas fa-calendar"></i>
                    <strong><?php echo date('d M Y', strtotime($from_date)); ?></strong> to <strong><?php echo date('d M Y', strtotime($to_date)); ?></strong>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="sum-card opening">
                    <div class="sum-label"><i class="fas fa-play-circle"></i> Opening Balance</div>
                    <div class="sum-amount">Rs <?php echo number_format(abs($opening_balance), 2); ?></div>
                    <div class="sum-count"><?php echo $opening_balance >= 0 ? 'Dr Balance' : 'Cr Balance'; ?></div>
                </div>
                <div class="sum-card credit">
                    <div class="sum-label"><i class="fas fa-arrow-down"></i> Total Debit (IN)</div>
                    <div class="sum-amount">Rs <?php echo number_format($total_credit, 2); ?></div>
                    <div class="sum-count">Deposits & Online Receives</div>
                </div>
                <div class="sum-card debit">
                    <div class="sum-label"><i class="fas fa-arrow-up"></i> Total Credit (OUT)</div>
                    <div class="sum-amount">Rs <?php echo number_format($total_debit, 2); ?></div>
                    <div class="sum-count">Withdrawals & Expenses</div>
                </div>
                <div class="sum-card closing">
                    <div class="sum-label"><i class="fas fa-flag-checkered"></i> Closing Balance</div>
                    <div class="sum-amount">Rs <?php echo number_format(abs($closing_balance), 2); ?></div>
                    <div class="sum-count"><?php echo $closing_balance >= 0 ? 'Dr Balance' : 'Cr Balance'; ?></div>
                </div>
            </div>

            <!-- Ledger Table -->
            <div class="card-box">
                <div class="card-head d-flex align-items-center justify-content-between">
                    <h4><i class="fas fa-history"></i> Transaction Ledger</h4>
                    <span><?php echo count($entries); ?> records</span>
                </div>
                <div class="card-body" style="padding:0;">
                    <div class="table-responsive">
                        <table class="ledger-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">Sr#</th>
                                    <th>Date</th>
                                    <th>Transaction Type</th>
                                    <th>Description</th>
                                    <th>Ref#</th>
                                    <th class="text-end">Debit (IN) Rs</th>
                                    <th class="text-end">Credit (OUT) Rs</th>
                                    <th class="text-end">Balance (Rs)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $run_bal = $opening_balance;
                                $sr = 1;
                                ?>
                                <!-- Opening Balance Row -->
                                <tr class="row-opening">
                                    <td class="sr-num">—</td>
                                    <td><?php echo date('d-m-Y', strtotime($from_date)); ?></td>
                                    <td><span class="entry-badge" style="background:#1d4ed8;"><i class="fas fa-play-circle"></i> Opening Balance</span></td>
                                    <td colspan="2" style="color:#1d4ed8;">Opening balance from bank book</td>
                                    <td class="text-end"><?php if($opening_balance > 0): ?><span class="credit-amt">Rs <?php echo number_format($opening_balance, 2); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td class="text-end"><?php if($opening_balance < 0): ?><span class="debit-amt">Rs <?php echo number_format(abs($opening_balance), 2); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td class="text-end"><span class="balance-amt <?php echo $run_bal >= 0 ? 'balance-pos' : 'balance-neg'; ?>">Rs <?php echo number_format(abs($run_bal), 2); ?> <small><?php echo $run_bal >= 0 ? 'Dr' : 'Cr'; ?></small></span></td>
                                 </tr>

                                <?php if (count($entries) > 0):
                                    foreach ($entries as $entry):
                                        $is_credit = in_array($entry['entry_type'], ['Deposit', 'Online Receive']);
                                        if ($is_credit) $run_bal += $entry['amount'];
                                        else $run_bal -= $entry['amount'];
                                ?>
                                <tr>
                                    <td class="sr-num"><?php echo $sr++; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($entry['date_time'])); ?><br><small><?php echo date('h:i A', strtotime($entry['date_time'])); ?></small></td>
                                    <td><?php echo entry_badge($entry['entry_type']); ?></td>
                                    <td><?php echo htmlspecialchars($entry['description'] ?: '—'); ?></td>
                                    <td><?php echo htmlspecialchars($entry['reference_no'] ?: '—'); ?></td>
                                    <td class="text-end"><?php if($is_credit): ?><span class="credit-amt">Rs <?php echo number_format($entry['amount'], 2); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td class="text-end"><?php if(!$is_credit): ?><span class="debit-amt">Rs <?php echo number_format($entry['amount'], 2); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td class="text-end"><span class="balance-amt <?php echo $run_bal >= 0 ? 'balance-pos' : 'balance-neg'; ?>">Rs <?php echo number_format(abs($run_bal), 2); ?> <small><?php echo $run_bal >= 0 ? 'Dr' : 'Cr'; ?></small></span></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr><td colspan="8"><div class="empty-state"><i class="fas fa-receipt"></i><p>No transactions in this date range</p><small>Try changing the date filter above</small></div></td></tr>
                                <?php endif; ?>

                                <!-- Closing Balance Row -->
                                <tr class="row-closing">
                                    <td colspan="5" class="text-end fw-bold text-purple">
                                        <i class="fas fa-flag-checkered"></i> CLOSING BALANCE
                                        &nbsp;|&nbsp; Total Credit: <span style="color:#16a34a;">Rs <?php echo number_format($total_credit, 2); ?></span>
                                        &nbsp;|&nbsp; Total Debit: <span style="color:#dc2626;">Rs <?php echo number_format($total_debit, 2); ?></span>
                                    </td>
                                    <td class="text-end"><span class="credit-amt">Rs <?php echo number_format($total_credit, 2); ?></span></td>
                                    <td class="text-end"><span class="debit-amt">Rs <?php echo number_format($total_debit, 2); ?></span></td>
                                    <td class="text-end"><span class="balance-amt <?php echo $closing_balance >= 0 ? 'balance-pos' : 'balance-neg'; ?>">Rs <?php echo number_format(abs($closing_balance), 2); ?> <small><?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></small></span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif($selected_bank_id && !$bank_data): ?>
            <div class="card-box"><div class="card-body empty-state"><i class="fas fa-exclamation-circle"></i><p>Bank account not found.</p></div></div>
        <?php else: ?>
            <div class="card-box"><div class="card-body empty-state"><i class="fas fa-university"></i><p style="font-size:15px;font-weight:600;">Select a Bank Account</p><small>Choose a bank from the filter bar to view its complete transaction ledger</small></div></div>
        <?php endif; ?>
    </div><!-- end reportContent -->

    <!-- ==================== HIDDEN PRINT TEMPLATE ==================== -->
    <div id="printTemplateBankBook" style="display: none;">
        <!-- Header with logo and company info -->
        <div class="print-header">
            <div class="print-logo">
                <img src="../assets/images/shell.png" alt="Logo" class="print-logo-img" style="width: 72px;" onerror="this.style.display='none'">
                <div class="print-title">
                    <h1>ALFATEH PETROLEUM SERVICES</h1>
                    <p>Complete Fuel Station Management Solution</p>
                    <p class="print-address">Tando Muhammad Khan</p>
                    <p class="print-address">Ashok: 03008378775</p>
                </div>
            </div>
        </div>

        <div class="print-report-title">
            <h2>BANK BOOK LEDGER</h2>
            <p>Printed on: <?php echo date('d-m-Y H:i:s'); ?></p>
        </div>

        <!-- Bank Info -->
        <div class="print-info">
            <div class="print-info-row"><span class="print-label">Bank Name:</span><span class="print-value"><?php echo htmlspecialchars($bank_data['bank_name'] ?? ''); ?></span></div>
            <div class="print-info-row"><span class="print-label">Account Title:</span><span class="print-value"><?php echo htmlspecialchars($bank_data['account_title'] ?? ''); ?></span></div>
            <div class="print-info-row"><span class="print-label">Account Number:</span><span class="print-value"><?php echo htmlspecialchars($bank_data['account_number'] ?? '—'); ?></span></div>
            <div class="print-info-row"><span class="print-label">Period:</span><span class="print-value"><?php echo date('d-m-Y', strtotime($from_date)); ?> to <?php echo date('d-m-Y', strtotime($to_date)); ?></span></div>
        </div>

        <!-- Summary -->
        <div class="print-summary">
            <div class="print-summary-item"><span>Opening:</span> <strong>Rs <?php echo number_format(abs($opening_balance), 2); ?> <?php echo $opening_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></div>
            <div class="print-summary-item"><span>Debit (IN):</span> <strong>Rs <?php echo number_format($total_credit, 2); ?></strong></div>
            <div class="print-summary-item"><span>Credit (OUT):</span> <strong>Rs <?php echo number_format($total_debit, 2); ?></strong></div>
            <div class="print-summary-item"><span>Closing:</span> <strong>Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></div>
        </div>

        <!-- Transactions Table -->
        <div class="print-table">
            <table class="print-transaction-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Transaction Type</th>
                        <th>Description</th>
                        <th>Ref#</th>
                        <th>Debit (IN) Rs</th>
                        <th>Credit (OUT) Rs</th>
                        <th>Balance (Rs)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $print_run_bal = $opening_balance;
                    $print_sr = 1;
                    // Opening Balance
                    echo '<tr class="print-opening">
                        <td>—</td>
                        <td>'.date('d-m-Y', strtotime($from_date)).'</td>
                        <td>Opening Balance</td>
                        <td colspan="2">Opening balance from bank book</td>
                        <td class="print-credit-amt">'.($opening_balance > 0 ? 'Rs '.number_format($opening_balance, 2) : '—').'</td>
                        <td class="print-debit-amt">'.($opening_balance < 0 ? 'Rs '.number_format(abs($opening_balance), 2) : '—').'</td>
                        <td class="print-balance">Rs '.number_format(abs($print_run_bal), 2).' '.($print_run_bal >= 0 ? 'Dr' : 'Cr').'</td>
                    </tr>';
                    foreach($entries as $entry):
                        $is_credit = in_array($entry['entry_type'], ['Deposit', 'Online Receive']);
                        if ($is_credit) $print_run_bal += $entry['amount'];
                        else $print_run_bal -= $entry['amount'];
                    ?>
                    <tr>
                        <td><?php echo $print_sr++; ?></td>
                        <td><?php echo date('d-m-Y h:i A', strtotime($entry['date_time'])); ?></td>
                        <td><?php echo $entry['entry_type']; ?></td>
                        <td><?php echo htmlspecialchars($entry['description'] ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars($entry['reference_no'] ?: '—'); ?></td>
                        <td class="print-credit-amt"><?php echo $is_credit ? 'Rs '.number_format($entry['amount'], 2) : '—'; ?></td>
                        <td class="print-debit-amt"><?php echo !$is_credit ? 'Rs '.number_format($entry['amount'], 2) : '—'; ?></td>
                        <td class="print-balance">Rs <?php echo number_format(abs($print_run_bal), 2); ?> <?php echo $print_run_bal >= 0 ? 'Dr' : 'Cr'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <!-- Closing row -->
                    <tr class="print-closing">
                        <td colspan="5" style="text-align:right; font-weight:bold;">CLOSING BALANCE</td>
                        <td class="print-credit-amt">Rs <?php echo number_format($total_credit, 2); ?></td>
                        <td class="print-debit-amt">Rs <?php echo number_format($total_debit, 2); ?></td>
                        <td class="print-balance">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="print-footer">
            <div class="print-signature"><div>_____________________</div><div>Authorized Signature</div></div>
            <div class="print-stamp"><div>_____________________</div><div>Company Stamp</div></div>
            <div class="print-date"><div>Printed on: <?php echo date('d-m-Y H:i:s'); ?></div></div>
        </div>
        <div class="print-footer-note">
            <p>This is a computer generated document and does not require signature.</p>
            <p>&copy; <?php echo date('Y'); ?> ALFATEH PETROLEUM SERVICES - All Rights Reserved</p>
        </div>
    </div>

    <!-- ==================== HIDDEN PDF TEMPLATE ==================== -->
    <div id="report-content-bank-book-pdf" style="display: none;">
        <!-- PDF HEADER (colorful gradient) -->
        <div style="display: block; text-align: center; margin-bottom: 30px; padding: 20px; background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%); border-radius: 20px; color: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
            <div style="display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 15px;">
                <img src="../assets/images/shell.png" alt="Logo" style="width: 72px; height: auto;">
                <div class="company-info">
                    <h1 style="margin:0; font-size:28px; letter-spacing:1px; font-weight:800;">ALFATEH PETROLEUM SERVICES</h1>
                    <p style="margin:5px 0 0; font-size:14px; opacity:0.9;">Complete Fuel Station Management Solution</p>
                    <p style="margin:0; font-size:13px; font-weight:500;">Tando Muhammad Khan</p>
                    <p style="margin:0; font-size:13px; font-weight:500;">Ashok: 03008378775</p>
                </div>
            </div>
            <div style="height:2px; background:rgba(255,255,255,0.3); width:80%; margin:15px auto;"></div>
            <div>
                <h2 style="margin:0 0 10px; font-size:24px; font-weight:700; letter-spacing:2px;">BANK BOOK LEDGER</h2>
                <div style="display:flex; justify-content:center; gap:30px; font-size:14px; background:rgba(0,0,0,0.2); padding:10px 20px; border-radius:50px; width:fit-content; margin:0 auto;">
                    <span><strong>Printed on:</strong> <?php echo date('d-m-Y H:i:s'); ?></span>
                </div>
            </div>
        </div>

        <!-- Bank Info -->
        <div style="background:#f8f9fa; border:1px solid #dee2e6; border-radius:8px; padding:15px; margin-bottom:20px; display:grid; grid-template-columns: repeat(2, 1fr); gap:10px;">
            <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Bank Name:</div><div style="flex:1; color:#333;"><strong><?php echo htmlspecialchars($bank_data['bank_name'] ?? ''); ?></strong></div></div>
            <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Account Title:</div><div style="flex:1; color:#333;"><strong><?php echo htmlspecialchars($bank_data['account_title'] ?? ''); ?></strong></div></div>
            <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Account No:</div><div style="flex:1; color:#333;"><?php echo htmlspecialchars($bank_data['account_number'] ?? '—'); ?></div></div>
            <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Period:</div><div style="flex:1; color:#333;"><?php echo date('d-m-Y', strtotime($from_date)); ?> to <?php echo date('d-m-Y', strtotime($to_date)); ?></div></div>
        </div>

        <!-- Summary -->
        <div style="display:flex; justify-content:space-around; background:#e9ecef; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center;">
            <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Opening:</span><strong>Rs <?php echo number_format(abs($opening_balance), 2); ?> <?php echo $opening_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></div>
            <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Debit (IN):</span><strong style="color:#16a34a;">Rs <?php echo number_format($total_credit, 2); ?></strong></div>
            <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Credit (OUT):</span><strong style="color:#dc2626;">Rs <?php echo number_format($total_debit, 2); ?></strong></div>
            <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Closing:</span><strong style="color:#6d28d9;">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></div>
        </div>

        <!-- Transaction Table (PDF) -->
        <div style="margin-bottom:20px; overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:11px; table-layout:fixed;">
                <thead>
                    <tr>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:5%;">#</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Date</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Type</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:25%;">Description</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Ref#</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Debit (IN) Rs</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Credit (OUT) Rs</th>
                        <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:14%;">Balance (Rs)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $pdf_run_bal = $opening_balance;
                    $pdf_sr = 1;
                    // Opening balance row
                    echo '<tr>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">—</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.date('d-m-Y', strtotime($from_date)).'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">Opening Balance</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;" colspan="2">Opening balance from bank book</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#16a34a;">'.($opening_balance > 0 ? 'Rs '.number_format($opening_balance, 2) : '—').'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc2626;">'.($opening_balance < 0 ? 'Rs '.number_format(abs($opening_balance), 2) : '—').'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs '.number_format(abs($pdf_run_bal), 2).' '.($pdf_run_bal >= 0 ? 'Dr' : 'Cr').'</td>
                    </tr>';
                    foreach($entries as $entry):
                        $is_credit = in_array($entry['entry_type'], ['Deposit', 'Online Receive']);
                        if ($is_credit) $pdf_run_bal += $entry['amount'];
                        else $pdf_run_bal -= $entry['amount'];
                    ?>
                    <tr>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo $pdf_sr++; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo date('d-m-Y h:i A', strtotime($entry['date_time'])); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo $entry['entry_type']; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo htmlspecialchars($entry['description'] ?: '—'); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo htmlspecialchars($entry['reference_no'] ?: '—'); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#16a34a;"><?php echo $is_credit ? 'Rs '.number_format($entry['amount'], 2) : '—'; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc2626;"><?php echo !$is_credit ? 'Rs '.number_format($entry['amount'], 2) : '—'; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs <?php echo number_format(abs($pdf_run_bal), 2); ?> <?php echo $pdf_run_bal >= 0 ? 'Dr' : 'Cr'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <!-- Closing row -->
                    <tr style="background:#f8f9fa; font-weight:600;">
                        <td colspan="5" style="padding:8px 10px; border:1px solid #dee2e6; text-align:right;">CLOSING BALANCE</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#16a34a;">Rs <?php echo number_format($total_credit, 2); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc2626;">Rs <?php echo number_format($total_debit, 2); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div><!-- end PDF hidden div -->

</div><!-- container-fluid -->

<script>
// ─── Print Function (new window with clean template) ─────────────────────
function printBankBook() {
    var printContents = document.getElementById('printTemplateBankBook').innerHTML;
    var printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Bank Book Ledger</title>');
    printWindow.document.write('<style>');
    printWindow.document.write(`
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; padding: 20px; background: white; }
        .print-header { text-align: center; border-bottom: 2px solid #A04657; padding-bottom: 15px; margin-bottom: 20px; }
        .print-logo { display: flex; align-items: center; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .print-title h1 { font-family: 'Poppins', sans-serif; color: #A04657; margin: 0; font-size: 24px; }
        .print-title p { margin: 4px 0; color: #666; font-size: 12px; }
        .print-report-title { text-align: center; margin-bottom: 20px; }
        .print-report-title h2 { font-family: 'Poppins', sans-serif; color: #333; margin: 0; font-size: 18px; }
        .print-report-title p { margin: 3px 0; font-size: 12px; color: #666; }
        .print-info { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .print-info-row { display: flex; font-size: 12px; }
        .print-label { width: 130px; font-weight: 600; color: #555; }
        .print-value { flex: 1; color: #333; }
        .print-summary { display: flex; justify-content: space-around; background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; flex-wrap: wrap; gap: 10px; }
        .print-summary-item { font-size: 13px; }
        .print-summary-item span { display: block; color: #666; margin-bottom: 5px; }
        .print-table { margin-bottom: 20px; }
        .print-transaction-table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
        .print-transaction-table th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-weight: 600; text-align: left; }
        .print-transaction-table td { padding: 8px 10px; border: 1px solid #dee2e6; word-break: break-word; }
        .print-credit-amt { color: #16a34a; }
        .print-debit-amt { color: #dc2626; }
        .print-balance { font-weight: bold; }
        .print-opening td { background: #eff6ff; }
        .print-closing td { background: #f5f3ff; font-weight: bold; }
        .print-footer { display: flex; justify-content: space-between; margin: 30px 0 20px; padding-top: 20px; border-top: 1px solid #dee2e6; }
        .print-signature, .print-stamp, .print-date { text-align: center; font-size: 10px; color: #666; }
        .print-footer-note { text-align: center; font-size: 10px; color: #666; margin-top: 20px; padding-top: 10px; border-top: 1px dashed #dee2e6; }
        @media print { body { margin: 0; padding: 0; } }
    `);
    printWindow.document.write('</style></head><body>');
    printWindow.document.write(printContents);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.onload = function() {
        printWindow.print();
        printWindow.onafterprint = function() { printWindow.close(); };
    };
}

// ─── PDF Download Function ───────────────────────────────────────────────
async function downloadPDF() {
    const element = document.getElementById('report-content-bank-book-pdf');
    if (!element) {
        alert('No report content to download.');
        return;
    }

    // Disable buttons during generation
    const pdfBtn = document.querySelector('.btn-pdf-download');
    const printBtn = document.querySelector('.btn-print');
    const originalHTML = pdfBtn.innerHTML;
    pdfBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    pdfBtn.disabled = true;
    if (printBtn) { printBtn.disabled = true; printBtn.style.opacity = '0.5'; }

    try {
        // Make the hidden PDF div visible temporarily
        element.style.display = 'block';

        const canvas = await html2canvas(element, {
            scale: 2,
            useCORS: true,
            logging: false,
            allowTaint: true,
            backgroundColor: '#ffffff'
        });

        // Hide again
        element.style.display = 'none';

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pageWidthMM = 210, pageHeightMM = 297, marginMM = 10;
        const contentWidthMM = pageWidthMM - marginMM * 2;
        const topMarginMM = 10, bottomMarginMM = 10;
        const availHeightMM = pageHeightMM - topMarginMM - bottomMarginMM;
        const pxPerMM = canvas.width / contentWidthMM;
        const totalImgHeightMM = canvas.height / pxPerMM;

        let remainingMM = totalImgHeightMM, sourceYpx = 0;

        while (remainingMM > 0.5) {
            const sliceHeightMM = Math.min(remainingMM, availHeightMM);
            const sliceHeightPx = Math.round(sliceHeightMM * pxPerMM);
            const tmpCanvas = document.createElement('canvas');
            tmpCanvas.width = canvas.width;
            tmpCanvas.height = sliceHeightPx;
            const ctx = tmpCanvas.getContext('2d');
            ctx.drawImage(canvas, 0, sourceYpx, canvas.width, sliceHeightPx, 0, 0, canvas.width, sliceHeightPx);
            const sliceDataURL = tmpCanvas.toDataURL('image/png');
            pdf.addImage(sliceDataURL, 'PNG', marginMM, topMarginMM, contentWidthMM, sliceHeightMM);
            sourceYpx += sliceHeightPx;
            remainingMM -= sliceHeightMM;
            if (remainingMM > 0.5) pdf.addPage();
        }

        const fileName = `Bank_Book_Ledger_<?php echo $selected_bank_id; ?>_${new Date().toISOString().slice(0,10)}.pdf`;
        pdf.save(fileName);

    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF. Please try again.');
    } finally {
        pdfBtn.innerHTML = originalHTML;
        pdfBtn.disabled = false;
        if (printBtn) { printBtn.disabled = false; printBtn.style.opacity = '1'; }
        element.style.display = 'none';
    }
}
</script>

<?php include('../includes/ft.php'); ?>
</body>
</html>