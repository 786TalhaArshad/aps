<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$success_message = "";
$error_message = "";

// Get shift date
$active_shift_sql = "SELECT date_time FROM shift_entries WHERE status='OPEN' ORDER BY id DESC LIMIT 1";
$active_shift_result = mysqli_query($conn, $active_shift_sql);
$active_shift = mysqli_fetch_assoc($active_shift_result);
$shift_date = $active_shift ? date('Y-m-d', strtotime($active_shift['date_time'])) : date('Y-m-d');

// Get suppliers
$suppliers_sql = "SELECT id, name, current_balance FROM suppliers ORDER BY name";
$suppliers_result = mysqli_query($conn, $suppliers_sql);

// Get general parties
$gp_sql = "SELECT id, gp_id, gp_name, current_balance FROM general_parties ORDER BY gp_name";
$gp_result = mysqli_query($conn, $gp_sql);

// Get employees
$emp_sql = "SELECT id, employee_name, designation, balance FROM employees ORDER BY employee_name";
$emp_result = mysqli_query($conn, $emp_sql);

// Get customers
$customers_sql = "SELECT id, name, vehicle_no, balance FROM customers ORDER BY name";
$customers_result = mysqli_query($conn, $customers_sql);

// Get bank accounts
$bank_accounts_sql = "SELECT id, bank_name, account_title, balance FROM bank_accounts ORDER BY bank_name";
$bank_accounts_result = mysqli_query($conn, $bank_accounts_sql);

