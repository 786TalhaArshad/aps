<?php
session_start();
if(!isset($_SESSION['username'])) { header("Location: ../login.php"); exit(); }

include('../includes/db.php');

$success_message = "";
$error_message = "";
$shift_id = isset($_GET['shift_id']) ? intval($_GET['shift_id']) : 0;

if(!$shift_id) { header("Location: shift_open.php"); exit(); }

// Get shift details
$shift = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shift_entries WHERE id=$shift_id"));
if(!$shift) { header("Location: shift_open.php"); exit(); }

$shift_date = date('Y-m-d', strtotime($shift['date_time']));

// ─── Save & Close ───
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_and_close'])) {

    // Insert NEW nozzle readings
    if(isset($_POST['new_nr_nozzle']) && is_array($_POST['new_nr_nozzle'])) {
        foreach($_POST['new_nr_nozzle'] as $i => $nozzle_id) {
            $nozzle_id = intval($nozzle_id);
            $opening = floatval($_POST['new_nr_opening'][$i]);
            $closing = floatval($_POST['new_nr_closing'][$i]);
            if($closing > $opening) {
                $sale = $closing - $opening;
                mysqli_query($conn, "INSERT INTO nozzle_readings (shift_id, nozzle_id, opening_reading, closing_reading, sale_liters, date_time) VALUES ($shift_id, $nozzle_id, $opening, $closing, $sale, '$shift_date')");
            }
        }
    }

    // Insert NEW purchases
    if(isset($_POST['new_p_fuel']) && is_array($_POST['new_p_fuel'])) {
        foreach($_POST['new_p_fuel'] as $i => $fuel_id) {
            $fuel_id = intval($fuel_id);
            $tank_id = intval($_POST['new_p_tank'][$i]);
            $supplier_id = intval($_POST['new_p_supplier'][$i]);
            $qty = floatval($_POST['new_p_qty'][$i]);
            $rate = floatval($_POST['new_p_rate'][$i]);
            $do_num = mysqli_real_escape_string($conn, $_POST['new_p_do'][$i]);
            $desc = mysqli_real_escape_string($conn, $_POST['new_p_desc'][$i]);
            $total = $qty * $rate;
            if($qty > 0) {
                mysqli_query($conn, "INSERT INTO purchases (fuel_type_id, tank_id, supplier_id, payment_method, quantity, rate, total_amount, do_number, description, date_time) VALUES ($fuel_id, $tank_id, $supplier_id, 'credit', $qty, $rate, $total, '$do_num', '$desc', '$shift_date')");
            }
        }
    }

    // Insert NEW expenses
    if(isset($_POST['new_e_title']) && is_array($_POST['new_e_title'])) {
        foreach($_POST['new_e_title'] as $i => $title) {
            $title = mysqli_real_escape_string($conn, $title);
            $amt = floatval($_POST['new_e_amount'][$i]);
            $desc = mysqli_real_escape_string($conn, $_POST['new_e_desc'][$i]);
            if($amt > 0 && $title !== '') {
                mysqli_query($conn, "INSERT INTO expenses (title, amount, expense_amount, category, description, payment_method, date_time) VALUES ('$title', $amt, $amt, 'General', '$desc', 'cash', '$shift_date')");
            }
        }
    }

    // Insert NEW credit sales
    if(isset($_POST['new_cs_customer']) && is_array($_POST['new_cs_customer'])) {
        foreach($_POST['new_cs_customer'] as $i => $cust_id) {
            $cust_id = intval($cust_id);
            $fuel_id = intval($_POST['new_cs_fuel'][$i]);
            $liters = floatval($_POST['new_cs_liters'][$i]);
            $amt = floatval($_POST['new_cs_amount'][$i]);
            if($liters > 0 && $amt > 0) {
                mysqli_query($conn, "INSERT INTO credit_sales (customer_id, shift_id, fuel_type_id, amount, advance_used, liters, date_time) VALUES ($cust_id, $shift_id, $fuel_id, $amt, 0, $liters, '$shift_date')");
            }
        }
    }

    // Update EXISTING nozzle readings
    if(isset($_POST['closing_reading']) && is_array($_POST['closing_reading'])) {
        foreach($_POST['closing_reading'] as $nr_id => $closing) {
            $nr_id = intval($nr_id);
            $closing = floatval($closing);
            $opening = floatval($_POST['opening_reading'][$nr_id]);
            $sale = $closing - $opening;
            if($sale < 0) $sale = 0;
            mysqli_query($conn, "UPDATE nozzle_readings SET closing_reading=$closing, sale_liters=$sale WHERE id=$nr_id");
        }
    }

    // Update EXISTING purchases
    if(isset($_POST['purchase_qty']) && is_array($_POST['purchase_qty'])) {
        foreach($_POST['purchase_qty'] as $p_id => $qty) {
            $p_id = intval($p_id);
            $qty = floatval($qty);
            $rate = floatval($_POST['purchase_rate'][$p_id]);
            $total = $qty * $rate;
            mysqli_query($conn, "UPDATE purchases SET quantity=$qty, rate=$rate, total_amount=$total WHERE id=$p_id");
        }
    }

    // Update EXISTING expenses
    if(isset($_POST['expense_amount']) && is_array($_POST['expense_amount'])) {
        foreach($_POST['expense_amount'] as $e_id => $amt) {
            $e_id = intval($e_id);
            $amt = floatval($amt);
            $title = mysqli_real_escape_string($conn, $_POST['expense_title'][$e_id]);
            $desc = mysqli_real_escape_string($conn, $_POST['expense_desc'][$e_id]);
            mysqli_query($conn, "UPDATE expenses SET title='$title', amount=$amt, expense_amount=$amt, description='$desc' WHERE id=$e_id");
        }
    }

    // Update EXISTING credit sales
    if(isset($_POST['cs_amount']) && is_array($_POST['cs_amount'])) {
        foreach($_POST['cs_amount'] as $cs_id => $amt) {
            $cs_id = intval($cs_id);
            $amt = floatval($amt);
            $liters = floatval($_POST['cs_liters'][$cs_id]);
            mysqli_query($conn, "UPDATE credit_sales SET amount=$amt, liters=$liters WHERE id=$cs_id");
        }
    }

    // Update EXISTING payment received (customer_payments or gp_paid)
    if(isset($_POST['pr_amount']) && is_array($_POST['pr_amount'])) {
        foreach($_POST['pr_amount'] as $pr_id => $amt) {
            $pr_id = intval($pr_id);
            $amt = floatval($amt);
            $method = mysqli_real_escape_string($conn, $_POST['pr_method'][$pr_id]);
            $notes = mysqli_real_escape_string($conn, $_POST['pr_notes'][$pr_id]);
            $pr_type = $_POST['pr_type'][$pr_id];
            if($pr_type == 'customer') {
                mysqli_query($conn, "UPDATE customer_payments SET amount=$amt, payment_method='$method', notes='$notes' WHERE id=$pr_id");
            } else {
                mysqli_query($conn, "UPDATE gp_paid SET amount=$amt, payment_method='$method', description='$notes' WHERE id=$pr_id");
            }
        }
    }

    // Insert NEW payment received (customer or GP)
    if(isset($_POST['new_pr_party']) && is_array($_POST['new_pr_party'])) {
        foreach($_POST['new_pr_party'] as $i => $party_val) {
            $party_val = mysqli_real_escape_string($conn, $party_val);
            $amt = floatval($_POST['new_pr_amount'][$i]);
            $method = mysqli_real_escape_string($conn, $_POST['new_pr_method'][$i]);
            $notes = mysqli_real_escape_string($conn, $_POST['new_pr_notes'][$i]);
            $pr_type = $_POST['new_pr_type'][$i];
            if($amt > 0 && $party_val !== '') {
                if($pr_type == 'customer') {
                    $cust_id = intval($party_val);
                    mysqli_query($conn, "INSERT INTO customer_payments (customer_id, amount, payment_method, payment_type, transaction_type, notes, date_time) VALUES ($cust_id, $amt, '$method', 'receiving', 'receiving', '$notes', '$shift_date')");
                } else {
                    $gp_id = intval($party_val);
                    $gp_name_r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gp_name FROM general_parties WHERE id=$gp_id"));
                    $gp_name = $gp_name_r ? mysqli_real_escape_string($conn, $gp_name_r['gp_name']) : '';
                    mysqli_query($conn, "INSERT INTO gp_paid (gp_id, gp_name, amount, description, payment_method, date_time, user_name, date_created) VALUES ($gp_id, '$gp_name', $amt, '$notes', '$method', '$shift_date', '{$_SESSION['username']}', NOW())");
                }
            }
        }
    }

    // Update EXISTING payments paid (supplier_payments / gp_received / employee_ledger / customer_payments cash_advance)
    if(isset($_POST['pp_amount']) && is_array($_POST['pp_amount'])) {
        foreach($_POST['pp_amount'] as $pp_id => $amt) {
            $pp_id = intval($pp_id);
            $amt = floatval($amt);
            $method = mysqli_real_escape_string($conn, $_POST['pp_method'][$pp_id]);
            $notes = mysqli_real_escape_string($conn, $_POST['pp_notes'][$pp_id]);
            $pp_type = $_POST['pp_type'][$pp_id];
            if($pp_type == 'supplier') {
                mysqli_query($conn, "UPDATE supplier_payments SET amount=$amt, payment_method='$method', notes='$notes' WHERE id=$pp_id");
            } elseif($pp_type == 'gp') {
                mysqli_query($conn, "UPDATE gp_received SET amount=$amt, payment_method='$method', description='$notes' WHERE id=$pp_id");
            } elseif($pp_type == 'employee') {
                mysqli_query($conn, "UPDATE employee_ledger SET amount=$amt, payment_method='$method', description='$notes' WHERE id=$pp_id");
            } else {
                mysqli_query($conn, "UPDATE customer_payments SET amount=$amt, payment_method='$method', notes='$notes' WHERE id=$pp_id");
            }
        }
    }

    // Insert NEW payments paid (all 4 types)
    if(isset($_POST['new_pp_party']) && is_array($_POST['new_pp_party'])) {
        foreach($_POST['new_pp_party'] as $i => $party_val) {
            $party_val = mysqli_real_escape_string($conn, $party_val);
            $amt = floatval($_POST['new_pp_amount'][$i]);
            $method = mysqli_real_escape_string($conn, $_POST['new_pp_method'][$i]);
            $notes = mysqli_real_escape_string($conn, $_POST['new_pp_notes'][$i]);
            $pp_type = $_POST['new_pp_type'][$i];
            if($amt > 0 && $party_val !== '') {
                if($pp_type == 'supplier') {
                    $sid = intval($party_val);
                    mysqli_query($conn, "INSERT INTO supplier_payments (supplier_id, amount, payment_method, notes, date_time) VALUES ($sid, $amt, '$method', '$notes', '$shift_date')");
                } elseif($pp_type == 'gp') {
                    $gid = intval($party_val);
                    $gn_r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gp_name FROM general_parties WHERE id=$gid"));
                    $gn = $gn_r ? mysqli_real_escape_string($conn, $gn_r['gp_name']) : '';
                    mysqli_query($conn, "INSERT INTO gp_received (gp_id, gp_name, amount, description, payment_method, date_time, user_name, date_created) VALUES ($gid, '$gn', $amt, '$notes', '$method', '$shift_date', '{$_SESSION['username']}', NOW())");
                } elseif($pp_type == 'employee') {
                    $eid = intval($party_val);
                    mysqli_query($conn, "INSERT INTO employee_ledger (employee_id, entry_type, amount, payment_method, bank_id, description, date_time) VALUES ($eid, 'Salary', $amt, '$method', NULL, '$notes', '$shift_date')");
                } else {
                    $cid = intval($party_val);
                    mysqli_query($conn, "INSERT INTO customer_payments (customer_id, amount, payment_method, payment_type, transaction_type, notes, date_time) VALUES ($cid, $amt, '$method', 'cash_advance', 'cash_advance', '$notes', '$shift_date')");
                }
            }
        }
    }

    // Close the shift
    mysqli_query($conn, "UPDATE shift_entries SET status='CLOSED' WHERE id=$shift_id AND status='OPEN'");

    $success_message = "Shift records updated and closed successfully!";
}

