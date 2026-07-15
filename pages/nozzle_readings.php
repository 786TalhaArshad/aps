<?php
session_start();
if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$success_message = "";
$error_message = "";

// Get open shift's date
$active_shift_sql = "SELECT date_time FROM shift_entries WHERE status='OPEN' ORDER BY id DESC LIMIT 1";
$active_shift_result = mysqli_query($conn, $active_shift_sql);
$active_shift = mysqli_fetch_assoc($active_shift_result);
$shift_date = $active_shift ? date('Y-m-d', strtotime($active_shift['date_time'])) : date('Y-m-d');

// Get last reading per nozzle (from last closed shift's closing readings)
$last_closing_sql = "SELECT nr1.nozzle_id, nr1.closing_reading
                     FROM nozzle_readings nr1
                     INNER JOIN (
                         SELECT nozzle_id, MAX(id) as max_id
                         FROM nozzle_readings
                         GROUP BY nozzle_id
                     ) nr2 ON nr1.nozzle_id = nr2.nozzle_id AND nr1.id = nr2.max_id";
$last_closing_result = mysqli_query($conn, $last_closing_sql);
$last_closings = [];
while($lc = mysqli_fetch_assoc($last_closing_result)) {
    $last_closings[$lc['nozzle_id']] = $lc['closing_reading'];
}

// Get all nozzles with their details
$nozzles_sql = "SELECT n.*, t.tank_name, f.name as fuel_name 
                FROM nozzles n
                LEFT JOIN tanks t ON n.tank_id = t.id
                LEFT JOIN fuel_types f ON t.fuel_type_id = f.id
                ORDER BY n.id";
$nozzles_result = mysqli_query($conn, $nozzles_sql);

// Get active shifts for dropdown
$shifts_sql = "SELECT id, shift_name, date_time FROM shift_entries WHERE status='OPEN' ORDER BY id DESC";
$shifts_result = mysqli_query($conn, $shifts_sql);

