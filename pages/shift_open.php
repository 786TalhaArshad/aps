<?php
// Check if session is already active before starting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

include('../includes/db.php');

$success_message = "";
$error_message = "";

// Open Shift
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['open_shift'])) {
    $shift_name = mysqli_real_escape_string($conn, $_POST['shift_name']);
    $manual_date = !empty($_POST['manual_date']) ? mysqli_real_escape_string($conn, $_POST['manual_date']) : date('Y-m-d');
    $date_time = $manual_date;
    
    // Only one shift can be open at a time
    $check_sql = "SELECT id FROM shift_entries WHERE status='OPEN'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if(mysqli_num_rows($check_result) > 0) {
        $error_message = "A shift is already OPEN! Please close it first.";
    } else {
        $sql = "INSERT INTO shift_entries (shift_name, date_time, status) VALUES ('$shift_name', '$date_time', 'OPEN')";
        if(mysqli_query($conn, $sql)) {
            $success_message = "Shift opened successfully!";
        } else {
            $error_message = "Error: " . mysqli_error($conn);
        }
    }
}

// Get ALL shifts (both OPEN and CLOSED)
$all_shifts_sql = "SELECT * FROM shift_entries ORDER BY id DESC";
$all_shifts_result = mysqli_query($conn, $all_shifts_sql);

// Get statistics
$total_shifts = mysqli_num_rows($all_shifts_result);
$open_shifts_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM shift_entries WHERE status='OPEN'"));
$closed_shifts_count = $total_shifts - $open_shifts_count;

// Get latest dip readings for all tanks
$dip_readings_sql = "SELECT d1.*, t.tank_name, f.name as fuel_name
                     FROM tank_dips d1
                     INNER JOIN (
                         SELECT tank_id, MAX(id) as max_id
                         FROM tank_dips
                         GROUP BY tank_id
                     ) d2 ON d1.id = d2.max_id
                     LEFT JOIN tanks t ON d1.tank_id = t.id
                     LEFT JOIN fuel_types f ON t.fuel_type_id = f.id
                     ORDER BY t.tank_name";
$dip_readings_result = mysqli_query($conn, $dip_readings_sql);
$has_dip_readings = mysqli_num_rows($dip_readings_result) > 0;
?>

<?php include('../includes/log.php'); ?>
<?php include('../includes/sd.php'); ?>