// ─── Fetch dropdown data for Add New rows ───
$all_nozzles = mysqli_query($conn, "SELECT n.id, n.nozzle_name, t.tank_name, f.name as fuel_name FROM nozzles n LEFT JOIN tanks t ON n.tank_id = t.id LEFT JOIN fuel_types f ON t.fuel_type_id = f.id ORDER BY n.nozzle_name");
$all_fuel_types = mysqli_query($conn, "SELECT id, name, sale_price FROM fuel_types ORDER BY name");
$all_tanks = mysqli_query($conn, "SELECT id, tank_name, fuel_type_id FROM tanks ORDER BY tank_name");
$all_suppliers = mysqli_query($conn, "SELECT id, name FROM suppliers ORDER BY name");
$all_customers = mysqli_query($conn, "SELECT id, name FROM customers ORDER BY name");
$all_gps = mysqli_query($conn, "SELECT id, gp_name FROM general_parties ORDER BY gp_name");
$all_employees = mysqli_query($conn, "SELECT id, employee_name FROM employees ORDER BY employee_name");

// ─── Fetch all data for this shift ───

// Nozzle readings (linked by date_time since shift_id is hardcoded to 0)
$nozzle_sql = "SELECT nr.*, n.nozzle_name, t.tank_name, f.name as fuel_name, f.sale_price
               FROM nozzle_readings nr
               LEFT JOIN nozzles n ON nr.nozzle_id = n.id
               LEFT JOIN tanks t ON n.tank_id = t.id
               LEFT JOIN fuel_types f ON t.fuel_type_id = f.id
               WHERE nr.date_time='$shift_date'
               ORDER BY n.nozzle_name";
