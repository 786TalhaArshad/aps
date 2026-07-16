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

// Totals for summary
$total_sales = 0;
$total_purchases = 0;
$total_expenses = 0;
$total_credit = 0;

if($nozzle_result) { mysqli_data_seek($nozzle_result, 0); while($r = mysqli_fetch_assoc($nozzle_result)) $total_sales += $r['sale_liters'] * ($r['sale_price'] ?? 0); }
if($purchase_result) { mysqli_data_seek($purchase_result, 0); while($r = mysqli_fetch_assoc($purchase_result)) $total_purchases += $r['total_amount']; }
if($expense_result) { mysqli_data_seek($expense_result, 0); while($r = mysqli_fetch_assoc($expense_result)) $total_expenses += $r['amount'] ?? $r['expense_amount']; }
if($credit_result) { mysqli_data_seek($credit_result, 0); while($r = mysqli_fetch_assoc($credit_result)) $total_credit += $r['amount']; }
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

    <!-- No data -->
    <?php if((!$nozzle_result || mysqli_num_rows($nozzle_result) == 0) && (!$purchase_result || mysqli_num_rows($purchase_result) == 0) && (!$expense_result || mysqli_num_rows($expense_result) == 0) && (!$credit_result || mysqli_num_rows($credit_result) == 0)): ?>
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
    grid-template-columns: repeat(4, 1fr);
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
    .summary-row { grid-template-columns:repeat(2,1fr); }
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
</style>

<?php include('../includes/ft.php'); ?>