// ============================================
// EDIT MODE
// ============================================
$edit_mode = false;
$edit_record = null;
$edit_party_type = '';
if(isset($_GET['edit_id']) && isset($_GET['party_type'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_party_type = $_GET['party_type'];
    if($edit_party_type == 'supplier') {
        $edit_result = mysqli_query($conn, "SELECT sp.*, s.name as party_name FROM supplier_payments sp LEFT JOIN suppliers s ON sp.supplier_id = s.id WHERE sp.id = $edit_id");
        $edit_record = mysqli_fetch_assoc($edit_result);
    } elseif($edit_party_type == 'gp') {
        $edit_result = mysqli_query($conn, "SELECT * FROM gp_received WHERE id = $edit_id");
        $edit_record = mysqli_fetch_assoc($edit_result);
    } elseif($edit_party_type == 'employee') {
        $edit_result = mysqli_query($conn, "SELECT el.*, e.employee_name as party_name FROM employee_ledger el LEFT JOIN employees e ON el.employee_id = e.id WHERE el.id = $edit_id");
        $edit_record = mysqli_fetch_assoc($edit_result);
    } elseif($edit_party_type == 'customer') {
        $edit_result = mysqli_query($conn, "SELECT cp.*, c.name as party_name FROM customer_payments cp LEFT JOIN customers c ON cp.customer_id = c.id WHERE cp.id = $edit_id");
        $edit_record = mysqli_fetch_assoc($edit_result);
    }
    if($edit_record) $edit_mode = true;
}

// ============================================
// DELETE RECORD
// ============================================
if(isset($_GET['del_id']) && isset($_GET['party_type'])) {
    $del_id = intval($_GET['del_id']);
    $del_party_type = $_GET['party_type'];

    mysqli_begin_transaction($conn);
    try {
        if($del_party_type == 'supplier') {
            $rec = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM supplier_payments WHERE id = $del_id"));
            if($rec) {
                mysqli_query($conn, "UPDATE suppliers SET current_balance = current_balance + {$rec['amount']} WHERE id = {$rec['supplier_id']}");
                mysqli_query($conn, "DELETE FROM supplier_payments WHERE id = $del_id");
            }
        } elseif($del_party_type == 'gp') {
            $rec = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM gp_received WHERE id = $del_id"));
            if($rec) {
                mysqli_query($conn, "UPDATE general_parties SET current_balance = current_balance - {$rec['amount']} WHERE id = {$rec['gp_id']}");
                mysqli_query($conn, "DELETE FROM gp_received WHERE id = $del_id");
            }
        } elseif($del_party_type == 'employee') {
            $rec = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM employee_ledger WHERE id = $del_id"));
            if($rec) {
                mysqli_query($conn, "UPDATE employees SET balance = balance - {$rec['amount']} WHERE id = {$rec['employee_id']}");
                mysqli_query($conn, "DELETE FROM employee_ledger WHERE id = $del_id");
            }
        } elseif($del_party_type == 'customer') {
            $rec = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customer_payments WHERE id = $del_id"));
            if($rec) {
                mysqli_query($conn, "UPDATE customers SET balance = balance - {$rec['amount']} WHERE id = {$rec['customer_id']}");
                mysqli_query($conn, "DELETE FROM customer_payments WHERE id = $del_id");
            }
        }
        mysqli_commit($conn);
        header("Location: payments_paid.php?msg=deleted");
        exit();
    } catch(Exception $e) {
        mysqli_rollback($conn);
        $error_message = "Error deleting: " . $e->getMessage();
    }
}

// Success/info messages from redirects
if(isset($_GET['msg'])) {
    if($_GET['msg'] == 'deleted') $success_message = "Record deleted successfully!";
    if($_GET['msg'] == 'added') $success_message = "Payment recorded successfully!";
    if($_GET['msg'] == 'updated') $success_message = "Payment updated successfully!";
}

// Process payment (Add or Edit)
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_payment'])) {
    $party_type = mysqli_real_escape_string($conn, $_POST['party_type']);
    $supplier_id = mysqli_real_escape_string($conn, $_POST['supplier_id']);
    $gp_id_db = mysqli_real_escape_string($conn, $_POST['gp_id']);
    $emp_id_db = mysqli_real_escape_string($conn, $_POST['emp_id']);
    $cust_id_db = mysqli_real_escape_string($conn, $_POST['cust_id']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $bank_id = isset($_POST['bank_id']) ? intval($_POST['bank_id']) : 0;
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $employee_entry_type = isset($_POST['employee_entry_type']) ? mysqli_real_escape_string($conn, $_POST['employee_entry_type']) : 'Advance';
    $date_time = $shift_date;
    $is_edit = isset($_POST['edit_id']) && !empty($_POST['edit_id']);
    $edit_id_val = $is_edit ? intval($_POST['edit_id']) : 0;
    $edit_party_type_val = $is_edit ? $_POST['edit_party_type'] : '';

    if(empty($amount) || !is_numeric($amount) || $amount <= 0) {
        $error_message = "Valid amount is required!";
    } elseif($party_type == 'supplier' && empty($supplier_id)) {
        $error_message = "Please select a supplier!";
    } elseif($party_type == 'gp' && empty($gp_id_db)) {
        $error_message = "Please select a general party!";
    } elseif($party_type == 'employee' && empty($emp_id_db)) {
        $error_message = "Please select an employee!";
    } elseif($party_type == 'customer' && empty($cust_id_db)) {
        $error_message = "Please select a customer!";
    } elseif($payment_method == 'bank' && empty($bank_id)) {
        $error_message = "Please select a bank account!";
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Check bank balance if bank payment
            if($payment_method == 'bank' && $bank_id > 0) {
                $bank_check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT balance FROM bank_accounts WHERE id = '$bank_id'"));
                if($bank_check['balance'] < $amount) {
                    throw new Exception("Insufficient bank balance! Available: Rs " . number_format($bank_check['balance'], 2));
                }
            }

            // If editing, reverse old transaction first
            if($is_edit) {
                if($edit_party_type_val == 'supplier') {
                    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM supplier_payments WHERE id = $edit_id_val"));
                    if($old) mysqli_query($conn, "UPDATE suppliers SET current_balance = current_balance + {$old['amount']} WHERE id = {$old['supplier_id']}");
                    mysqli_query($conn, "DELETE FROM supplier_payments WHERE id = $edit_id_val");
                } elseif($edit_party_type_val == 'gp') {
                    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM gp_received WHERE id = $edit_id_val"));
                    if($old) mysqli_query($conn, "UPDATE general_parties SET current_balance = current_balance - {$old['amount']} WHERE id = {$old['gp_id']}");
                    mysqli_query($conn, "DELETE FROM gp_received WHERE id = $edit_id_val");
                } elseif($edit_party_type_val == 'employee') {
                    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM employee_ledger WHERE id = $edit_id_val"));
                    if($old) mysqli_query($conn, "UPDATE employees SET balance = balance - {$old['amount']} WHERE id = {$old['employee_id']}");
                    mysqli_query($conn, "DELETE FROM employee_ledger WHERE id = $edit_id_val");
                } elseif($edit_party_type_val == 'customer') {
                    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customer_payments WHERE id = $edit_id_val"));
                    if($old) {
                        mysqli_query($conn, "UPDATE customers SET balance = balance - {$old['amount']} WHERE id = {$old['customer_id']}");
                        mysqli_query($conn, "DELETE FROM cash_book WHERE reference_table = 'payment_paid' AND amount = {$old['amount']} AND date_time = '{$old['date_time']}' LIMIT 1");
                    }
                    mysqli_query($conn, "DELETE FROM customer_payments WHERE id = $edit_id_val");
                }
            }

            // Insert new transaction
            if($party_type == 'supplier') {
                $sup_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM suppliers WHERE id = '$supplier_id'"));
                mysqli_query($conn, "INSERT INTO supplier_payments (supplier_id, amount, payment_method, notes, date_time) VALUES ('$supplier_id', '$amount', '$payment_method', '$description', '$date_time')");
                mysqli_query($conn, "UPDATE suppliers SET current_balance = current_balance - $amount WHERE id = '$supplier_id'");
            } elseif($party_type == 'gp') {
                $gp_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gp_name FROM general_parties WHERE id = '$gp_id_db'"));
                $gp_name = $gp_data['gp_name'];
                mysqli_query($conn, "INSERT INTO gp_received (gp_id, gp_name, amount, description, payment_method, date_time, user_name, date_created) VALUES ('$gp_id_db', '$gp_name', '$amount', '$description', '$payment_method', '$date_time', '{$_SESSION['username']}', NOW())");
                mysqli_query($conn, "UPDATE general_parties SET current_balance = current_balance + $amount WHERE id = '$gp_id_db'");
            } elseif($party_type == 'employee') {
                $emp_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT employee_name FROM employees WHERE id = '$emp_id_db'"));
                $emp_name = $emp_data['employee_name'];
                mysqli_query($conn, "INSERT INTO employee_ledger (employee_id, entry_type, amount, payment_method, bank_id, description, date_time) VALUES ('$emp_id_db', '$employee_entry_type', '$amount', '$payment_method', " . ($bank_id ? "'$bank_id'" : "NULL") . ", '$description', '$date_time')");
                mysqli_query($conn, "UPDATE employees SET balance = balance + $amount WHERE id = '$emp_id_db'");
            } elseif($party_type == 'customer') {
                $cust_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM customers WHERE id = '$cust_id_db'"));
                mysqli_query($conn, "INSERT INTO customer_payments (customer_id, amount, payment_method, payment_type, transaction_type, notes, date_time) VALUES ('$cust_id_db', '$amount', '$payment_method', 'cash_advance', 'cash_advance', '$description', '$date_time')");
                mysqli_query($conn, "UPDATE customers SET balance = balance + $amount WHERE id = '$cust_id_db'");
            }

            // Cash: insert into cash_book
            if($payment_method == 'cash') {
                $party_label = '';
                if($party_type == 'supplier') $party_label = 'Supplier';
                elseif($party_type == 'gp') $party_label = 'GP';
                elseif($party_type == 'employee') $party_label = 'Employee';
                elseif($party_type == 'customer') $party_label = 'Customer Advance';
                $cash_sql = "INSERT INTO cash_book (entry_type, amount, description, reference_no, reference_table, reference_id, date_time, user_name) VALUES ('expense', '$amount', 'Payment Paid - $party_label', 'PAID-" . date('Ymd') . "', 'payment_paid', '0', '$date_time', '{$_SESSION['username']}')";
                mysqli_query($conn, $cash_sql);
            }

            // Bank: update bank balance + record in bank_book
            if($payment_method == 'bank' && $bank_id > 0) {
                mysqli_query($conn, "UPDATE bank_accounts SET balance = balance - $amount WHERE id = '$bank_id'");
                $bank_desc = "Payment Paid - " . ucfirst($party_type);
                $bank_book_sql = "INSERT INTO bank_book (bank_id, entry_type, amount, description, reference_no, date_time) VALUES ('$bank_id', 'Withdrawal', '$amount', '$bank_desc', 'PAID-" . date('Ymd') . "', '$date_time')";
                mysqli_query($conn, $bank_book_sql);
            }

            mysqli_commit($conn);
            header("Location: payments_paid.php?msg=" . ($is_edit ? 'updated' : 'added'));
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get recent payment history
$history_sql = "SELECT 'supplier' as party_type, sp.id, s.name as party_name, sp.amount, sp.payment_method, sp.notes as description, sp.date_time, sp.supplier_id as ref_id, 0 as ref_id2
                FROM supplier_payments sp LEFT JOIN suppliers s ON sp.supplier_id = s.id
                WHERE sp.payment_method NOT IN ('opening_balance')
                UNION ALL
                SELECT 'gp' as party_type, gr.id, gr.gp_name as party_name, gr.amount, gr.payment_method, gr.description, gr.date_time, gr.gp_id as ref_id, 0 as ref_id2
                FROM gp_received gr
                UNION ALL
                SELECT 'employee' as party_type, el.id, e.employee_name as party_name, el.amount, el.payment_method, el.description, el.date_time, el.employee_id as ref_id, 0 as ref_id2
                FROM employee_ledger el LEFT JOIN employees e ON el.employee_id = e.id
                WHERE el.entry_type IN ('Salary','Advance','Bonus')
                UNION ALL
                SELECT 'customer' as party_type, cp.id, c.name as party_name, cp.amount, cp.payment_method, cp.notes as description, cp.date_time, cp.customer_id as ref_id, 0 as ref_id2
                FROM customer_payments cp LEFT JOIN customers c ON cp.customer_id = c.id
                WHERE cp.payment_type = 'cash_advance'
                ORDER BY id DESC LIMIT 50";
$history_result = mysqli_query($conn, $history_sql);
$history_count = mysqli_num_rows($history_result);
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="paid-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h2><i class="fas fa-money-bill-wave"></i> Payments Paid</h2>
            <p>Record payments to suppliers, general parties, employees or cash advances to customers</p>
        </div>
        <div class="header-right">
            <div class="stats-badge">
                <i class="fas fa-list"></i>
                <span><?php echo $history_count; ?> Records</span>
            </div>
        </div>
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

    <div class="content-grid">
        <!-- Payment Form -->
        <div class="form-card">
            <div class="form-card-header">
                <i class="fas fa-plus-circle"></i>
                <h4><?php echo $edit_mode ? 'Edit Payment' : 'New Payment'; ?></h4>
            </div>
            <div class="form-card-body">
                <form method="POST" action="" id="paymentForm">
                    <?php if($edit_mode): ?>
                        <input type="hidden" name="edit_id" value="<?php echo $edit_record['id']; ?>">
                        <input type="hidden" name="edit_party_type" value="<?php echo $edit_party_type; ?>">
                        <div class="edit-mode-banner">
                            <i class="fas fa-info-circle"></i> Editing record #<?php echo $edit_record['id']; ?> — the old record will be reversed and a new one created.
                        </div>
                    <?php endif; ?>

                    <div class="input-group-custom">
                        <label><i class="fas fa-users"></i> Pay To <span class="required">*</span></label>
                        <select name="party_type" id="party_type" class="form-control-modern" onchange="togglePartyType()" required>
                            <option value="">-- Select Party Type --</option>
                            <option value="supplier">Supplier</option>
                            <option value="gp">General Party</option>
                            <option value="employee">Employee</option>
                            <option value="customer">Direct Cash (Customer)</option>
                        </select>
                        <small class="input-help">Choose who you are making the payment to</small>
                    </div>

                    <!-- Supplier -->
                    <div class="input-group-custom" id="supplier_group" style="display:none;">
                        <label><i class="fas fa-truck"></i> Select Supplier <span class="required">*</span></label>
                        <select name="supplier_id" id="supplier_id" class="form-control-modern" onchange="updatePartyInfo()">
                            <option value="">-- Select Supplier --</option>
                            <?php while($s = mysqli_fetch_assoc($suppliers_result)): ?>
                                <option value="<?php echo $s['id']; ?>" data-balance="<?php echo $s['current_balance']; ?>" data-name="<?php echo htmlspecialchars($s['name']); ?>">
                                    <?php echo htmlspecialchars($s['name']); ?> (Balance: Rs <?php echo number_format($s['current_balance'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="input-help">Amount paid will reduce supplier balance</small>
                    </div>

                    <!-- General Party -->
                    <div class="input-group-custom" id="gp_group" style="display:none;">
                        <label><i class="fas fa-handshake"></i> Select General Party <span class="required">*</span></label>
                        <select name="gp_id" id="gp_id" class="form-control-modern" onchange="updatePartyInfo()">
                            <option value="">-- Select General Party --</option>
                            <?php while($gp = mysqli_fetch_assoc($gp_result)): ?>
                                <option value="<?php echo $gp['id']; ?>" data-balance="<?php echo $gp['current_balance']; ?>" data-name="<?php echo htmlspecialchars($gp['gp_name']); ?>">
                                    <?php echo htmlspecialchars($gp['gp_name']); ?> (Balance: Rs <?php echo number_format($gp['current_balance'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="input-help">Payment will be recorded as GP received</small>
                    </div>

                    <!-- Employee -->
                    <div class="input-group-custom" id="emp_group" style="display:none;">
                        <label><i class="fas fa-user-tie"></i> Select Employee <span class="required">*</span></label>
                        <select name="emp_id" id="emp_id" class="form-control-modern" onchange="updatePartyInfo()">
                            <option value="">-- Select Employee --</option>
                            <?php while($emp = mysqli_fetch_assoc($emp_result)): ?>
                                <option value="<?php echo $emp['id']; ?>" data-balance="<?php echo $emp['balance']; ?>" data-name="<?php echo htmlspecialchars($emp['employee_name']); ?>" data-designation="<?php echo htmlspecialchars($emp['designation']); ?>">
                                    <?php echo htmlspecialchars($emp['employee_name']); ?> (<?php echo htmlspecialchars($emp['designation']); ?> - Bal: Rs <?php echo number_format($emp['balance'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>

                        <div class="input-group-custom" style="margin-top:10px;">
                            <label><i class="fas fa-tag"></i> Entry Type <span class="required">*</span></label>
                            <select name="employee_entry_type" id="employee_entry_type" class="form-control-modern">
                                <option value="Advance">Advance</option>
                                <option value="Salary">Salary</option>
                                <option value="Bonus">Bonus</option>
                            </select>
                        </div>
                    </div>

                    <!-- Customer (Direct Cash) -->
                    <div class="input-group-custom" id="cust_group" style="display:none;">
                        <label><i class="fas fa-user"></i> Select Customer <span class="required">*</span></label>
                        <select name="cust_id" id="cust_id" class="form-control-modern" onchange="updatePartyInfo()">
                            <option value="">-- Select Customer --</option>
                            <?php while($c = mysqli_fetch_assoc($customers_result)): ?>
                                <option value="<?php echo $c['id']; ?>" data-balance="<?php echo $c['balance']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" data-vehicle="<?php echo htmlspecialchars($c['vehicle_no']); ?>">
                                    <?php echo htmlspecialchars($c['name']); ?> (Balance: Rs <?php echo number_format($c['balance'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="input-help">Cash advance given to customer — increases their balance</small>
                    </div>

                    <!-- Party Info Card -->
                    <div class="party-info-card" id="partyInfoCard" style="display:none;">
                        <div class="party-avatar"><i class="fas fa-user-circle"></i></div>
                        <div class="party-details">
                            <h4 id="partyNameDisplay">-</h4>
                            <div class="party-meta">
                                <span id="partyVehicleDisplay" style="display:none;"><i class="fas fa-car"></i> <span></span></span>
                                <span id="partyDesigDisplay" style="display:none;"><i class="fas fa-briefcase"></i> <span></span></span>
                            </div>
                        </div>
                    </div>

                    <div class="balance-card" id="balanceCard" style="display:none;">
                        <div class="balance-row">
                            <span>Current Balance:</span>
                            <strong class="text-danger" id="partyBalanceDisplay">Rs 0.00</strong>
                        </div>
                    </div>

                    <div class="input-group-custom">
                        <label><i class="fas fa-credit-card"></i> Payment Method <span class="required">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-control-modern" onchange="toggleBankField()" required>
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                    </div>

                    <div class="input-group-custom" id="bank_group" style="display:none;">
                        <label><i class="fas fa-university"></i> Bank Account <span class="required">*</span></label>
                        <select name="bank_id" id="bank_id" class="form-control-modern" onchange="updateBankInfo()">
                            <option value="">-- Select Bank Account --</option>
                            <?php while($bank = mysqli_fetch_assoc($bank_accounts_result)): ?>
                                <option value="<?php echo $bank['id']; ?>" data-balance="<?php echo $bank['balance']; ?>" data-name="<?php echo htmlspecialchars($bank['bank_name']); ?>">
                                    <?php echo htmlspecialchars($bank['bank_name']); ?> - <?php echo htmlspecialchars($bank['account_title']); ?> (Balance: Rs <?php echo number_format($bank['balance'], 2); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="input-help">Amount will be withdrawn from selected bank account</small>
                    </div>

                    <!-- Bank Info Box -->
                    <div class="bank-info-box" id="bankInfoBox" style="display:none;">
                        <div class="info-row">
                            <span><i class="fas fa-university"></i> Bank Balance:</span>
                            <strong id="displayBankBalance">Rs 0.00</strong>
                        </div>
                        <div class="info-row" style="color: #dc3545;">
                            <span><i class="fas fa-arrow-down"></i> After Withdrawal:</span>
                            <strong id="displayNewBankBalance">Rs 0.00</strong>
                        </div>
                    </div>

                    <div class="input-group-custom">
                        <label><i class="fas fa-rupee-sign"></i> Amount (Rs) <span class="required">*</span></label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control-modern" required placeholder="Enter amount" oninput="updatePreview()">
                    </div>

                    <div class="input-group-custom">
                        <label><i class="fas fa-align-left"></i> Description</label>
                        <textarea name="description" class="form-control-modern" rows="2" placeholder="Payment reference or notes (optional)"></textarea>
                    </div>

                    <!-- Preview -->
                    <div class="payment-preview" id="previewBox" style="display:none;">
                        <div class="preview-title"><i class="fas fa-calculator"></i> Payment Preview</div>
                        <div class="preview-row">
                            <span><i class="fas fa-info-circle"></i> Payment Amount:</span>
                            <strong id="previewAmount">Rs 0.00</strong>
                        </div>
                        <div class="preview-divider"></div>
                        <div class="preview-row">
                            <span><i class="fas fa-chart-line"></i> Current Balance:</span>
                            <strong id="previewCurrentBal">Rs 0.00</strong>
                        </div>
                        <div class="preview-row highlight">
                            <span><i class="fas fa-arrow-down"></i> New Balance:</span>
                            <strong id="previewNewBal">Rs 0.00</strong>
                        </div>
                    </div>

                    <button type="submit" name="add_payment" class="btn-submit">
                        <i class="fas fa-save"></i> <?php echo $edit_mode ? 'Update Payment' : 'Record Payment'; ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent Payment History -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info">
                    <i class="fas fa-history"></i>
                    <h4>Recent Payments History</h4>
                </div>
                <div class="table-stats">
                    Total Records: <strong><?php echo $history_count; ?></strong>
                </div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table" id="historyTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Pay To</th>
                                <th>Party Name</th>
                                <th>Amount (Rs)</th>
                                <th>Method</th>
                                <th>Description</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($history_count > 0): ?>
                                <?php $sn = 1; while($row = mysqli_fetch_assoc($history_result)): ?>
                                    <tr>
                                        <td data-label="#"><?php echo $sn++; ?></td>
                                        <td data-label="Date"><?php echo date('d-m-Y', strtotime($row['date_time'])); ?></td>
                                        <td data-label="Pay To">
                                            <span class="badge badge-<?php echo $row['party_type']; ?>">
                                                <?php
                                                $labels = ['supplier' => 'Supplier', 'gp' => 'GP', 'employee' => 'Employee', 'customer' => 'Customer'];
                                                echo $labels[$row['party_type']] ?? $row['party_type'];
                                                ?>
                                            </span>
                                        </td>
                                        <td data-label="Party"><?php echo htmlspecialchars($row['party_name'] ?? '—'); ?></td>
                                        <td data-label="Amount" class="amount-cell">Rs <?php echo number_format($row['amount'], 2); ?></td>
                                        <td data-label="Method">
                                            <span class="method-badge <?php echo $row['payment_method'] == 'bank' ? 'bank' : ''; ?>">
                                                <?php echo ucfirst($row['payment_method']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Description"><?php echo htmlspecialchars($row['description']) ?: '—'; ?></td>
                                        <td data-label="Actions" class="action-cell">
                                            <a href="?edit_id=<?php echo $row['id']; ?>&party_type=<?php echo $row['party_type']; ?>" class="btn-action btn-edit" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a href="?del_id=<?php echo $row['id']; ?>&party_type=<?php echo $row['party_type']; ?>" class="btn-action btn-delete" title="Delete" onclick="return confirmDelete(this);">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <p>No payment records found</p>
                                        <small>Record your first payment entry</small>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.paid-container {
    max-width: 100%;
    width: 100%;
    margin: 0;
    padding: 0;
}

.page-header {
    background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
    border-radius: 16px;
    padding: 16px 24px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff;
    width: 100%;
}

.page-header h2 {
    color: #fff;
    margin: 0 0 4px 0;
    font-size: 22px;
}

.page-header p {
    color: rgba(255,255,255,0.9);
    margin: 0;
    font-size: 12px;
}

.stats-badge {
    background: rgba(255,255,255,0.2);
    padding: 6px 20px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.alert-custom {
    padding: 12px 20px;
    border-radius: 14px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    width: 100%;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #28a745;
}

.alert-danger {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #dc3545;
}

.close-alert {
    background: none;
    border: none;
    font-size: 22px;
    cursor: pointer;
    opacity: 0.5;
}

.content-grid {
    display: grid;
    grid-template-columns: 420px 1fr;
    gap: 20px;
    width: 100%;
}

.form-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #f0f0f0;
    overflow: hidden;
}

.form-card-header {
    background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
    padding: 14px 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #fff;
}

.form-card-header i {
    font-size: 18px;
}

.form-card-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
}

.form-card-body {
    padding: 20px;
}

.input-group-custom {
    margin-bottom: 16px;
}

.input-group-custom label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #333;
    font-size: 12px;
}

.input-group-custom label i {
    color: #7c3aed;
    margin-right: 5px;
}

.required {
    color: #dc3545;
}

.form-control-modern {
    width: 100%;
    padding: 9px 12px;
    border: 2px solid #e8e8e8;
    border-radius: 10px;
    font-size: 13px;
    transition: all 0.2s;
    background: #fafafa;
}

.form-control-modern:focus {
    border-color: #7c3aed;
    outline: none;
    background: #fff;
}

.input-help {
    display: block;
    font-size: 10px;
    color: #666;
    margin-top: 4px;
}

.party-info-card {
    background: #f8f9fc;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    border: 1px solid #f0f0f0;
}

.party-avatar i {
    font-size: 36px;
    color: #7c3aed;
}

.party-details h4 {
    margin: 0 0 4px 0;
    font-size: 14px;
}

.party-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.party-meta span {
    font-size: 11px;
    color: #555;
    display: flex;
    align-items: center;
    gap: 4px;
}

.party-meta i {
    color: #7c3aed;
}

.balance-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 10px 14px;
    margin-bottom: 16px;
    border-left: 4px solid #7c3aed;
}

.balance-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 12px;
}

.balance-row strong {
    font-size: 14px;
}

.text-danger {
    color: #dc3545 !important;
}

.bank-info-box {
    background: #fee2e2;
    border-radius: 10px;
    padding: 10px 12px;
    margin-bottom: 16px;
    border-left: 4px solid #dc3545;
}

.bank-info-box .info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
    font-size: 11px;
}

.bank-info-box .info-row:last-child {
    margin-bottom: 0;
}

.payment-preview {
    background: #f8f9ff;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 16px;
    border: 1px solid #e8e8ff;
}

.preview-title {
    font-weight: 700;
    font-size: 12px;
    margin-bottom: 8px;
    color: #475569;
}

.preview-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 12px;
}

.preview-row strong {
    color: #7c3aed;
}

.preview-divider {
    height: 1px;
    background: #e8e8ff;
    margin: 4px 0;
}

.preview-row.highlight {
    border-top: 1px solid #e8e8ff;
    margin-top: 4px;
    padding-top: 8px;
    color: #dc3545;
    font-weight: 600;
}

.preview-row.highlight strong {
    color: #dc3545;
}

.btn-submit {
    width: 100%;
    padding: 10px;
    background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all 0.3s;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(124,58,237,0.3);
}

/* Table Card */
.table-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #f0f0f0;
    overflow: hidden;
    width: 100%;
}

.table-card-header {
    padding: 12px 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.header-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.header-info i {
    font-size: 18px;
    color: #7c3aed;
}

.header-info h4 {
    margin: 0;
    font-size: 15px;
}

.table-stats {
    font-size: 11px;
    color: #666;
}

.table-stats strong {
    color: #7c3aed;
    font-size: 14px;
    margin-left: 5px;
}

.table-card-body {
    padding: 0;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    min-width: 800px;
}

.modern-table th {
    padding: 10px 12px;
    background: #f8f9fa;
    font-weight: 700;
    color: #555;
    font-size: 11px;
    border-bottom: 1px solid #e8e8e8;
    text-align: left;
}

.modern-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
    font-size: 12px;
}

.modern-table tr:hover td {
    background: #f8f5ff;
}

.amount-cell {
    color: #dc3545;
    font-weight: 700;
}

.badge {
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}

.badge-supplier {
    background: #dbeafe;
    color: #1d4ed8;
}

.badge-gp {
    background: #fef3c7;
    color: #b45309;
}

.badge-employee {
    background: #d1fae5;
    color: #059669;
}

.badge-customer {
    background: #fce7f3;
    color: #be185d;
}

.method-badge {
    background: #d1fae5;
    color: #059669;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
    display: inline-block;
}

.method-badge.bank {
    background: #dbeafe;
    color: #2563eb;
}

.empty-state {
    text-align: center;
    padding: 40px !important;
}

.empty-state i {
    font-size: 48px;
    color: #7c3aed;
    opacity: 0.4;
    margin-bottom: 12px;
    display: block;
}

.empty-state p {
    margin: 0 0 4px 0;
    color: #555;
    font-size: 13px;
    font-weight: 600;
}

.empty-state small {
    color: #666;
    font-size: 11px;
}

/* Action Buttons */
.action-cell {
    text-align: center !important;
    white-space: nowrap;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    font-size: 12px;
    text-decoration: none;
    transition: all 0.2s;
    margin: 0 2px;
}

.btn-edit {
    background: #dbeafe;
    color: #2563eb;
    border: 1px solid #bfdbfe;
}

.btn-edit:hover {
    background: #2563eb;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(37,99,235,0.3);
}

.btn-delete {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.btn-delete:hover {
    background: #dc2626;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(220,38,38,0.3);
}

/* Edit Mode Banner */
.edit-mode-banner {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffc107;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}

@media (max-width: 1100px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 992px) {
    .main-content {
        margin-left: 0;
        padding: 12px 15px;
    }
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        text-align: center;
        gap: 12px;
        padding: 14px 18px;
    }
    .page-header h2 {
        font-size: 18px;
    }
    .party-info-card {
        flex-direction: column;
        text-align: center;
    }
    .form-card-body {
        padding: 16px;
    }
    .modern-table th {
        display: none;
    }
    .modern-table td {
        display: block;
        text-align: right;
        padding-left: 45%;
        position: relative;
    }
    .modern-table td::before {
        content: attr(data-label);
        position: absolute;
        left: 12px;
        width: 40%;
        text-align: left;
        font-weight: 700;
        font-size: 10px;
        color: #7c3aed;
    }
    .modern-table tr {
        display: block;
        margin-bottom: 10px;
        border: 1px solid #e8e8e8;
        border-radius: 10px;
        overflow: hidden;
    }
}

::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #7c3aed;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #5b21b6;
}
</style>

<script>
function confirmDelete(el) {
    return confirm('Are you sure you want to delete this payment record?\n\nThis action cannot be undone.');
}

function togglePartyType() {
    let type = document.getElementById('party_type').value;
    document.getElementById('supplier_group').style.display = type === 'supplier' ? 'block' : 'none';
    document.getElementById('gp_group').style.display = type === 'gp' ? 'block' : 'none';
    document.getElementById('emp_group').style.display = type === 'employee' ? 'block' : 'none';
    document.getElementById('cust_group').style.display = type === 'customer' ? 'block' : 'none';
    document.getElementById('partyInfoCard').style.display = 'none';
    document.getElementById('balanceCard').style.display = 'none';
    document.getElementById('previewBox').style.display = 'none';

    document.getElementById('supplier_id').required = type === 'supplier';
    document.getElementById('gp_id').required = type === 'gp';
    document.getElementById('emp_id').required = type === 'employee';
    document.getElementById('cust_id').required = type === 'customer';

    if(type !== 'supplier') document.getElementById('supplier_id').value = '';
    if(type !== 'gp') document.getElementById('gp_id').value = '';
    if(type !== 'employee') document.getElementById('emp_id').value = '';
    if(type !== 'customer') document.getElementById('cust_id').value = '';
}

function toggleBankField() {
    let method = document.getElementById('payment_method').value;
    document.getElementById('bank_group').style.display = method === 'bank' ? 'block' : 'none';
    document.getElementById('bankInfoBox').style.display = 'none';
    document.getElementById('bank_id').required = method === 'bank';
    if(method !== 'bank') document.getElementById('bank_id').value = '';
    else updateBankInfo();
}

function updatePartyInfo() {
    let type = document.getElementById('party_type').value;
    let selectMap = { 'supplier': 'supplier_id', 'gp': 'gp_id', 'employee': 'emp_id', 'customer': 'cust_id' };
    let selectId = selectMap[type];
    if(!selectId) return;
    let select = document.getElementById(selectId);
    if(!select) return;
    let option = select.options[select.selectedIndex];

    if(option && option.value) {
        let name = option.getAttribute('data-name') || option.text.split(' - ')[0];
        let balance = parseFloat(option.getAttribute('data-balance')) || 0;

        document.getElementById('partyNameDisplay').textContent = name;
        document.getElementById('partyBalanceDisplay').textContent = 'Rs ' + balance.toFixed(2);
        document.getElementById('partyInfoCard').style.display = 'flex';
        document.getElementById('balanceCard').style.display = 'block';

        let vehicleSpan = document.getElementById('partyVehicleDisplay');
        let desigSpan = document.getElementById('partyDesigDisplay');
        vehicleSpan.style.display = 'none';
        desigSpan.style.display = 'none';

        if(type === 'customer') {
            let vehicle = option.getAttribute('data-vehicle') || '';
            if(vehicle) {
                vehicleSpan.style.display = 'flex';
                vehicleSpan.querySelector('span').textContent = vehicle;
            }
        } else if(type === 'employee') {
            let desig = option.getAttribute('data-designation') || '';
            if(desig) {
                desigSpan.style.display = 'flex';
                desigSpan.querySelector('span').textContent = desig;
            }
        }

        updatePreview();
    } else {
        document.getElementById('partyInfoCard').style.display = 'none';
        document.getElementById('balanceCard').style.display = 'none';
        document.getElementById('previewBox').style.display = 'none';
    }
}

function updateBankInfo() {
    let bankSelect = document.getElementById('bank_id');
    if(!bankSelect) return;
    let option = bankSelect.options[bankSelect.selectedIndex];
    let bankBalance = parseFloat(option.getAttribute('data-balance')) || 0;
    let amount = parseFloat(document.getElementById('amount').value) || 0;
    document.getElementById('bankInfoBox').style.display = 'block';
    document.getElementById('displayBankBalance').textContent = 'Rs ' + bankBalance.toFixed(2);
    let newBalance = bankBalance - amount;
    let newBalSpan = document.getElementById('displayNewBankBalance');
    newBalSpan.textContent = 'Rs ' + newBalance.toFixed(2);
    newBalSpan.style.color = newBalance < 0 ? '#dc3545' : '#dc3545';
}

function updatePreview() {
    let type = document.getElementById('party_type').value;
    let selectMap = { 'supplier': 'supplier_id', 'gp': 'gp_id', 'employee': 'emp_id', 'customer': 'cust_id' };
    let selectId = selectMap[type];
    if(!selectId) return;
    let select = document.getElementById(selectId);
    if(!select) return;
    let option = select.options[select.selectedIndex];
    if(!option || !option.value) {
        document.getElementById('previewBox').style.display = 'none';
        return;
    }

    let balance = parseFloat(option.getAttribute('data-balance')) || 0;
    let amount = parseFloat(document.getElementById('amount').value) || 0;

    document.getElementById('previewAmount').textContent = 'Rs ' + amount.toFixed(2);
    document.getElementById('previewCurrentBal').textContent = 'Rs ' + balance.toFixed(2);

    if(type === 'supplier') {
        document.getElementById('previewNewBal').textContent = 'Rs ' + (balance - amount).toFixed(2);
    } else {
        document.getElementById('previewNewBal').textContent = 'Rs ' + (balance + amount).toFixed(2);
    }

    document.getElementById('previewBox').style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('amount')?.addEventListener('input', function() {
        updatePreview();
        if(document.getElementById('payment_method')?.value === 'bank') updateBankInfo();
    });

    document.getElementById('bank_id')?.addEventListener('change', updateBankInfo);

    document.querySelectorAll('.alert-custom').forEach(alert => {
        setTimeout(() => {
            if(alert) alert.style.opacity = '0';
            setTimeout(() => { if(alert && alert.parentElement) alert.remove(); }, 300);
        }, 5000);
    });

    // Edit mode initialization
    <?php if($edit_mode && $edit_record): ?>
    (function() {
        var partyType = '<?php echo $edit_party_type; ?>';
        var method = '<?php echo $edit_record['payment_method']; ?>';
        var amount = '<?php echo $edit_record['amount']; ?>';
        var desc = <?php echo json_encode($edit_record['notes'] ?? $edit_record['description'] ?? ''); ?>;

        document.getElementById('party_type').value = partyType;
        togglePartyType();

        var selectMap = { 'supplier': 'supplier_id', 'gp': 'gp_id', 'employee': 'emp_id', 'customer': 'cust_id' };
        var selectId = selectMap[partyType];
        var refId = '<?php echo $edit_record['supplier_id'] ?? $edit_record['gp_id'] ?? $edit_record['employee_id'] ?? $edit_record['customer_id'] ?? ""; ?>';
        var partySelect = document.getElementById(selectId);
        if(partySelect) partySelect.value = refId;

        updatePartyInfo();

        document.getElementById('payment_method').value = method;
        toggleBankField();

        document.getElementById('amount').value = amount;
        var descField = document.querySelector('textarea[name="description"]');
        if(descField && desc) descField.value = desc;

        <?php if($edit_party_type == 'employee' && isset($edit_record['entry_type'])): ?>
        document.getElementById('employee_entry_type').value = '<?php echo $edit_record['entry_type']; ?>';
        <?php endif; ?>

        updatePreview();
    })();
    <?php endif; ?>
});
</script>

<?php include('../includes/ft.php'); ?>
