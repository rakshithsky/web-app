<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

require 'db_connection.php';

// Check if admin is logged in
$sql = "SELECT is_logged_in FROM admin_credentials WHERE username = 'admin'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    if ($row['is_logged_in'] != 1) {
        header('Location: index.php');
        exit();
    }
} else {
    header('Location: index.php');
    exit();
}

// Initialize variables
$date_filter_applied = false;
$start_date = '';
$end_date = '';

// Process date filters if submitted
if (isset($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
    $date_filter_applied = true;
    
    // Validate dates
    if ($start_date > $end_date) {
        $_SESSION['error_message'] = "End date must be after start date";
        $date_filter_applied = false;
        $start_date = '';
        $end_date = '';
    }
}

// Calculate total purchases based on whether date filter is applied
if ($date_filter_applied) {
    // Filtered total
    $total_purchase_query = "SELECT SUM(total_amount) AS total_purchase FROM purchases 
                            WHERE purchase_date BETWEEN '$start_date' AND '$end_date'";
    $filter_label = "Total Purchases from ".date('d M Y', strtotime($start_date))." to ".date('d M Y', strtotime($end_date));
} else {
    // Overall total
    $total_purchase_query = "SELECT SUM(total_amount) AS total_purchase FROM purchases";
    $filter_label = "Total Purchases (All Time)";
}

$total_purchase_result = $conn->query($total_purchase_query);
$total_purchase_row = $total_purchase_result->fetch_assoc();
$total_purchase = $total_purchase_row['total_purchase'] ?? 0;

// Fetch purchase data based on whether date filter is applied
if ($date_filter_applied) {
    $query = "SELECT p.*, s.NAME AS supplier_name 
              FROM purchases p
              LEFT JOIN suppliers s ON p.supplier_name = s.ID
              WHERE p.purchase_date BETWEEN '$start_date' AND '$end_date'
              ORDER BY p.purchase_date DESC";
} else {
    $query = "SELECT p.*, s.NAME AS supplier_name 
              FROM purchases p
              LEFT JOIN suppliers s ON p.supplier_name = s.ID
              ORDER BY p.purchase_date DESC";
}

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Report - Pharmacy Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a7f62;
            --secondary-color: #3bb78f;
            --accent-color: #f9a825;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --success-color: #28a745;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background-color: #f5f7fa;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .header h1 {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 28px;
            display: flex;
            align-items: center;
        }
        
        .header h1 i {
            margin-right: 15px;
            color: var(--accent-color);
        }
        
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-label {
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .filter-input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
        }
        
        .filter-button {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            align-self: flex-end;
        }
        
        .filter-button:hover {
            background-color: #236a52;
        }
        
        .purchase-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .purchase-table th {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 500;
        }
        
        .purchase-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .purchase-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .total-purchase {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            text-align: right;
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .action-button {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .action-button:hover {
            background-color: #236a52;
        }
        
        .print-button {
            background-color: var(--accent-color);
        }
        
        .print-button:hover {
            background-color: #e69500;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            background-color: #f2dede;
            border-color: #ebccd1;
            color: #a94442;
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 300px;
        }
        
        /* Print-specific styles */
        @media print {
            body * {
                visibility: hidden;
            }
            
            .print-content, .print-content * {
                visibility: visible;
            }
            
            .print-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 20px;
            }
            
            .no-print {
                display: none !important;
            }
            
            .pharmacy-header {
                text-align: center;
                margin-bottom: 20px;
            }
            
            .pharmacy-logo {
                width: 80px;
                height: 80px;
                margin-bottom: 10px;
            }
            
            .report-title {
                text-align: center;
                color: #2a7f62;
                margin-bottom: 10px;
            }
            
            .report-period {
                text-align: center;
                margin-bottom: 20px;
                font-size: 14px;
                color: #666;
            }
            
            .purchase-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .purchase-table th {
                background-color: #2a7f62 !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .purchase-table td, .purchase-table th {
                padding: 8px;
                border: 1px solid #ddd;
            }
            
            .print-total {
                text-align: right;
                margin-top: 20px;
                font-size: 16px;
                font-weight: bold;
            }
        }
        
        /* Hidden print content */
        #print-content {
            display: none;
        }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-shopping-cart"></i> Purchase Report</h1>
    </div>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert"><?= $_SESSION['error_message'] ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    <div class="action-buttons no-print">
        <a href="add_purchase.php" class="action-button">
            <i class="fas fa-plus"></i> Add New Purchase
        </a>
        <button onclick="printReport()" class="action-button print-button">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
    
    <div class="filter-section no-print">
        <form method="GET" action="purchase_report.php" class="filter-form">
            <div class="filter-group">
                <label for="start_date" class="filter-label">Start Date</label>
                <input type="date" name="start_date" id="start_date" class="filter-input" 
                       value="<?= htmlspecialchars($start_date) ?>">
            </div>
            
            <div class="filter-group">
                <label for="end_date" class="filter-label">End Date</label>
                <input type="date" name="end_date" id="end_date" class="filter-input" 
                       value="<?= htmlspecialchars($end_date) ?>">
            </div>
            
            <button type="submit" class="filter-button">
                <i class="fas fa-filter"></i> Filter
            </button>
            <?php if ($date_filter_applied): ?>
                <a href="purchase_report.php" class="action-button" style="background-color: var(--danger-color);">
                    <i class="fas fa-times"></i> Clear Filter
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="print-section">
        <table class="purchase-table">
            <thead>
                <tr>
                    <th>Voucher No.</th>
                    <th>Date</th>
                    <th>Invoice No.</th>
                    <th>Supplier</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['VOUCHER_NUMBER']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['PURCHASE_DATE'])) ?></td>
                            <td><?= htmlspecialchars($row['INVOICE_NUMBER']) ?></td>
                            <td><?= htmlspecialchars($row['SUPPLIER_NAME']) ?></td>
                            <td>₹<?= number_format($row['TOTAL_AMOUNT'], 2) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">
                            <?= $date_filter_applied ? 'No purchase records found for the selected period' : 'No purchase records found' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="total-purchase">
            <?= $filter_label ?>: ₹<?= number_format($total_purchase, 2) ?>
        </div>
    </div>
    
    <!-- Hidden print content -->
    <div id="print-content">
        <div class="pharmacy-header">
            <div class="logo-circle">
                <svg class="pharmacy-logo" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="150" cy="150" r="140" fill="#2a7f62" />
                    <rect x="130" y="80" width="40" height="140" rx="5" fill="#fff" />
                    <rect x="80" y="130" width="140" height="40" rx="5" fill="#fff" />
                    <path d="M50 170 Q100 126 120 160 Q140 200 160 140 Q180 80 200 160 Q220 240 240 150" 
                          stroke="#f9a825" stroke-width="8" fill="none" stroke-linecap="round" />
                </svg>
            </div>
            <h2 class="report-title">PharmaCare</h2>
            <div class="report-period">
                <?php if ($date_filter_applied): ?>
                    Purchase Report from <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?>
                <?php else: ?>
                    Purchase Report (All Records)
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        // Ensure end date is not before start date
        startDateInput.addEventListener('change', function() {
            if (endDateInput.value && this.value > endDateInput.value) {
                endDateInput.value = this.value;
            }
        });
        
        endDateInput.addEventListener('change', function() {
            if (startDateInput.value && this.value < startDateInput.value) {
                startDateInput.value = this.value;
            }
        });
    });
    
    function printReport() {
        const printContent = document.getElementById('print-content').innerHTML;
        const tableContent = document.querySelector('.print-section').innerHTML;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Purchase Report - PharmaCare</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .pharmacy-header { text-align: center; margin-bottom: 20px; }
                    .pharmacy-logo { width: 80px; height: 80px; margin-bottom: 10px; }
                    .report-title { text-align: center; color: #2a7f62; margin-bottom: 10px; }
                    .report-period { text-align: center; margin-bottom: 20px; font-size: 14px; color: #666; }
                    .purchase-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    .purchase-table th { background-color: #2a7f62; color: white; padding: 8px; text-align: left; }
                    .purchase-table td { padding: 8px; border: 1px solid #ddd; }
                    .print-total { text-align: right; margin-top: 20px; font-size: 16px; font-weight: bold; }
                    @page { size: auto; margin: 10mm; }
                </style>
            </head>
            <body>
                ${printContent}
                ${tableContent.replace(/<div class="total-purchase">[\s\S]*?<\/div>/, '')}
                <div class="print-total">
                    ${document.querySelector('.total-purchase').textContent}
                </div>
            </body>
            </html>
        `);
        
        printWindow.document.close();
        
        // Wait for content to load before printing
        setTimeout(() => {
            printWindow.print();
        }, 500);
    }
</script>

</body>
</html>