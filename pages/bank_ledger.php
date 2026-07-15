<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}
include('../includes/db.php');

// ── Filters ───────────────────────────────────────────────────────────────────
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date   = isset($_GET['to_date'])   ? $_GET['to_date']   : date('Y-m-d');
$sel_bank  = isset($_GET['bank_id'])   ? intval($_GET['bank_id']) : 0;

// ── All banks for filter dropdown ────────────────────────────────────────────
$banks_res = mysqli_query($conn, "SELECT * FROM bank_accounts ORDER BY bank_name");

// ── Build WHERE for bank filter ──────────────────────────────────────────────
$bank_where = $sel_bank ? "AND bb.bank_id = $sel_bank" : "";

// ── Opening Balance (all transactions before from_date, including Opening Balance entries) ──────────────────────
$ob_sql = "SELECT bb.entry_type, SUM(bb.amount) as total
           FROM bank_book bb
           WHERE DATE(bb.date_time) < '$from_date' $bank_where
           GROUP BY bb.entry_type";
$ob_res = mysqli_query($conn, $ob_sql);
$opening_balance = 0;
while($ob = mysqli_fetch_assoc($ob_res)) {
    if(in_array($ob['entry_type'], ['Deposit','Online Receive','Opening Balance'])) {
        $opening_balance += $ob['total'];
    } else {
        $opening_balance -= $ob['total'];
    }
}

// ── Transactions in date range ───────────────────────────────────────────────
$tx_sql = "SELECT bb.*, ba.bank_name, ba.account_title, ba.account_number
           FROM bank_book bb
           LEFT JOIN bank_accounts ba ON bb.bank_id = ba.id
           WHERE DATE(bb.date_time) BETWEEN '$from_date' AND '$to_date'
           $bank_where
           ORDER BY bb.date_time ASC, bb.id ASC";
$tx_res   = mysqli_query($conn, $tx_sql);
$entries  = [];
$tot_cr   = 0;
$tot_dr   = 0;
while($row = mysqli_fetch_assoc($tx_res)) {
    $entries[] = $row;
    if(in_array($row['entry_type'], ['Deposit','Online Receive','Opening Balance'])) $tot_cr += $row['amount'];
    else $tot_dr += $row['amount'];
}
$closing = $opening_balance + $tot_cr - $tot_dr;

