<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database connection
include('db_connection.php');

// Initialize variables
$errors = [];
$success = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $supplier_name = mysqli_real_escape_string($conn, $_POST['supplier_name'] ?? '');
    $invoice_number = mysqli_real_escape_string($conn, $_POST['invoice_number'] ?? '');
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status'] ?? '');
    $purchase_date = mysqli_real_escape_string($conn, $_POST['purchase_date'] ?? date('Y-m-d'));
    
    // Validate required fields
    if (empty($supplier_name)) {
        $errors[] = "Supplier name is required";
    } else {
        // Check if supplier exists
        $supplier_check = "SELECT ID FROM suppliers WHERE NAME = '$supplier_name' LIMIT 1";
        $result = mysqli_query($conn, $supplier_check);
        if (mysqli_num_rows($result) == 0) {
            $errors[] = "Supplier not found! <a href='add_supplier.php'>Click here to add new supplier.</a>";
        } else {
            $supplier_row = mysqli_fetch_assoc($result);
            $supplier_id = $supplier_row['ID'];
        }
    }
    
    if (empty($invoice_number)) {
        $errors[] = "Invoice number is required";
    }
    
    if (empty($payment_status)) {
        $errors[] = "Payment status is required";
    }
    
    if (empty($_POST['medicine_name']) || !is_array($_POST['medicine_name'])) {
        $errors[] = "At least one medicine is required";
    }
    
    // Validate medicine data and calculate grand total
    $grand_total = 0;
    $medicine_data = [];
    
    foreach ($_POST['medicine_name'] as $index => $med_name) {
        $med_name = mysqli_real_escape_string($conn, $med_name);
        $packing = mysqli_real_escape_string($conn, $_POST['packing'][$index] ?? '');
        $batch_id = mysqli_real_escape_string($conn, $_POST['batch_id'][$index] ?? '');
        $expiry = mysqli_real_escape_string($conn, $_POST['expiry'][$index] ?? '');
        $quantity = intval($_POST['quantity'][$index] ?? 0);
        $mrp = floatval($_POST['mrp'][$index] ?? 0);
        $rate = floatval($_POST['rate'][$index] ?? 0);
        $generic_name = mysqli_real_escape_string($conn, $_POST['generic_name'][$index] ?? '');
        
        // Validate medicine fields
        if (empty($med_name)) {
            $errors[] = "Medicine name cannot be empty in row " . ($index + 1);
            continue;
        }
        
        if (empty($packing)) {
            $errors[] = "Packing cannot be empty in row " . ($index + 1);
            continue;
        }
        
        if (empty($batch_id)) {
            $errors[] = "Batch ID cannot be empty in row " . ($index + 1);
            continue;
        }
        
        if (empty($expiry)) {
            $errors[] = "Expiry date cannot be empty in row " . ($index + 1);
            continue;
        }
        
        if ($quantity <= 0) {
            $errors[] = "Quantity must be greater than 0 in row " . ($index + 1);
            continue;
        }
        
        if ($mrp <= 0) {
            $errors[] = "MRP must be greater than 0 in row " . ($index + 1);
            continue;
        }
        
        if ($rate <= 0) {
            $errors[] = "Rate must be greater than 0 in row " . ($index + 1);
            continue;
        }
        
        if ($rate > $mrp) {
            $errors[] = "Rate cannot be greater than MRP in row " . ($index + 1);
            continue;
        }
        
        // Calculate amount
        $amount = $rate * $quantity;
        $grand_total += $amount;
        
        $medicine_data[] = [
            'name' => $med_name,
            'packing' => $packing,
            'batch_id' => $batch_id,
            'expiry' => $expiry,
            'quantity' => $quantity,
            'mrp' => $mrp,
            'rate' => $rate,
            'generic_name' => $generic_name,
            'amount' => $amount
        ];
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        
        try {
            // Insert purchase record (voucher_number will auto-increment)
            $purchase_query = "INSERT INTO purchases (
                SUPPLIER_NAME, INVOICE_NUMBER, VOUCHER_NUMBER,
                PURCHASE_DATE, TOTAL_AMOUNT, PAYMENT_STATUS
            ) VALUES (
                '$supplier_name', '$invoice_number', NULL,
                '$purchase_date', '$grand_total', '$payment_status'
            )";
            
            if (!mysqli_query($conn, $purchase_query)) {
                throw new Exception("Failed to save purchase: " . mysqli_error($conn));
            }
            
            $purchase_id = mysqli_insert_id($conn);
            
            // Process each medicine
            foreach ($medicine_data as $item) {
                // Check if medicine exists in medicines table
                $medicine_check = "SELECT ID FROM medicines WHERE NAME = '{$item['name']}' LIMIT 1";
                $medicine_result = mysqli_query($conn, $medicine_check);
                
                if (mysqli_num_rows($medicine_result) == 0) {
                    // Medicine doesn't exist, insert it first
                    if (empty($item['generic_name'])) {
                        throw new Exception("Generic name is required for new medicine: {$item['name']}");
                    }
                    
                    $insert_medicine = "INSERT INTO medicines (
                        NAME, PACKING, GENERIC_NAME, SUPPLIER_ID
                    ) VALUES (
                        '{$item['name']}', '{$item['packing']}', '{$item['generic_name']}', '$supplier_id'
                    )";
                    
                    if (!mysqli_query($conn, $insert_medicine)) {
                        throw new Exception("Failed to add new medicine: " . mysqli_error($conn));
                    }
                    
                    $medicine_id = mysqli_insert_id($conn);
                } else {
                    $medicine_row = mysqli_fetch_assoc($medicine_result);
                    $medicine_id = $medicine_row['ID'];
                }
                
                // Now handle the stock - check if batch exists
                $stock_check = "SELECT * FROM medicines_stock 
                               WHERE ID = '$medicine_id' AND BATCH_ID = '{$item['batch_id']}'";
                $stock_result = mysqli_query($conn, $stock_check);
                
                if (mysqli_num_rows($stock_result) > 0) {
                    // Update existing stock
                    $update_stock = "UPDATE medicines_stock 
                                   SET QUANTITY = QUANTITY + {$item['quantity']}, 
                                       EXPIRY_DATE = '{$item['expiry']}',
                                       MRP = '{$item['mrp']}',
                                       RATE = '{$item['rate']}'
                                   WHERE ID = '$medicine_id' AND BATCH_ID = '{$item['batch_id']}'";
                } else {
                    // Insert new stock
                    $update_stock = "INSERT INTO medicines_stock (
                        ID, NAME, BATCH_ID, EXPIRY_DATE, 
                        QUANTITY, MRP, RATE
                    ) VALUES (
                        '$medicine_id', '{$item['name']}', '{$item['batch_id']}', '{$item['expiry']}',
                        '{$item['quantity']}', '{$item['mrp']}', '{$item['rate']}'
                    )";
                }
                
                if (!mysqli_query($conn, $update_stock)) {
                    throw new Exception("Failed to update stock: " . mysqli_error($conn));
                }
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            $success = "Purchase added successfully with Voucher #$purchase_id!";
            
            // Clear form if success
            $_POST = [];
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Purchase - Pharmacy Dashboard</title>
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
        
        /* Sidebar Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background-color: #f5f7fa;
        }
        
        /* Keep all your other existing styles below */
        /* [All your form styles, table styles, etc.] */
        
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
        
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background-color: #f5f7fa;
            transition: margin-left 0.3s ease;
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
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        
        .user-name {
            font-weight: 500;
        }
        
        .user-role {
            font-size: 12px;
            color: #777;
        }
        
        /* Form Styles */
        .card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .card-header h3 {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 20px;
            display: flex;
            align-items: center;
        }
        
        .card-header h3 i {
            margin-right: 10px;
            color: var(--accent-color);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .form-col {
            flex: 1;
            padding: 0 10px;
            min-width: 200px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        input, select {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(59, 183, 143, 0.2);
            outline: none;
        }
        
        .readonly {
            background-color: #f9f9f9;
            color: #666;
        }
        
        /* Medicine Table Styles */
        .medicine-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .medicine-table th {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 500;
        }
        
        .medicine-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .medicine-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .action-btn {
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
            background: none;
            color: var(--dark-color);
        }
        
        .add-btn {
            color: var(--success-color);
        }
        
        .delete-btn {
            color: var(--danger-color);
        }
        
        .add-btn:hover, .delete-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        /* Summary Styles */
        .summary-row {
            display: flex;
            flex-wrap: wrap;
            margin: 20px -10px;
        }
        
        .summary-col {
            flex: 1;
            padding: 0 10px;
            min-width: 200px;
        }
        
        .summary-card {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-left: 4px solid var(--primary-color);
        }
        
        .summary-card h4 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .summary-card p {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* Button Styles */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #236a52;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-secondary {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            background-color: #6c757d;
            color: white;
            margin-right: 8px;
            height:41px;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-new {
            background-color: var(--accent-color);
            color: white;
        }
        
        /* Error Messages */
        .error-messages {
            background-color: #ffebee;
            border-left: 4px solid var(--danger-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .error-messages ul {
            list-style: none;
        }
        
        .error-messages li {
            color: var(--danger-color);
            margin-bottom: 5px;
        }
        
        .success-message {
            background-color: #e8f5e9;
            border-left: 4px solid var(--success-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            color: var(--success-color);
        }
        a {
            text-decoration: none;
            color: inherit;
        }
        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: block;
            }
            
            .form-col, .summary-col {
                min-width: 100%;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Toggle Button (Mobile) -->
    <?php include('sidebar.php'); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="header">
            <h1><i class="fas fa-shopping-cart"></i> Add Purchase</h1>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <h4>Errors occurred:</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success-message">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="" id="purchaseForm">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Purchase Information</h3>
                </div>
                
                <div class="form-group">
                    <div class="form-row">
                        <div class="form-col">
                            <label>Supplier Name</label>
                            <input type="text" name="supplier_name" id="supplier_name" placeholder="Enter supplier name" 
                                   value="<?= htmlspecialchars($_POST['supplier_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-col">
                            <label>Invoice Number</label>
                            <input type="text" name="invoice_number" placeholder="Enter invoice number" 
                                   value="<?= htmlspecialchars($_POST['invoice_number'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label>Payment Status</label>
                            <select name="payment_status" required>
                                <option value="">Select Payment Status</option>
                                <option value="paid" <?= (isset($_POST['payment_status']) && $_POST['payment_status'] == 'paid') ? 'selected' : '' ?>>Paid</option>
                                <option value="due" <?= (isset($_POST['payment_status']) && $_POST['payment_status'] == 'due') ? 'selected' : '' ?>>Due</option>
                            </select>
                        </div>
                        <div class="form-col">
                            <label>Date</label>
                            <input type="date" name="purchase_date" value="<?= htmlspecialchars($_POST['purchase_date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-col" style="display: flex; align-items: flex-end;">
                            <a href="add_supplier.php" class="btn btn-new">
                                <i class="fas fa-plus"></i> Add New Supplier
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-pills"></i> Medicine Details</h3>
                </div>
                
                <table class="medicine-table">
                    <thead>
                        <tr>
                            <th>Medicine Name</th>
                            <th>Packing</th>
                            <th>Batch ID</th>
                            <th>Exp. Date (mm/yy)</th>
                            <th>Quantity</th>
                            <th>MRP</th>
                            <th>Rate</th>
                            <th>Amount</th>
                            <th>Generic Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="medicine_table_body">
                        <?php 
                        $medicine_rows = isset($_POST['medicine_name']) ? count($_POST['medicine_name']) : 1;
                        for ($i = 0; $i < $medicine_rows; $i++): 
                        ?>
                        <tr>
                            <td>
                                <input type="text" name="medicine_name[]" placeholder="Enter medicine name" 
                                       value="<?= htmlspecialchars($_POST['medicine_name'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="text" name="packing[]" placeholder="Enter packing" 
                                       value="<?= htmlspecialchars($_POST['packing'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="text" name="batch_id[]" placeholder="Enter batch ID" 
                                       value="<?= htmlspecialchars($_POST['batch_id'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="text" name="expiry[]" placeholder="mm/yy" 
                                       value="<?= htmlspecialchars($_POST['expiry'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="number" name="quantity[]" min="1" value="<?= htmlspecialchars($_POST['quantity'][$i] ?? 1) ?>" required>
                            </td>
                            <td>
                                <input type="number" name="mrp[]" step="0.01" min="0.01" 
                                       value="<?= htmlspecialchars($_POST['mrp'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="number" name="rate[]" step="0.01" min="0.01" 
                                       value="<?= htmlspecialchars($_POST['rate'][$i] ?? '') ?>" required>
                            </td>
                            <td>
                                <input type="text" name="amount[]" class="readonly" readonly 
                                       value="<?= isset($_POST['quantity'][$i]) && isset($_POST['rate'][$i]) ? 
                                       number_format($_POST['quantity'][$i] * $_POST['rate'][$i], 2) : '0.00' ?>">
                            </td>
                            <td>
                                <input type="text" name="generic_name[]" placeholder="For new medicine" 
                                       value="<?= htmlspecialchars($_POST['generic_name'][$i] ?? '') ?>">
                            </td>
                            <td>
                                <button type="button" class="action-btn add-btn" title="Add row">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button type="button" class="action-btn delete-btn" title="Delete row">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                
                <div class="form-group">
                    <div class="summary-card" style="max-width: 300px; margin-left: auto;">
                        <h4>Grand Total</h4>
                        <p>₹<span id="grand_total_display">0.00</span></p>
                        <input type="hidden" name="grand_total" id="grand_total" value="0">
                    </div>
                </div>
                
                <div style="text-align: right; margin-top: 20px;">
                <a href="home.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Go Back
                </a>
                    <button type="submit" class="btn btn-primary" id="saveButton">
                        <i class="fas fa-save"></i> Save Purchase
                    </button>
                    
                </div>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script>
$(document).ready(function() {
    // Autocomplete for supplier names
    $("#supplier_name").autocomplete({
        source: function(request, response) {
            $.ajax({
                url: "get_supplier_suggestions.php",
                type: "GET",
                data: { query: request.term },
                success: function(data) {
                    response(JSON.parse(data));
                }
            });
        }
    });

    // Calculate amount when quantity or rate changes
    $(document).on('input', 'input[name="quantity[]"], input[name="rate[]"]', function() {
        var row = $(this).closest('tr');
        var quantity = parseFloat(row.find('input[name="quantity[]"]').val()) || 0;
        var rate = parseFloat(row.find('input[name="rate[]"]').val()) || 0;
        var mrp = parseFloat(row.find('input[name="mrp[]"]').val()) || 0;
        
        // Validate rate <= mrp
        if (rate > mrp) {
            alert("Rate cannot be greater than MRP!");
            row.find('input[name="rate[]"]').val(mrp);
            rate = mrp;
        }
        
        var amount = quantity * rate;
        row.find('input[name="amount[]"]').val(amount.toFixed(2));
        
        // Update grand total
        updateGrandTotal();
    });

    // Add new medicine row
    $(document).on('click', '.add-btn', function() {
        var newRow = $("#medicine_table_body tr:first").clone();
        newRow.find("input").val("");
        newRow.find('input[name="quantity[]"]').val(1);
        newRow.find('input[name="amount[]"]').val("0.00");
        $("#medicine_table_body").append(newRow);
    });

    // Delete medicine row (keep at least one row)
    $(document).on('click', '.delete-btn', function() {
        if ($("#medicine_table_body tr").length > 1) {
            $(this).closest('tr').remove();
            updateGrandTotal();
        } else {
            alert("You must have at least one medicine row!");
        }
    });

    // Form submission handler
    $("#purchaseForm").on('submit', function(e) {
        // Validate at least one medicine row has data
        var hasData = false;
        $('input[name="medicine_name[]"]').each(function() {
            if ($(this).val().trim() !== '') {
                hasData = true;
                return false; // break the loop
            }
        });
        
        if (!hasData) {
            alert("Please enter at least one medicine!");
            return false;
        }
        
        // Disable button to prevent double submission
        $("#saveButton").prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        
        // Allow form to submit normally
        return true;
    });

    // Function to update grand total
    function updateGrandTotal() {
        var grandTotal = 0;
        
        $('input[name="amount[]"]').each(function() {
            grandTotal += parseFloat($(this).val()) || 0;
        });
        
        $("#grand_total_display").text(grandTotal.toFixed(2));
        $("#grand_total").val(grandTotal.toFixed(2));
    }

    // Initialize grand total on page load
    updateGrandTotal();
});
</script>
</body>
</html>