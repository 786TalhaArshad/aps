<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$customer_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// Get customer details
$customer_sql = "SELECT * FROM customers WHERE id='$customer_id'";
$customer_result = mysqli_query($conn, $customer_sql);
$customer = mysqli_fetch_assoc($customer_result);

if(!$customer) {
    header("Location: customers.php");
    exit();
}

// ============================================
// FUEL CREDIT SALES
// ============================================
$credit_sales_sql = "SELECT cs.*, s.shift_name, ft.name as fuel_name, ft.sale_price, 'fuel' as sale_type
                     FROM credit_sales cs
                     LEFT JOIN shift_entries s ON cs.shift_id = s.id
                     LEFT JOIN fuel_types ft ON cs.fuel_type_id = ft.id
                     WHERE cs.customer_id='$customer_id' AND DATE(cs.date_time) BETWEEN '$from_date' AND '$to_date'
                     ORDER BY cs.date_time ASC";
$credit_sales_result = mysqli_query($conn, $credit_sales_sql);

// ============================================
// LUBE CREDIT SALES
// ============================================
$lube_credit_sales_sql = "SELECT ls.*, lp.product_name, lp.product_code, 'lube' as sale_type
                          FROM lube_sales ls
                          LEFT JOIN lube_sale_items lsi ON ls.id = lsi.sale_id
                          LEFT JOIN lube_products lp ON lsi.product_id = lp.id
                          WHERE ls.customer_id='$customer_id' 
                          AND ls.customer_type = 'credit_customer'
                          AND DATE(ls.sale_date) BETWEEN '$from_date' AND '$to_date'
                          ORDER BY ls.sale_date ASC";
$lube_credit_sales_result = mysqli_query($conn, $lube_credit_sales_sql);

// ============================================
// CUSTOMER PAYMENTS (Recovery, Advance, etc.)
// ============================================
$payments_sql = "SELECT * FROM customer_payments 
                 WHERE customer_id='$customer_id' 
                 AND DATE(date_time) BETWEEN '$from_date' AND '$to_date'
                 AND payment_type NOT IN ('opening_balance', 'credit_sale')
                 ORDER BY date_time ASC";
$payments_result = mysqli_query($conn, $payments_sql);

// ============================================
// CALCULATE TOTALS
// ============================================
$total_fuel_credit = 0;
$total_fuel_liters = 0;
$total_lube_credit = 0;
$total_cash_advance = 0;
$total_payments = 0;

// Fuel Credit Totals
while($row = mysqli_fetch_assoc($credit_sales_result)) {
    $total_fuel_credit += $row['amount'];
    $total_fuel_liters += $row['liters'];
}
mysqli_data_seek($credit_sales_result, 0);

// Lube Credit Totals
while($row = mysqli_fetch_assoc($lube_credit_sales_result)) {
    $total_lube_credit += $row['total_amount'];
}
mysqli_data_seek($lube_credit_sales_result, 0);

// Payment Totals
while($row = mysqli_fetch_assoc($payments_result)) {
    if($row['payment_type'] == 'cash_advance') {
        $total_cash_advance += $row['amount'];
    } else {
        $total_payments += $row['amount'];
    }
}
mysqli_data_seek($payments_result, 0);

$total_credit = $total_fuel_credit + $total_lube_credit;
// Correct closing balance: Opening + Debits (credit sales + cash advances) - Payments received
$opening_balance_sql = "SELECT COALESCE(SUM(amount),0) as total FROM customer_payments WHERE customer_id='$customer_id' AND payment_type='opening_balance'";
$opening_balance_row = mysqli_fetch_assoc(mysqli_query($conn, $opening_balance_sql));
$opening_balance_amount = $opening_balance_row['total'];
$closing_balance = $opening_balance_amount + $total_credit + $total_cash_advance - $total_payments;