$nozzle_result = mysqli_query($conn, $nozzle_sql);

// Purchases (linked by date_time)
$purchase_sql = "SELECT p.*, ft.name as fuel_name, s.name as supplier_name
                 FROM purchases p
                 LEFT JOIN fuel_types ft ON p.fuel_type_id = ft.id
                 LEFT JOIN suppliers s ON p.supplier_id = s.id
                 WHERE p.date_time='$shift_date'
                 ORDER BY p.id DESC";
$purchase_result = mysqli_query($conn, $purchase_sql);

// Expenses (linked by date_time)
$expense_sql = "SELECT * FROM expenses WHERE date_time='$shift_date' ORDER BY id DESC";
$expense_result = mysqli_query($conn, $expense_sql);

// Credit sales (linked by shift_id)
$credit_sql = "SELECT cs.*, c.name as customer_name, ft.name as fuel_name
               FROM credit_sales cs
               LEFT JOIN customers c ON cs.customer_id = c.id
               LEFT JOIN fuel_types ft ON cs.fuel_type_id = ft.id
               WHERE cs.shift_id=$shift_id
               ORDER BY cs.id DESC";
$credit_result = mysqli_query($conn, $credit_sql);

// Payment received (customer_payments, transaction_type='receiving', linked by date_time)
$payment_received_sql = "SELECT cp.*, c.name as party_name, 'customer' as record_type
                        FROM customer_payments cp
                        LEFT JOIN customers c ON cp.customer_id = c.id
                        WHERE cp.transaction_type='receiving' AND cp.date_time='$shift_date'
                        ORDER BY cp.id DESC";
$payment_received_result = mysqli_query($conn, $payment_received_sql);

// GP received (gp_paid, linked by date_time)
$gp_paid_sql = "SELECT gp.*, gp.gp_name as party_name, 'gp' as record_type
               FROM gp_paid gp
               WHERE gp.date_time='$shift_date'
               ORDER BY gp.id DESC";
$gp_paid_result = mysqli_query($conn, $gp_paid_sql);

// Combine customer payments + GP payments into one array
$all_received = array();
if($payment_received_result) {
    mysqli_data_seek($payment_received_result, 0);
    while($row = mysqli_fetch_assoc($payment_received_result)) { $row['table_id'] = $row['id']; $all_received[] = $row; }
}
if($gp_paid_result) {
    mysqli_data_seek($gp_paid_result, 0);
    while($row = mysqli_fetch_assoc($gp_paid_result)) { $row['table_id'] = $row['id']; $all_received[] = $row; }
}

// Payments paid (supplier_payments, linked by date_time)
$payment_paid_sql = "SELECT sp.*, s.name as party_name, 'supplier' as record_type
                    FROM supplier_payments sp
                    LEFT JOIN suppliers s ON sp.supplier_id = s.id
                    WHERE sp.date_time='$shift_date'
                    ORDER BY sp.id DESC";
$payment_paid_result = mysqli_query($conn, $payment_paid_sql);

// GP received (gp_received, linked by date_time)
$gp_received_sql = "SELECT gr.*, gr.gp_name as party_name, 'gp' as record_type
                   FROM gp_received gr
                   WHERE gr.date_time='$shift_date'
                   ORDER BY gr.id DESC";