// ── Selected bank name for heading ──────────────────────────────────────────
$bank_label = "All Banks";
if($sel_bank) {
    $bd = mysqli_query($conn, "SELECT bank_name, account_title FROM bank_accounts WHERE id=$sel_bank");
    if($brow = mysqli_fetch_assoc($bd)) $bank_label = $brow['bank_name'].' — '.$brow['account_title'];
}
?>
<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bank Ledger — All Transactions</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- PDF Generation Libraries (html2canvas + jsPDF) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
/* ── FIX: Removed the * (universal) selector so Font Awesome icons display correctly ── */
body,input,select,textarea,button,td,th,label,p,span,div,a{font-family:'Poppins',sans-serif!important;}
h1,h2,h3,h4,h5,h6{font-family:'Poppins',sans-serif!important;}
body{background:#f0f2f5;}

/* ─── Page Header ─────────────────────────────── */
.page-header{
    background:linear-gradient(135deg,#A04657 0%,#6b2a36 100%);
    border-radius:16px;padding:24px 30px;margin-bottom:24px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;
}
.page-header h2{margin:0;font-size:24px;color:#fff!important;}
.page-header p{margin:3px 0 0;opacity:.88;font-size:13px;}
.hdr-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}

/* ─── Buttons ─────────────────────────────────── */
.btn-pdf{
    background:#fff;color:#A04657;border:2px solid rgba(255,255,255,.8);
    padding:9px 20px;border-radius:9px;font-weight:700;font-size:13px;
    cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;
}
.btn-pdf:hover{background:#A04657;color:#fff;border-color:#A04657;}
.btn-print{
    background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.35);
    padding:9px 20px;border-radius:9px;font-weight:600;font-size:13px;
    cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;
}
.btn-print:hover{background:rgba(255,255,255,.3);color:#fff;}
.btn-back{
    background:rgba(255,255,255,.13);color:#fff;border:1px solid rgba(255,255,255,.25);
    padding:9px 18px;border-radius:9px;font-weight:600;font-size:13px;
    text-decoration:none;display:inline-flex;align-items:center;gap:6px;
}
.btn-back:hover{background:rgba(255,255,255,.25);color:#fff;}

/* ─── Filter Bar ──────────────────────────────── */
.filter-card{
    background:#fff;border-radius:13px;padding:18px 22px;
    box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:20px;
}
.filter-row{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;}
.filter-item label{font-size:12px;font-weight:600;color:#555;margin-bottom:5px;display:block;}
.filter-item .form-control,.filter-item .form-select{
    border:2px solid #e5e7eb;border-radius:9px;padding:9px 14px;
    font-size:13px;font-weight:500;}
.filter-item .form-control:focus,.filter-item .form-select:focus{
    border-color:#A04657;box-shadow:0 0 0 3px rgba(160,70,87,.1);}
.btn-filter{
    background:linear-gradient(135deg,#A04657,#6b2a36);color:#fff;
    border:none;padding:10px 22px;border-radius:9px;font-weight:600;font-size:13px;cursor:pointer;}
.btn-reset{
    background:#6c757d;color:#fff;border:none;padding:10px 16px;
    border-radius:9px;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none;
    display:inline-flex;align-items:center;gap:5px;}

/* ─── Summary Cards ───────────────────────────── */
.sum-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:14px;margin-bottom:22px;}
.sum-card{border-radius:13px;padding:17px 16px;text-align:center;}
.sum-card.ob {background:linear-gradient(135deg,#eff6ff,#dbeafe);border-left:4px solid #3b82f6;}
.sum-card.cr {background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-left:4px solid #22c55e;}
.sum-card.dr {background:linear-gradient(135deg,#fff5f5,#fee2e2);border-left:4px solid #ef4444;}
.sum-card.cl {background:linear-gradient(135deg,#fdf4ff,#f3e8ff);border-left:4px solid #a855f7;}
.sum-lbl{font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;margin-bottom:7px;}
.sum-card.ob .sum-lbl{color:#1d4ed8;}
.sum-card.cr .sum-lbl{color:#16a34a;}
.sum-card.dr .sum-lbl{color:#dc2626;}
.sum-card.cl .sum-lbl{color:#7c3aed;}
.sum-val{font-size:19px;font-weight:800;}
.sum-card.ob .sum-val{color:#1e40af;}
.sum-card.cr .sum-val{color:#15803d;}
.sum-card.dr .sum-val{color:#b91c1c;}
.sum-card.cl .sum-val{color:#6d28d9;}
.sum-sub{font-size:11px;margin-top:4px;opacity:.65;}

/* ─── Table Card ──────────────────────────────── */
.tbl-card{background:#fff;border-radius:15px;box-shadow:0 2px 12px rgba(0,0,0,.06);overflow:hidden;}
.tbl-head{
    background:linear-gradient(135deg,#A04657,#6b2a36);padding:15px 22px;
    display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.tbl-head h4{margin:0;font-size:16px;color:#fff!important;}
.tbl-head span{font-size:12px;color:rgba(255,255,255,.8);}

/* ─── Ledger Table ────────────────────────────── */
.ledger-wrap{overflow-x:auto;}
table.ledger{width:100%;border-collapse:collapse;}
table.ledger thead th{
    background:#f8f9fa;font-size:12px;font-weight:700;color:#444;
    padding:12px 16px;border-bottom:2px solid #e5e7eb;
    text-transform:uppercase;letter-spacing:.3px;white-space:nowrap;}
table.ledger tbody td{
    padding:11px 16px;font-size:13px;font-weight:500;
    border-bottom:1px solid #f0f2f5;vertical-align:middle;}
table.ledger tbody tr:hover{background:#fafbff;}

/* Opening & Closing special rows */
.row-ob td{background:#eff6ff!important;font-weight:700!important;}
.row-ob td:last-child,.row-ob .bal-val{color:#1d4ed8;}
.row-cl td{background:#f5f3ff!important;font-weight:700!important;border-top:2px solid #c4b5fd!important;}
.row-cl td:last-child,.row-cl .bal-val{color:#6d28d9;}
.row-cl td{border-bottom:none!important;}

/* Sr# */
.sr{font-weight:700;color:#A04657;}

/* Type badges */
.badge-type{
    display:inline-flex;align-items:center;gap:5px;
    padding:4px 11px;border-radius:20px;font-size:11px;font-weight:700;color:#fff;white-space:nowrap;}
.bd-dep {background:#16a34a;}
.bd-onl {background:#2563eb;}
.bd-wit {background:#dc2626;}
.bd-exp {background:#ea580c;}
.bd-ob  {background:#1d4ed8;}
.bd-cl  {background:#7c3aed;}

/* Amounts */
.cr-amt{color:#16a34a;font-weight:700;}
.dr-amt{color:#dc2626;font-weight:700;}
.bal-val{font-weight:800;font-size:13px;}
.bal-pos{color:#1d4ed8;}
.bal-neg{color:#dc2626;}
.dash{color:#777;}

/* Bank chip */
.bank-chip{
    display:inline-flex;align-items:center;gap:5px;
    background:#f1f5f9;border-radius:6px;padding:2px 8px;font-size:11px;color:#475569;font-weight:600;}

/* Empty */
.empty-state{text-align:center;padding:55px 20px;color:#888;}
.empty-state i{font-size:54px;display:block;margin-bottom:14px;opacity:.2;}
.empty-state p{font-size:15px;font-weight:600;margin:0;}

/* ========== PDF HEADER (colorful, big) ========== */
.pdf-header-only {
    display: none;  /* hidden by default, shown only during PDF generation */
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    border-radius: 20px;
    color: white;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.pdf-header-only .header-top {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    margin-bottom: 15px;
}
.pdf-header-only .header-top img {
    /* no extra styling needed */
}
.pdf-header-only .company-info h1 {
    margin: 0;
    font-size: 28px;
    letter-spacing: 1px;
    font-weight: 800;
}
.pdf-header-only .company-info p {
    margin: 5px 0 0;
    font-size: 14px;
    opacity: 0.9;
}
.pdf-header-only .header-divider {
    height: 2px;
    background: rgba(255,255,255,0.3);
    width: 80%;
    margin: 15px auto;
}
.pdf-header-only .report-title-section h2 {
    margin: 0 0 10px;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: 2px;
}
.pdf-header-only .report-period {
    display: flex;
    justify-content: center;
    gap: 30px;
    font-size: 14px;
    background: rgba(0,0,0,0.2);
    padding: 10px 20px;
    border-radius: 50px;
    width: fit-content;
    margin: 0 auto;
}
.pdf-header-only .report-period span {
    font-size: 14px;
}
.pdf-header-only .report-period strong {
    font-weight: 700;
    margin-right: 5px;
}

/* ========== PRINT-ONLY HEADER (simple, black/white) ========== */
.print-only-header {
    display: none;  /* hidden by default, shown only in @media print */
    text-align: center;
    margin-bottom: 20px;
}
.print-only-header h2 {
    font-size: 18pt;
    margin: 5px 0;
}
.print-only-header h3 {
    font-size: 14pt;
    margin: 5px 0;
}
.print-only-header p {
    margin: 3px 0;
    font-size: 10pt;
}
.print-only-header hr {
    border: 1px solid #ccc;
    margin: 10px 0;
}

/* ─── Print Overrides ─────────────────────────── */
@media print{
    #sidebar,.page-header .hdr-actions,.filter-card,.tbl-head .print-hide,
    nav,.mobile-bottom-nav,footer,.btn-pdf,.btn-print,.btn-back,.btn-filter,.btn-reset
    {display:none!important;}
    body{background:#fff!important;}
    .tbl-card{box-shadow:none!important;border:1px solid #ddd;}
    .page-header{border-radius:0!important;margin-bottom:14px!important;padding:16px 20px!important;}
    table.ledger tbody td,table.ledger thead th{padding:8px 10px!important;font-size:11px!important;}
    
    /* Show print-only header, hide PDF header */
    .print-only-header {
        display: block !important;
    }
    .pdf-header-only {
        display: none !important;
    }
}
</style>
</head>
<body>
<div class="container-fluid">

<!-- ══════════════════════════════════════════════════
     PAGE HEADER
═══════════════════════════════════════════════════ -->
<div class="page-header">
    <div>
        <h2><i class="fas fa-book-open" style="margin-right:10px;"></i>Bank Book Ledger</h2>
        <p>All bank transactions from every module — running balance</p>
    </div>
    <div class="hdr-actions">
        <button class="btn-pdf" onclick="downloadPDF()">
            <i class="fas fa-file-pdf"></i> Export PDF
        </button>
        <!--<a href="#" class="btn-print" onclick="window.print();return false;">-->
        <!--    <i class="fas fa-print"></i> Print-->
        <!--</a>-->
        <a href="bank_accounts.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Bank Accounts
        </a>
    </div>
</div>

<!-- ══════════════════════════════════════════════════
     FILTER BAR
═══════════════════════════════════════════════════ -->
<div class="filter-card">
    <form method="GET" action="">
        <div class="filter-row">
            <div class="filter-item">
                <label><i class="fas fa-university" style="color:#A04657;margin-right:4px;"></i>Bank Account</label>
                <select name="bank_id" class="form-select" style="min-width:220px;">
                    <option value="">— All Banks —</option>
                    <?php
                    mysqli_data_seek($banks_res, 0);
                    while($b = mysqli_fetch_assoc($banks_res)):
                        $s = ($sel_bank == $b['id']) ? 'selected' : '';
                    ?>
                    <option value="<?php echo $b['id']; ?>" <?php echo $s; ?>>
                        <?php echo htmlspecialchars($b['bank_name'].' — '.$b['account_title']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filter-item">
                <label><i class="fas fa-calendar" style="color:#A04657;margin-right:4px;"></i>From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?php echo $from_date; ?>" style="min-width:155px;">
            </div>
            <div class="filter-item">
                <label><i class="fas fa-calendar-check" style="color:#A04657;margin-right:4px;"></i>To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?php echo $to_date; ?>" style="min-width:155px;">
            </div>
            <div class="filter-item">
                <label>&nbsp;</label>
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
            </div>
            <div class="filter-item">
                <label>&nbsp;</label>
                <a href="bank_ledger.php" class="btn-reset"><i class="fas fa-undo"></i> Reset</a>
            </div>
        </div>
    </form>
</div>

<!-- ══════════════════════════════════════════════════
     MAIN REPORT CONTENT (visible in print & PDF)
═══════════════════════════════════════════════════ -->
<div id="report-content-bank">
    <!-- PDF HEADER (colorful, big, shown only during PDF generation) -->
    <div class="pdf-header-only">
        <div class="header-top">
            <img src="../assets/images/shell.png" alt="Logo" style="width: 72px; height: auto;">
            <div class="company-info">
                <h1>ALFATEH PETROLEUM SERVICE</h1>
                <p>Complete Fuel Station Management Solution</p>
                <p>Shaikh bhirkyo road Tando Muhammad khan</p>
            </div>
        </div>
        <div class="header-divider"></div>
        <div class="report-title-section">
            <h2>BANK BOOK LEDGER</h2>
            <div class="report-period">
                <span><strong>Period:</strong> 
                    <?php echo date('d-m-Y', strtotime($from_date)); ?> To <?php echo date('d-m-Y', strtotime($to_date)); ?>
                </span>
            </div>
            <div class="report-period">
                <span><strong>Bank:</strong> <?php echo htmlspecialchars($bank_label); ?></span>
            </div>
        </div>
    </div>

    <!-- PRINT-ONLY HEADER (simple, black/white) -->
    <div class="print-only-header">
        <h2>ALFATEH PETROLEUM SERVICE</h2>
        <p>Complete Fuel Station Management Solution</p>
        <p>Shaikh bhirkyo road Tando Muhammad khan</p>
        <h3>Bank Book Ledger</h3>
        <p><strong>Period:</strong> <?php echo date('d-m-Y', strtotime($from_date)); ?> To <?php echo date('d-m-Y', strtotime($to_date)); ?></p>
        <p><strong>Bank:</strong> <?php echo htmlspecialchars($bank_label); ?></p>
        <hr>
    </div>

    <!-- Summary Cards -->
    <div class="sum-grid">
        <div class="sum-card ob">
            <div class="sum-lbl"><i class="fas fa-play-circle"></i> Opening Balance</div>
            <div class="sum-val">Rs <?php echo number_format(abs($opening_balance),2); ?></div>
            <div class="sum-sub">Before <?php echo date('d M Y',strtotime($from_date)); ?></div>
        </div>
        <div class="sum-card cr">
            <div class="sum-lbl"><i class="fas fa-arrow-circle-down"></i> Total Debit (IN)</div>
            <div class="sum-val">Rs <?php echo number_format($tot_cr,2); ?></div>
            <div class="sum-sub"><?php echo count(array_filter($entries,fn($e)=>in_array($e['entry_type'],['Deposit','Online Receive']))); ?> transactions</div>
        </div>
        <div class="sum-card dr">
            <div class="sum-lbl"><i class="fas fa-arrow-circle-up"></i> Total Credit (OUT)</div>
            <div class="sum-val">Rs <?php echo number_format($tot_dr,2); ?></div>
            <div class="sum-sub"><?php echo count(array_filter($entries,fn($e)=>in_array($e['entry_type'],['Withdrawal','Bank Expense']))); ?> transactions</div>    </div>
        <div class="sum-card cl">
            <div class="sum-lbl"><i class="fas fa-flag-checkered"></i> Closing Balance</div>
            <div class="sum-val">Rs <?php echo number_format(abs($closing),2); ?></div>
            <div class="sum-sub"><?php echo $closing >= 0 ? 'Dr (Available)' : 'Cr (Deficit)'; ?></div>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="tbl-card">
        <div class="tbl-head">
            <h4><i class="fas fa-list-alt" style="margin-right:8px;"></i>
                <?php echo htmlspecialchars($bank_label); ?> &mdash;
                <?php echo date('d M Y',strtotime($from_date)); ?> to <?php echo date('d M Y',strtotime($to_date)); ?>
            </h4>
            <span class="print-hide"><?php echo count($entries); ?> record(s)</span>
        </div>

        <div class="ledger-wrap">
            <table class="ledger" id="ledgerTable">
                <thead>
                    <tr>
                        <th style="width:52px;">Sr #</th>
                        <th>Date</th>
                        <th>Bank</th>
                        <th>Balance Type</th>
                        <th style="max-width:220px;">Description</th>
                        <th style="text-align:right;">Debit (Rs)</th>
                        <th style="text-align:right;">Credit (Rs)</th>
                        <th style="text-align:right;">Balance (Rs)</th>
                    </tr>
                </thead>
                <tbody>

                    <!-- ── Opening Balance Row ── -->
                    <tr class="row-ob">
                        <td class="sr">—</td>
                        <td style="white-space:nowrap;"><?php echo date('d-m-Y',strtotime($from_date)); ?></td>
                        <td><span class="bank-chip"><?php echo htmlspecialchars($bank_label); ?></span></td>
                        <td><span class="badge-type bd-ob"><i class="fas fa-play-circle"></i> Opening Balance</span></td>
                        <td style="font-size:12px;color:#3b82f6;">Carried forward before <?php echo date('d M Y',strtotime($from_date)); ?></td>
                        <td style="text-align:right;">
                            <?php if($opening_balance > 0): ?>
                                <span class="dr-amt">Rs <?php echo number_format($opening_balance,2); ?></span>
                            <?php else: ?><span class="dash">—</span><?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <?php if($opening_balance < 0): ?>
                                <span class="cr-amt">Rs <?php echo number_format(abs($opening_balance),2); ?></span>
                            <?php else: ?><span class="dash">—</span><?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <span class="bal-val <?php echo $opening_balance >= 0 ? 'bal-pos' : 'bal-neg'; ?>">
                                Rs <?php echo number_format(abs($opening_balance),2); ?>
                                <small><?php echo $opening_balance >= 0 ? 'Dr' : 'Cr'; ?></small>
                            </span>
                        </td>
                    </tr>

                    <?php
                    $run = $opening_balance;
                    $sr  = 1;
                    if(count($entries) > 0):
                        foreach($entries as $e):
                            $is_cr = in_array($e['entry_type'],['Deposit','Online Receive','Opening Balance']);
                            $run  += $is_cr ? $e['amount'] : -$e['amount'];

                            // Badge class & icon
                            $badge_map = [
                                'Deposit'         => ['bd-dep','fas fa-arrow-down',    'Deposit'],
                                'Online Receive'  => ['bd-onl','fas fa-mobile-alt',    'Online Receive'],
                                'Withdrawal'      => ['bd-wit','fas fa-arrow-up',      'Withdrawal'],
                                'Bank Expense'    => ['bd-exp','fas fa-receipt',       'Bank Expense'],
                                'Opening Balance' => ['bd-ob', 'fas fa-play-circle',   'Opening Balance'],
                            ];
                            [$bc,$icon,$label] = $badge_map[$e['entry_type']] ?? ['bd-exp','fas fa-circle',$e['entry_type']];
                    ?>
                    <tr>
                        <td class="sr"><?php echo $sr++; ?></td>
                        <td style="white-space:nowrap;">
                            <?php echo date('d-m-Y',strtotime($e['date_time'])); ?>
                            <br><small style="color:#777;font-size:10px;"><?php echo date('h:i A',strtotime($e['date_time'])); ?></small>
                        </td>
                        <td>
                            <span class="bank-chip">
                                <i class="fas fa-university" style="font-size:10px;"></i>
                                <?php echo htmlspecialchars($e['bank_name'] ?? '—'); ?>
                            </span>
                            <br><small style="color:#94a3b8;font-size:10px;"><?php echo htmlspecialchars($e['account_title'] ?? ''); ?></small>
                        </td>
                        <td><span class="badge-type <?php echo $bc; ?>"><i class="<?php echo $icon; ?>"></i> <?php echo $label; ?></span></td>
                        <td style="font-size:12px;color:#555;max-width:220px;word-break:break-word;">
                            <?php echo htmlspecialchars($e['description'] ?: '—'); ?>
                            <?php if($e['reference_no']): ?>
                                <br><small style="color:#94a3b8;">Ref: <?php echo htmlspecialchars($e['reference_no']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <?php if($is_cr): ?>
                                <span class="dr-amt">Rs <?php echo number_format($e['amount'],2); ?></span>
                            <?php else: ?><span class="dash">—</span><?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <?php if(!$is_cr): ?>
                                <span class="cr-amt">Rs <?php echo number_format($e['amount'],2); ?></span>
                            <?php else: ?><span class="dash">—</span><?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <span class="bal-val <?php echo $run >= 0 ? 'bal-pos' : 'bal-neg'; ?>">
                                Rs <?php echo number_format(abs($run),2); ?>
                                <small><?php echo $run >= 0 ? 'Dr' : 'Cr'; ?></small>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <p>No transactions found for this period</p>
                                <small>Adjust the date filter or bank selection above</small>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <!-- ── Closing Balance Row ── -->
                    <?php if(count($entries) > 0): ?>
                    <tr class="row-cl">
                        <td colspan="5" style="text-align:right;font-weight:700;color:#6d28d9;font-size:13px;">
                            <i class="fas fa-flag-checkered"></i> CLOSING BALANCE &nbsp;|&nbsp;
                            Credit: <span style="color:#16a34a;">Rs <?php echo number_format($tot_dr,2); ?></span>
                            &nbsp;|&nbsp;
                            Debit: <span style="color:#dc2626;">Rs <?php echo number_format($tot_cr,2); ?></span>
                        </td>
                        <td style="text-align:right;"><span class="dr-amt" style="font-weight:800;">Rs <?php echo number_format($tot_cr,2); ?></span></td>
                        <td style="text-align:right;"><span class="cr-amt" style="font-weight:800;">Rs <?php echo number_format($tot_dr,2); ?></span></td>
                        <td style="text-align:right;">
                            <span class="bal-val <?php echo $closing >= 0 ? 'bal-pos' : 'bal-neg'; ?>" style="font-size:15px;">
                                Rs <?php echo number_format(abs($closing),2); ?>
                                <small><?php echo $closing >= 0 ? 'Dr' : 'Cr'; ?></small>
                            </span>
                        </td>
                    </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div><!-- /ledger-wrap -->
    </div><!-- /tbl-card -->
</div><!-- /report-content-bank -->

</div><!-- /container-fluid -->

<script>
// Pass filter info to JS
const pdfDateFrom = '<?php echo date('d-m-Y', strtotime($from_date)); ?>';
const pdfDateTo   = '<?php echo date('d-m-Y', strtotime($to_date)); ?>';
const pdfBankLabel = '<?php echo addslashes($bank_label); ?>';

async function downloadPDF() {
    const element = document.getElementById('report-content-bank');
    if (!element) {
        alert('No report content to download.');
        return;
    }

    // Disable PDF button while generating
    const pdfBtn = document.querySelector('.btn-pdf');
    const originalHTML = pdfBtn.innerHTML;
    pdfBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
    pdfBtn.disabled = true;

    try {
        // Show the colorful PDF header, hide the print header
        const pdfHeader = element.querySelector('.pdf-header-only');
        const printHeader = element.querySelector('.print-only-header');
        if (pdfHeader) pdfHeader.style.display = 'block';
        if (printHeader) printHeader.style.display = 'none';

        // Capture the full content as one high-res canvas
        const canvas = await html2canvas(element, {
            scale: 2,
            useCORS: true,
            logging: false,
            allowTaint: true,
            backgroundColor: '#ffffff'
        });

        // Hide PDF header again
        if (pdfHeader) pdfHeader.style.display = 'none';
        if (printHeader) printHeader.style.display = 'none';

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');

        const pageWidthMM = 210;
        const pageHeightMM = 297;
        const marginMM = 10;
        const contentWidthMM = pageWidthMM - marginMM * 2;
        const topMarginMM = 10;
        const bottomMarginMM = 10;
        const availHeightMM = pageHeightMM - topMarginMM - bottomMarginMM;

        const pxPerMM = canvas.width / contentWidthMM;
        const totalImgHeightMM = canvas.height / pxPerMM;

        let remainingMM = totalImgHeightMM;
        let sourceYpx = 0;

        while (remainingMM > 0.5) {
            const sliceHeightMM = Math.min(remainingMM, availHeightMM);
            const sliceHeightPx = Math.round(sliceHeightMM * pxPerMM);

            const tmpCanvas = document.createElement('canvas');
            tmpCanvas.width = canvas.width;
            tmpCanvas.height = sliceHeightPx;
            const ctx = tmpCanvas.getContext('2d');
            ctx.drawImage(
                canvas,
                0, sourceYpx,
                canvas.width, sliceHeightPx,
                0, 0,
                canvas.width, sliceHeightPx
            );

            const sliceDataURL = tmpCanvas.toDataURL('image/png');

            pdf.addImage(
                sliceDataURL, 'PNG',
                marginMM, topMarginMM,
                contentWidthMM, sliceHeightMM
            );

            sourceYpx += sliceHeightPx;
            remainingMM -= sliceHeightMM;

            if (remainingMM > 0.5) {
                pdf.addPage();
            }
        }

        const fileName = `Bank_Ledger_${pdfDateFrom}_to_${pdfDateTo}.pdf`.replace(/\s+/g, '_');
        pdf.save(fileName);

    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF. Please try again.');
    } finally {
        pdfBtn.innerHTML = originalHTML;
        pdfBtn.disabled = false;
        // Ensure headers are back to default
        const pdfHeader = element.querySelector('.pdf-header-only');
        const printHeader = element.querySelector('.print-only-header');
        if (pdfHeader) pdfHeader.style.display = 'none';
        if (printHeader) printHeader.style.display = 'none';
    }
}
</script>

<?php include('../includes/ft.php'); ?>
</body>
</html>