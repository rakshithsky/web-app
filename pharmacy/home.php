<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

require 'db_connection.php'; // Include your DB connection

// Fetch is_logged_in status
$sql = "SELECT is_logged_in FROM admin_credentials WHERE username = 'admin'"; // Adjust the username as needed
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    if ($row['is_logged_in'] != 1) {
        // Admin is not logged in
        header('Location: index.php');
        exit();
    }
} else {
    // Admin table empty or query failed
    header('Location: index.php');
    exit();
}

// Fetch total sales
$salesResult = $conn->query("SELECT SUM(total_amount) AS total_sales FROM invoices WHERE DATE(invoice_date) = CURDATE()");
$salesRow = $salesResult->fetch_assoc();
$totalSales = $salesRow['total_sales'] ?? 0;

// Fetch total purchases
$purchaseResult = $conn->query("SELECT SUM(total_amount) AS total_purchase FROM purchases WHERE DATE(purchase_date) = CURDATE()");
$purchaseRow = $purchaseResult->fetch_assoc();
$totalPurchase = $purchaseRow['total_purchase'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pharmacy Admin Dashboard</title>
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
        
        /* Dashboard Cards */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: block;
            color: inherit;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(42, 127, 98, 0.1);
            border-radius: 50%;
            color: var(--primary-color);
            font-size: 24px;
        }
        
        .card-title {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .card-value {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* Reports Section */
        .reports-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--primary-color);
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 10px;
        }
        
        .report-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .report-item:last-child {
            border-bottom: none;
        }
        
        .report-label {
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .report-value {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }
        
        .action-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-align: center;
            border-left: 4px solid var(--accent-color);
            text-decoration: none;
            display: block;
            color: inherit;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .action-icon {
            font-size: 28px;
            margin-bottom: 15px;
            color: var(--accent-color);
        }
        
        .action-title {
            font-size: 16px;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        hr.divider {
            border: none;
            height: 1px;
            background-color: #eee;
            margin: 30px 0;
        }
        
        /* Remove default link styling */
        a {
            text-decoration: none;
            color: inherit;
        }
    </style>
</head>

<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
    </div>
    
    <div class="dashboard-grid">
        <a href="manage_customer.php" class="card">
            <div class="card-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="card-title">Total Customers</div>
            <div class="card-value"><?php 
                $customerCount = $conn->query("SELECT COUNT(*) AS count FROM customer")->fetch_assoc()['count'];
                echo $customerCount;
            ?></div>
        </a>
        
        <a href="manage_supplier.php" class="card">
            <div class="card-icon">
                <i class="fas fa-truck"></i>
            </div>
            <div class="card-title">Total Suppliers</div>
            <div class="card-value"><?php 
                $supplierCount = $conn->query("SELECT COUNT(*) AS count FROM suppliers")->fetch_assoc()['count'];
                echo $supplierCount;
            ?></div>
        </a>
        
        <a href="manage_medicine.php" class="card">
            <div class="card-icon">
                <i class="fas fa-pills"></i>
            </div>
            <div class="card-title">Total Medicines</div>
            <div class="card-value"><?php 
                $medicineCount = $conn->query("SELECT COUNT(*) AS count FROM medicines")->fetch_assoc()['count'];
                echo $medicineCount;
            ?></div>
        </a>
        
        <a href="manage_invoice.php" class="card">
            <div class="card-icon">
                <i class="fas fa-file-invoice"></i>
            </div>
            <div class="card-title">Total Invoices</div>
            <div class="card-value"><?php 
                $invoiceCount = $conn->query("SELECT COUNT(*) AS count FROM invoices")->fetch_assoc()['count'];
                echo $invoiceCount;
            ?></div>
        </a>
        
        <a href="manage_stock.php?filter=expired" class="card">
            <div class="card-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="card-title">Expired Medicines</div>
            <div class="card-value"><?php 
                $expiredCount = $conn->query("SELECT COUNT(*) AS count FROM medicines_stock WHERE expiry_date < CURDATE()")->fetch_assoc()['count'];
                echo $expiredCount;
            ?></div>
        </a>
        
        <a href="manage_stock.php?filter=out_of_stock" class="card">
            <div class="card-icon">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="card-title">Out of Stock</div>
            <div class="card-value"><?php 
                $outOfStockCount = $conn->query("SELECT COUNT(*) AS count FROM medicines_stock WHERE quantity <= 0")->fetch_assoc()['count'];
                echo $outOfStockCount;
            ?></div>
        </a>
    </div>
    
    <div class="reports-section">
        <h2 class="section-title"><i class="fas fa-chart-line"></i> Today's Financial Report</h2>
        
        <div class="report-item">
            <span class="report-label">Total Sales Amount</span>
            <span class="report-value">₹<?php echo number_format($totalSales, 2); ?></span>
        </div>
        
        <div class="report-item">
            <span class="report-label">Total Purchase Amount</span>
            <span class="report-value">₹<?php echo number_format($totalPurchase, 2); ?></span>
        </div>
        
        <div class="report-item">
            <span class="report-label">Net Profit (Estimate)</span>
            <span class="report-value">₹<?php 
                $netProfit = $totalSales - $totalPurchase;
                echo number_format(max($netProfit, 0), 2); 
            ?></span>
        </div>
    </div>
    
    <h2 class="section-title"><i class="fas fa-bolt"></i> Quick Actions</h2>
    
    <div class="quick-actions">
        <a href="new_invoice.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="action-title">Create New Invoice</div>
        </a>
        
        <a href="add_customer.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="action-title">Add New Customer</div>
        </a>
        
        <a href="add_medicine.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-pills"></i>
            </div>
            <div class="action-title">Add New Medicine</div>
        </a>
        
        <a href="add_purchase.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="action-title">Add New Purchase</div>
        </a>
        
        <a href="sales_report.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-chart-bar"></i>
            </div>
            <div class="action-title">Sales Report</div>
        </a>
        
        <a href="purchase_report.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="action-title">Purchase Report</div>
        </a>
    </div>
</div>

</body>
</html>