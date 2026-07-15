<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$success_message = "";
$error_message = "";

// Get all bank accounts
$banks_sql = "SELECT * FROM bank_accounts ORDER BY bank_name";
$banks_result = mysqli_query($conn, $banks_sql);

// Handle form submission
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_entry'])) {
    $bank_id = mysqli_real_escape_string($conn, $_POST['bank_id']);
    $entry_type = mysqli_real_escape_string($conn, $_POST['entry_type']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $reference_no = mysqli_real_escape_string($conn, $_POST['reference_no']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $date_time = date('Y-m-d H:i:s');
    
    if(empty($bank_id) || empty($entry_type) || $amount <= 0) {
        $error_message = "Please select bank account, entry type and enter valid amount!";
    } else {
        mysqli_begin_transaction($conn);
        
        try {
            // Get current balance
            $balance_sql = "SELECT balance FROM bank_accounts WHERE id = '$bank_id'";
            $balance_result = mysqli_query($conn, $balance_sql);
            $bank = mysqli_fetch_assoc($balance_result);
            $new_balance = $bank['balance'];
            
            // Calculate new balance based on entry type
            if($entry_type == 'Deposit' || $entry_type == 'Online Receive') {
                $new_balance = $bank['balance'] + $amount;
            } elseif($entry_type == 'Withdrawal' || $entry_type == 'Bank Expense') {
                if($amount > $bank['balance']) {
                    throw new Exception("Insufficient balance! Available: Rs " . number_format($bank['balance'], 2));
                }
                $new_balance = $bank['balance'] - $amount;
            }
            
            // Insert bank book entry
            $insert_sql = "INSERT INTO bank_book (bank_id, entry_type, amount, description, reference_no, date_time) 
                           VALUES ('$bank_id', '$entry_type', '$amount', '$description', '$reference_no', '$date_time')";
            mysqli_query($conn, $insert_sql);
            
            // Update bank account balance
            $update_sql = "UPDATE bank_accounts SET balance = '$new_balance' WHERE id = '$bank_id'";
            mysqli_query($conn, $update_sql);
            
            mysqli_commit($conn);
            $success_message = "Bank entry added successfully!";
            
            // Redirect back to bank ledger after 2 seconds
            echo '<meta http-equiv="refresh" content="2;url=bank_book.php?bank_id='.$bank_id.'">';
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Bank Entry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
        * { font-family: 'Poppins', sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: 'Poppins', sans-serif; }
        body { background: #f5f5f5; }
        
        .page-header {
            background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            color: #fff;
        }
        .page-header h2 { margin: 0 0 8px 0; font-size: 28px; color: #fff; }
        .page-header p { margin: 0; opacity: 0.95; font-weight: 500; }
        
        .form-card {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
            padding: 15px 20px;
            color: #fff;
        }
        .card-header-custom h4 { margin: 0; font-size: 18px; }
        .card-header-custom i { margin-right: 10px; }
        .card-body-custom { padding: 25px; }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-label i { color: #A04657; margin-right: 8px; }
        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-weight: 500;
        }
        .form-control:focus, .form-select:focus {
            border-color: #A04657;
            box-shadow: 0 0 0 3px rgba(160,70,87,0.1);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
            color: #fff;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            width: 100%;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(160,70,87,0.3); color: #fff; }
        .btn-back {
            background: #6c757d;
            color: #fff;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-back:hover { background: #5a6268; color: #fff; }
        
        .alert-custom {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        
        .required { color: #dc3545; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="page-header">
        <div>
            <h2><i class="fas fa-plus-circle"></i> Add Bank Entry</h2>
            <p>Record deposit, withdrawal, online receive or bank expense</p>
        </div>
        <div>
            <a href="bank_book.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Bank Ledger
            </a>
        </div>
    </div>
    
    <?php if($success_message): ?>
        <div class="alert-custom alert-success"><i class="fas fa-check-circle fa-lg"></i> <?php echo $success_message; ?> Redirecting...</div>
    <?php endif; ?>
    <?php if($error_message): ?>
        <div class="alert-custom alert-danger"><i class="fas fa-exclamation-triangle fa-lg"></i> <?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="form-card">
                <div class="card-header-custom">
                    <h4><i class="fas fa-plus-circle"></i> New Transaction</h4>
                </div>
                <div class="card-body-custom">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-university"></i> Select Bank Account <span class="required">*</span></label>
                            <select name="bank_id" class="form-select" required>
                                <option value="">-- Select Bank Account --</option>
                                <?php 
                                mysqli_data_seek($banks_result, 0);
                                while($bank = mysqli_fetch_assoc($banks_result)): ?>
                                    <option value="<?php echo $bank['id']; ?>">
                                        <?php echo htmlspecialchars($bank['bank_name']); ?> - <?php echo htmlspecialchars($bank['account_title']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-tag"></i> Entry Type <span class="required">*</span></label>
                            <select name="entry_type" class="form-select" required>
                                <option value="">-- Select Entry Type --</option>
                                <option value="Deposit">💰 Deposit (Cash IN to Bank)</option>
                                <option value="Withdrawal">🏧 Withdrawal (Cash OUT from Bank)</option>
                                <option value="Online Receive">📱 Online Receive (Digital IN)</option>
                                <option value="Bank Expense">📄 Bank Expense (Charges/Fees)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-rupee-sign"></i> Amount <span class="required">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="Enter amount" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-hashtag"></i> Reference Number</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="e.g., Cheque #, Transaction ID, Slip #">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-file-alt"></i> Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter description (e.g., Cash deposit, ATM withdrawal, Bill payment)"></textarea>
                        </div>
                        
                        <button type="submit" name="add_entry" class="btn-submit">
                            <i class="fas fa-save"></i> Add Entry
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../includes/ft.php'); ?>
</body>
</html>