// Process readings
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_readings'])) {
    $readings = $_POST['readings'];
    $opening_readings = $_POST['opening_readings'];
    $date_time = $shift_date . ' ' . date('H:i:s');
    $all_valid = true;
    
    foreach($readings as $nozzle_id => $closing_reading) {
        if($closing_reading === '') {
            $error_message = "Please fill all closing readings!";
            $all_valid = false;
            break;
        }
        if($opening_readings[$nozzle_id] === '') {
            $error_message = "Please fill all opening readings!";
            $all_valid = false;
            break;
        }
    }
    
    if($all_valid) {
        mysqli_begin_transaction($conn);
        
        try {
            foreach($readings as $nozzle_id => $closing_reading) {
                $nozzle_id = mysqli_real_escape_string($conn, $nozzle_id);
                $closing_reading = floatval($closing_reading);
                $opening_reading = floatval($opening_readings[$nozzle_id]);
                
                if($closing_reading < $opening_reading) {
                    throw new Exception("Closing reading ($closing_reading) cannot be less than opening reading ($opening_reading) for Nozzle: $nozzle_id");
                }
                
                $sale_liters = $closing_reading - $opening_reading;
                
                // Insert reading with no shift_id link
                $insert_sql = "INSERT INTO nozzle_readings (shift_id, nozzle_id, opening_reading, closing_reading, sale_liters, date_time) 
                              VALUES (0, '$nozzle_id', '$opening_reading', '$closing_reading', '$sale_liters', '$date_time')";
                mysqli_query($conn, $insert_sql);
                
                // Update nozzle meter reading
                $update_nozzle = "UPDATE nozzles SET meter_reading='$closing_reading' WHERE id='$nozzle_id'";
                mysqli_query($conn, $update_nozzle);
            }
            
            mysqli_commit($conn);
            $success_message = "All nozzle readings saved successfully!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}

// Get recent readings
$recent_sql = "SELECT nr.*, n.nozzle_name, t.tank_name, f.name as fuel_name 
               FROM nozzle_readings nr
               LEFT JOIN nozzles n ON nr.nozzle_id = n.id
               LEFT JOIN tanks t ON n.tank_id = t.id
               LEFT JOIN fuel_types f ON t.fuel_type_id = f.id
               ORDER BY nr.id DESC LIMIT 50";
$recent_result = mysqli_query($conn, $recent_sql);
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="nozzle-readings-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h2><i class="fas fa-gas-pump"></i> Nozzle Readings</h2>
            <p>Record nozzle readings and view history</p>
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
        <!-- Record New Readings -->
        <div class="form-card">
            <div class="form-card-header">
                <i class="fas fa-edit"></i>
                <h4>Record New Readings</h4>
            </div>
            <div class="form-card-body">
                <form method="POST" action="" id="readingsForm">
                    <input type="hidden" name="reading_date" value="<?php echo $shift_date; ?>">
                    <div class="table-responsive">
                        <table class="readings-table" id="readingsTable">
                            <thead>
                                <tr>
                                    <th>Nozzle</th>
                                    <th>Fuel</th>
                                    <th>Opening (L)</th>
                                    <th>Closing (L)</th>
                                    <th>Sale (L)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                mysqli_data_seek($nozzles_result, 0);
                                if(mysqli_num_rows($nozzles_result) > 0): 
                                    while($nozzle = mysqli_fetch_assoc($nozzles_result)):
                                        // Use last reading's closing as default opening
                                        $opening = isset($last_closings[$nozzle['id']]) 
                                            ? $last_closings[$nozzle['id']] 
                                            : $nozzle['meter_reading'];
                                ?>
                                    <tr>
                                        <td data-label="Nozzle">
                                            <div class="nozzle-name">
                                                <i class="fas fa-oil-can"></i>
                                                <strong><?php echo htmlspecialchars($nozzle['nozzle_name']); ?></strong>
                                            </div>
                                        </td>
                                        <td data-label="Fuel">
                                            <small><?php echo htmlspecialchars($nozzle['fuel_name']); ?></small>
                                        </td>
                                        <td data-label="Opening">
                                            <input type="number" step="0.01" name="opening_readings[<?php echo $nozzle['id']; ?>]" 
                                                   class="form-control-modern opening-reading" 
                                                   value="<?php echo number_format($opening, 2); ?>"
                                                   onchange="calculateSale(this)" required>
                                        </td>
                                        <td data-label="Closing">
                                            <input type="number" step="0.01" name="readings[<?php echo $nozzle['id']; ?>]" 
                                                   class="form-control-modern closing-reading" 
                                                   placeholder="Closing reading"
                                                   onchange="calculateSale(this)" required>
                                        </td>
                                        <td data-label="Sale">
                                            <div class="sale-result" id="sale_<?php echo $nozzle['id']; ?>">
                                                <span class="sale-placeholder">—</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-state">
                                            <i class="fas fa-gas-pump"></i>
                                            <p>No nozzles found</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if(mysqli_num_rows($nozzles_result) > 0): ?>
                        <div class="form-actions">
                            <button type="submit" name="save_readings" class="btn-submit">
                                <i class="fas fa-save"></i> Save Readings
                            </button>
                            <button type="button" class="btn-reset-form" onclick="resetForm()">
                                <i class="fas fa-undo-alt"></i> Reset
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Recent Readings -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info">
                    <i class="fas fa-history"></i>
                    <h4>Recent Readings</h4>
                </div>
            </div>
            <div class="table-card-body scrollable-table">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Nozzle</th>
                                <th>Fuel</th>
                                <th>Opening</th>
                                <th>Closing</th>
                                <th>Sale (L)</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($recent_result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($recent_result)): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['nozzle_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['fuel_name']); ?></td>
                                        <td><?php echo number_format($row['opening_reading'], 2); ?></td>
                                        <td><?php echo number_format($row['closing_reading'], 2); ?></td>
                                        <td><span class="sale-badge"><?php echo number_format($row['sale_liters'], 2); ?> L</span></td>
                                        <td><?php echo date('d-m-Y H:i', strtotime($row['date_time'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="fas fa-database"></i>
                                        <p>No readings recorded yet</p>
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
/* Nozzle Readings Page Styles */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

* {
    font-family: 'Poppins', sans-serif;
}

h1, h2, h3, h4, h5, h6,
.page-header h2,
.form-card-header h4 {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
}

.nozzle-readings-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0;
}

.page-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    border-radius: 16px;
    padding: 18px 24px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    color: #fff;
}

.page-header h2 {
    margin: 0 0 4px 0;
    font-size: 22px;
}

.page-header p {
    margin: 0;
    font-size: 12px;
    opacity: 0.9;
}

.content-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.alert-custom {
    padding: 12px 20px;
    border-radius: 14px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-weight: 500;
    font-size: 13px;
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

.form-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef2f6;
    overflow: hidden;
}

.form-card-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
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
    color: #fff;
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
    color: #1e293b;
    font-size: 12px;
}

.input-group-custom label i {
    color: #A04657;
    margin-right: 5px;
}

.readings-table {
    width: 100%;
    border-collapse: collapse;
}

.readings-table th {
    padding: 10px 8px;
    background: #f8f9fc;
    font-weight: 700;
    color: #475569;
    font-size: 11px;
    border-bottom: 2px solid #eef2f6;
    text-align: left;
}

.readings-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.nozzle-name {
    display: flex;
    align-items: center;
    gap: 6px;
}

.nozzle-name i {
    font-size: 16px;
    color: #A04657;
}

.form-control-modern {
    width: 100%;
    padding: 8px 10px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 12px;
    transition: all 0.2s;
    background: #fefefe;
}

.form-control-modern:focus {
    border-color: #A04657;
    outline: none;
}

.opening-reading {
    background: #fff8e1;
    border-color: #ffc107;
}

.closing-reading {
    background: #e8f5e9;
    border-color: #28a745;
}

.sale-result {
    text-align: center;
    font-weight: 700;
    font-size: 13px;
}

.sale-placeholder { color: #94a3b8; }
.sale-positive { color: #28a745; }
.sale-zero { color: #ffc107; }
.sale-negative { color: #dc3545; }

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #eef2f6;
}

.btn-submit {
    flex: 1;
    padding: 10px;
    background: linear-gradient(135deg, #A04657, #6b2a36);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(160,70,87,0.3);
}

.btn-reset-form {
    padding: 10px 20px;
    background: #f1f5f9;
    color: #475569;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
}

/* Table Card for Recent Readings */
.table-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef2f6;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 80vh;
}

.table-card-header {
    padding: 12px 20px;
    border-bottom: 1px solid #eef2f6;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.header-info i {
    font-size: 18px;
    color: #A04657;
}

.header-info h4 {
    margin: 0;
    font-size: 15px;
}

.table-card-body.scrollable-table {
    overflow-y: auto;
    flex: 1;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    min-width: 500px;
}

.modern-table th {
    padding: 10px 12px;
    background: #f8fafc;
    font-weight: 700;
    color: #475569;
    font-size: 11px;
    border-bottom: 2px solid #eef2f6;
    text-align: left;
    position: sticky;
    top: 0;
    z-index: 10;
}

.modern-table td {
    padding: 9px 12px;
    border-bottom: 1px solid #f0f4f9;
    font-size: 12px;
    color: #1e293b;
}

.modern-table tr:hover td {
    background: #fefaf8;
}

.sale-badge {
    background: #eef5f0;
    color: #2c6e2c;
    padding: 3px 10px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 11px;
    display: inline-block;
}

.empty-state {
    text-align: center;
    padding: 40px !important;
}

.empty-state i {
    font-size: 48px;
    color: #A04657;
    opacity: 0.35;
    margin-bottom: 10px;
    display: block;
}

.empty-state p {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}

@media (max-width: 992px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .page-header { flex-direction: column; text-align: center; padding: 14px 18px; }
    .readings-table th { display: none; }
    .readings-table td { display: block; text-align: right; padding-left: 45%; position: relative; }
    .readings-table td::before { content: attr(data-label); position: absolute; left: 8px; font-weight: 700; font-size: 10px; color: #A04657; }
    .readings-table tr { display: block; margin-bottom: 10px; border: 1px solid #eef2f6; border-radius: 10px; overflow: hidden; }
    .form-actions { flex-direction: column; }
    .modern-table th { display: none; }
    .modern-table td { display: block; text-align: right; padding-left: 45%; position: relative; }
    .modern-table td::before { content: attr(data-label); position: absolute; left: 10px; font-weight: 700; font-size: 10px; color: #A04657; }
    .modern-table tr { display: block; margin-bottom: 10px; border: 1px solid #eef2f6; border-radius: 10px; overflow: hidden; }
}

/* Responsive */
@media (max-width: 992px) {
    .nozzle-readings-container {
        padding: 0 15px;
    }
}

@media (max-width: 768px) {
    .nozzle-readings-container {
        padding: 0 12px;
    }
    
    .page-header {
        flex-direction: column;
        text-align: center;
        gap: 15px;
        padding: 20px;
    }
    
    .page-header h2 {
        font-size: 22px;
    }
    
    .readings-table th {
        display: none;
    }
    
    .readings-table td {
        display: block;
        text-align: right;
        padding-left: 50%;
        position: relative;
    }
    
    .readings-table td::before {
        content: attr(data-label);
        position: absolute;
        left: 12px;
        width: 45%;
        text-align: left;
        font-weight: 700;
        font-size: 11px;
        color: #555;
    }
    
    .readings-table tr {
        display: block;
        margin-bottom: 16px;
        border: 1px solid #e8e8e8;
        border-radius: 12px;
        overflow: hidden;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn-submit, .btn-reset-form {
        justify-content: center;
    }
    
    .info-card {
        flex-direction: column;
        text-align: center;
    }
}

/* Scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #A04657;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #6b2a36;
}
</style>

<script>
function calculateSale(element) {
    const row = element.closest('tr');
    const openingInput = row.querySelector('.opening-reading');
    const closingInput = row.querySelector('.closing-reading');
    const saleDiv = row.querySelector('.sale-result');
    const statusDiv = row.querySelector('.status-badge');
    
    const opening = parseFloat(openingInput?.value) || 0;
    const closing = parseFloat(closingInput?.value) || 0;
    const sale = closing - opening;
    
    if(closingInput && closingInput.value !== '') {
        if(sale < 0) {
            saleDiv.innerHTML = `<span class="sale-negative"><i class="fas fa-exclamation-triangle"></i> ${sale.toFixed(2)} L</span>
                                 <br><small class="text-danger">Invalid: Closing < Opening</small>`;
            statusDiv.innerHTML = `<i class="fas fa-times-circle"></i> Invalid
                                   <br><small class="text-danger">Closing < Opening</small>`;
            statusDiv.className = 'status-badge invalid';
        } else if(sale === 0) {
            saleDiv.innerHTML = `<span class="sale-zero"><i class="fas fa-minus-circle"></i> ${sale.toFixed(2)} L</span>
                                 <br><small>No sale recorded</small>`;
            statusDiv.innerHTML = `<i class="fas fa-check-circle"></i> Zero Sale
                                   <br><small>No fuel sold</small>`;
            statusDiv.className = 'status-badge valid';
        } else {
            saleDiv.innerHTML = `<span class="sale-positive"><i class="fas fa-check-circle"></i> ${sale.toFixed(2)} L</span>
                                 <br><small class="text-success">Sale calculated</small>`;
            statusDiv.innerHTML = `<i class="fas fa-check-circle"></i> Valid
                                   <br><small>${sale.toFixed(2)} L sold</small>`;
            statusDiv.className = 'status-badge valid';
        }
    } else {
        saleDiv.innerHTML = `<span class="sale-placeholder">—</span>`;
        statusDiv.innerHTML = `<i class="fas fa-clock"></i> Waiting
                               <br><small>Enter closing reading</small>`;
        statusDiv.className = 'status-badge waiting';
    }
}

// Add event listeners to all inputs
document.querySelectorAll('.opening-reading, .closing-reading').forEach(input => {
    input.addEventListener('input', function() {
        calculateSale(this);
    });
    input.addEventListener('change', function() {
        calculateSale(this);
    });
});

// Reset form function - only clears closing readings
function resetForm() {
    if(confirm('Are you sure you want to reset all closing readings?')) {
        document.querySelectorAll('.closing-reading').forEach(input => {
            input.value = '';
        });
        document.querySelectorAll('.sale-result').forEach(div => {
            div.innerHTML = '<span class="sale-placeholder">—</span>';
        });
        document.querySelectorAll('.status-badge').forEach(badge => {
            badge.innerHTML = '<i class="fas fa-clock"></i> Waiting<br><small>Enter closing reading</small>';
            badge.className = 'status-badge waiting';
        });
    }
}

// Auto hide alerts
document.querySelectorAll('.alert-custom').forEach(alert => {
    setTimeout(() => {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
});

// Initialize calculations for existing values
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.closing-reading').forEach(input => {
        if(input.value !== '') {
            calculateSale(input);
        }
    });
});
</script>

<?php include('../includes/ft.php'); ?>