$gp_received_result = mysqli_query($conn, $gp_received_sql);

// Employee ledger (employee_ledger, linked by date_time)
$emp_ledger_sql = "SELECT el.*, e.employee_name as party_name, 'employee' as record_type
                  FROM employee_ledger el
                  LEFT JOIN employees e ON el.employee_id = e.id
                  WHERE el.date_time='$shift_date'
                  ORDER BY el.id DESC";
$emp_ledger_result = mysqli_query($conn, $emp_ledger_sql);

// Customer cash advance (customer_payments, transaction_type='cash_advance', linked by date_time)
$cust_advance_sql = "SELECT cp.*, c.name as party_name, 'customer' as record_type
                    FROM customer_payments cp
                    LEFT JOIN customers c ON cp.customer_id = c.id
                    WHERE cp.transaction_type='cash_advance' AND cp.date_time='$shift_date'
                    ORDER BY cp.id DESC";
$cust_advance_result = mysqli_query($conn, $cust_advance_sql);

// Combine all payments paid into one array
$all_paid = array();
if($payment_paid_result) {
    mysqli_data_seek($payment_paid_result, 0);
    while($row = mysqli_fetch_assoc($payment_paid_result)) { $row['table_id'] = $row['id']; $all_paid[] = $row; }
}
if($gp_received_result) {
    mysqli_data_seek($gp_received_result, 0);
    while($row = mysqli_fetch_assoc($gp_received_result)) { $row['table_id'] = $row['id']; $all_paid[] = $row; }
}
if($emp_ledger_result) {
    mysqli_data_seek($emp_ledger_result, 0);
    while($row = mysqli_fetch_assoc($emp_ledger_result)) { $row['table_id'] = $row['id']; $row['description'] = $row['description'] ?? ''; $all_paid[] = $row; }
}
if($cust_advance_result) {
    mysqli_data_seek($cust_advance_result, 0);
    while($row = mysqli_fetch_assoc($cust_advance_result)) { $row['table_id'] = $row['id']; $row['description'] = $row['notes'] ?? ''; $all_paid[] = $row; }
}

// Totals for summary
$total_sales = 0;
$total_purchases = 0;
$total_expenses = 0;
$total_credit = 0;
$total_payment_received = 0;
$total_payment_paid = 0;

