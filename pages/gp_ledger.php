<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$gp_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// Get GP details
$gp_sql = "SELECT * FROM general_parties WHERE id = $gp_id";
$gp_result = mysqli_query($conn, $gp_sql);
$gp = mysqli_fetch_assoc($gp_result);

if(!$gp) {
    header("Location: general_parties.php");
    exit();
}

$gp_name = $gp['gp_name'];
$success_message = "";
$error_message = "";

// ============================================
// ADD OPENING BALANCE
// ============================================
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_opening'])) {
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);
    $date_created = date('Y-m-d H:i:s');
    
    if($amount <= 0) {
        $error_message = "Amount must be greater than 0!";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $sql = "INSERT INTO gp_openings (gp_id, gp_name, amount, date_time, notes, user_name, date_created) 
                    VALUES ($gp_id, '$gp_name', $amount, '$date_time', '$notes', '{$_SESSION['username']}', '$date_created')";
            mysqli_query($conn, $sql);
            $update = "UPDATE general_parties SET current_balance = current_balance + $amount WHERE id = $gp_id";
            mysqli_query($conn, $update);
            mysqli_commit($conn);
            $success_message = "Opening balance of Rs " . number_format($amount, 2) . " added successfully!";
            $gp_result = mysqli_query($conn, "SELECT * FROM general_parties WHERE id = $gp_id");
            $gp = mysqli_fetch_assoc($gp_result);
        } catch(Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// ============================================
// ADD PAYABLE
// ============================================
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_payable'])) {
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);
    $date_created = date('Y-m-d H:i:s');
    
    if($amount <= 0) {
        $error_message = "Amount must be greater than 0!";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $sql = "INSERT INTO gp_payable (gp_id, gp_name, amount, description, date_time, user_name, date_created) 
                    VALUES ($gp_id, '$gp_name', $amount, '$description', '$date_time', '{$_SESSION['username']}', '$date_created')";
            mysqli_query($conn, $sql);
            $update = "UPDATE general_parties SET current_balance = current_balance + $amount WHERE id = $gp_id";
            mysqli_query($conn, $update);
            mysqli_commit($conn);
            $success_message = "Payable of Rs " . number_format($amount, 2) . " added successfully!";
            $gp_result = mysqli_query($conn, "SELECT * FROM general_parties WHERE id = $gp_id");
            $gp = mysqli_fetch_assoc($gp_result);
        } catch(Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// ============================================
// ADD PAID
// ============================================
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_paid'])) {
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);
    $date_created = date('Y-m-d H:i:s');
    
    if($amount <= 0) {
        $error_message = "Amount must be greater than 0!";
    } elseif($amount > $gp['current_balance']) {
        $error_message = "Amount cannot exceed current balance! Max payable: Rs " . number_format($gp['current_balance'], 2);
    } else {
        mysqli_begin_transaction($conn);
        try {
            $sql = "INSERT INTO gp_paid (gp_id, gp_name, amount, description, payment_method, date_time, user_name, date_created) 
                    VALUES ($gp_id, '$gp_name', $amount, '$description', '$payment_method', '$date_time', '{$_SESSION['username']}', '$date_created')";
            mysqli_query($conn, $sql);
            $update = "UPDATE general_parties SET current_balance = current_balance - $amount WHERE id = $gp_id";
            mysqli_query($conn, $update);
            mysqli_commit($conn);
            $success_message = "Payment of Rs " . number_format($amount, 2) . " received successfully!";
            $gp_result = mysqli_query($conn, "SELECT * FROM general_parties WHERE id = $gp_id");
            $gp = mysqli_fetch_assoc($gp_result);
        } catch(Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// ============================================
// ADD RECEIVED
// ============================================
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_received'])) {
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $date_time = mysqli_real_escape_string($conn, $_POST['date_time']);
    $date_created = date('Y-m-d H:i:s');
    
    if($amount <= 0) {
        $error_message = "Amount must be greater than 0!";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $sql = "INSERT INTO gp_received (gp_id, gp_name, amount, description, payment_method, date_time, user_name, date_created) 
                    VALUES ($gp_id, '$gp_name', $amount, '$description', '$payment_method', '$date_time', '{$_SESSION['username']}', '$date_created')";
            mysqli_query($conn, $sql);
            $update = "UPDATE general_parties SET current_balance = current_balance + $amount WHERE id = $gp_id";
            mysqli_query($conn, $update);
            mysqli_commit($conn);
            $success_message = "Received payment of Rs " . number_format($amount, 2) . " recorded successfully!";
            $gp_result = mysqli_query($conn, "SELECT * FROM general_parties WHERE id = $gp_id");
            $gp = mysqli_fetch_assoc($gp_result);
        } catch(Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// ============================================
// DELETE RECORDS
// ============================================
if(isset($_GET['del_open'])) {
    $del_id = intval($_GET['del_open']);
    mysqli_query($conn, "DELETE FROM gp_openings WHERE id = $del_id AND gp_id = $gp_id");
    $total_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_openings WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_payable = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_payable WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_paid WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_received = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_received WHERE gp_id = $gp_id"))['total'] ?? 0;
    $new_balance = $total_open + $total_payable - $total_paid + $total_received;
    mysqli_query($conn, "UPDATE general_parties SET current_balance = $new_balance WHERE id = $gp_id");
    header("Location: gp_ledger.php?id=$gp_id"); exit();
}

if(isset($_GET['del_payable'])) {
    $del_id = intval($_GET['del_payable']);
    mysqli_query($conn, "DELETE FROM gp_payable WHERE id = $del_id AND gp_id = $gp_id");
    $total_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_openings WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_payable = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_payable WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_paid WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_received = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_received WHERE gp_id = $gp_id"))['total'] ?? 0;
    $new_balance = $total_open + $total_payable - $total_paid + $total_received;
    mysqli_query($conn, "UPDATE general_parties SET current_balance = $new_balance WHERE id = $gp_id");
    header("Location: gp_ledger.php?id=$gp_id"); exit();
}

if(isset($_GET['del_paid'])) {
    $del_id = intval($_GET['del_paid']);
    mysqli_query($conn, "DELETE FROM gp_paid WHERE id = $del_id AND gp_id = $gp_id");
    $total_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_openings WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_payable = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_payable WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_paid WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_received = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_received WHERE gp_id = $gp_id"))['total'] ?? 0;
    $new_balance = $total_open + $total_payable - $total_paid + $total_received;
    mysqli_query($conn, "UPDATE general_parties SET current_balance = $new_balance WHERE id = $gp_id");
    header("Location: gp_ledger.php?id=$gp_id"); exit();
}

if(isset($_GET['del_received'])) {
    $del_id = intval($_GET['del_received']);
    mysqli_query($conn, "DELETE FROM gp_received WHERE id = $del_id AND gp_id = $gp_id");
    $total_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_openings WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_payable = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_payable WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_paid WHERE gp_id = $gp_id"))['total'] ?? 0;
    $total_received = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM gp_received WHERE gp_id = $gp_id"))['total'] ?? 0;
    $new_balance = $total_open + $total_payable - $total_paid + $total_received;
    mysqli_query($conn, "UPDATE general_parties SET current_balance = $new_balance WHERE id = $gp_id");
    header("Location: gp_ledger.php?id=$gp_id"); exit();
}

// Get all records
$total_open = 0;
$open_result = mysqli_query($conn, "SELECT * FROM gp_openings WHERE gp_id = $gp_id ORDER BY id DESC");
while($row = mysqli_fetch_assoc($open_result)) { $total_open += $row['amount']; }
mysqli_data_seek($open_result, 0);

$total_payable = 0;
$payable_result = mysqli_query($conn, "SELECT * FROM gp_payable WHERE gp_id = $gp_id ORDER BY id DESC");
while($row = mysqli_fetch_assoc($payable_result)) { $total_payable += $row['amount']; }
mysqli_data_seek($payable_result, 0);

$total_paid = 0;
$paid_result = mysqli_query($conn, "SELECT * FROM gp_paid WHERE gp_id = $gp_id ORDER BY id DESC");
while($row = mysqli_fetch_assoc($paid_result)) { $total_paid += $row['amount']; }
mysqli_data_seek($paid_result, 0);

$total_received = 0;
$received_result = mysqli_query($conn, "SELECT * FROM gp_received WHERE gp_id = $gp_id ORDER BY id DESC");
while($row = mysqli_fetch_assoc($received_result)) { $total_received += $row['amount']; }
mysqli_data_seek($received_result, 0);

$closing_balance = $total_open + $total_payable - $total_paid + $total_received;
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="gp-ledger-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h2><i class="fas fa-file-invoice-dollar"></i> General Party Ledger</h2>
            <p>Complete transaction history for <?php echo htmlspecialchars($gp['gp_name']); ?></p>
        </div>
        <div class="header-right">
            <div class="stats-badge">
                <i class="fas fa-chart-line"></i>
                <span>Balance: Rs <?php echo number_format($closing_balance, 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Party Info Banner -->
    <div class="party-info-banner">
        <div class="party-icon">
            <i class="fas fa-address-book"></i>
        </div>
        <div class="party-details">
            <h3><?php echo htmlspecialchars($gp['gp_name']); ?></h3>
            <div class="party-meta">
                <span class="info-tag"><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($gp['gp_id']); ?></span>
                <span class="info-tag"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($gp['gp_phone']); ?></span>
                <span class="info-tag"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($gp['gp_address'] ?: 'N/A'); ?></span>
            </div>
        </div>
        <div class="party-balance">
            <span class="balance-label">Current Balance</span>
            <span class="balance-value <?php echo $closing_balance > 0 ? 'credit' : ($closing_balance < 0 ? 'debit' : ''); ?>">
                Rs <?php echo number_format(abs($closing_balance), 2); ?>
                <?php echo $closing_balance > 0 ? 'Cr' : ($closing_balance < 0 ? 'Dr' : ''); ?>
            </span>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons-bar">
        <button type="button" onclick="printLedger()" class="btn-action-modal btn-print">
            <i class="fas fa-print"></i> Print
        </button>
        <button type="button" onclick="downloadPDF()" class="btn-action-modal btn-pdf">
            <i class="fas fa-file-pdf"></i> PDF
        </button>
        <a href="general_parties.php" class="btn-action-modal btn-back">
            <i class="fas fa-arrow-left"></i> Back to Parties
        </a>
    </div>

    <!-- Alerts -->
    <?php if($success_message): ?>
        <div class="alert-custom alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            <button class="close-alert" onclick="this.parentElement.remove();">&times;</button>
        </div>
    <?php endif; ?>
    <?php if($error_message): ?>
        <div class="alert-custom alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
            <button class="close-alert" onclick="this.parentElement.remove();">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card">
            <div class="summary-icon open-icon"><i class="fas fa-play-circle"></i></div>
            <div class="summary-content">
                <h4>Rs <?php echo number_format($total_open, 2); ?></h4>
                <p>Opening Balance</p>
                <small>Initial amount</small>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon payable-icon"><i class="fas fa-arrow-up"></i></div>
            <div class="summary-content">
                <h4>Rs <?php echo number_format($total_payable, 2); ?></h4>
                <p>Total Payable</p>
                <small>Expenses/Credits</small>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon paid-icon"><i class="fas fa-arrow-down"></i></div>
            <div class="summary-content">
                <h4>Rs <?php echo number_format($total_paid, 2); ?></h4>
                <p>Total Paid</p>
                <small>Payments received</small>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon received-icon"><i class="fas fa-hand-holding-usd"></i></div>
            <div class="summary-content">
                <h4>Rs <?php echo number_format($total_received, 2); ?></h4>
                <p>Total Received</p>
                <small>Payments made to party</small>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <div class="tab-btn active" data-tab="tab-history"><i class="fas fa-history"></i> Transaction History</div>
        <div class="tab-btn" data-tab="tab-openings"><i class="fas fa-play-circle"></i> Opening Balance</div>
        <div class="tab-btn" data-tab="tab-payable"><i class="fas fa-arrow-up"></i> Payable</div>
        <div class="tab-btn" data-tab="tab-paid"><i class="fas fa-arrow-down"></i> Paid</div>
        <div class="tab-btn" data-tab="tab-received"><i class="fas fa-hand-holding-usd"></i> Received</div>
    </div>

    <!-- Tab Content: Transaction History -->
    <div id="tab-history" class="tab-content active">
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info">
                    <i class="fas fa-history"></i>
                    <h4>Transaction History — Running Balance</h4>
                </div>
                <div class="table-stats">Closing Balance: <strong>Rs <?php echo number_format($closing_balance, 2); ?> <?php echo $closing_balance >= 0 ? 'Cr' : 'Dr'; ?></strong></div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table" id="ledgerTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Debit (Rs)</th>
                                <th>Credit (Rs)</th>
                                <th>Balance (Rs)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $all_txns = [];
                        mysqli_data_seek($open_result, 0);
                        while($r = mysqli_fetch_assoc($open_result)) {
                            $all_txns[] = ['date' => $r['date_time'], 'desc' => 'Opening Balance' . ($r['notes'] ? ' — ' . $r['notes'] : ''), 'type' => 'Opening', 'debit' => $r['amount'], 'credit' => 0];
                        }
                        mysqli_data_seek($payable_result, 0);
                        while($r = mysqli_fetch_assoc($payable_result)) {
                            $all_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payable Entry', 'type' => 'Payable', 'debit' => $r['amount'], 'credit' => 0];
                        }
                        mysqli_data_seek($paid_result, 0);
                        while($r = mysqli_fetch_assoc($paid_result)) {
                            $all_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment from Party', 'type' => 'Paid', 'debit' => 0, 'credit' => $r['amount']];
                        }
                        mysqli_data_seek($received_result, 0);
                        while($r = mysqli_fetch_assoc($received_result)) {
                            $all_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment to Party', 'type' => 'Received', 'debit' => $r['amount'], 'credit' => 0];
                        }
                        usort($all_txns, function($a, $b) { return strtotime($a['date']) - strtotime($b['date']); });
                        $type_classes = ['Opening' => 'opening', 'Payable' => 'sale', 'Paid' => 'payment', 'Received' => 'cash-advance'];
                        if(count($all_txns) > 0) {
                            $run_bal = 0; $sno = 1;
                            foreach($all_txns as $t) {
                                $run_bal += $t['debit'] - $t['credit'];
                                $badge = $type_classes[$t['type']] ?? 'opening';
                                echo '<tr>
                                    <td>'.$sno++.'</td>
                                    <td>'.date('d-m-Y', strtotime($t['date'])).'</td>
                                    <td>'.htmlspecialchars($t['desc']).'</td>
                                    <td><span class="status-badge '.$badge.'">'.$t['type'].'</span></td>
                                    <td class="credit-amount">'.($t['credit'] > 0 ? 'Rs '.number_format($t['credit'], 2) : '—').'</td>
                                    <td class="debit-amount">'.($t['debit'] > 0 ? 'Rs '.number_format($t['debit'], 2) : '—').'</td>
                                    <td class="balance-col"><strong>Rs '.number_format(abs($run_bal), 2).' '.($run_bal >= 0 ? 'Cr' : 'Dr').'</strong></td>
                                </tr>';
                            }
                            echo '<tr class="totals-row">
                                <td colspan="4"><strong>TOTAL SUMMARY</strong></td>
                                <td class="debit-amount"><strong>Rs '.number_format($total_open + $total_payable + $total_received, 2).'</strong></td>
                                <td class="credit-amount"><strong>Rs '.number_format($total_paid, 2).'</strong></td>
                                <td class="balance-col"><strong>Rs '.number_format(abs($closing_balance), 2).' '.($closing_balance >= 0 ? 'Cr' : 'Dr').'</strong></td>
                            </tr>';
                        } else {
                            echo '<tr><td colspan="7" class="empty-state">No transactions found</td></tr>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Openings -->
    <div id="tab-openings" class="tab-content">
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info"><i class="fas fa-play-circle"></i><h4>Opening Balance Records</h4></div>
                <div class="table-stats">Total: Rs <?php echo number_format($total_open, 2); ?></div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead><tr><th>#</th><th>Date</th><th>Amount (Rs)</th><th>Notes</th><th>Added By</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php $sr = 1; mysqli_data_seek($open_result, 0);
                            if(mysqli_num_rows($open_result) > 0):
                                while($row = mysqli_fetch_assoc($open_result)): ?>
                                <tr>
                                    <td><?php echo $sr++; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['date_time'])); ?></td>
                                    <td class="debit-amount">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($row['notes'] ?: '—'); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><a href="?id=<?php echo $gp_id; ?>&del_open=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="6" class="empty-state">No opening balance records found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Payable -->
    <div id="tab-payable" class="tab-content">
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info"><i class="fas fa-arrow-up"></i><h4>Payable Records (Party owes us)</h4></div>
                <div class="table-stats">Total: Rs <?php echo number_format($total_payable, 2); ?></div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead><tr><th>#</th><th>Date</th><th>Description</th><th>Amount (Rs)</th><th>Added By</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php $sr = 1; mysqli_data_seek($payable_result, 0);
                            if(mysqli_num_rows($payable_result) > 0):
                                while($row = mysqli_fetch_assoc($payable_result)): ?>
                                <tr>
                                    <td><?php echo $sr++; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['date_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['description'] ?: '—'); ?></td>
                                    <td class="debit-amount">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><a href="?id=<?php echo $gp_id; ?>&del_payable=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="6" class="empty-state">No payable records found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Paid -->
    <div id="tab-paid" class="tab-content">
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info"><i class="fas fa-arrow-down"></i><h4>Paid Records (Party paid to us)</h4></div>
                <div class="table-stats">Total: Rs <?php echo number_format($total_paid, 2); ?></div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead><tr><th>#</th><th>Date</th><th>Description</th><th>Amount (Rs)</th><th>Payment Method</th><th>Added By</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php $sr = 1; mysqli_data_seek($paid_result, 0);
                            if(mysqli_num_rows($paid_result) > 0):
                                while($row = mysqli_fetch_assoc($paid_result)): ?>
                                <tr>
                                    <td><?php echo $sr++; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['date_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['description'] ?: '—'); ?></td>
                                    <td class="credit-amount">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                    <td><span class="method-badge"><?php echo ucfirst($row['payment_method']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><a href="?id=<?php echo $gp_id; ?>&del_paid=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="7" class="empty-state">No paid records found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Received -->
    <div id="tab-received" class="tab-content">
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info"><i class="fas fa-hand-holding-usd"></i><h4>Received Records (We paid to party)</h4></div>
                <div class="table-stats">Total: Rs <?php echo number_format($total_received, 2); ?></div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead><tr><th>#</th><th>Date</th><th>Description</th><th>Amount (Rs)</th><th>Payment Method</th><th>Added By</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php $sr = 1; mysqli_data_seek($received_result, 0);
                            if(mysqli_num_rows($received_result) > 0):
                                while($row = mysqli_fetch_assoc($received_result)): ?>
                                <tr>
                                    <td><?php echo $sr++; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['date_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['description'] ?: '—'); ?></td>
                                    <td class="debit-amount">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                    <td><span class="method-badge"><?php echo ucfirst($row['payment_method']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><a href="?id=<?php echo $gp_id; ?>&del_received=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="7" class="empty-state">No received records found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODALS -->
<div class="modal fade" id="openModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-play-circle"></i> Add Opening Balance</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group"><label>Amount (Rs) *</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="date_time" class="form-control" value="<?php echo getShiftDate(); ?>" required></div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Optional notes"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" name="add_opening" class="btn btn-primary" style="background:#A04657;">Add Opening</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="payableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-arrow-up"></i> Add Payable</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group"><label>Amount (Rs) *</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="date_time" class="form-control" value="<?php echo getShiftDate(); ?>" required></div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2" placeholder="What is this payable for?"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" name="add_payable" class="btn btn-primary" style="background:#A04657;">Add Payable</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="paidModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-check-circle"></i> Add Paid (Party gave us money)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group"><label>Amount (Rs) *</label><input type="number" step="0.01" name="amount" class="form-control" required><small>Max payable: Rs <?php echo number_format($closing_balance, 2); ?></small></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="date_time" class="form-control" value="<?php echo getShiftDate(); ?>" required></div>
                    <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-control"><option value="cash">Cash</option><option value="bank">Bank Transfer</option><option value="cheque">Cheque</option><option value="online">Online</option></select></div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2" placeholder="Reference/notes"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" name="add_paid" class="btn btn-primary" style="background:#A04657;">Add Paid</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="receivedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-hand-holding-usd"></i> Add Received (We gave money to party)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group"><label>Amount (Rs) *</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="date_time" class="form-control" value="<?php echo getShiftDate(); ?>" required></div>
                    <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-control"><option value="cash">Cash</option><option value="bank">Bank Transfer</option><option value="cheque">Cheque</option><option value="online">Online</option></select></div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2" placeholder="Reference/notes"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" name="add_received" class="btn btn-primary" style="background:#A04657;">Add Received</button></div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== PDF REPORT CONTENT (hidden) ==================== -->
<div id="report-content-gp" style="display: none;">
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
            <h2 style="margin:0 0 10px; font-size:24px; font-weight:700; letter-spacing:2px;">GENERAL PARTY LEDGER</h2>
            <div style="display:flex; justify-content:center; gap:30px; font-size:14px; background:rgba(0,0,0,0.2); padding:10px 20px; border-radius:50px; width:fit-content; margin:0 auto;">
                <span><strong>Printed on:</strong> <?php echo date('d-m-Y H:i:s'); ?></span>
            </div>
        </div>
    </div>

    <!-- Party Info -->
    <div style="background:#f8f9fa; border:1px solid #dee2e6; border-radius:8px; padding:15px; margin-bottom:20px; display:grid; grid-template-columns: repeat(2, 1fr); gap:10px;">
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Party Name:</div><div style="flex:1; color:#333;"><strong><?php echo htmlspecialchars($gp['gp_name']); ?></strong></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Phone:</div><div style="flex:1; color:#333;"><?php echo htmlspecialchars($gp['gp_phone']); ?></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Address:</div><div style="flex:1; color:#333;"><?php echo htmlspecialchars($gp['gp_address'] ?: 'N/A'); ?></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Current Balance:</div><div style="flex:1; color:<?php echo $closing_balance > 0 ? '#dc3545' : '#28a745'; ?>; font-weight:bold;">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></div></div>
    </div>

    <!-- Summary -->
    <div style="display:flex; justify-content:space-around; background:#e9ecef; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center;">
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Opening Balance:</span><strong>Rs <?php echo number_format($total_open, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Total Payable:</span><strong>Rs <?php echo number_format($total_payable, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Total Paid:</span><strong>Rs <?php echo number_format($total_paid, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Total Received:</span><strong>Rs <?php echo number_format($total_received, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Net Balance:</span><strong style="color:<?php echo $closing_balance > 0 ? '#dc3545' : '#28a745'; ?>;">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></div>
    </div>

    <!-- Transaction Table (PDF) -->
    <div style="margin-bottom:20px; overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:11px; table-layout:fixed;">
            <thead>
                <tr>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:5%;">#</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Date</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:35%;">Description</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Type</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:13%;">Debit (Rs)</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:13%;">Credit (Rs)</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Balance (Rs)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $pdf_txns = [];
                mysqli_data_seek($open_result, 0);
                while($r = mysqli_fetch_assoc($open_result)) { $pdf_txns[] = ['date' => $r['date_time'], 'desc' => 'Opening Balance' . ($r['notes'] ? ' — '.$r['notes'] : ''), 'type' => 'Opening', 'debit' => $r['amount'], 'credit' => 0]; }
                mysqli_data_seek($payable_result, 0);
                while($r = mysqli_fetch_assoc($payable_result)) { $pdf_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payable Entry', 'type' => 'Payable', 'debit' => $r['amount'], 'credit' => 0]; }
                mysqli_data_seek($paid_result, 0);
                while($r = mysqli_fetch_assoc($paid_result)) { $pdf_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment from Party', 'type' => 'Paid', 'debit' => 0, 'credit' => $r['amount']]; }
                mysqli_data_seek($received_result, 0);
                while($r = mysqli_fetch_assoc($received_result)) { $pdf_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment to Party', 'type' => 'Received', 'debit' => $r['amount'], 'credit' => 0]; }
                usort($pdf_txns, function($a, $b) { return strtotime($a['date']) - strtotime($b['date']); });
                $pdf_balance = 0; $pdf_counter = 1;
                foreach($pdf_txns as $t) {
                    $pdf_balance += $t['debit'] - $t['credit'];
                    ?>
                    <tr>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo $pdf_counter++; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo date('d-m-Y', strtotime($t['date'])); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo htmlspecialchars($t['desc']); ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;"><?php echo $t['type']; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc3545;"><?php echo $t['debit'] > 0 ? 'Rs '.number_format($t['debit'], 2) : '-'; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#28a745;"><?php echo $t['credit'] > 0 ? 'Rs '.number_format($t['credit'], 2) : '-'; ?></td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs <?php echo number_format(abs($pdf_balance), 2); ?> <?php echo $pdf_balance >= 0 ? 'Dr' : 'Cr'; ?></td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa; font-weight:600;">
                    <td colspan="4" style="padding:8px 10px; border:1px solid #dee2e6;"><strong>TOTALS</strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc3545;"><strong>Rs <?php echo number_format($total_open + $total_payable + $total_received, 2); ?></strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; color:#28a745;"><strong>Rs <?php echo number_format($total_paid, 2); ?></strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;"><strong>Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div><!-- end #report-content-gp -->

<!-- Print Template (Hidden) -->
<div id="printTemplate" style="display: none;">
    <div class="print-container">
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
            <h2>GENERAL PARTY LEDGER</h2>
            <p>Printed on: <?php echo date('d-m-Y H:i:s'); ?></p>
        </div>

        <div class="print-supplier-info">
            <div class="print-info-row">
                <div class="print-info-label">Party Name:</div>
                <div class="print-info-value"><strong><?php echo htmlspecialchars($gp['gp_name']); ?></strong></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Phone:</div>
                <div class="print-info-value"><?php echo htmlspecialchars($gp['gp_phone']); ?></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Address:</div>
                <div class="print-info-value"><?php echo htmlspecialchars($gp['gp_address'] ?: 'N/A'); ?></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Current Balance:</div>
                <div class="print-info-value <?php echo $closing_balance > 0 ? 'print-debit' : 'print-credit'; ?>">
                    Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?>
                </div>
            </div>
        </div>

        <div class="print-summary">
            <div class="print-summary-item">
                <span>Opening Balance:</span>
                <strong>Rs <?php echo number_format($total_open, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Total Payable:</span>
                <strong>Rs <?php echo number_format($total_payable, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Total Paid:</span>
                <strong>Rs <?php echo number_format($total_paid, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Total Received:</span>
                <strong>Rs <?php echo number_format($total_received, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Net Balance:</span>
                <strong class="<?php echo $closing_balance > 0 ? 'print-debit' : 'print-credit'; ?>">
                    Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?>
                </strong>
            </div>
        </div>

        <div class="print-table">
            <table class="print-transaction-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Debit (Rs)</th>
                        <th>Credit (Rs)</th>
                        <th>Balance (Rs)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $print_txns = [];
                    mysqli_data_seek($open_result, 0);
                    while($r = mysqli_fetch_assoc($open_result)) { $print_txns[] = ['date' => $r['date_time'], 'desc' => 'Opening Balance' . ($r['notes'] ? ' — '.$r['notes'] : ''), 'type' => 'Opening', 'debit' => $r['amount'], 'credit' => 0]; }
                    mysqli_data_seek($payable_result, 0);
                    while($r = mysqli_fetch_assoc($payable_result)) { $print_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payable Entry', 'type' => 'Payable', 'debit' => $r['amount'], 'credit' => 0]; }
                    mysqli_data_seek($paid_result, 0);
                    while($r = mysqli_fetch_assoc($paid_result)) { $print_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment from Party', 'type' => 'Paid', 'debit' => 0, 'credit' => $r['amount']]; }
                    mysqli_data_seek($received_result, 0);
                    while($r = mysqli_fetch_assoc($received_result)) { $print_txns[] = ['date' => $r['date_time'], 'desc' => $r['description'] ?: 'Payment to Party', 'type' => 'Received', 'debit' => $r['amount'], 'credit' => 0]; }
                    usort($print_txns, function($a, $b) { return strtotime($a['date']) - strtotime($b['date']); });
                    $print_balance = 0; $print_counter = 1;
                    foreach($print_txns as $t) {
                        $print_balance += $t['debit'] - $t['credit'];
                    ?>
                        <tr>
                            <td><?php echo $print_counter++; ?></td>
                            <td><?php echo date('d-m-Y', strtotime($t['date'])); ?></td>
                            <td><?php echo htmlspecialchars($t['desc']); ?></td>
                            <td><?php echo $t['type']; ?></td>
                            <td class="print-debit"><?php echo $t['debit'] > 0 ? 'Rs '.number_format($t['debit'], 2) : '-'; ?></td>
                            <td class="print-credit"><?php echo $t['credit'] > 0 ? 'Rs '.number_format($t['credit'], 2) : '-'; ?></td>
                            <td class="print-balance">Rs <?php echo number_format(abs($print_balance), 2); ?> <?php echo $print_balance >= 0 ? 'Dr' : 'Cr'; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="print-total-row">
                        <td colspan="4"><strong>TOTALS</strong></td>
                        <td class="print-debit"><strong>Rs <?php echo number_format($total_open + $total_payable + $total_received, 2); ?></strong></td>
                        <td class="print-credit"><strong>Rs <?php echo number_format($total_paid, 2); ?></strong></td>
                        <td class="print-balance"><strong>Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance >= 0 ? 'Dr' : 'Cr'; ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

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
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
:root {
    --primary: #A04657;
    --primary-dark: #6b2a36;
    --debit: #dc3545;
    --credit: #28a745;
    --gray-100: #f8f9fc;
    --gray-200: #e9ecef;
    --gray-800: #343a40;
}
* { font-family: 'Poppins', sans-serif; }
body { background: #f0f2f5; }
h1, h2, h3, h4, h5, h6, .page-header h2, .header-info h4 { font-family: 'Poppins', sans-serif; }
.gp-ledger-container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }

/* Page Header */
.page-header { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); border-radius: 20px; padding: 24px 32px; margin-bottom: 28px; display: flex; justify-content: space-between; align-items: center; color: white; box-shadow: 0 8px 20px rgba(160,70,87,0.25); }
.page-header h2 { margin: 0 0 6px 0; font-size: 26px; font-weight: 700; }
.page-header p { margin: 0; font-size: 13px; opacity: 0.9; }
.stats-badge { background: rgba(255,255,255,0.2); padding: 8px 18px; border-radius: 40px; font-size: 13px; font-weight: 500; }

/* Party Info Banner */
.party-info-banner { background: white; border-radius: 20px; padding: 20px 28px; margin-bottom: 28px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; box-shadow: 0 2px 12px rgba(0,0,0,0.05); border-left: 5px solid var(--primary); }
.party-icon i { font-size: 48px; color: var(--primary); background: rgba(160,70,87,0.1); padding: 12px; border-radius: 20px; }
.party-details h3 { margin: 0 0 8px 0; font-size: 20px; font-weight: 700; }
.party-meta { display: flex; gap: 20px; flex-wrap: wrap; }
.info-tag { font-size: 13px; color: #666; }
.info-tag i { color: var(--primary); margin-right: 5px; }
.party-balance { text-align: center; padding: 12px 20px; background: var(--gray-100); border-radius: 16px; }
.balance-label { font-size: 11px; font-weight: 600; text-transform: uppercase; color: #666; display: block; }
.balance-value { font-size: 24px; font-weight: 800; }
.balance-value.debit { color: var(--debit); }
.balance-value.credit { color: var(--credit); }

/* Action Buttons Bar */
.action-buttons-bar { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 28px; }
.btn-action-modal { padding: 10px 20px; border-radius: 40px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
.btn-print { background: #6c5ce7; color: white; }
.btn-print:hover { background: #5a4ad1; transform: translateY(-2px); }
.btn-pdf { background: #dc3545; color: white; }
.btn-pdf:hover { background: #c82333; transform: translateY(-2px); }
.btn-back { background: var(--gray-200); color: var(--gray-800); }
.btn-back:hover { background: #d0d5dd; text-decoration: none; color: var(--gray-800); }

/* Summary Cards */
.summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 28px; }
.summary-card { background: white; border-radius: 20px; padding: 18px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.2s; }
.summary-card:hover { transform: translateY(-3px); }
.summary-icon { width: 50px; height: 50px; border-radius: 15px; display: flex; align-items: center; justify-content: center; }
.summary-icon i { font-size: 24px; }
.open-icon { background: rgba(108,92,231,0.1); } .open-icon i { color: #6c5ce7; }
.payable-icon { background: rgba(255,152,0,0.1); } .payable-icon i { color: #ff9800; }
.paid-icon { background: rgba(40,167,69,0.1); } .paid-icon i { color: #28a745; }
.received-icon { background: rgba(23,162,184,0.1); } .received-icon i { color: #17a2b8; }
.summary-content h4 { margin: 0; font-size: 20px; font-weight: 800; }
.summary-content p { margin: 3px 0 0; font-size: 12px; color: #666; }
.summary-content small { font-size: 10px; color: #666; }

/* Tab Navigation */
.tab-navigation { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 24px; background: white; padding: 12px 20px; border-radius: 60px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
.tab-btn { padding: 8px 24px; border-radius: 40px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; background: var(--gray-100); color: #666; }
.tab-btn i { margin-right: 8px; }
.tab-btn:hover { background: var(--gray-200); }
.tab-btn.active { background: var(--primary); color: white; }
.tab-content { display: none; }
.tab-content.active { display: block; }

/* Table Card */
.table-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.05); margin-bottom: 28px; }
.table-card-header { padding: 16px 24px; border-bottom: 1px solid var(--gray-200); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.header-info { display: flex; align-items: center; gap: 10px; }
.header-info i { font-size: 20px; color: var(--primary); }
.header-info h4 { margin: 0; font-size: 18px; font-weight: 600; }
.table-stats { font-size: 13px; font-weight: 600; color: var(--primary); }
.modern-table { width: 100%; border-collapse: collapse; }
.modern-table th { padding: 12px 16px; background: var(--gray-100); font-weight: 700; color: #555; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid var(--gray-200); }
.modern-table td { padding: 12px 16px; border-bottom: 1px solid var(--gray-200); font-size: 13px; }
.debit-amount { color: var(--debit); font-weight: 600; }
.credit-amount { color: var(--credit); font-weight: 600; }
.balance-col { font-weight: 700; color: #1a1a2e; }
.totals-row { background: #f8f9fa; }
.totals-row td { padding: 12px 16px; border-top: 2px solid #dee2e6; }
.status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 600; white-space: nowrap; }
.status-badge.opening { background: #17a2b8; color: #fff; }
.status-badge.sale { background: #ffc107; color: #333; }
.status-badge.payment { background: #28a745; color: #fff; }
.status-badge.cash-advance { background: #dc3545; color: #fff; }
.method-badge { background: #e3f2fd; color: #1976d2; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.btn-action { width: 32px; height: 32px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.2s; }
.btn-delete { background: #ffebee; color: #d32f2f; }
.btn-delete:hover { background: #d32f2f; color: white; transform: scale(1.05); }

/* Alert Styles */
.alert-custom { padding: 14px 22px; border-radius: 16px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; }
.alert-success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #28a745; }
.alert-danger { background: #ffebee; color: #c62828; border-left: 4px solid #dc3545; }
.close-alert { background: none; border: none; font-size: 24px; cursor: pointer; opacity: 0.8; }
.empty-state { text-align: center; padding: 40px !important; color: #666; }

/* Modal */
.modal-content { border-radius: 20px; overflow: hidden; }
.modal-header { background: var(--primary); color: white; border-bottom: none; }
.modal-header .close { color: white; opacity: 0.8; }
.form-group { margin-bottom: 16px; }
.form-group label { font-weight: 600; font-size: 13px; margin-bottom: 6px; display: block; }
.form-control { border: 1.5px solid var(--gray-200); border-radius: 12px; padding: 10px 14px; }
.form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(160,70,87,0.1); }

/* Print Styles */
.print-header { text-align: center; border-bottom: 2px solid #A04657; padding-bottom: 15px; margin-bottom: 20px; }
.print-logo { display: flex; align-items: center; justify-content: center; gap: 20px; flex-wrap: wrap; }
.print-title h1 { font-family: 'Poppins', sans-serif; color: #A04657; margin: 0; font-size: 24px; }
.print-title p { margin: 5px 0; color: #666; font-size: 12px; }
.print-address { font-size: 12px !important; color: #555 !important; }
.print-report-title { text-align: center; margin-bottom: 20px; }
.print-report-title h2 { font-family: 'Poppins', sans-serif; color: #333; margin: 0; font-size: 18px; }
.print-report-title p { margin: 3px 0; font-size: 12px; color: #666; }
.print-supplier-info { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
.print-info-row { display: flex; font-size: 12px; }
.print-info-label { width: 130px; font-weight: 600; color: #555; }
.print-info-value { flex: 1; color: #333; }
.print-summary { display: flex; justify-content: space-around; background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; flex-wrap: wrap; gap: 10px; }
.print-summary-item { font-size: 13px; }
.print-summary-item span { display: block; color: #666; margin-bottom: 5px; }
.print-debit { color: #dc3545; }
.print-credit { color: #28a745; }
.print-balance { font-weight: bold; }
.print-table { margin-bottom: 20px; }
.print-transaction-table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
.print-transaction-table th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-weight: 600; text-align: left; }
.print-transaction-table td { padding: 8px 10px; border: 1px solid #dee2e6; word-break: break-word; white-space: normal; }
.print-transaction-table th:nth-child(1), .print-transaction-table td:nth-child(1) { width: 5%; }
.print-transaction-table th:nth-child(2), .print-transaction-table td:nth-child(2) { width: 12%; }
.print-transaction-table th:nth-child(3), .print-transaction-table td:nth-child(3) { width: 34%; }
.print-transaction-table th:nth-child(4), .print-transaction-table td:nth-child(4) { width: 10%; }
.print-transaction-table th:nth-child(5), .print-transaction-table td:nth-child(5) { width: 13%; }
.print-transaction-table th:nth-child(6), .print-transaction-table td:nth-child(6) { width: 13%; }
.print-transaction-table th:nth-child(7), .print-transaction-table td:nth-child(7) { width: 13%; }
.print-total-row { background: #f8f9fa; font-weight: 600; }
.print-footer { display: flex; justify-content: space-between; margin: 30px 0 20px; padding-top: 20px; border-top: 1px solid #dee2e6; }
.print-signature, .print-stamp, .print-date { text-align: center; font-size: 10px; color: #666; }
.print-footer-note { text-align: center; font-size: 10px; color: #666; margin-top: 20px; padding-top: 10px; border-top: 1px dashed #dee2e6; }

/* Responsive */
@media (max-width: 768px) {
    .gp-ledger-container { padding: 0 12px; }
    .party-info-banner { flex-direction: column; text-align: center; }
    .party-meta { justify-content: center; }
    .action-buttons-bar { justify-content: center; }
    .summary-cards { grid-template-columns: repeat(2, 1fr); }
    .tab-navigation { border-radius: 20px; justify-content: center; }
    .modern-table th { display: none; }
    .modern-table td { display: block; text-align: right; padding-left: 50%; position: relative; }
    .modern-table td::before { content: attr(data-label); position: absolute; left: 16px; width: 45%; text-align: left; font-weight: 700; font-size: 11px; }
    .modern-table tr { display: block; margin-bottom: 12px; border: 1px solid var(--gray-200); border-radius: 12px; overflow: hidden; }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        document.getElementById(this.dataset.tab).classList.add('active');
    });
});

// Auto hide alerts
document.querySelectorAll('.alert-custom').forEach(alert => {
    setTimeout(() => {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
});

// Print function
function printLedger() {
    var printContents = document.getElementById('printTemplate').innerHTML;
    var printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>GP Ledger - <?php echo htmlspecialchars($gp['gp_name']); ?></title>');
    printWindow.document.write('<style>');
    printWindow.document.write(`
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; padding: 20px; background: white; }
        .print-container { max-width: 1200px; margin: 0 auto; }
        .print-header { text-align: center; border-bottom: 2px solid #A04657; padding-bottom: 15px; margin-bottom: 20px; }
        .print-logo { display: flex; align-items: center; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .print-title h1 { font-family: 'Poppins', sans-serif; color: #A04657; margin: 0; font-size: 24px; }
        .print-title p { margin: 4px 0; color: #666; font-size: 12px; }
        .print-report-title { text-align: center; margin-bottom: 20px; }
        .print-report-title h2 { font-family: 'Poppins', sans-serif; color: #333; margin: 0; font-size: 18px; }
        .print-report-title p { margin: 3px 0; font-size: 12px; color: #666; }
        .print-supplier-info { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .print-info-row { display: flex; font-size: 12px; }
        .print-info-label { width: 130px; font-weight: 600; color: #555; }
        .print-info-value { flex: 1; color: #333; }
        .print-summary { display: flex; justify-content: space-around; background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; flex-wrap: wrap; gap: 10px; }
        .print-summary-item { font-size: 13px; }
        .print-summary-item span { display: block; color: #666; margin-bottom: 5px; }
        .print-debit { color: #dc3545; }
        .print-credit { color: #28a745; }
        .print-balance { font-weight: bold; }
        .print-table { margin-bottom: 20px; }
        .print-transaction-table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
        .print-transaction-table th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-weight: 600; text-align: left; }
        .print-transaction-table td { padding: 8px 10px; border: 1px solid #dee2e6; word-break: break-word; white-space: normal; }
        .print-transaction-table th:nth-child(1), .print-transaction-table td:nth-child(1) { width: 5%; }
        .print-transaction-table th:nth-child(2), .print-transaction-table td:nth-child(2) { width: 12%; }
        .print-transaction-table th:nth-child(3), .print-transaction-table td:nth-child(3) { width: 34%; }
        .print-transaction-table th:nth-child(4), .print-transaction-table td:nth-child(4) { width: 10%; }
        .print-transaction-table th:nth-child(5), .print-transaction-table td:nth-child(5) { width: 13%; }
        .print-transaction-table th:nth-child(6), .print-transaction-table td:nth-child(6) { width: 13%; }
        .print-transaction-table th:nth-child(7), .print-transaction-table td:nth-child(7) { width: 13%; }
        .print-total-row { background: #f8f9fa; font-weight: 600; }
        .print-footer { display: flex; justify-content: space-between; margin: 30px 0 20px; padding-top: 20px; border-top: 1px solid #dee2e6; }
        .print-signature, .print-stamp, .print-date { text-align: center; font-size: 10px; color: #666; }
        .print-footer-note { text-align: center; font-size: 10px; color: #666; margin-top: 20px; padding-top: 10px; border-top: 1px dashed #dee2e6; }
        .print-transaction-table tr { page-break-inside: avoid; }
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

// PDF download function
async function downloadPDF() {
    const element = document.getElementById('report-content-gp');
    if (!element) { alert('No report content to download.'); return; }

    const pdfBtn = document.querySelector('.btn-pdf');
    const originalHTML = pdfBtn.innerHTML;
    pdfBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
    pdfBtn.disabled = true;

    try {
        element.style.display = 'block';
        const canvas = await html2canvas(element, {
            scale: 2, useCORS: true, logging: false, allowTaint: true, backgroundColor: '#ffffff'
        });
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

        const fileName = `GP_Ledger_<?php echo preg_replace('/[^A-Za-z0-9_-]/', '_', $gp['gp_name']); ?>_<?php echo date('d-m-Y'); ?>.pdf`;
        pdf.save(fileName);

    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF. Please try again.');
    } finally {
        pdfBtn.innerHTML = originalHTML;
        pdfBtn.disabled = false;
        document.getElementById('report-content-gp').style.display = 'none';
    }
}
</script>

<?php include('../includes/ft.php'); ?>