<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$success_message = "";
$error_message = "";

// ============================================
// CHECK IF SHIFT IS OPEN
// ============================================
$active_shift_sql = "SELECT id, shift_name, date_time FROM shift_entries WHERE status = 'OPEN' ORDER BY id DESC LIMIT 1";
$active_shift_result = mysqli_query($conn, $active_shift_sql);
$active_shift = mysqli_fetch_assoc($active_shift_result);
$shift_id = $active_shift ? $active_shift['id'] : null;

// ============================================
// CREATE SHIFT CASHBOOK TABLE IF NOT EXISTS
// ============================================
$create_cashbook_table = "CREATE TABLE IF NOT EXISTS `shift_cashbook` (
    `id` int NOT NULL AUTO_INCREMENT,
    `shift_id` int NOT NULL,
    `entry_type` varchar(50) NOT NULL,
    `amount` decimal(12,2) NOT NULL,
    `transaction_type` enum('inflow','outflow') NOT NULL,
    `reference_id` int DEFAULT NULL,
    `reference_table` varchar(50) DEFAULT NULL,
    `description` text,
    `date_time` varchar(50) NOT NULL,
    `created_by` varchar(50) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `shift_id` (`shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
mysqli_query($conn, $create_cashbook_table);

// ============================================
// FIX EXISTING MISCLASSIFIED CASH ADVANCES
// ============================================
if($shift_id) {
    $fix_sql = "UPDATE shift_cashbook 
                SET transaction_type = 'outflow' 
                WHERE shift_id = '$shift_id' 
                AND entry_type = 'customer_advance' 
                AND transaction_type = 'inflow'";
    mysqli_query($conn, $fix_sql);
}

// ============================================
// MANUAL SYNC FUNCTION - Sync all cash transactions
// ============================================
function syncAllCashTransactions($conn, $shift_id) {
    if(!$shift_id) return 0;
    
    $username = $_SESSION['username'];
    $synced_count = 0;
    
    // 1. CUSTOMER PAYMENTS (payment = inflow, cash_advance = outflow)
    $payments_sql = "SELECT cp.id, cp.amount, cp.payment_type, cp.notes, c.name as customer_name, cp.date_time
                     FROM customer_payments cp
                     LEFT JOIN customers c ON cp.customer_id = c.id
                     WHERE cp.payment_type IN ('payment', 'cash_advance')
                     AND cp.payment_type != 'opening_balance'
                     AND cp.payment_type != 'credit_sale'";
    $payments_result = mysqli_query($conn, $payments_sql);
    while($pay = mysqli_fetch_assoc($payments_result)) {
        // Check if already synced
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'customer_payments' AND reference_id = '{$pay['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            if($pay['payment_type'] == 'payment') {
                $entry_type = 'customer_recovery';
                $transaction_type = 'inflow';
                $desc = "Customer Payment Received";
            } else {
                $entry_type = 'customer_advance';
                $transaction_type = 'outflow';
                $desc = "Cash Advance Given to Customer";
            }
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', '$entry_type', '{$pay['amount']}', '$transaction_type', '{$pay['id']}', 'customer_payments', '$desc: {$pay['customer_name']} - {$pay['notes']}', '{$pay['date_time']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 2. EXPENSES (outflow)
    $exp_sql = "SELECT id, amount, expense_amount, title, category, date_time FROM expenses";
    $exp_result = mysqli_query($conn, $exp_sql);
    while($exp = mysqli_fetch_assoc($exp_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'expenses' AND reference_id = '{$exp['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $amount = $exp['amount'] ?? $exp['expense_amount'] ?? 0;
            if($amount > 0) {
                $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                               VALUES ('$shift_id', 'expense', '$amount', 'outflow', '{$exp['id']}', 'expenses', 'Expense: {$exp['category']} - {$exp['title']}', '{$exp['date_time']}', '$username')";
                mysqli_query($conn, $insert_sql);
                $synced_count++;
            }
        }
    }
    
    // 3. SUPPLIER PAYMENTS (fuel suppliers - outflow)
    $supplier_sql = "SELECT sp.id, sp.amount, sp.notes, s.name as supplier_name, sp.date_time
                     FROM supplier_payments sp
                     LEFT JOIN suppliers s ON sp.supplier_id = s.id
                     WHERE sp.payment_method != 'opening_balance'";
    $supplier_result = mysqli_query($conn, $supplier_sql);
    while($pay = mysqli_fetch_assoc($supplier_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'supplier_payments' AND reference_id = '{$pay['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', 'supplier_payment', '{$pay['amount']}', 'outflow', '{$pay['id']}', 'supplier_payments', 'Supplier Payment to: {$pay['supplier_name']} - {$pay['notes']}', '{$pay['date_time']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 4. LUBE PURCHASES (cash purchases - outflow)
    $lube_pur_sql = "SELECT lp.id, lp.total_amount, lp.purchase_invoice, s.name as supplier_name, lp.created_at
                     FROM lube_purchases lp
                     LEFT JOIN suppliers s ON lp.supplier_id = s.id
                     WHERE lp.payment_type = 'cash'";
    $lube_pur_result = mysqli_query($conn, $lube_pur_sql);
    while($pur = mysqli_fetch_assoc($lube_pur_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'lube_purchases' AND reference_id = '{$pur['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', 'lube_purchase', '{$pur['total_amount']}', 'outflow', '{$pur['id']}', 'lube_purchases', 'Lube Purchase: {$pur['purchase_invoice']} - {$pur['supplier_name']}', '{$pur['created_at']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 5. LUBE SALES (walk-in only - inflow)
    $lube_sale_sql = "SELECT ls.id, ls.total_amount, ls.sale_invoice, ls.created_at
                      FROM lube_sales ls
                      WHERE ls.customer_type = 'walkin'";
    $lube_sale_result = mysqli_query($conn, $lube_sale_sql);
    while($sale = mysqli_fetch_assoc($lube_sale_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'lube_sales' AND reference_id = '{$sale['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', 'lube_sale', '{$sale['total_amount']}', 'inflow', '{$sale['id']}', 'lube_sales', 'Lube Sale (Walk-in): {$sale['sale_invoice']}', '{$sale['created_at']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 6. GP RECEIVED (inflow)
    $gp_rec_sql = "SELECT id, amount, gp_name, description, date_time FROM gp_received";
    $gp_rec_result = mysqli_query($conn, $gp_rec_sql);
    while($gp = mysqli_fetch_assoc($gp_rec_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'gp_received' AND reference_id = '{$gp['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', 'gp_received', '{$gp['amount']}', 'inflow', '{$gp['id']}', 'gp_received', 'GP Received from: {$gp['gp_name']} - {$gp['description']}', '{$gp['date_time']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 7. GP PAID (outflow)
    $gp_paid_sql = "SELECT id, amount, gp_name, description, date_time FROM gp_paid";
    $gp_paid_result = mysqli_query($conn, $gp_paid_sql);
    while($gp = mysqli_fetch_assoc($gp_paid_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'gp_paid' AND reference_id = '{$gp['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', 'gp_paid', '{$gp['amount']}', 'outflow', '{$gp['id']}', 'gp_paid', 'GP Paid to: {$gp['gp_name']} - {$gp['description']}', '{$gp['date_time']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 8. EMPLOYEE TRANSACTIONS (Recovery = inflow, others = outflow)
    $emp_sql = "SELECT el.id, el.amount, el.entry_type, el.description, e.employee_name, el.date_time
                FROM employee_ledger el
                LEFT JOIN employees e ON el.employee_id = e.id";
    $emp_result = mysqli_query($conn, $emp_sql);
    while($emp = mysqli_fetch_assoc($emp_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'employee_ledger' AND reference_id = '{$emp['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $transaction_type = ($emp['entry_type'] == 'Recovery') ? 'inflow' : 'outflow';
            $entry_type = ($emp['entry_type'] == 'Recovery') ? 'employee_recovery' : 'employee_payment';
            $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                           VALUES ('$shift_id', '$entry_type', '{$emp['amount']}', '$transaction_type', '{$emp['id']}', 'employee_ledger', 'Employee: {$emp['entry_type']} - {$emp['employee_name']} - {$emp['description']}', '{$emp['date_time']}', '$username')";
            mysqli_query($conn, $insert_sql);
            $synced_count++;
        }
    }
    
    // 9. FUEL SALES (nozzle readings for this shift - inflow)
    $fuel_sql = "SELECT nr.id, nr.sale_liters, ft.sale_price, nr.date_time, 
                 (nr.sale_liters * ft.sale_price) as sale_value,
                 n.nozzle_name
                 FROM nozzle_readings nr
                 LEFT JOIN nozzles n ON nr.nozzle_id = n.id
                 LEFT JOIN tanks t ON n.tank_id = t.id
                 LEFT JOIN fuel_types ft ON t.fuel_type_id = ft.id
                 WHERE nr.shift_id = '$shift_id'";
    $fuel_result = mysqli_query($conn, $fuel_sql);
    while($fuel = mysqli_fetch_assoc($fuel_result)) {
        $check_sql = "SELECT id FROM shift_cashbook WHERE shift_id = '$shift_id' AND reference_table = 'nozzle_readings' AND reference_id = '{$fuel['id']}'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) == 0) {
            $amount = $fuel['sale_value'];
            if($amount > 0) {
                $insert_sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, reference_id, reference_table, description, date_time, created_by) 
                               VALUES ('$shift_id', 'fuel_sale', '$amount', 'inflow', '{$fuel['id']}', 'nozzle_readings', 'Fuel Sale: {$fuel['nozzle_name']} - {$fuel['sale_liters']} Liters', '{$fuel['date_time']}', '$username')";
                mysqli_query($conn, $insert_sql);
                $synced_count++;
            }
        }
    }
    
    return $synced_count;
}

// ============================================
// SET OPENING BALANCE FOR SHIFT
// ============================================
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['set_opening_balance']) && $shift_id) {
    $opening_balance = mysqli_real_escape_string($conn, $_POST['opening_balance']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $shift_date = date('Y-m-d', strtotime($active_shift['date_time']));
    $date_time = $shift_date . ' ' . date('H:i:s');
    $username = $_SESSION['username'];
    
    // Delete old opening balance if exists
    $delete_sql = "DELETE FROM shift_cashbook WHERE shift_id = '$shift_id' AND entry_type = 'opening_balance'";
    mysqli_query($conn, $delete_sql);
    
    // Insert new opening balance
    $sql = "INSERT INTO shift_cashbook (shift_id, entry_type, amount, transaction_type, description, date_time, created_by) 
            VALUES ('$shift_id', 'opening_balance', '$opening_balance', 'inflow', '$notes', '$date_time', '$username')";
    
    if(mysqli_query($conn, $sql)) {
        $success_message = "Opening balance set to Rs " . number_format($opening_balance, 2);
    } else {
        $error_message = "Error: " . mysqli_error($conn);
    }
}

// ============================================
// TRIGGER SYNC (manual or auto)
// ============================================
if($shift_id && isset($_GET['sync'])) {
    $sync_count = syncAllCashTransactions($conn, $shift_id);
    if($sync_count > 0) {
        $success_message = "$sync_count transactions synced to cashbook!";
    } else {
        $success_message = "All transactions are already synced!";
    }
}

// Auto sync on page load
if($shift_id) {
    syncAllCashTransactions($conn, $shift_id);
}

// ============================================
// GET SHIFT CASHBOOK DATA
// ============================================
function getShiftCashbookData($conn, $shift_id) {
    $data = [
        'opening_balance' => 0,
        'total_inflow' => 0,
        'total_outflow' => 0,
        'closing_balance' => 0,
        'transactions' => []
    ];
    
    if(!$shift_id) return $data;
    
    // Opening balance
    $opening_sql = "SELECT amount FROM shift_cashbook WHERE shift_id = '$shift_id' AND entry_type = 'opening_balance'";
    $opening_result = mysqli_query($conn, $opening_sql);
    if($opening_result && mysqli_num_rows($opening_result) > 0) {
        $opening = mysqli_fetch_assoc($opening_result);
        $data['opening_balance'] = $opening['amount'];
    }
    
    // Total inflow (excluding opening balance)
    $inflow_sql = "SELECT COALESCE(SUM(amount), 0) as total FROM shift_cashbook WHERE shift_id = '$shift_id' AND transaction_type = 'inflow' AND entry_type != 'opening_balance'";
    $inflow_result = mysqli_query($conn, $inflow_sql);
    if($inflow_result) {
        $inflow = mysqli_fetch_assoc($inflow_result);
        $data['total_inflow'] = $inflow['total'];
    }
    
    // Total outflow
    $outflow_sql = "SELECT COALESCE(SUM(amount), 0) as total FROM shift_cashbook WHERE shift_id = '$shift_id' AND transaction_type = 'outflow'";
    $outflow_result = mysqli_query($conn, $outflow_sql);
    if($outflow_result) {
        $outflow = mysqli_fetch_assoc($outflow_result);
        $data['total_outflow'] = $outflow['total'];
    }
    
    // Closing balance
    $data['closing_balance'] = $data['opening_balance'] + $data['total_inflow'] - $data['total_outflow'];
    
    // All transactions (latest first)
    $trans_sql = "SELECT * FROM shift_cashbook WHERE shift_id = '$shift_id' ORDER BY id DESC LIMIT 100";
    $trans_result = mysqli_query($conn, $trans_sql);
    while($row = mysqli_fetch_assoc($trans_result)) {
        $data['transactions'][] = $row;
    }
    
    return $data;
}

$cashbook_data = getShiftCashbookData($conn, $shift_id);
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="cashbook-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h2><i class="fas fa-book"></i> Shift Cashbook</h2>
            <p><?php echo $active_shift ? "Active Shift: " . htmlspecialchars($active_shift['shift_name']) . " (Opened: " . date('d-m-Y H:i', strtotime($active_shift['date_time'])) . ")" : "No active shift found. Please open a shift first."; ?></p>
        </div>
        <div class="header-right">
            <div class="stats-badge">
                <i class="fas fa-calendar"></i>
                <span><?php echo date('d-m-Y H:i'); ?></span>
            </div>
        </div>
    </div>

    <?php if(!$active_shift): ?>
        <div class="alert-custom alert-warning">
            <i class="fas fa-exclamation-triangle"></i> 
            No active shift found! Please go to <a href="shift_open.php" style="color: #A04657; font-weight: bold;">Shift Management</a> to open a shift first.
        </div>
    <?php else: ?>

    <!-- Opening Balance Card -->
    <div class="opening-balance-card mb-4">
        <div class="opening-balance-header">
            <i class="fas fa-chart-line"></i>
            <h5>Shift Opening Balance</h5>
            <button type="button" class="btn-edit-balance" data-bs-toggle="modal" data-bs-target="#openingBalanceModal">
                <i class="fas fa-edit"></i> Set Opening Balance
            </button>
        </div>
        <div class="opening-balance-body">
            <div class="balance-amount">Rs <?php echo number_format($cashbook_data['opening_balance'], 2); ?></div>
            <div class="balance-note">Starting cash balance for this shift</div>
        </div>
    </div>

    <!-- Main Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card stat-inflow">
                <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($cashbook_data['total_inflow'], 2); ?></h3>
                    <p>Total Cash Inflow</p>
                    <span class="stat-trend">Sales + Receipts</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-outflow">
                <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($cashbook_data['total_outflow'], 2); ?></h3>
                    <p>Total Cash Outflow</p>
                    <span class="stat-trend">Expenses + Payments</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-closing">
                <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($cashbook_data['closing_balance'], 2); ?></h3>
                    <p>Closing Balance</p>
                    <span class="stat-trend">Opening + Inflow - Outflow</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Opening Balance Modal -->
    <div class="modal fade" id="openingBalanceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header-custom">
                    <i class="fas fa-chart-line"></i>
                    <h5 class="modal-title">Set Shift Opening Balance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body p-4">
                        <div class="current-balance-info mb-3">
                            <label>Current Opening Balance:</label>
                            <strong>Rs <?php echo number_format($cashbook_data['opening_balance'], 2); ?></strong>
                        </div>
                        <div class="input-group-custom mb-3">
                            <label><i class="fas fa-rupee-sign"></i> Opening Balance <span class="required">*</span></label>
                            <input type="number" step="0.01" name="opening_balance" class="form-control-modern" required 
                                   value="<?php echo $cashbook_data['opening_balance']; ?>" placeholder="Enter opening balance">
                            <small class="input-help">Initial cash in hand for this shift</small>
                        </div>
                        <div class="input-group-custom">
                            <label><i class="fas fa-file-alt"></i> Notes (Optional)</label>
                            <textarea name="notes" class="form-control-modern" rows="2" placeholder="Remarks about opening balance"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pb-4 px-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="set_opening_balance" class="btn-update">Set Balance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cashbook Transactions Table -->
    <div class="table-card mb-4">
        <div class="table-card-header">
            <div class="header-info">
                <i class="fas fa-list"></i>
                <h4>Shift Cashbook Transactions</h4>
            </div>
            <div class="header-actions">
                <a href="?sync=1" class="btn-sync-header">
                    <i class="fas fa-sync-alt"></i> Sync Now
                </a>
            </div>
        </div>
        <div class="table-card-body">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Inflow (Rs)</th>
                            <th>Outflow (Rs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($cashbook_data['transactions']) > 0): ?>
                            <?php 
                            $running_balance = $cashbook_data['opening_balance'];
                            foreach($cashbook_data['transactions'] as $trans): 
                                if($trans['transaction_type'] == 'inflow' && $trans['entry_type'] != 'opening_balance') {
                                    $running_balance += $trans['amount'];
                                } elseif($trans['transaction_type'] == 'outflow') {
                                    $running_balance -= $trans['amount'];
                                }
                                
                                $type_labels = [
                                    'opening_balance' => ['label' => 'Opening Balance', 'icon' => 'fa-chart-line', 'class' => 'type-opening'],
                                    'fuel_sale' => ['label' => 'Fuel Sale', 'icon' => 'fa-gas-pump', 'class' => 'type-fuel'],
                                    'lube_sale' => ['label' => 'Lube Sale', 'icon' => 'fa-oil-can', 'class' => 'type-lube'],
                                    'customer_recovery' => ['label' => 'Customer Payment', 'icon' => 'fa-hand-holding-usd', 'class' => 'type-recovery'],
                                    'customer_advance' => ['label' => 'Cash Advance', 'icon' => 'fa-money-bill-wave', 'class' => 'type-advance'],
                                    'expense' => ['label' => 'Expense', 'icon' => 'fa-file-invoice-dollar', 'class' => 'type-expense'],
                                    'supplier_payment' => ['label' => 'Supplier Payment', 'icon' => 'fa-truck', 'class' => 'type-supplier'],
                                    'lube_purchase' => ['label' => 'Lube Purchase', 'icon' => 'fa-shopping-cart', 'class' => 'type-lube-purchase'],
                                    'gp_paid' => ['label' => 'GP Paid', 'icon' => 'fa-hand-holding-usd', 'class' => 'type-gp-paid'],
                                    'gp_received' => ['label' => 'GP Received', 'icon' => 'fa-hand-holding-usd', 'class' => 'type-gp-received'],
                                    'employee_payment' => ['label' => 'Employee Payment', 'icon' => 'fa-users', 'class' => 'type-employee'],
                                    'employee_recovery' => ['label' => 'Employee Recovery', 'icon' => 'fa-users', 'class' => 'type-employee-recovery'],
                                ];
                                $type_info = $type_labels[$trans['entry_type']] ?? ['label' => ucfirst(str_replace('_', ' ', $trans['entry_type'])), 'icon' => 'fa-exchange-alt', 'class' => ''];
                            ?>
                                <tr class="<?php echo $type_info['class']; ?>">
                                    <td><?php echo date('d-m-Y H:i:s', strtotime($trans['date_time'])); ?></td>
                                    <td>
                                        <span class="type-badge">
                                            <i class="fas <?php echo $type_info['icon']; ?>"></i>
                                            <?php echo $type_info['label']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($trans['description']); ?></td>
                                    <td class="text-right inflow">
                                        <?php if($trans['transaction_type'] == 'inflow' && $trans['entry_type'] != 'opening_balance'): ?>
                                            Rs <?php echo number_format($trans['amount'], 2); ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right outflow">
                                        <?php if($trans['transaction_type'] == 'outflow'): ?>
                                            Rs <?php echo number_format($trans['amount'], 2); ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="running-balance-row">
                                <td colspan="3"><strong>Running Balance</strong></td>
                                <td colspan="2" class="text-right"><strong>Rs <?php echo number_format($running_balance, 2); ?></strong></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-book"></i>
                                    <p>No transactions recorded yet for this shift</p>
                                    <small>Set opening balance and make sales/payments to see transactions here</small>
                                    <div class="mt-3">
                                        <a href="?sync=1" class="btn-sync-primary">Click here to sync transactions</a>
                                    </div>
                                </div>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mt-2">
        <!-- Inflow Summary -->
        <div class="col-md-6">
            <div class="summary-card">
                <div class="summary-header inflow-header">
                    <i class="fas fa-arrow-down"></i>
                    <h5>Cash Inflow Summary</h5>
                </div>
                <div class="summary-body">
                    <?php
                    $inflow_summary_sql = "SELECT entry_type, SUM(amount) as total FROM shift_cashbook WHERE shift_id = '$shift_id' AND transaction_type = 'inflow' AND entry_type != 'opening_balance' GROUP BY entry_type ORDER BY total DESC";
                    $inflow_summary = mysqli_query($conn, $inflow_summary_sql);
                    $has_inflow = false;
                    while($row = mysqli_fetch_assoc($inflow_summary)):
                        $has_inflow = true;
                        $labels = ['fuel_sale' => 'Fuel Sales', 'lube_sale' => 'Lube Sales', 'customer_recovery' => 'Customer Payments', 'gp_received' => 'GP Received', 'employee_recovery' => 'Employee Recovery'];
                        $label = $labels[$row['entry_type']] ?? ucfirst(str_replace('_', ' ', $row['entry_type']));
                    ?>
                        <div class="summary-item">
                            <span><?php echo $label; ?></span>
                            <strong class="text-success">Rs <?php echo number_format($row['total'], 2); ?></strong>
                        </div>
                    <?php endwhile; ?>
                    <?php if(!$has_inflow): ?>
                        <div class="text-muted text-center py-3">No inflow transactions</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Outflow Summary -->
        <div class="col-md-6">
            <div class="summary-card">
                <div class="summary-header outflow-header">
                    <i class="fas fa-arrow-up"></i>
                    <h5>Cash Outflow Summary</h5>
                </div>
                <div class="summary-body">
                    <?php
                    $outflow_summary_sql = "SELECT entry_type, SUM(amount) as total FROM shift_cashbook WHERE shift_id = '$shift_id' AND transaction_type = 'outflow' GROUP BY entry_type ORDER BY total DESC";
                    $outflow_summary = mysqli_query($conn, $outflow_summary_sql);
                    $has_outflow = false;
                    while($row = mysqli_fetch_assoc($outflow_summary)):
                        $has_outflow = true;
                        $labels = ['expense' => 'Expenses', 'supplier_payment' => 'Supplier Payments', 'lube_purchase' => 'Lube Purchases', 'gp_paid' => 'GP Paid', 'customer_advance' => 'Cash Advances', 'employee_payment' => 'Employee Payments'];
                        $label = $labels[$row['entry_type']] ?? ucfirst(str_replace('_', ' ', $row['entry_type']));
                    ?>
                        <div class="summary-item">
                            <span><?php echo $label; ?></span>
                            <strong class="text-danger">Rs <?php echo number_format($row['total'], 2); ?></strong>
                        </div>
                    <?php endwhile; ?>
                    <?php if(!$has_outflow): ?>
                        <div class="text-muted text-center py-3">No outflow transactions</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<style>
/* Cashbook Styles */
.cashbook-container { padding: 0; }

.page-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    border-radius: 20px;
    padding: 25px 30px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff;
}

.page-header h2 { margin: 0 0 5px 0; font-size: 28px; }
.page-header p { margin: 0; font-size: 13px; opacity: 0.9; }
.stats-badge { background: rgba(255,255,255,0.2); padding: 10px 18px; border-radius: 12px; font-size: 13px; }

/* Opening Balance Card */
.opening-balance-card {
    background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
    border-radius: 20px;
    overflow: hidden;
    border-left: 4px solid #0284c7;
}

.opening-balance-header {
    background: #0284c7;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
}

.opening-balance-header .btn-edit-balance {
    margin-left: auto;
    background: rgba(255,255,255,0.2);
    border: none;
    color: #fff;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    cursor: pointer;
}

.opening-balance-body {
    padding: 20px;
    text-align: center;
}

.opening-balance-body .balance-amount {
    font-size: 32px;
    font-weight: 800;
    color: #0284c7;
}

/* Stat Cards */
.stat-card {
    background: #fff;
    border-radius: 20px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}
.stat-inflow { border-left: 4px solid #28a745; }
.stat-outflow { border-left: 4px solid #dc3545; }
.stat-closing { border-left: 4px solid #A04657; }

.stat-icon {
    width: 55px;
    height: 55px;
    background: rgba(160,70,87,0.1);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-icon i { font-size: 26px; color: #A04657; }
.stat-info h3 { font-size: 22px; margin: 0; font-weight: bold; }
.stat-info p { margin: 3px 0 0; color: #666; font-size: 12px; }

/* Table Card */
.table-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.table-card-header {
    padding: 18px 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header-info { display: flex; align-items: center; gap: 10px; }
.header-info i { font-size: 20px; color: #A04657; }
.header-info h4 { margin: 0; font-size: 18px; }

.btn-sync-header {
    background: #A04657;
    color: #fff;
    padding: 8px 15px;
    border-radius: 25px;
    text-decoration: none;
    font-size: 12px;
    transition: all 0.3s;
}

.btn-sync-header:hover { background: #6b2a36; color: #fff; }
.btn-sync-primary {
    background: #A04657;
    color: #fff;
    padding: 10px 20px;
    border-radius: 25px;
    text-decoration: none;
    display: inline-block;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
}

.modern-table th {
    padding: 12px 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #555;
    font-size: 12px;
    text-align: left;
}

.modern-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 13px;
}

.text-right { text-align: right; }
.inflow { color: #28a745; font-weight: 600; }
.outflow { color: #dc3545; font-weight: 600; }

.type-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.type-opening { background: #e0f2fe; color: #0284c7; }
.type-fuel { background: #fff3e0; color: #f57c00; }
.type-lube { background: #e8f5e9; color: #2e7d32; }
.type-recovery { background: #d1c4e9; color: #4527a0; }
.type-advance { background: #b2dfdb; color: #00695c; }
.type-expense { background: #ffebee; color: #c62828; }
.type-supplier { background: #f3e5f5; color: #6a1b9a; }
.type-lube-purchase { background: #fff8e1; color: #ff8f00; }
.type-gp-paid { background: #ffebee; color: #d32f2f; }
.type-gp-received { background: #e8f5e9; color: #388e3c; }

.running-balance-row td { background: #e8f5e9; font-weight: bold; }
.empty-state { text-align: center; padding: 40px; }
.empty-state i { font-size: 48px; color: #A04657; opacity: 0.3; margin-bottom: 12px; display: block; }

/* Summary Cards */
.summary-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.summary-header {
    padding: 15px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
}

.inflow-header { background: #28a745; }
.outflow-header { background: #dc3545; }

.summary-header h5 { margin: 0; font-size: 15px; color: #fff; }
.summary-body { padding: 15px 20px; }

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.text-success { color: #28a745 !important; }
.text-danger { color: #dc3545 !important; }

.modal-header-custom {
    background: linear-gradient(135deg, #A04657, #6b2a36);
    padding: 15px 20px;
    color: #fff;
    border-radius: 12px 12px 0 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-update {
    background: #A04657;
    color: #fff;
    border: none;
    padding: 8px 25px;
    border-radius: 25px;
}

@media (max-width: 768px) {
    .page-header { flex-direction: column; text-align: center; gap: 15px; }
    .stat-card { padding: 15px; }
    .stat-icon { width: 45px; height: 45px; }
    .stat-icon i { font-size: 20px; }
    .stat-info h3 { font-size: 18px; }
}

::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: #f1f1f1; }
::-webkit-scrollbar-thumb { background: #A04657; border-radius: 4px; }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto sync on page load if param present
if(window.location.href.indexOf('sync=1') > -1) {
    setTimeout(function() { window.location.href = 'shift_cashbook.php'; }, 2000);
}

// Auto hide alerts
setTimeout(function() {
    document.querySelectorAll('.alert-custom').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() { alert.remove(); }, 500);
    });
}, 3000);
</script>

<?php include('../includes/ft.php'); ?>
