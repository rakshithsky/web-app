<?php
session_start();
include('db_connection.php');

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM purchases WHERE VOUCHER_NUMBER = '$delete_id'");
    $_SESSION['success_message'] = "Purchase deleted successfully";
    header("Location: manage_purchase.php");
    exit();
}

// Handle update action
if (isset($_POST['update_id'])) {
    $update_id = $_POST['update_id'];
    $supplier_name = mysqli_real_escape_string($conn, $_POST['supplier_name']);
    $invoice_number = mysqli_real_escape_string($conn, $_POST['invoice_number']);
    $purchase_date = mysqli_real_escape_string($conn, $_POST['purchase_date']);
    $total_amount = mysqli_real_escape_string($conn, $_POST['total_amount']);
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);
    
    // Update query
    $update_query = "UPDATE purchases SET 
                    SUPPLIER_NAME = '$supplier_name',
                    INVOICE_NUMBER = '$invoice_number',
                    PURCHASE_DATE = '$purchase_date',
                    TOTAL_AMOUNT = '$total_amount',
                    PAYMENT_STATUS = '$payment_status'
                    WHERE VOUCHER_NUMBER = '$update_id'";
    
    if(mysqli_query($conn, $update_query)) {
        $_SESSION['success_message'] = "Purchase updated successfully";
    } else {
        $_SESSION['error_message'] = "Error updating record: " . mysqli_error($conn);
    }
    header("Location: manage_purchase.php");
    exit();
}

// Search functionality
$search = '';
$where = '';
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "WHERE (VOUCHER_NUMBER LIKE '%$search%' OR SUPPLIER_NAME LIKE '%$search%' OR INVOICE_NUMBER LIKE '%$search%' OR PURCHASE_DATE LIKE '%$search%')";
}

// Payment status filter
$payment_status_filter = '';
if (isset($_GET['payment_status']) && in_array($_GET['payment_status'], ['paid', 'due'])) {
    $payment_status = mysqli_real_escape_string($conn, $_GET['payment_status']);
    if ($where) {
        $payment_status_filter = " AND PAYMENT_STATUS = '$payment_status'";
    } else {
        $payment_status_filter = "WHERE PAYMENT_STATUS = '$payment_status'";
    }
}