<div class="shift-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h2><i class="fas fa-door-open"></i> Shift Management</h2>
            <p>Open new shifts and manage shift records</p>
        </div>
        <div class="header-right">
            <div class="stats-badge">
                <i class="fas fa-chart-line"></i>
                <span><?php echo $open_shifts_count; ?> Active | <?php echo $closed_shifts_count; ?> Closed</span>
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
        <!-- Open Shift Form -->
        <div class="form-card">
            <div class="form-card-header">
                <i class="fas fa-plus-circle"></i>
                <h4>Open New Shift</h4>
            </div>
            <div class="form-card-body">
                <!-- Latest Dip Readings -->
                <?php if($has_dip_readings): ?>
                <div class="dip-summary">
                    <h5 class="dip-summary-title"><i class="fas fa-tape"></i> Latest Dip Readings</h5>
                    <table class="dip-table">
                        <thead>
                            <tr>
                                <th>Tank</th>
                                <th>Fuel</th>
                                <th>Dip (m)</th>
                                <th>Volume (L)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($dip_readings_result, 0);
                            while($dip = mysqli_fetch_assoc($dip_readings_result)): 
                            ?>
                            <tr>
                                <td><?php echo $dip['tank_name']; ?></td>
                                <td><?php echo $dip['fuel_name']; ?></td>
                                <td><?php echo number_format($dip['dip_meter'], 3); ?></td>
                                <td><?php echo number_format($dip['converted_liters'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="input-group-custom">
                        <label>
                            <i class="fas fa-calendar-alt"></i>
                            Shift Date
                            <span class="required">*</span>
                        </label>
                        <input type="date" name="manual_date" class="form-control-modern" required value="<?php echo date('Y-m-d'); ?>">
                        <small class="input-help">Business date for this shift (can be backdated)</small>
                    </div>
                    <div class="input-group-custom">
                        <label>
                            <i class="fas fa-clock"></i> 
                            Shift Timing 
                            <span class="required">*</span>
                        </label>
                        <input type="text" class="form-control-modern" value="24 Hours Shift (09:00 AM - Next Day 09:00 AM)" readonly>
                        <input type="hidden" name="shift_name" value="24 Hours Shift">
                        <small class="input-help">Shift runs from 09:00 AM to next day 09:00 AM</small>
                    </div>
                    <button type="submit" name="open_shift" class="btn-submit">
                        <i class="fas fa-door-open"></i> Open Shift
                    </button>
                </form>
            </div>
        </div>
        
        <!-- All Shifts List -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="header-info">
                    <i class="fas fa-list"></i>
                    <h4>All Shifts</h4>
                </div>
                <div class="table-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="tableSearch" placeholder="Search shift..." class="search-input">
                </div>
            </div>
            <div class="table-card-body">
                <div class="table-responsive">
                    <table class="modern-table" id="shiftsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Shift Name</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($all_shifts_result) > 0): ?>
                                <?php 
                                mysqli_data_seek($all_shifts_result, 0);
                                while($row = mysqli_fetch_assoc($all_shifts_result)): 
                                    $opened_time = strtotime($row['date_time']);
                                    $current_time = time();
                                    $duration_seconds = $current_time - $opened_time;
                                    $duration_hours = floor($duration_seconds / 3600);
                                    $duration_minutes = floor(($duration_seconds % 3600) / 60);
                                    $duration_text = ($row['status'] == 'OPEN') ? $duration_hours . "h " . $duration_minutes . "m" : "Closed";
                                    
                                    // Set icon based on shift name
                                    $shift_icon = 'fa-sun';
                                    $shift_color = '#f39c12';
                                ?>
                                <tr data-shift-id="<?php echo $row['id']; ?>">
                                    <td data-label="ID"><?php echo $row['id']; ?></td>
                                    <td data-label="Shift Name">
                                        <div class="shift-name-cell">
                                            <i class="fas <?php echo $shift_icon; ?>" style="color: <?php echo $shift_color; ?>"></i>
                                            <strong><?php echo $row['shift_name']; ?> Shift</strong>
                                        </div>
                                    </div>
                                    <td data-label="Date">
                                        <div class="date-cell">
                                            <i class="fas fa-calendar-alt"></i>
                                            <?php echo date('d-m-Y', strtotime($row['date_time'])); ?>
                                        </div>
                                    </div>
                                    <td data-label="Status">
                                        <?php if($row['status'] == 'OPEN'): ?>
                                            <span class="status-badge status-open">
                                                <i class="fas fa-circle"></i>
                                                OPEN
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-closed">
                                                <i class="fas fa-check-circle"></i>
                                                CLOSED
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <td data-label="Duration">
                                        <div class="duration-cell">
                                            <i class="fas fa-hourglass-half"></i>
                                            <strong><?php echo $duration_text; ?></strong>
                                        </div>
                                    </div>
                                    <td data-label="Actions">
                                        <div class="action-buttons">
                                            <?php if($row['status'] == 'OPEN'): ?>
                                                <a href="shift_close.php?shift_id=<?php echo $row['id']; ?>" 
                                                   class="btn-action btn-close" title="Close Shift">
                                                    <i class="fas fa-door-closed"></i>
                                                    Close
                                                </a>
                                            <?php else: ?>
                                                <a href="shift_reopen.php?shift_id=<?php echo $row['id']; ?>" 
                                                   class="btn-action btn-reopen" title="View & Edit Shift"
                                                   onclick="return confirm('Open this closed shift for editing?');">
                                                    <i class="fas fa-door-open"></i>
                                                    Reopen
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                 </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                 <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="fas fa-door-open"></i>
                                        <p>No shifts found</p>
                                        <small>Click "Open New Shift" to start a shift</small>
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
/* Shift Management Styles - Page Specific Only */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f5f7fb;
    overflow-x: hidden;
}

h1, h2, h3, h4, h5, h6,
.page-header h2,
.stat-info h3,
.form-card-header h4,
.header-info h4,
.modern-table th {
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
}

/* Main Content */
.main-content {
    margin-left: 280px;
    padding: 15px 20px;
    transition: all 0.3s;
    background: #f5f7fb;
}

.shift-container {
    max-width: 100%;
    width: 100%;
    margin: 0;
    padding: 0;
}

/* Page Header */
.page-header {
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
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
    font-size: 22px;
    margin-bottom: 4px;
}

.page-header p {
    font-size: 12px;
    opacity: 0.92;
}

.stats-badge {
    background: rgba(255,255,255,0.2);
    padding: 6px 20px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 12px;
}

/* Alerts */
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

/* Content Grid */
.content-grid {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 20px;
    width: 100%;
}

/* Form Card */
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

.required {
    color: #dc3545;
}

.form-control-modern {
    width: 100%;
    padding: 9px 12px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 500;
    background: #fefefe;
    transition: all 0.3s;
}

.form-control-modern:focus {
    border-color: #A04657;
    outline: none;
    background: #fff;
}

.input-help {
    display: block;
    font-size: 10px;
    color: #94a3b8;
    margin-top: 4px;
}

/* Dip Summary inside Form */
.dip-summary {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 16px;
}

.dip-summary-title {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.dip-summary-title i {
    color: #A04657;
}

.dip-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
}

.dip-table th {
    padding: 6px 8px;
    background: #eef2f6;
    font-weight: 700;
    color: #475569;
    font-size: 10px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.dip-table td {
    padding: 5px 8px;
    border-bottom: 1px solid #f0f4f9;
    font-size: 11px;
    font-weight: 500;
    color: #1e293b;
}

.dip-table tr:last-child td {
    border-bottom: none;
}

.btn-submit {
    width: 100%;
    padding: 10px;
    background: linear-gradient(135deg, #A04657 0%, #6b2a36 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(160,70,87,0.3);
}

/* Table Card */
.table-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef2f6;
    overflow: hidden;
    width: 100%;
}

.table-card-header {
    padding: 12px 20px;
    border-bottom: 1px solid #eef2f6;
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
    color: #A04657;
}

.header-info h4 {
    margin: 0;
    font-size: 15px;
}

.table-search {
    position: relative;
}

.table-search i {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 11px;
}

.search-input {
    padding: 7px 12px 7px 32px;
    border: 2px solid #e2e8f0;
    border-radius: 30px;
    width: 200px;
    font-size: 12px;
}

.search-input:focus {
    border-color: #A04657;
    outline: none;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}

/* Modern Table */
.modern-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    min-width: 650px;
}

.modern-table th {
    padding: 10px 12px;
    background: #f8fafc;
    font-weight: 700;
    color: #475569;
    font-size: 11px;
    border-bottom: 2px solid #eef2f6;
    text-align: left;
}

.modern-table td {
    padding: 9px 12px;
    border-bottom: 1px solid #f0f4f9;
    font-size: 12px;
    font-weight: 500;
    color: #1e293b;
    vertical-align: middle;
}

.modern-table tr:hover td {
    background: #fefaf8;
}

.shift-name-cell {
    display: flex;
    align-items: center;
    gap: 6px;
}

.shift-name-cell i {
    font-size: 14px;
}

.date-cell {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
}

.date-cell i {
    color: #94a3b8;
    font-size: 10px;
}

.duration-cell {
    display: flex;
    align-items: center;
    gap: 6px;
}

.duration-cell i {
    color: #A04657;
    font-size: 13px;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 600;
}

.status-open {
    background: #e8f5e9;
    color: #28a745;
}

.status-open i {
    font-size: 8px;
}

.status-closed {
    background: #ffebee;
    color: #dc3545;
}

.status-closed i {
    font-size: 10px;
}

.action-buttons {
    display: flex;
    gap: 6px;
}

.btn-action {
    padding: 5px 12px;
    border-radius: 30px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-close {
    background: #fff3e0;
    color: #f39c12;
}

.btn-close:hover {
    background: #f39c12;
    color: #fff;
    transform: scale(1.03);
}

.btn-reopen {
    background: #e8f5e9;
    color: #28a745;
}

.btn-reopen:hover {
    background: #28a745;
    color: #fff;
    transform: scale(1.03);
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
    margin-bottom: 4px;
}

.empty-state small {
    font-size: 11px;
    color: #94a3b8;
}

/* Responsive */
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
    .main-content {
        padding: 10px 12px;
    }
    .page-header {
        flex-direction: column;
        text-align: center;
        padding: 14px 18px;
    }
    .page-header h2 {
        font-size: 18px;
    }
    .table-card-header {
        flex-direction: column;
        align-items: stretch;
    }
    .search-input {
        width: 100%;
    }
    .action-buttons {
        justify-content: center;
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
        left: 10px;
        width: 40%;
        text-align: left;
        font-weight: 700;
        font-size: 10px;
        color: #A04657;
    }
    .modern-table tr {
        display: block;
        margin-bottom: 10px;
        border: 1px solid #eef2f6;
        border-radius: 10px;
        overflow: hidden;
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
// Table search functionality
document.getElementById('tableSearch')?.addEventListener('keyup', function() {
    let searchValue = this.value.toLowerCase().trim();
    let rows = document.querySelectorAll('#shiftsTable tbody tr');
    
    rows.forEach(row => {
        if (row.querySelector('.empty-state')) {
            return;
        }
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchValue) ? '' : 'none';
    });
});

// Auto-hide alerts after 5 seconds
document.querySelectorAll('.alert-custom').forEach(alert => {
    setTimeout(() => {
        if (alert) alert.style.opacity = '0';
        setTimeout(() => {
            if (alert) alert.remove();
        }, 300);
    }, 5000);
});
</script>

<?php include('../includes/ft.php'); ?>