if($nozzle_result) { mysqli_data_seek($nozzle_result, 0); while($r = mysqli_fetch_assoc($nozzle_result)) $total_sales += $r['sale_liters'] * ($r['sale_price'] ?? 0); }
if($purchase_result) { mysqli_data_seek($purchase_result, 0); while($r = mysqli_fetch_assoc($purchase_result)) $total_purchases += $r['total_amount']; }
if($expense_result) { mysqli_data_seek($expense_result, 0); while($r = mysqli_fetch_assoc($expense_result)) $total_expenses += $r['amount'] ?? $r['expense_amount']; }
if($credit_result) { mysqli_data_seek($credit_result, 0); while($r = mysqli_fetch_assoc($credit_result)) $total_credit += $r['amount']; }
foreach($all_received as $r) $total_payment_received += $r['amount'];
foreach($all_paid as $r) $total_payment_paid += $r['amount'];
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="reopen-container">

    <!-- Header -->
    <div class="reopen-header">
        <div class="header-left">
            <h2><i class="fas fa-door-open"></i> Reopen Shift #<?php echo $shift_id; ?></h2>
            <p>Edit records and save — shift will close again</p>
        </div>
        <div class="header-right">
            <div class="shift-meta">
                <span class="meta-item"><i class="fas fa-tag"></i> <?php echo $shift['shift_name']; ?></span>
                <span class="meta-item"><i class="fas fa-calendar"></i> <?php echo date('d-m-Y', strtotime($shift['date_time'])); ?></span>
                <span class="meta-item"><i class="fas fa-circle status-dot-closed"></i> CLOSED</span>
            </div>
        </div>
    </div>

    <?php if($success_message): ?>
        <div class="alert-custom alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            <a href="shift_open.php" class="alert-link">Go to Shift Management &rarr;</a>
        </div>
    <?php endif; ?>
    <?php if($error_message): ?>
        <div class="alert-custom alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
    <input type="hidden" name="shift_id" value="<?php echo $shift_id; ?>">

    <!-- Summary Cards -->
    <div class="summary-row">
        <div class="summary-card card-sales">
            <i class="fas fa-gas-pump"></i>
            <div><small>Total Sales</small><strong>Rs <?php echo number_format($total_sales, 2); ?></strong></div>
        </div>
        <div class="summary-card card-purchase">
            <i class="fas fa-truck"></i>
            <div><small>Purchases</small><strong>Rs <?php echo number_format($total_purchases, 2); ?></strong></div>
        </div>
        <div class="summary-card card-expense">
            <i class="fas fa-receipt"></i>
            <div><small>Expenses</small><strong>Rs <?php echo number_format($total_expenses, 2); ?></strong></div>
        </div>
        <div class="summary-card card-credit">
            <i class="fas fa-credit-card"></i>
            <div><small>Credit Sales</small><strong>Rs <?php echo number_format($total_credit, 2); ?></strong></div>
        </div>
        <div class="summary-card card-received">
            <i class="fas fa-hand-holding-dollar"></i>
            <div><small>Received</small><strong>Rs <?php echo number_format($total_payment_received, 2); ?></strong></div>
        </div>
        <div class="summary-card card-paid">
            <i class="fas fa-money-bill-wave"></i>
            <div><small>Paid</small><strong>Rs <?php echo number_format($total_payment_paid, 2); ?></strong></div>
        </div>
    </div>

    <!-- Nozzle Readings -->
    <div class="section-card">
        <div class="section-header">
            <i class="fas fa-oil-can"></i>
            <h4>Nozzle Readings</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nozzle</th>
                            <th>Fuel</th>
                            <th>Opening (L)</th>
                            <th>Closing (L)</th>
                            <th>Sale (L)</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($nozzle_result) {
                        mysqli_data_seek($nozzle_result, 0);
                        while($nr = mysqli_fetch_assoc($nozzle_result)):
                            $amt = $nr['sale_liters'] * ($nr['sale_price'] ?? 0);
                        ?>
                        <tr>
                            <td><i class="fas fa-oil-can" style="color:#A04657"></i> <?php echo $nr['nozzle_name']; ?></td>
                            <td><?php echo $nr['fuel_name']; ?></td>
                            <td>
                                <input type="number" name="opening_reading[<?php echo $nr['id']; ?>]" 
                                       value="<?php echo $nr['opening_reading']; ?>" step="0.01" class="inline-input readonly-input" readonly>
                            </td>
                            <td>
                                <input type="number" name="closing_reading[<?php echo $nr['id']; ?>]" 
                                       value="<?php echo $nr['closing_reading']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td class="sale-liters"><?php echo number_format($nr['sale_liters'], 2); ?></td>
                            <td>Rs <?php echo number_format($nr['sale_price'] ?? 0, 2); ?></td>
                            <td class="sale-amount">Rs <?php echo number_format($amt, 2); ?></td>
                        </tr>
                        <?php endwhile; } ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addNozzleRow" style="display:none;">
                            <td>
                                <select name="new_nr_nozzle[]" class="inline-input">
                                    <option value="">-- Select --</option>
                                    <?php if($all_nozzles) { mysqli_data_seek($all_nozzles, 0); while($n = mysqli_fetch_assoc($all_nozzles)): ?>
                                    <option value="<?php echo $n['id']; ?>"><?php echo $n['nozzle_name']; ?> (<?php echo $n['fuel_name']; ?>)</option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td>-</td>
                            <td><input type="number" name="new_nr_opening[]" step="0.01" class="inline-input" placeholder="0"></td>
                            <td><input type="number" name="new_nr_closing[]" step="0.01" class="inline-input" placeholder="0"></td>
                            <td colspan="3"><small class="text-muted">Auto-calculated on save</small></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addNozzleRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Nozzle Reading
                </button>
            </div>
        </div>
    </div>

    <!-- Purchases -->
    <div class="section-card">
        <div class="section-header">
            <i class="fas fa-truck"></i>
            <h4>Purchases</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fuel</th>
                            <th>Supplier</th>
                            <th>Qty (L)</th>
                            <th>Rate</th>
                            <th>Total</th>
                            <th>DO #</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($purchase_result) {
                        mysqli_data_seek($purchase_result, 0);
                        while($p = mysqli_fetch_assoc($purchase_result)):
                        ?>
                        <tr>
                            <td><?php echo $p['fuel_name']; ?></td>
                            <td><?php echo $p['supplier_name'] ?? '-'; ?></td>
                            <td>
                                <input type="number" name="purchase_qty[<?php echo $p['id']; ?>]" 
                                       value="<?php echo $p['quantity']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td>
                                <input type="number" name="purchase_rate[<?php echo $p['id']; ?>]" 
                                       value="<?php echo $p['rate']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td class="sale-amount">Rs <?php echo number_format($p['total_amount'], 2); ?></td>
                            <td><?php echo $p['do_number']; ?></td>
                        </tr>
                        <?php endwhile; } ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addPurchaseRow" style="display:none;">
                            <td>
                                <select name="new_p_fuel[]" class="inline-input" style="margin-bottom:4px;">
                                    <option value="">-- Fuel --</option>
                                    <?php if($all_fuel_types) { mysqli_data_seek($all_fuel_types, 0); while($ft = mysqli_fetch_assoc($all_fuel_types)): ?>
                                    <option value="<?php echo $ft['id']; ?>"><?php echo $ft['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                                <select name="new_p_tank[]" class="inline-input">
                                    <option value="">-- Tank --</option>
                                    <?php if($all_tanks) { mysqli_data_seek($all_tanks, 0); while($tk = mysqli_fetch_assoc($all_tanks)): ?>
                                    <option value="<?php echo $tk['id']; ?>"><?php echo $tk['tank_name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td>
                                <select name="new_p_supplier[]" class="inline-input">
                                    <option value="">-- Supplier --</option>
                                    <?php if($all_suppliers) { mysqli_data_seek($all_suppliers, 0); while($s = mysqli_fetch_assoc($all_suppliers)): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo $s['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td><input type="number" name="new_p_qty[]" step="0.01" class="inline-input" placeholder="Qty"></td>
                            <td><input type="number" name="new_p_rate[]" step="0.01" class="inline-input" placeholder="Rate"></td>
                            <td><small class="text-muted">Auto</small></td>
                            <td>
                                <input type="text" name="new_p_do[]" class="inline-input" placeholder="DO #" style="margin-bottom:4px;">
                                <input type="text" name="new_p_desc[]" class="inline-input" placeholder="Description">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addPurchaseRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Purchase
                </button>
            </div>
        </div>
    </div>

    <!-- Expenses -->
    <div class="section-card">
        <div class="section-header">
            <i class="fas fa-receipt"></i>
            <h4>Expenses</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Amount</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($expense_result) {
                        mysqli_data_seek($expense_result, 0);
                        while($e = mysqli_fetch_assoc($expense_result)):
                        ?>
                        <tr>
                            <td>
                                <input type="text" name="expense_title[<?php echo $e['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($e['title']); ?>" class="inline-input">
                            </td>
                            <td>
                                <input type="number" name="expense_amount[<?php echo $e['id']; ?>]" 
                                       value="<?php echo $e['amount'] ?? $e['expense_amount']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td>
                                <input type="text" name="expense_desc[<?php echo $e['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($e['description']); ?>" class="inline-input">
                            </td>
                        </tr>
                        <?php endwhile; } ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addExpenseRow" style="display:none;">
                            <td><input type="text" name="new_e_title[]" class="inline-input" placeholder="Title"></td>
                            <td><input type="number" name="new_e_amount[]" step="0.01" class="inline-input" placeholder="Amount"></td>
                            <td><input type="text" name="new_e_desc[]" class="inline-input" placeholder="Description"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addExpenseRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Expense
                </button>
            </div>
        </div>
    </div>

    <!-- Credit Sales -->
    <div class="section-card">
        <div class="section-header">
            <i class="fas fa-credit-card"></i>
            <h4>Credit Sales</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Fuel</th>
                            <th>Liters</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($credit_result) {
                        mysqli_data_seek($credit_result, 0);
                        while($cs = mysqli_fetch_assoc($credit_result)):
                        ?>
                        <tr>
                            <td><?php echo $cs['customer_name']; ?></td>
                            <td><?php echo $cs['fuel_name'] ?? '-'; ?></td>
                            <td>
                                <input type="number" name="cs_liters[<?php echo $cs['id']; ?>]" 
                                       value="<?php echo $cs['liters']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td>
                                <input type="number" name="cs_amount[<?php echo $cs['id']; ?>]" 
                                       value="<?php echo $cs['amount']; ?>" step="0.01" class="inline-input">
                            </td>
                        </tr>
                        <?php endwhile; } ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addCreditRow" style="display:none;">
                            <td>
                                <select name="new_cs_customer[]" class="inline-input">
                                    <option value="">-- Customer --</option>
                                    <?php if($all_customers) { mysqli_data_seek($all_customers, 0); while($c = mysqli_fetch_assoc($all_customers)): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td>
                                <select name="new_cs_fuel[]" class="inline-input">
                                    <option value="">-- Fuel --</option>
                                    <?php if($all_fuel_types) { mysqli_data_seek($all_fuel_types, 0); while($ft = mysqli_fetch_assoc($all_fuel_types)): ?>
                                    <option value="<?php echo $ft['id']; ?>"><?php echo $ft['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td><input type="number" name="new_cs_liters[]" step="0.01" class="inline-input" placeholder="Liters"></td>
                            <td><input type="number" name="new_cs_amount[]" step="0.01" class="inline-input" placeholder="Amount"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addCreditRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Credit Sale
                </button>
            </div>
        </div>
    </div>

    <!-- Payment Received -->
    <div class="section-card">
        <div class="section-header" style="background: linear-gradient(135deg, #17a2b8 0%, #0f6c82 100%);">
            <i class="fas fa-hand-holding-dollar"></i>
            <h4>Payment Received</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Party Name</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach($all_received as $pr):
                        ?>
                        <tr>
                            <td>
                                <input type="hidden" name="pr_type[<?php echo $pr['id']; ?>]" value="<?php echo $pr['record_type']; ?>">
                                <span class="type-badge badge-<?php echo $pr['record_type']; ?>"><?php echo $pr['record_type'] == 'customer' ? 'Customer' : 'GP'; ?></span>
                            </td>
                            <td><?php echo $pr['party_name'] ?? '-'; ?></td>
                            <td>
                                <input type="number" name="pr_amount[<?php echo $pr['id']; ?>]" 
                                       value="<?php echo $pr['amount']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td>
                                <select name="pr_method[<?php echo $pr['id']; ?>]" class="inline-input">
                                    <option value="cash" <?php if($pr['payment_method']=='cash') echo 'selected'; ?>>Cash</option>
                                    <option value="bank" <?php if($pr['payment_method']=='bank') echo 'selected'; ?>>Bank</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="pr_notes[<?php echo $pr['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($pr['notes'] ?? $pr['description'] ?? ''); ?>" class="inline-input">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addPaymentReceivedRow" style="display:none;">
                            <td>
                                <select name="new_pr_type[]" class="inline-input" onchange="togglePrParty(this)">
                                    <option value="customer">Customer</option>
                                    <option value="gp">General Party</option>
                                </select>
                            </td>
                            <td class="pr-party-cell">
                                <select name="new_pr_party[]" class="inline-input pr-customer-select">
                                    <option value="">-- Customer --</option>
                                    <?php if($all_customers) { mysqli_data_seek($all_customers, 0); while($c = mysqli_fetch_assoc($all_customers)): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                                <select name="new_pr_party[]" class="inline-input pr-gp-select" style="display:none;">
                                    <option value="">-- General Party --</option>
                                    <?php if($all_gps) { mysqli_data_seek($all_gps, 0); while($g = mysqli_fetch_assoc($all_gps)): ?>
                                    <option value="<?php echo $g['id']; ?>"><?php echo $g['gp_name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td><input type="number" name="new_pr_amount[]" step="0.01" class="inline-input" placeholder="Amount"></td>
                            <td>
                                <select name="new_pr_method[]" class="inline-input">
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank</option>
                                </select>
                            </td>
                            <td><input type="text" name="new_pr_notes[]" class="inline-input" placeholder="Notes"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addPaymentReceivedRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Payment Received
                </button>
            </div>
        </div>
    </div>

    <!-- Payments Paid -->
    <div class="section-card">
        <div class="section-header" style="background: linear-gradient(135deg, #fd7e14 0%, #c25e0a 100%);">
            <i class="fas fa-money-bill-wave"></i>
            <h4>Payments Paid</h4>
        </div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Party Name</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_paid as $pp): ?>
                        <tr>
                            <td>
                                <input type="hidden" name="pp_type[<?php echo $pp['id']; ?>]" value="<?php echo $pp['record_type']; ?>">
                                <?php
                                $badge_label = '';
                                switch($pp['record_type']) {
                                    case 'supplier': $badge_label = 'Supplier'; break;
                                    case 'gp': $badge_label = 'GP'; break;
                                    case 'employee': $badge_label = 'Employee'; break;
                                    case 'customer': $badge_label = 'Cash'; break;
                                }
                                ?>
                                <span class="type-badge badge-<?php echo $pp['record_type']; ?>"><?php echo $badge_label; ?></span>
                            </td>
                            <td><?php echo $pp['party_name'] ?? '-'; ?></td>
                            <td>
                                <input type="number" name="pp_amount[<?php echo $pp['id']; ?>]" 
                                       value="<?php echo $pp['amount']; ?>" step="0.01" class="inline-input">
                            </td>
                            <td>
                                <select name="pp_method[<?php echo $pp['id']; ?>]" class="inline-input">
                                    <option value="cash" <?php if($pp['payment_method']=='cash') echo 'selected'; ?>>Cash</option>
                                    <option value="bank" <?php if($pp['payment_method']=='bank') echo 'selected'; ?>>Bank</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="pp_notes[<?php echo $pp['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($pp['notes'] ?? $pp['description'] ?? ''); ?>" class="inline-input">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <!-- Add New Row -->
                        <tr class="add-row" id="addPaymentPaidRow" style="display:none;">
                            <td>
                                <select name="new_pp_type[]" class="inline-input" onchange="togglePpParty(this)">
                                    <option value="supplier">Supplier</option>
                                    <option value="gp">General Party</option>
                                    <option value="employee">Employee</option>
                                    <option value="customer">Direct Cash</option>
                                </select>
                            </td>
                            <td class="pp-party-cell">
                                <select name="new_pp_party[]" class="inline-input pp-supplier-select">
                                    <option value="">-- Supplier --</option>
                                    <?php if($all_suppliers) { mysqli_data_seek($all_suppliers, 0); while($s = mysqli_fetch_assoc($all_suppliers)): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo $s['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                                <select name="new_pp_party[]" class="inline-input pp-gp-select" style="display:none;">
                                    <option value="">-- General Party --</option>
                                    <?php if($all_gps) { mysqli_data_seek($all_gps, 0); while($g = mysqli_fetch_assoc($all_gps)): ?>
                                    <option value="<?php echo $g['id']; ?>"><?php echo $g['gp_name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                                <select name="new_pp_party[]" class="inline-input pp-employee-select" style="display:none;">
                                    <option value="">-- Employee --</option>
                                    <?php if($all_employees) { mysqli_data_seek($all_employees, 0); while($e = mysqli_fetch_assoc($all_employees)): ?>
                                    <option value="<?php echo $e['id']; ?>"><?php echo $e['employee_name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                                <select name="new_pp_party[]" class="inline-input pp-customer-select" style="display:none;">
                                    <option value="">-- Customer --</option>
                                    <?php if($all_customers) { mysqli_data_seek($all_customers, 0); while($c = mysqli_fetch_assoc($all_customers)): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['name']; ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </td>
                            <td><input type="number" name="new_pp_amount[]" step="0.01" class="inline-input" placeholder="Amount"></td>
                            <td>
                                <select name="new_pp_method[]" class="inline-input">
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank</option>
                                </select>
                            </td>
                            <td><input type="text" name="new_pp_notes[]" class="inline-input" placeholder="Notes"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="section-footer">
                <button type="button" class="btn-add" onclick="document.getElementById('addPaymentPaidRow').style.display='table-row'; this.style.display='none';">
                    <i class="fas fa-plus"></i> Add Payment Paid
                </button>
            </div>
        </div>
    </div>

    <!-- No data -->
    <?php if((!$nozzle_result || mysqli_num_rows($nozzle_result) == 0) && (!$purchase_result || mysqli_num_rows($purchase_result) == 0) && (!$expense_result || mysqli_num_rows($expense_result) == 0) && (!$credit_result || mysqli_num_rows($credit_result) == 0) && count($all_received) == 0 && count($all_paid) == 0): ?>
    <div class="no-data">
        <i class="fas fa-inbox"></i>
        <p>No records found for this shift date (<?php echo $shift_date; ?>)</p>
        <small>Use the "Add" buttons above to create entries</small>
    </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-bar">
        <button type="submit" name="save_and_close" class="btn-save" onclick="return confirm('Save all changes and close this shift?');">
            <i class="fas fa-save"></i> Save & Close Shift
        </button>
        <a href="shift_open.php" class="btn-cancel">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>

    </form>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

* { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
body { background:#f5f7fb; overflow-x:hidden; }
h2,h3,h4,h5 { font-family:'Poppins',sans-serif; font-weight:600; }

.reopen-container { padding:0; }

/* Header */
.reopen-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    border-radius: 16px;
    padding: 18px 24px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff;
}
.reopen-header h2 { font-size:20px; margin-bottom:3px; }
.reopen-header p { font-size:12px; opacity:0.9; }
.shift-meta { display:flex; gap:12px; flex-wrap:wrap; }
.meta-item {
    background: rgba(255,255,255,0.18);
    padding: 4px 14px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.status-dot-closed { color:#ff6b6b; font-size:8px; }

/* Alerts */
.alert-custom {
    padding: 12px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
}
.alert-success { background:#e8f5e9; color:#2e7d32; border-left:4px solid #28a745; }
.alert-danger { background:#ffebee; color:#c62828; border-left:4px solid #dc3545; }
.alert-link { color:#2e7d32; font-weight:600; text-decoration:none; }
.alert-link:hover { text-decoration:underline; }

/* Summary Cards */
.summary-row {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 14px;
    margin-bottom: 20px;
}
.summary-card {
    background: #fff;
    border-radius: 14px;
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    border: 1px solid #eef2f6;
    transition: transform 0.2s;
}
.summary-card:hover { transform:translateY(-2px); }
.summary-card i { font-size:22px; opacity:0.85; }
.summary-card small { display:block; font-size:10px; color:#94a3b8; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
.summary-card strong { display:block; font-size:16px; color:#1e293b; }
.card-sales i { color:#A04657; }
.card-purchase i { color:#fd7e14; }
.card-expense i { color:#dc3545; }
.card-credit i { color:#6f42c1; }
.card-received i { color:#17a2b8; }
.card-paid i { color:#fd7e14; }

/* Section Cards */
.section-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef2f6;
    margin-bottom: 20px;
    overflow: hidden;
}
.section-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
}
.section-header i { font-size:16px; }
.section-header h4 { margin:0; font-size:14px; font-weight:600; }
.section-body { padding:0; }
.section-footer { padding:10px 14px; border-top:1px solid #f0f4f9; }
.btn-add {
    background: #e8f5e9;
    color: #28a745;
    border: 2px dashed #28a745;
    padding: 7px 18px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn-add:hover { background:#28a745; color:#fff; border-style:solid; }
.add-row td { background:#f0fdf4; }
.text-muted { color:#94a3b8; font-size:11px; }

/* Tables */
.table-responsive { overflow-x:auto; width:100%; }
.data-table { width:100%; border-collapse:collapse; font-size:12px; }
.data-table th {
    padding: 10px 14px;
    background: #f8fafc;
    font-weight: 700;
    color: #475569;
    font-size: 11px;
    text-align: left;
    border-bottom: 2px solid #eef2f6;
    white-space: nowrap;
}
.data-table td {
    padding: 8px 14px;
    border-bottom: 1px solid #f0f4f9;
    font-weight: 500;
    color: #1e293b;
    vertical-align: middle;
}
.data-table tr:hover td { background:#fefaf8; }
.sale-liters { color:#28a745; font-weight:600; }
.sale-amount { color:#A04657; font-weight:600; }

/* Inline Inputs */
.inline-input {
    width: 100%;
    padding: 6px 10px;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 500;
    background: #fff;
    transition: border-color 0.2s;
    font-family: 'Poppins', sans-serif;
}
.inline-input:focus {
    border-color: #A04657;
    outline: none;
    background: #fff;
}
.readonly-input {
    background: #f1f5f9;
    color: #64748b;
    cursor: not-allowed;
}

/* No Data */
.no-data {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef2f6;
    margin-bottom: 20px;
}
.no-data i { font-size:48px; color:#A04657; opacity:0.3; margin-bottom:12px; display:block; }
.no-data p { font-size:14px; color:#94a3b8; font-weight:500; }

/* Action Bar */
.action-bar {
    display: flex;
    gap: 14px;
    justify-content: center;
    padding: 20px 0 30px;
}
.btn-save {
    background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
    color: #fff;
    border: none;
    padding: 14px 40px;
    border-radius: 50px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 4px 14px rgba(40,167,69,0.3);
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.btn-save:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(40,167,69,0.4); }
.btn-cancel {
    background: #6c757d;
    color: #fff;
    border: none;
    padding: 14px 30px;
    border-radius: 50px;
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(108,117,125,0.3);
}
.btn-cancel:hover { background:#5a6268; transform:translateY(-2px); color:#fff; text-decoration:none; }

/* Responsive */
@media (max-width:768px) {
    .reopen-header { flex-direction:column; text-align:center; gap:10px; }
    .summary-row { grid-template-columns:repeat(3,1fr); }
    .action-bar { flex-direction:column; }
    .btn-save, .btn-cancel { width:100%; justify-content:center; }
}
@media (max-width:480px) {
    .summary-row { grid-template-columns:1fr; }
}

/* Scrollbar */
::-webkit-scrollbar { width:6px; height:6px; }
::-webkit-scrollbar-track { background:#f1f1f1; border-radius:10px; }
::-webkit-scrollbar-thumb { background:#A04657; border-radius:10px; }
::-webkit-scrollbar-thumb:hover { background:#6b2a36; }

/* Type Badges */
.type-badge {
    display:inline-block;
    padding:3px 10px;
    border-radius:12px;
    font-size:10px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:0.5px;
}
.badge-customer { background:#e3f2fd; color:#1565c0; }
.badge-gp { background:#fff3e0; color:#e65100; }
.badge-supplier { background:#fce4ec; color:#c62828; }
.badge-employee { background:#e8f5e9; color:#2e7d32; }
</style>

<script>
function togglePrParty(sel) {
    var row = sel.closest('tr');
    var custSelect = row.querySelector('.pr-customer-select');
    var gpSelect = row.querySelector('.pr-gp-select');
    if(sel.value === 'gp') {
        custSelect.style.display = 'none';
        custSelect.removeAttribute('name');
        gpSelect.style.display = '';
        gpSelect.name = 'new_pr_party[]';
    } else {
        gpSelect.style.display = 'none';
        gpSelect.removeAttribute('name');
        custSelect.style.display = '';
        custSelect.name = 'new_pr_party[]';
    }
}

function togglePpParty(sel) {
    var row = sel.closest('tr');
    var all = ['supplier','gp','employee','customer'];
    all.forEach(function(t) {
        var el = row.querySelector('.pp-' + t + '-select');
        if(el) {
            if(t === sel.value) {
                el.style.display = '';
                el.name = 'new_pp_party[]';
            } else {
                el.style.display = 'none';
                el.removeAttribute('name');
            }
        }
    });
}
</script>

<?php include('../includes/ft.php'); ?>