// Fetch purchases
$query = "SELECT * FROM purchases 
          $where $payment_status_filter
          ORDER BY PURCHASE_DATE DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Purchases - Pharmacy Dashboard</title>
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
        
        /* Search Bar */
        .search-bar {
            display: flex;
            margin-bottom: 20px;
        }
        
        .search-bar input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px 0 0 6px;
            font-family: 'Poppins', sans-serif;
        }
        
        .search-bar button {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
        }
        
        /* Filter Bar */
        .filter-bar {
            display: flex;
            margin-bottom: 20px;
            gap: 10px;
        }
        
        .filter-bar select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
        }
        
        /* Purchase Table */
        .purchase-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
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
        
        /* Action Buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            margin: 0 3px;
            transition: all 0.2s;
        }
        
        .edit-btn {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .save-btn {
            background-color: var(--success-color);
            color: white;
        }
        
        .delete-btn {
            background-color: var(--danger-color);
            color: white;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
        }
        
        /* Form Elements */
        input[type="text"], input[type="date"], input[type="number"], select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Poppins', sans-serif;
            width: 100%;
        }
        
        .btn-back {
            padding: 8px 16px;
            background-color: #236a52;
            border: 1px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: #e0e0e0;
            font-size: 14px;
            margin-top: 20px;
            display: inline-block;
        }
        
        .btn-back:hover {
            background-color: #1a5c46;
        }
        
        /* Status Badges */
        .status-paid {
            background-color: var(--success-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .status-due {
            background-color: var(--warning-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 300px;
        }
        
        .alert-danger {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
        
        /* Edit Mode Styles */
        .edit-mode {
            display: none;
        }
        
        .editing .view-mode {
            display: none;
        }
        
        .editing .edit-mode {
            display: block;
        }
        
        .editing .edit-btn {
            display: none;
        }
        
        .editing .save-btn {
            display: inline-flex;
        }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>
<div class="main-content">
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error_message'] ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success_message'] ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <div class="header">
        <h1><i class="fas fa-shopping-cart"></i> Manage Purchases</h1>
    </div>
    
    <!-- Search Bar -->
    <div class="search-bar">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search by Voucher No, Supplier, Invoice No or Date" value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
            <?php if ($search): ?>
                <a href="manage_purchase.php" style="margin-left: 10px; color: var(--danger-color); text-decoration: none;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="">
            <select name="payment_status" onchange="this.form.submit()">
                <option value="">All Payment Status</option>
                <option value="paid" <?= (isset($_GET['payment_status']) && $_GET['payment_status'] == 'paid') ? 'selected' : '' ?>>Paid</option>
                <option value="due" <?= (isset($_GET['payment_status']) && $_GET['payment_status'] == 'due') ? 'selected' : '' ?>>Due</option>
            </select>

            <?php if (isset($_GET['search'])) { ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search']) ?>">
            <?php } ?>
        </form>
    </div>
    
    <!-- Purchases Table -->
    <table class="purchase-table">
        <thead>
            <tr>
                <th>Voucher No</th>
                <th>Supplier</th>
                <th>Invoice No</th>
                <th>Purchase Date</th>
                <th>Total Amount</th>
                <th>Payment Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($purchase = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $purchase['VOUCHER_NUMBER'] ?></td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($purchase['SUPPLIER_NAME']) ?></span>
                        <input type="text" name="supplier_name" value="<?= htmlspecialchars($purchase['SUPPLIER_NAME']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= $purchase['INVOICE_NUMBER'] ?></span>
                        <input type="text" name="invoice_number" value="<?= $purchase['INVOICE_NUMBER'] ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= date('d M Y', strtotime($purchase['PURCHASE_DATE'])) ?></span>
                        <input type="date" name="purchase_date" value="<?= $purchase['PURCHASE_DATE'] ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode">₹<?= number_format($purchase['TOTAL_AMOUNT'], 2) ?></span>
                        <input type="number" step="0.01" name="total_amount" value="<?= $purchase['TOTAL_AMOUNT'] ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode">
                            <?php if ($purchase['PAYMENT_STATUS'] == 'paid'): ?>
                                <span class="status-paid">Paid</span>
                            <?php else: ?>
                                <span class="status-due">Due</span>
                            <?php endif; ?>
                        </span>
                        <select name="payment_status" class="edit-mode">
                            <option value="paid" <?= $purchase['PAYMENT_STATUS'] == 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="due" <?= $purchase['PAYMENT_STATUS'] == 'due' ? 'selected' : '' ?>>Due</option>
                        </select>
                    </td>
                    <td>
                        <form method="POST" action="" class="edit-form">
                            <input type="hidden" name="update_id" value="<?= $purchase['VOUCHER_NUMBER'] ?>">
                            
                            <button type="button" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="submit" class="action-btn save-btn" style="display: none;">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                        <form method="GET" action="" class="delete-form" style="display: inline;">
                            <input type="hidden" name="delete_id" value="<?= $purchase['VOUCHER_NUMBER'] ?>">
                            <button type="button" class="action-btn delete-btn" onclick="confirmDelete(this)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <a href="home.php" class="btn-back">Go Back</a>
</div>

<script>
// Toggle edit mode function
function toggleEditMode(button) {
    const row = button.closest('tr');
    row.classList.toggle('editing');
    
    // Toggle button visibility
    const editBtn = row.querySelector('.edit-btn');
    const saveBtn = row.querySelector('.save-btn');
    editBtn.style.display = editBtn.style.display === 'none' ? 'inline-flex' : 'none';
    saveBtn.style.display = saveBtn.style.display === 'none' ? 'inline-flex' : 'none';
}

// Handle form submission
document.querySelectorAll('.edit-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const row = this.closest('tr');
        const formData = new FormData(this);
        
        // Add all editable fields to the form data
        formData.append('supplier_name', row.querySelector('input[name="supplier_name"]').value);
        formData.append('invoice_number', row.querySelector('input[name="invoice_number"]').value);
        formData.append('purchase_date', row.querySelector('input[name="purchase_date"]').value);
        formData.append('total_amount', row.querySelector('input[name="total_amount"]').value);
        formData.append('payment_status', row.querySelector('select[name="payment_status"]').value);
        
        // Submit the form via AJAX
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.redirected) {
                window.location.href = response.url;
            }
        })
        .catch(error => console.error('Error:', error));
    });
});

// Add click event to all edit buttons
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        toggleEditMode(this);
    });
});

// Confirm delete function
function confirmDelete(button) {
    if (confirm('Are you sure you want to delete this purchase?')) {
        const form = button.closest('.delete-form');
        form.submit();
    }
}

// Auto-hide alerts after 5 seconds
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.display = 'none';
    });
}, 5000);
</script>

</body>
</html>