// For display after swapping: Debit total = payments received, Credit total = credit sales + cash advances
$total_debit_display = $total_payments;
$total_credit_display = $total_credit + $total_cash_advance;
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="customer-ledger-container">
    <!-- Page Header (hidden in print) -->
    <div class="page-header">
        <div>
            <h2><i class="fas fa-book"></i> Customer Ledger</h2>
            <p>Complete transaction history for <?php echo htmlspecialchars($customer['name']); ?></p>
        </div>
        <div class="stats-badge">
            <i class="fas fa-rupee-sign"></i> Balance: Rs <?php echo number_format($closing_balance, 2); ?>
        </div>
    </div>

    <!-- Action Buttons (hidden in print) -->
    <div class="action-buttons" style="margin-bottom: 20px;">
        <a href="customer_receiving.php?id=<?php echo $customer_id; ?>" class="btn-action-custom btn-success">
            <i class="fas fa-hand-holding-usd"></i> Receive Payment
        </a>
        <a href="credit_sales.php?customer_id=<?php echo $customer_id; ?>" class="btn-action-custom btn-primary">
            <i class="fas fa-shopping-cart"></i> New Fuel Credit Sale
        </a>
        <a href="lube_sales.php?customer_id=<?php echo $customer_id; ?>" class="btn-action-custom btn-info" style="background: #17a2b8;">
            <i class="fas fa-oil-can"></i> New Lube Credit Sale
        </a>
    </div>

    <!-- Filter Card (hidden in print) -->
    <div class="filter-card">
        <form method="GET" action="" class="row g-3 align-items-end">
            <input type="hidden" name="id" value="<?php echo $customer_id; ?>">
            <div class="col-md-3">
                <label><i class="fas fa-calendar-alt"></i> From Date</label>
                <input type="date" name="from_date" class="form-control-modern" value="<?php echo $from_date; ?>">
            </div>
            <div class="col-md-3">
                <label><i class="fas fa-calendar-alt"></i> To Date</label>
                <input type="date" name="to_date" class="form-control-modern" value="<?php echo $to_date; ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn-custom btn-primary-custom ">
                    <i class="fas fa-search"></i> Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="customer_ledger.php?id=<?php echo $customer_id; ?>" class="btn-custom btn-secondary-custom " style="text-align: center;">
                    <i class="fas fa-sync-alt"></i> 
                </a>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn-custom btn-print w-100" onclick="printLedger()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn-custom btn-pdf w-100" onclick="downloadPDF()" style="background: #dc3545; color: #fff;">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </form>
    </div>

    <!-- Report Content Wrapper (for print capture) -->
    <div id="report-content-customer-ledger">
        <!-- PRINT-ONLY HEADER with logo -->
        <div class="print-only-header">
            <img src="../assets/images/shell.png" alt="Logo" style="width: 72px; height: auto; margin-bottom: 10px;">
            <h2>ALFATEH PETROLEUM SERVICE</h2>
            <p>Complete Fuel Station Management Solution</p>
            <h3>Customer Ledger - <?php echo htmlspecialchars($customer['name']); ?></h3>
            <p><strong>Period:</strong> <?php echo date('d-m-Y', strtotime($from_date)); ?> To <?php echo date('d-m-Y', strtotime($to_date)); ?></p>
            <hr>
        </div>

        <!-- Customer Info Card -->
        <div class="info-card">
            <div class="info-grid">
                <div class="info-item">
                    <span><i class="fas fa-user"></i> Customer Name:</span>
                    <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                </div>
                <div class="info-item">
                    <span><i class="fas fa-phone"></i> Phone:</span>
                    <strong><?php echo htmlspecialchars($customer['phone'] ?: '�'); ?></strong>
                </div>
                <div class="info-item">
                    <span><i class="fas fa-car"></i> Vehicle No:</span>
                    <strong><?php echo htmlspecialchars($customer['vehicle_no'] ?: '�'); ?></strong>
                </div>
                <div class="info-item">
                    <span><i class="fas fa-money-bill-wave"></i> Advance Balance:</span>
                    <strong class="<?php echo $customer['advance_balance'] > 0 ? 'text-success' : 'text-danger'; ?>">
                        Rs <?php echo number_format(abs($customer['advance_balance']), 2); ?>
                    </strong>
                </div>
                <div class="info-item">
                    <span><i class="fas fa-rupee-sign"></i> Current Balance:</span>
                    <strong class="<?php echo $closing_balance > 0 ? 'text-danger' : 'text-success'; ?> balance-amount">
                        Rs <?php echo number_format(abs($closing_balance), 2); ?>
                        <span class="balance-status"><?php echo $closing_balance > 0 ? '(Customer Owes Us)' : '(We Owe Customer)'; ?></span>
                    </strong>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon bg-warning-light">
                    <i class="fas fa-gas-pump text-warning"></i>
                </div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($total_fuel_credit, 2); ?></h3>
                    <p>Fuel Credit Sales</p>
                    <span class="stat-trend"><?php echo date('d-m-Y', strtotime($from_date)); ?> to <?php echo date('d-m-Y', strtotime($to_date)); ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-info-light">
                    <i class="fas fa-oil-can text-info"></i>
                </div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($total_lube_credit, 2); ?></h3>
                    <p>Lube Credit Sales</p>
                    <span class="stat-trend">Lubricant Credit Purchases</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-danger-light">
                    <i class="fas fa-money-bill-wave text-danger"></i>
                </div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($total_cash_advance, 2); ?></h3>
                    <p>Cash Advance Given</p>
                    <span class="stat-trend">Hard cash given to customer</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-success-light">
                    <i class="fas fa-hand-holding-usd text-success"></i>
                </div>
                <div class="stat-info">
                    <h3>Rs <?php echo number_format($total_payments, 2); ?></h3>
                    <p>Payments Received</p>
                    <span class="stat-trend">Amount received from customer</span>
                </div>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info">
                    <i class="fas fa-history"></i>
                    <h4>Transaction History</h4>
                </div>
            </div>
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 160px;">Date & Time</th>
                            <th style="width: 250px;">Description</th>
                            <th style="width: 100px;">Product/Fuel</th>
                            <th style="width: 80px;">Quantity</th>
                            <th style="width: 100px;">Rate (Rs)</th>
                            <th style="width: 130px;">Transaction Type</th>
                            <th style="width: 150px;">Debit (Customer Paid)</th>
                            <th style="width: 150px;">Credit (Customer Owes)</th>
                            <th style="width: 130px;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $running_balance = 0;
                        $counter = 1;
                        $transactions = [];
                        
                        // Add opening balance if exists
                        $ob_sql = "SELECT amount, date_time FROM customer_payments WHERE customer_id='$customer_id' AND payment_type='opening_balance' ORDER BY id ASC LIMIT 1";
                        $ob_result = mysqli_query($conn, $ob_sql);
                        $ob_row = mysqli_fetch_assoc($ob_result);
                        $opening_balance = $ob_row ? $ob_row['amount'] : 0;
                        if($opening_balance != 0) {
                            $running_balance = $opening_balance;
                            echo '<tr class="opening-row">
                                <td data-label="#">'.($counter++).'</td>
                                <td data-label="Date & Time">'.date('d-m-Y', strtotime($ob_row['date_time'])).'</td>
                                <td data-label="Description"><strong>Opening Balance</strong></td>
                                <td data-label="Product/Fuel">-</td>
                                <td data-label="Quantity">-</td>
                                <td data-label="Rate">-</td>
                                <td data-label="Transaction Type"><span class="status-badge opening">Opening</span></td>
                                <td data-label="Debit" class="debit-amount text-right">-</td>
                                <td data-label="Credit" class="credit-amount text-right">Rs '.number_format($opening_balance, 2).'</td>
                                <td data-label="Balance" class="balance-amount-cell text-right"><strong>Rs '.number_format($running_balance, 2).'</strong></td>
                             </tr>';
                        }
                        
                        // ADD FUEL CREDIT SALES
                        while($sale = mysqli_fetch_assoc($credit_sales_result)) {
                            $fuel_name = $sale['fuel_name'] ? $sale['fuel_name'] : 'Fuel';
                            $rate = ($sale['liters'] > 0) ? ($sale['amount'] / $sale['liters']) : 0;
                            $transactions[] = [
                                'date' => $sale['date_time'],
                                'description' => 'Fuel Purchase - ' . $sale['shift_name'] . ' Shift',
                                'product_name' => $fuel_name,
                                'quantity' => $sale['liters'],
                                'quantity_unit' => 'L',
                                'rate' => $rate,
                                'type' => 'Fuel Sale',
                                'type_class' => 'sale',
                                'type_icon' => 'fa-gas-pump',
                                'debit' => $sale['amount'],
                                'credit' => 0
                            ];
                        }
                        
                        // ADD LUBE CREDIT SALES
                        $lube_sale_items = [];
                        mysqli_data_seek($lube_credit_sales_result, 0);
                        while($lube_sale = mysqli_fetch_assoc($lube_credit_sales_result)) {
                            $sale_id = $lube_sale['id'];
                            if(!isset($lube_sale_items[$sale_id])) {
                                $lube_sale_items[$sale_id] = [
                                    'sale_invoice' => $lube_sale['sale_invoice'],
                                    'sale_date' => $lube_sale['sale_date'],
                                    'total_amount' => $lube_sale['total_amount'],
                                    'items' => []
                                ];
                            }
                            if($lube_sale['product_name']) {
                                $lube_sale_items[$sale_id]['items'][] = [
                                    'product_name' => $lube_sale['product_name'],
                                    'product_code' => $lube_sale['product_code'],
                                    'quantity' => $lube_sale['quantity'],
                                    'sale_price' => $lube_sale['sale_price']
                                ];
                            }
                        }
                        foreach($lube_sale_items as $sale_id => $sale_data) {
                            $items_count = count($sale_data['items']);
                            $item_text = '';
                            foreach($sale_data['items'] as $idx => $item) {
                                $item_text .= $item['product_name'] . ' (' . number_format($item['quantity'], 2) . ' L)';
                                if($idx < $items_count - 1) $item_text .= ', ';
                            }
                            $transactions[] = [
                                'date' => $sale_data['sale_date'],
                                'description' => 'Lube Purchase - Invoice: ' . $sale_data['sale_invoice'],
                                'product_name' => $item_text,
                                'quantity' => '-',
                                'quantity_unit' => '',
                                'rate' => '-',
                                'type' => 'Lube Sale',
                                'type_class' => 'lube-sale',
                                'type_icon' => 'fa-oil-can',
                                'debit' => $sale_data['total_amount'],
                                'credit' => 0
                            ];
                        }
                        
                        // ADD PAYMENTS AND CASH ADVANCES
                        while($payment = mysqli_fetch_assoc($payments_result)) {
                            if($payment['payment_type'] == 'cash_advance') {
                                $transactions[] = [
                                    'date' => $payment['date_time'],
                                    'description' => 'Cash Advance Given' . ($payment['notes'] ? ' (' . $payment['notes'] . ')' : ''),
                                    'product_name' => '-',
                                    'quantity' => '-',
                                    'quantity_unit' => '',
                                    'rate' => '-',
                                    'type' => 'Cash Advance',
                                    'type_class' => 'cash-advance',
                                    'type_icon' => 'fa-money-bill-wave',
                                    'debit' => $payment['amount'],
                                    'credit' => 0
                                ];
                            } elseif($payment['payment_type'] == 'advance') {
                                $transactions[] = [
                                    'date' => $payment['date_time'],
                                    'description' => 'Advance Payment Received' . ($payment['notes'] ? ' (' . $payment['notes'] . ')' : ''),
                                    'product_name' => '-',
                                    'quantity' => '-',
                                    'quantity_unit' => '',
                                    'rate' => '-',
                                    'type' => 'Advance Payment',
                                    'type_class' => 'payment',
                                    'type_icon' => 'fa-hand-holding-usd',
                                    'debit' => 0,
                                    'credit' => $payment['amount']
                                ];
                            } elseif($payment['payment_type'] == 'payment') {
                                $transactions[] = [
                                    'date' => $payment['date_time'],
                                    'description' => 'Payment Received' . ($payment['notes'] ? ' (' . $payment['notes'] . ')' : ''),
                                    'product_name' => '-',
                                    'quantity' => '-',
                                    'quantity_unit' => '',
                                    'rate' => '-',
                                    'type' => 'Payment',
                                    'type_class' => 'payment',
                                    'type_icon' => 'fa-check-circle',
                                    'debit' => 0,
                                    'credit' => $payment['amount']
                                ];
                            }
                        }
                        
                        // Sort transactions by date
                        usort($transactions, function($a, $b) { 
                            return strtotime($a['date']) - strtotime($b['date']); 
                        });
                        
                        if(count($transactions) > 0) {
                            foreach($transactions as $trans) {
                                $running_balance += $trans['debit'] - $trans['credit'];
                                $date_display = date('d-m-Y h:i:s A', strtotime($trans['date']));
                                
                                // Swap debit/credit for display
                                $display_debit = ($trans['credit'] > 0) ? 'Rs '.number_format($trans['credit'], 2) : '-';
                                $display_credit = ($trans['debit'] > 0) ? 'Rs '.number_format($trans['debit'], 2) : '-';
                                
                                echo '<tr>
                                    <td data-label="#">'.($counter++).'</td>
                                    <td data-label="Date & Time">'.$date_display.'</td>
                                    <td data-label="Description">';
                                if($trans['debit'] > 0 && $trans['credit'] == 0 && $trans['type'] != 'Fuel Sale' && $trans['type'] != 'Lube Sale') {
                                    echo '<i class="fas fa-arrow-up text-danger"></i> ';
                                } elseif($trans['credit'] > 0) {
                                    echo '<i class="fas fa-arrow-down text-success"></i> ';
                                } elseif($trans['type'] == 'Fuel Sale') {
                                    echo '<i class="fas fa-gas-pump text-warning"></i> ';
                                } elseif($trans['type'] == 'Lube Sale') {
                                    echo '<i class="fas fa-oil-can text-info"></i> ';
                                }
                                echo $trans['description'].'</td>
                                    <td data-label="Product/Fuel">';
                                    if($trans['product_name'] != '-') {
                                        echo '<span class="fuel-badge"><i class="fas '.$trans['type_icon'].'"></i> '.htmlspecialchars(substr($trans['product_name'], 0, 30)).'</span>';
                                    } else {
                                        echo '-';
                                    }
                                echo '</td>
                                    <td data-label="Quantity" class="text-right">'.($trans['quantity'] != '-' ? number_format($trans['quantity'], 2) . ' ' . $trans['quantity_unit'] : '-').'</td>
                                    <td data-label="Rate" class="text-right">'.($trans['rate'] != '-' ? 'Rs '.number_format($trans['rate'], 2) : '-').'</td>
                                    <td data-label="Transaction Type"><span class="status-badge '.$trans['type_class'].'"><i class="fas '.$trans['type_icon'].'"></i> '.$trans['type'].'</span></td>
                                    <td data-label="Debit" class="debit-amount text-right">'.$display_debit.'</td>
                                    <td data-label="Credit" class="credit-amount text-right">'.$display_credit.'</td>
                                    <td data-label="Balance" class="balance-amount-cell text-right"><strong>Rs '.number_format($running_balance, 2).'</strong></td>
                                 </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="10" class="empty-state"><i class="fas fa-exchange-alt"></i><p>No transactions found for the selected period</p></td></tr>';
                        }
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="7"><strong>TOTAL SUMMARY</strong></td>
                            <td class="debit-amount text-right"><strong>Rs <?php echo number_format($total_debit_display, 2); ?></strong></td>
                            <td class="credit-amount text-right"><strong>Rs <?php echo number_format($total_credit_display, 2); ?></strong></td>
                            <td class="balance-amount-cell text-right"><strong>Rs <?php echo number_format($closing_balance, 2); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div><!-- end #report-content-customer-ledger -->

    <!-- Back Button (hidden in print) -->
    <div class="back-button">
        <a href="customers.php" class="btn-custom btn-secondary-custom">
            <i class="fas fa-arrow-left"></i> Back to Customers
        </a>
    </div>
</div>

<!-- ==================== HIDDEN PRINT TEMPLATE (for new window) ==================== -->
<div id="printTemplateCustomer" style="display: none;">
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
            <h2>CUSTOMER LEDGER</h2>
            <p>Printed on: <?php echo date('d-m-Y H:i:s'); ?></p>
        </div>

        <div class="print-supplier-info">
            <div class="print-info-row">
                <div class="print-info-label">Customer Name:</div>
                <div class="print-info-value"><strong><?php echo htmlspecialchars($customer['name']); ?></strong></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Phone:</div>
                <div class="print-info-value"><?php echo htmlspecialchars($customer['phone'] ?: '�'); ?></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Vehicle No:</div>
                <div class="print-info-value"><?php echo htmlspecialchars($customer['vehicle_no'] ?: '�'); ?></div>
            </div>
            <div class="print-info-row">
                <div class="print-info-label">Current Balance:</div>
                <div class="print-info-value <?php echo $closing_balance > 0 ? 'print-debit' : 'print-credit'; ?>">
                    Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance > 0 ? '(Owes us)' : '(We owe)'; ?>
                </div>
            </div>
        </div>

        <div class="print-summary">
            <div class="print-summary-item">
                <span>Fuel Credit Sales:</span><strong>Rs <?php echo number_format($total_fuel_credit, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Lube Credit Sales:</span><strong>Rs <?php echo number_format($total_lube_credit, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Cash Advances:</span><strong>Rs <?php echo number_format($total_cash_advance, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Payments Received:</span><strong>Rs <?php echo number_format($total_payments, 2); ?></strong>
            </div>
            <div class="print-summary-item">
                <span>Net Balance:</span>
                <strong class="<?php echo $closing_balance > 0 ? 'print-debit' : 'print-credit'; ?>">
                    Rs <?php echo number_format(abs($closing_balance), 2); ?>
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
                        <th>Quantity</th>
                        <th>Rate (Rs)</th>
                        <th>Type</th>
                        <th>Debit (Rs)</th>
                        <th>Credit (Rs)</th>
                        <th>Balance (Rs)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $print_balance = $opening_balance_amount;
                    $print_counter = 1;
                    // Opening balance row
                    if($opening_balance != 0) {
                        echo '<tr>
                            <td>'.$print_counter++.'</td>
                            <td>'.date('d-m-Y', strtotime($ob_row['date_time'])).'</td>
                            <td>Opening Balance</td>
                            <td>-</td>
                            <td>-</td>
                            <td>Opening</td>
                            <td class="print-debit">-</td>
                            <td class="print-credit">Rs '.number_format($opening_balance, 2).'</td>
                            <td class="print-balance">Rs '.number_format($print_balance, 2).'</td>
                        </tr>';
                    }
                    // Now loop through transactions (already sorted)
                    foreach($transactions as $trans) {
                        $print_balance += $trans['debit'] - $trans['credit'];
                        // Swap debit/credit for print
                        $print_debit = ($trans['credit'] > 0) ? 'Rs '.number_format($trans['credit'], 2) : '-';
                        $print_credit = ($trans['debit'] > 0) ? 'Rs '.number_format($trans['debit'], 2) : '-';
                        $quantity_display = ($trans['quantity'] != '-') ? number_format($trans['quantity'], 2) . ' ' . $trans['quantity_unit'] : '-';
                        $rate_display = ($trans['rate'] != '-') ? 'Rs '.number_format($trans['rate'], 2) : '-';
                        echo '<tr>
                            <td>'.$print_counter++.'</td>
                            <td>'.date('d-m-Y', strtotime($trans['date'])).'</td>
                            <td>'.htmlspecialchars($trans['description']).'</td>
                            <td>'.$quantity_display.'</td>
                            <td>'.$rate_display.'</td>
                            <td>'.$trans['type'].'</td>
                            <td class="print-debit">'.$print_debit.'</td>
                            <td class="print-credit">'.$print_credit.'</td>
                            <td class="print-balance">Rs '.number_format(abs($print_balance), 2).'</td>
                        </tr>';
                    }
                    ?>
                </tbody>
                <tfoot>
                    <tr class="print-total-row">
                        <td colspan="6"><strong>TOTALS</strong></td>
                        <td class="print-debit"><strong>Rs <?php echo number_format($total_debit_display, 2); ?></strong></td>
                        <td class="print-credit"><strong>Rs <?php echo number_format($total_credit_display, 2); ?></strong></td>
                        <td class="print-balance"><strong>Rs <?php echo number_format(abs($closing_balance), 2); ?></strong></td>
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

<!-- ==================== HIDDEN PDF CONTENT (for html2canvas) ==================== -->
<div id="report-content-customer-ledger-pdf" style="display: none;">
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
            <h2 style="margin:0 0 10px; font-size:24px; font-weight:700; letter-spacing:2px;">CUSTOMER LEDGER</h2>
            <div style="display:flex; justify-content:center; gap:30px; font-size:14px; background:rgba(0,0,0,0.2); padding:10px 20px; border-radius:50px; width:fit-content; margin:0 auto;">
                <span><strong>Printed on:</strong> <?php echo date('d-m-Y H:i:s'); ?></span>
            </div>
        </div>
    </div>

    <!-- Customer Info -->
    <div style="background:#f8f9fa; border:1px solid #dee2e6; border-radius:8px; padding:15px; margin-bottom:20px; display:grid; grid-template-columns: repeat(2, 1fr); gap:10px;">
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Customer Name:</div><div style="flex:1; color:#333;"><strong><?php echo htmlspecialchars($customer['name']); ?></strong></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Phone:</div><div style="flex:1; color:#333;"><?php echo htmlspecialchars($customer['phone'] ?: '�'); ?></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Vehicle No:</div><div style="flex:1; color:#333;"><?php echo htmlspecialchars($customer['vehicle_no'] ?: '�'); ?></div></div>
        <div style="display:flex; font-size:12px;"><div style="width:130px; font-weight:600; color:#555;">Current Balance:</div><div style="flex:1; color:<?php echo $closing_balance > 0 ? '#dc3545' : '#28a745'; ?>; font-weight:bold;">Rs <?php echo number_format(abs($closing_balance), 2); ?> <?php echo $closing_balance > 0 ? '(Owes us)' : '(We owe)'; ?></div></div>
    </div>

    <!-- Summary -->
    <div style="display:flex; justify-content:space-around; background:#e9ecef; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center;">
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Fuel Credit:</span><strong>Rs <?php echo number_format($total_fuel_credit, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Lube Credit:</span><strong>Rs <?php echo number_format($total_lube_credit, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Cash Advances:</span><strong>Rs <?php echo number_format($total_cash_advance, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Payments:</span><strong>Rs <?php echo number_format($total_payments, 2); ?></strong></div>
        <div style="font-size:13px;"><span style="display:block; color:#666; margin-bottom:5px;">Net Balance:</span><strong style="color:<?php echo $closing_balance > 0 ? '#dc3545' : '#28a745'; ?>;">Rs <?php echo number_format(abs($closing_balance), 2); ?></strong></div>
    </div>

    <!-- Transaction Table (PDF) -->
    <div style="margin-bottom:20px; overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:11px; table-layout:fixed;">
            <thead>
                <tr>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:5%;">#</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Date</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:25%;">Description</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:8%;">Quantity</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:8%;">Rate (Rs)</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Type</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Debit (Rs)</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:12%;">Credit (Rs)</th>
                    <th style="background:#f8f9fa; padding:10px; border:1px solid #dee2e6; font-weight:600; width:10%;">Balance (Rs)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $pdf_balance = $opening_balance_amount;
                $pdf_counter = 1;
                // Opening balance row
                if($opening_balance != 0) {
                    echo '<tr>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.$pdf_counter++.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.date('d-m-Y', strtotime($ob_row['date_time'])).'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">Opening Balance</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">-</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">-</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">Opening</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">-</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc3545;">Rs '.number_format($opening_balance, 2).'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs '.number_format(abs($pdf_balance), 2).'</td>
                    </tr>';
                }
                foreach($transactions as $trans) {
                    $pdf_balance += $trans['debit'] - $trans['credit'];
                    $pdf_debit = ($trans['credit'] > 0) ? 'Rs '.number_format($trans['credit'], 2) : '-';
                    $pdf_credit = ($trans['debit'] > 0) ? 'Rs '.number_format($trans['debit'], 2) : '-';
                    $quantity_display = ($trans['quantity'] != '-') ? number_format($trans['quantity'], 2) . ' ' . $trans['quantity_unit'] : '-';
                    $rate_display = ($trans['rate'] != '-') ? 'Rs '.number_format($trans['rate'], 2) : '-';
                    echo '<tr>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.$pdf_counter++.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.date('d-m-Y', strtotime($trans['date'])).'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.htmlspecialchars($trans['description']).'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.$quantity_display.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.$rate_display.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6;">'.$trans['type'].'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#28a745;">'.$pdf_debit.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc3545;">'.$pdf_credit.'</td>
                        <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;">Rs '.number_format(abs($pdf_balance), 2).'</td>
                    </tr>';
                }
                ?>
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa; font-weight:600;">
                    <td colspan="6" style="padding:8px 10px; border:1px solid #dee2e6;"><strong>TOTALS</strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; color:#28a745;"><strong>Rs <?php echo number_format($total_debit_display, 2); ?></strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; color:#dc3545;"><strong>Rs <?php echo number_format($total_credit_display, 2); ?></strong></td>
                    <td style="padding:8px 10px; border:1px solid #dee2e6; font-weight:bold;"><strong>Rs <?php echo number_format(abs($closing_balance), 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div><!-- end PDF hidden div -->

<style>
/* Customer Ledger Styles */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
* { font-family: 'Poppins', sans-serif; }
h1, h2, h3, h4, h5, h6, .page-header h2, .stat-info h3, .header-info h4, .modern-table th { font-family: 'Poppins', sans-serif; }
.customer-ledger-container { width: 100%; max-width: 100%; margin: 0; padding: 20px 30px; }
/* Page Header */
.page-header { background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%); border-radius: 16px; padding: 20px 25px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; box-shadow: 0 4px 15px rgba(160,70,87,0.2); width: 100%; }
.page-header h2 { margin: 0 0 5px 0; font-size: 22px; font-weight: 700; }
.page-header p { margin: 0; font-size: 12px; opacity: 0.9; }
.stats-badge { background: rgba(255,255,255,0.2); padding: 6px 16px; border-radius: 30px; font-size: 12px; font-weight: 600; }
.action-buttons { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
.btn-action-custom { padding: 10px 20px; border-radius: 8px; font-weight: 600; font-size: 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
.btn-action-custom:hover { transform: translateY(-2px); }
.btn-success { background: #28a745; color: #fff; }
.btn-primary { background: #A04657; color: #fff; }
.btn-info { background: #17a2b8; color: #fff; }
.filter-card { background: #fff; border-radius: 14px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #eee; }
.filter-card label { font-weight: 600; margin-bottom: 5px; color: #333; font-size: 12px; }
.filter-card label i { color: #A04657; margin-right: 5px; }
.form-control-modern { width: 100%; padding: 9px 12px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 13px; transition: all 0.2s; background: #fafafa; }
.form-control-modern:focus { border-color: #A04657; outline: none; background: #fff; box-shadow: 0 0 0 3px rgba(160,70,87,0.1); }
.info-card { background: #fff; border-radius: 14px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #eee; }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
.info-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
.info-item span { color: #666; font-weight: 500; font-size: 12px; }
.info-item span i { color: #A04657; width: 20px; }
.info-item strong { color: #333; font-size: 13px; font-weight: 600; }
.balance-amount { font-size: 16px; font-weight: 700; }
.balance-status { font-size: 11px; font-weight: normal; margin-left: 5px; }
.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; width: 100%; }
.stat-card { background: #fff; border-radius: 14px; padding: 15px 18px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border-left: 4px solid #A04657; transition: all 0.3s; }
.stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(160,70,87,0.12); }
.stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; }
.stat-icon i { font-size: 22px; }
.stat-info h3 { font-size: 22px; margin: 0; font-weight: 700; color: #1a1a2e; }
.stat-info p { margin: 3px 0 0; font-weight: 500; color: #6c7a8a; font-size: 11px; }
.stat-trend { font-size: 9px; color: #666; display: block; margin-top: 2px; }
.bg-warning-light { background: rgba(255,193,7,0.1); }
.bg-info-light { background: rgba(23,162,184,0.1); }
.bg-danger-light { background: rgba(220,53,69,0.1); }
.bg-success-light { background: rgba(40,167,69,0.1); }
.text-warning { color: #ffc107 !important; }
.text-info { color: #17a2b8 !important; }
.text-danger { color: #dc3545 !important; }
.text-success { color: #28a745 !important; }
.table-card { background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border: 1px solid #eee; width: 100%; margin-bottom: 20px; }
.table-card-header { padding: 14px 20px; border-bottom: 1px solid #e8e8e8; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
.header-info { display: flex; align-items: center; gap: 8px; }
.header-info i { font-size: 18px; color: #A04657; }
.header-info h4 { margin: 0; font-size: 16px; font-weight: 600; }
.table-responsive { overflow-x: auto; width: 100%; }
.modern-table { width: 100%; border-collapse: collapse; font-size: 11px; min-width: 1200px; }
.modern-table th { padding: 10px 10px; background: #f8f9fa; font-weight: 700; color: #555; font-size: 10px; text-align: left; border-bottom: 2px solid #e8e8e8; }
.modern-table td { padding: 9px 10px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
.modern-table tr:hover { background: #fef8f9; }
.text-right { text-align: right; }
.status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 15px; font-size: 9px; font-weight: 600; white-space: nowrap; }
.status-badge.opening { background: #17a2b8; color: #fff; }
.status-badge.sale { background: #ffc107; color: #333; }
.status-badge.lube-sale { background: #17a2b8; color: #fff; }
.status-badge.payment { background: #28a745; color: #fff; }
.status-badge.cash-advance { background: #dc3545; color: #fff; }
.fuel-badge { background: #e8eaf6; color: #3f51b5; padding: 3px 8px; border-radius: 12px; font-size: 10px; display: inline-flex; align-items: center; gap: 4px; }
.debit-amount { color: #28a745; font-weight: 600; }
.credit-amount { color: #dc3545; font-weight: 600; }
.balance-amount-cell { font-weight: 700; color: #1a1a2e; }
.opening-row { background: #e3f2fd; }
.total-row { background: #f8f9fa; font-weight: bold; }
.empty-state { text-align: center; padding: 40px !important; }
.empty-state i { font-size: 40px; color: #A04657; opacity: 0.4; margin-bottom: 10px; display: block; }
.btn-custom { padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; border: none; cursor: pointer; }
.btn-custom:hover { transform: translateY(-2px); }
.btn-primary-custom { background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%); color: #fff; }
.btn-secondary-custom { background: #6c757d; color: #fff; }
.btn-print { background: #28a745; color: #fff; }
.w-100 { width: 100%; }
.back-button { margin-top: 10px; }
.print-only-header { display: none; text-align: center; margin-bottom: 20px; }
.print-only-header img { display: block; margin: 0 auto 10px auto; }
.print-only-header h2 { font-size: 18pt; margin: 5px 0; }
.print-only-header h3 { font-size: 14pt; margin: 5px 0; }
.print-only-header p { margin: 3px 0; font-size: 10pt; }

/* Print styles for the PRINT TEMPLATE (new window) */
.print-container { max-width: 1200px; margin: 0 auto; }
.print-header { text-align: center; border-bottom: 2px solid #A04657; padding-bottom: 15px; margin-bottom: 20px; }
.print-logo { display: flex; align-items: center; justify-content: center; gap: 20px; flex-wrap: wrap; }
.print-title h1 { font-family: 'Poppins', sans-serif; color: #A04657; margin: 0; font-size: 24px; }
.print-title p { margin: 5px 0; color: #666; font-size: 12px; }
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
.print-debit { color: #28a745; }
.print-credit { color: #dc3545; }
.print-balance { font-weight: bold; }
.print-table { margin-bottom: 20px; }
.print-transaction-table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
.print-transaction-table th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-weight: 600; text-align: left; }
.print-transaction-table td { padding: 8px 10px; border: 1px solid #dee2e6; word-break: break-word; white-space: normal; }
.print-transaction-table th:nth-child(1), .print-transaction-table td:nth-child(1) { width: 5%; }
.print-transaction-table th:nth-child(2), .print-transaction-table td:nth-child(2) { width: 10%; }
.print-transaction-table th:nth-child(3), .print-transaction-table td:nth-child(3) { width: 25%; }
.print-transaction-table th:nth-child(4), .print-transaction-table td:nth-child(4) { width: 8%; }
.print-transaction-table th:nth-child(5), .print-transaction-table td:nth-child(5) { width: 8%; }
.print-transaction-table th:nth-child(6), .print-transaction-table td:nth-child(6) { width: 10%; }
.print-transaction-table th:nth-child(7), .print-transaction-table td:nth-child(7) { width: 11%; }
.print-transaction-table th:nth-child(8), .print-transaction-table td:nth-child(8) { width: 11%; }
.print-transaction-table th:nth-child(9), .print-transaction-table td:nth-child(9) { width: 12%; }
.print-total-row { background: #f8f9fa; font-weight: 600; }
.print-footer { display: flex; justify-content: space-between; margin: 30px 0 20px; padding-top: 20px; border-top: 1px solid #dee2e6; }
.print-signature, .print-stamp, .print-date { text-align: center; font-size: 10px; color: #666; }
.print-footer-note { text-align: center; font-size: 10px; color: #666; margin-top: 20px; padding-top: 10px; border-top: 1px dashed #dee2e6; }
.print-transaction-table tr { page-break-inside: avoid; }

/* Responsive */
@media (max-width: 1200px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 992px) { .customer-ledger-container { padding: 15px; } }
@media (max-width: 768px) { /* existing responsive styles */ }

/* Fallback print */
@media print {
    body * { visibility: hidden; }
    #report-content-customer-ledger, #report-content-customer-ledger * { visibility: visible; }
    #report-content-customer-ledger { position: absolute; left: 0; top: 0; width: 100%; margin: 0 !important; padding: 10px !important; }
    .print-only-header { display: block !important; }
    .sidebar, .top-header, .footer, .page-header, .filter-card, .action-buttons, .back-button { display: none !important; }
    .modern-table { min-width: auto !important; width: 100% !important; table-layout: auto !important; font-size: 9px !important; }
    .modern-table th, .modern-table td { width: auto !important; padding: 4px 6px !important; font-size: 9px !important; }
    .table-responsive { overflow: visible !important; }
    .modern-table tr { page-break-inside: avoid; }
    * { background: #fff !important; color: #000 !important; box-shadow: none !important; text-shadow: none !important; }
    .table th { background: #f0f0f0 !important; color: #000 !important; }
    .stat-card, .info-card, .table-card { break-inside: avoid; border: 1px solid #ccc !important; margin-bottom: 10px !important; }
    .fas, .far, .fab { display: none; }
    .badge-gain, .badge-loss, .badge-neutral { background: none !important; color: #000 !important; padding: 0; }
}
::-webkit-scrollbar { width: 6px; height: 6px; }
::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
::-webkit-scrollbar-thumb { background: #A04657; border-radius: 10px; }
::-webkit-scrollbar-thumb:hover { background: #6b2a36; }
</style>

<!-- Required JS libraries for PDF download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
// Print function � opens a new window with the hidden print template
function printLedger() {
    var printContents = document.getElementById('printTemplateCustomer').innerHTML;
    var printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Customer Ledger - <?php echo htmlspecialchars($customer['name']); ?></title>');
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
        .print-debit { color: #28a745; }
        .print-credit { color: #dc3545; }
        .print-balance { font-weight: bold; }
        .print-table { margin-bottom: 20px; }
        .print-transaction-table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
        .print-transaction-table th { background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; font-weight: 600; text-align: left; }
        .print-transaction-table td { padding: 8px 10px; border: 1px solid #dee2e6; word-break: break-word; white-space: normal; }
        .print-transaction-table th:nth-child(1), .print-transaction-table td:nth-child(1) { width: 5%; }
        .print-transaction-table th:nth-child(2), .print-transaction-table td:nth-child(2) { width: 10%; }
        .print-transaction-table th:nth-child(3), .print-transaction-table td:nth-child(3) { width: 25%; }
        .print-transaction-table th:nth-child(4), .print-transaction-table td:nth-child(4) { width: 8%; }
        .print-transaction-table th:nth-child(5), .print-transaction-table td:nth-child(5) { width: 8%; }
        .print-transaction-table th:nth-child(6), .print-transaction-table td:nth-child(6) { width: 10%; }
        .print-transaction-table th:nth-child(7), .print-transaction-table td:nth-child(7) { width: 11%; }
        .print-transaction-table th:nth-child(8), .print-transaction-table td:nth-child(8) { width: 11%; }
        .print-transaction-table th:nth-child(9), .print-transaction-table td:nth-child(9) { width: 12%; }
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
    const element = document.getElementById('report-content-customer-ledger-pdf');
    if (!element) { alert('No report content to download.'); return; }

    const pdfBtn = document.querySelector('.btn-pdf');
    const originalHTML = pdfBtn.innerHTML;
    pdfBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    pdfBtn.disabled = true;

    try {
        element.style.display = 'block';
        const canvas = await html2canvas(element, {
            scale: 2,
            useCORS: true,
            logging: false,
            allowTaint: true,
            backgroundColor: '#ffffff'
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

        const fileName = `Customer_Ledger_<?php echo preg_replace('/[^A-Za-z0-9_-]/', '_', $customer['name']); ?>_<?php echo date('d-m-Y'); ?>.pdf`;
        pdf.save(fileName);

    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('An error occurred while generating the PDF. Please try again.');
    } finally {
        pdfBtn.innerHTML = originalHTML;
        pdfBtn.disabled = false;
        document.getElementById('report-content-customer-ledger-pdf').style.display = 'none';
    }
}
</script>

<?php include('../includes/ft.php'); ?>