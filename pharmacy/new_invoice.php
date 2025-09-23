<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session for sidebar functionality
session_start();

// Database connection - UPDATE THESE VALUES WITH YOUR ACTUAL CREDENTIALS
$db_host = 'localhost';
$db_user = 'root';      // Default XAMPP username
$db_pass = '';          // Default XAMPP password (empty)
$db_name = 'pharmacy';

// Create connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle AJAX requests for autocomplete
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'get_customer_suggestions':
    $query = mysqli_real_escape_string($conn, $_GET['query'] ?? '');
    $result = mysqli_query($conn, 
        "SELECT NAME FROM customer 
         WHERE LOWER(NAME) LIKE LOWER('%$query%') 
         ORDER BY 
           CASE 
             WHEN LOWER(NAME) LIKE LOWER('$query%') THEN 1 
             WHEN LOWER(NAME) LIKE LOWER('% $query%') THEN 2 
             ELSE 3 
           END,
         NAME ASC
         LIMIT 10");
    
    if (!$result) {
        echo json_encode(['error' => mysqli_error($conn)]);
        exit;
    }
    $suggestions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $suggestions[] = $row['NAME'];
    }
    echo json_encode($suggestions);
    exit;
            
      case 'get_customer_details':
    $name = mysqli_real_escape_string($conn, $_GET['name'] ?? '');
    $result = mysqli_query($conn, 
        "SELECT * FROM customer 
         WHERE NAME = '$name' 
         LIMIT 1");
    
    if (!$result) {
        echo json_encode(['error' => mysqli_error($conn)]);
        exit;
    }
    if (mysqli_num_rows($result) > 0) {
        $customer = mysqli_fetch_assoc($result);
        echo json_encode([
            'status' => 'success',
            'data' => [
                'name' => $customer['NAME'],
                'address' => $customer['ADDRESS'],
                'contact' => $customer['CONTACT_NUMBER']
            ]
        ]);
    } else {
        echo json_encode(['error' => 'Customer not found']);
    }
    exit;
            
        case 'get_medicine_suggestions':
            $query = mysqli_real_escape_string($conn, $_GET['query'] ?? '');
            $result = mysqli_query($conn, 
                "SELECT name FROM medicines_stock 
                 WHERE LOWER(name) LIKE LOWER('%$query%') 
                 AND quantity > 0
                 ORDER BY 
                   CASE 
                     WHEN LOWER(name) LIKE LOWER('$query%') THEN 1 
                     WHEN LOWER(name) LIKE LOWER('% $query%') THEN 2 
                     ELSE 3 
                   END,
                 name ASC
                 LIMIT 10");
            
            if (!$result) {
                echo json_encode(['error' => mysqli_error($conn)]);
                exit;
            }
            $suggestions = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $suggestions[] = $row['name'];
            }
            echo json_encode($suggestions);
            exit;
            
        case 'get_medicine_details':
            $name = mysqli_real_escape_string($conn, $_GET['name'] ?? '');
            $result = mysqli_query($conn, "SELECT name, batch_id, quantity, expiry_date, mrp 
                                         FROM medicines_stock 
                                         WHERE name = '$name' 
                                         AND quantity > 0 
                                         ORDER BY expiry_date ASC 
                                         LIMIT 1");
            
            if (!$result) {
                echo json_encode(['error' => 'Database error: ' . mysqli_error($conn)]);
                exit;
            }
            
            if (mysqli_num_rows($result) > 0) {
                $medicine = mysqli_fetch_assoc($result);
                echo json_encode([
                    'status' => 'success',
                    'data' => [
                        'name' => $medicine['name'],
                        'batch_id' => $medicine['batch_id'],
                        'quantity' => $medicine['quantity'],
                        'expiry_date' => $medicine['expiry_date'],
                        'mrp' => $medicine['mrp']
                    ]
                ]);
            } else {
                echo json_encode(['error' => 'Medicine not found or out of stock']);
            }
            exit;
    }
}

// Process form submission
$errors = [];
$customerId = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data with validation
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name'] ?? '');
    $payment_type = mysqli_real_escape_string($conn, $_POST['payment_type'] ?? '');
    $invoice_date = mysqli_real_escape_string($conn, $_POST['invoice_date'] ?? date('Y-m-d'));
    $paid_amount = floatval($_POST['paid_amount'] ?? 0);
    
    // Validate required fields
    if (empty($customer_name)) $errors[] = "Customer name is required";
    if (empty($payment_type)) $errors[] = "Payment type is required";
    if (empty($_POST['medicine_name']) || !is_array($_POST['medicine_name'])) $errors[] = "At least one medicine is required";

    // Check if customer exists
    if (empty($errors)) {
        $customer_result = mysqli_query($conn, "SELECT ID FROM customer WHERE NAME = '$customer_name' LIMIT 1");
        if (!$customer_result) {
            $errors[] = "Database error: " . mysqli_error($conn);
        } elseif (mysqli_num_rows($customer_result) == 0) {
            $errors[] = "Customer not found!";
        } else {
            $customerId = mysqli_fetch_assoc($customer_result)['ID'];
        }
    }

    // Process the invoice if no errors
    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        
        try {
            // Calculate totals
            $total_amount = 0;
            $total_discount = 0;
            $medicine_data = [];
            
            // Process each medicine row
            foreach ($_POST['medicine_name'] as $index => $med_name) {
                $med_name = mysqli_real_escape_string($conn, $med_name);
                $quantity = intval($_POST['quantity'][$index] ?? 0);
                $discount = floatval($_POST['discount'][$index] ?? 0);
                
                // Validate medicine data
                if (empty($med_name)) throw new Exception("Medicine name cannot be empty");
                if ($quantity <= 0) throw new Exception("Quantity must be greater than 0");
                
                // Get medicine details
                $med_result = mysqli_query($conn, "SELECT * FROM medicines_stock WHERE NAME = '$med_name' LIMIT 1");
                if (!$med_result || mysqli_num_rows($med_result) == 0) {
                    throw new Exception("Medicine '$med_name' not found in stock");
                }
                
                $medicine = mysqli_fetch_assoc($med_result);
                $mrp = floatval($medicine['MRP']);
                $amount = $mrp * $quantity;
                $discount_amount = ($amount * $discount) / 100;
                
                $medicine_data[] = [
                    'name' => $med_name,
                    'batch_id' => $medicine['BATCH_ID'],
                    'expiry' => $medicine['EXPIRY_DATE'],
                    'mrp' => $mrp,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'total' => $amount - $discount_amount
                ];
                
                $total_amount += $amount;
                $total_discount += $discount_amount;
            }
            
            $net_total = $total_amount - $total_discount;
            $change = $paid_amount - $net_total;
            
            // Insert invoice
            $invoice_query = "INSERT INTO invoices (
                CUSTOMER_ID, INVOICE_DATE, PAYMENT_TYPE, 
                TOTAL_AMOUNT, TOTAL_DISCOUNT, NET_TOTAL, 
                PAID_AMOUNT, CHANGE_AMOUNT
            ) VALUES (
                '$customerId', '$invoice_date', '$payment_type',
                '$total_amount', '$total_discount', '$net_total',
                '$paid_amount', '$change'
            )";
            
            if (!mysqli_query($conn, $invoice_query)) {
                throw new Exception("Invoice save failed: " . mysqli_error($conn));
            }
            
            $invoice_id = mysqli_insert_id($conn);
            
            // Insert items and update stock
            foreach ($medicine_data as $item) {
                // Insert invoice item
                $item_query = "INSERT INTO invoice_items (
                    INVOICE_ID, MEDICINE_NAME, BATCH_ID,
                    EXPIRY_DATE, MRP, QUANTITY,
                    DISCOUNT_PERCENT, TOTAL
                ) VALUES (
                    '$invoice_id', '{$item['name']}', '{$item['batch_id']}',
                    '{$item['expiry']}', '{$item['mrp']}', '{$item['quantity']}',
                    '{$item['discount']}', '{$item['total']}'
                )";
                
                if (!mysqli_query($conn, $item_query)) {
                    throw new Exception("Item save failed: " . mysqli_error($conn));
                }
                
                // Update stock
                $stock_query = "UPDATE medicines_stock 
                               SET QUANTITY = QUANTITY - {$item['quantity']} 
                               WHERE NAME = '{$item['name']}' AND BATCH_ID = '{$item['batch_id']}'";
                
                if (!mysqli_query($conn, $stock_query)) {
                    throw new Exception("Stock update failed: " . mysqli_error($conn));
                }
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            // Success - redirect to prevent form resubmission
            header("Location: {$_SERVER['PHP_SELF']}?success=Invoice+#$invoice_id+created+successfully");
            exit();
            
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Invoice System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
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
        
        .action-btn {
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .add-btn {
            background-color: var(--success-color);
            color: white;
            margin-right: 5px;
        }
        
        .delete-btn {
            background-color: var(--danger-color);
            color: white;
        }
        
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
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            margin-right: 10px;
        }
        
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
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {                       
            .main-content {
                margin-left: 0;
            }
            
            .form-col, .summary-col {
                min-width: 100%;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-file-invoice"></i> Create New Invoice</h1>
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

    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">
            <?= htmlspecialchars(urldecode($_GET['success'])) ?>
        </div>
    <?php endif; ?>

    <form method="post" id="invoiceForm">
        <div class="card">
    <div class="card-header">
        <h3><i class="fas fa-user"></i> Customer Information</h3>
    </div>
    
    <div class="form-group">
        <div class="form-row">
            <div class="form-col">
                <label>Customer Name</label>
                <input type="text" name="customer_name" id="customer_name" placeholder="Enter customer name" required>
            </div>
            <div class="form-col">
                <label>Address</label>
                <input type="text" id="customer_address" class="readonly" readonly>
            </div>
            <div class="form-col">
                <label>Contact Number</label>
                <input type="text" id="customer_contact" class="readonly" readonly>
            </div>
        </div>
        
        <div class="form-row" style="margin-top: 15px;">
            <div class="form-col">
                <label>Payment Type</label>
                <select name="payment_type" required>
                    <option value="">Select Payment Type</option>
                    <option value="cash">Cash Payment</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                </select>
            </div>
            <div class="form-col">
                <label>Date</label>
                <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-col" style="display: flex; align-items: flex-end;">
                <button type="button" id="new_customer" class="btn" style="background-color: var(--accent-color); color: white;" onclick="window.location.href='add_customer.php';">
                    <i class="fas fa-user-plus"></i> New Customer
                </button>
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
                        <th>Batch ID</th>
                        <th>Ava.Qty.</th>
                        <th>Expiry</th>
                        <th>Quantity</th>
                        <th>MRP</th>
                        <th>Discount(%)</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="medicine_table_body">
                    <tr>
                        <td><input type="text" name="medicine_name[]" class="medicine_name" placeholder="Select Medicine" required></td>
                        <td><input type="text" name="batch_id[]" class="readonly" readonly></td>
                        <td><input type="text" name="available_qty[]" class="readonly" readonly></td>
                        <td><input type="text" name="expiry[]" class="readonly" readonly></td>
                        <td><input type="number" name="quantity[]" value="1" min="1" required></td>
                        <td><input type="text" name="mrp[]" class="readonly" readonly></td>
                        <td><input type="number" name="discount[]" value="0" min="0" max="100" step="0.01"></td>
                        <td><input type="text" name="total[]" class="readonly" readonly></td>
                        <td>
                            <button type="button" class="action-btn add-btn"><i class="fas fa-plus"></i></button>
                            <button type="button" class="action-btn delete-btn"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calculator"></i> Invoice Summary</h3>
            </div>
            
            <div class="summary-row">
                <div class="summary-col">
                    <div class="summary-card">
                        <h4>Total Amount</h4>
                        <p>₹<span id="total_amount_display">0.00</span></p>
                        <input type="hidden" name="total_amount" id="total_amount" value="0">
                    </div>
                </div>
                <div class="summary-col">
                    <div class="summary-card">
                        <h4>Total Discount</h4>
                        <p>₹<span id="total_discount_display">0.00</span></p>
                        <input type="hidden" name="total_discount" id="total_discount" value="0">
                    </div>
                </div>
                <div class="summary-col">
                    <div class="summary-card">
                        <h4>Net Total</h4>
                        <p>₹<span id="net_total_display">0.00</span></p>
                        <input type="hidden" name="net_total" id="net_total" value="0">
                    </div>
                </div>

            
            <div style="text-align: right; margin-top: 20px;">
                <a href="home.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Go Back
                </a>
                <button type="submit" class="btn btn-primary" id="saveButton">
                    <i class="fas fa-save"></i> Save Invoice
                </button>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
        <script>
$(document).ready(function() {
    // Debugging function
    function logError(message, error) {
        console.error(message, error);
        if (error && error.responseText) {
            console.error("Server response:", error.responseText);
        }
    }

    // Customer Autocomplete
   // Customer Autocomplete
$("#customer_name").autocomplete({
    minLength: 1,
    source: function(request, response) {
        $.ajax({
            url: "?action=get_customer_suggestions",
            data: { query: request.term },
            dataType: "json",
            success: function(data) {
                if (data.error) {
                    console.error("Customer suggestions error:", data.error);
                    response([]);
                } else {
                    response(data);
                }
            },
            error: function(xhr, status, error) {
                console.error("Customer AJAX error:", error);
                response([]);
            }
        });
    },
    select: function(event, ui) {
        event.preventDefault();
        $(this).val(ui.item.value);
        
        // Fetch customer details
        $.ajax({
            url: "?action=get_customer_details",
            data: { name: ui.item.value },
            dataType: "json",
            success: function(response) {
                console.log("Customer details response:", response); // Debug log
                if (response.error) {
                    console.error("Customer details error:", response.error);
                    $("#customer_address").val('');
                    $("#customer_contact").val('');
                    alert(response.error);
                } else if (response.status === 'success') {
                    $("#customer_address").val(response.data.address || '');
                    $("#customer_contact").val(response.data.contact || '');
                }
            },
            error: function(xhr, status, error) {
                console.error("Customer details AJAX error:", error);
                alert("Failed to load customer details. Please check console for details.");
            }
        });
    }
});

    // Initialize medicine autocomplete for existing rows
    $('.medicine_name').each(function() {
        initializeMedicineAutocomplete(this);
    });

    // Medicine Autocomplete Function
    function initializeMedicineAutocomplete(inputElement) {
        $(inputElement).autocomplete({
            minLength: 1,
            source: function(request, response) {
                $.ajax({
                    url: "?action=get_medicine_suggestions",
                    data: { query: request.term },
                    dataType: "json",
                    success: function(data) {
                        if (data.error) {
                            console.error("Medicine suggestions error:", data.error);
                            response([]);
                        } else {
                            response(data);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Medicine AJAX error:", error);
                        response([]);
                    }
                });
            },
            select: function(event, ui) {
                event.preventDefault();
                $(this).val(ui.item.value);
                var row = $(this).closest('tr');
                fetchMedicineDetails(ui.item.value, row);
            }
        });
    }

    // Fetch Medicine Details
    function fetchMedicineDetails(medicineName, row) {
        $.ajax({
            url: "?action=get_medicine_details",
            data: { name: medicineName },
            dataType: "json",
            success: function(response) {
                if (response.error) {
                    alert(response.error);
                    row.find(".medicine_name").val('');
                } else if (response.status === 'success') {
                    // Update the row with the correctly cased medicine name
                    row.find(".medicine_name").val(response.data.name);
                    row.find("input[name^='batch_id']").val(response.data.batch_id);
                    row.find("input[name^='available_qty']").val(response.data.quantity);
                    row.find("input[name^='expiry']").val(response.data.expiry_date);
                    row.find("input[name^='mrp']").val(response.data.mrp);
                    row.find("input[name^='quantity']")
                        .val(1)
                        .attr('max', response.data.quantity)
                        .attr('min', 1);
                    
                    calculateRowTotal(row);
                    updateTotals();
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching medicine details:", error);
                alert("Failed to load medicine details");
            }
        });
    }

    // Calculate Row Total
    function calculateRowTotal(row) {
        var quantity = parseFloat(row.find("input[name^='quantity']").val()) || 0;
        var mrp = parseFloat(row.find("input[name^='mrp']").val()) || 0;
        var discount = parseFloat(row.find("input[name^='discount']").val()) || 0;
        
        var amount = quantity * mrp;
        var discountAmount = (amount * discount) / 100;
        var total = amount - discountAmount;
        
        row.find("input[name^='total']").val(total.toFixed(2));
    }

    // Update All Totals
    function updateTotals() {
        var totalAmount = 0;
        var totalDiscount = 0;
        
        $("tr").each(function() {
            var quantity = parseFloat($(this).find("input[name^='quantity']").val()) || 0;
            var mrp = parseFloat($(this).find("input[name^='mrp']").val()) || 0;
            var discount = parseFloat($(this).find("input[name^='discount']").val()) || 0;
            
            var rowAmount = quantity * mrp;
            var rowDiscount = (rowAmount * discount) / 100;
            
            totalAmount += rowAmount;
            totalDiscount += rowDiscount;
        });
        
        var netTotal = totalAmount - totalDiscount;
        var paidAmount = parseFloat($("#paid_amount").val()) || 0;
        var change = paidAmount - netTotal;
        
        $("#total_amount").val(totalAmount.toFixed(2));
        $("#total_discount").val(totalDiscount.toFixed(2));
        $("#net_total").val(netTotal.toFixed(2));
        $("#change_amount").val(change.toFixed(2));
        
        $("#total_amount_display").text(totalAmount.toFixed(2));
        $("#total_discount_display").text(totalDiscount.toFixed(2));
        $("#net_total_display").text(netTotal.toFixed(2));
        $("#change_amount_display").text(change.toFixed(2));
    }

    // Add new medicine row
    $(document).on('click', '.add-btn', function() {
        var newRow = $("#medicine_table_body tr:first").clone();
        newRow.find('input').val('');
        newRow.find('input[type="number"]').val(1);
        newRow.find('input[name^="discount"]').val(0);
        newRow.find('.readonly').val('').prop('readonly', true);
        $("#medicine_table_body").append(newRow);
        
        // Initialize autocomplete for the new medicine input
        initializeMedicineAutocomplete(newRow.find('.medicine_name'));
    });

    // Delete medicine row
    $(document).on('click', '.delete-btn', function() {
        if ($("#medicine_table_body tr").length > 1) {
            $(this).closest('tr').remove();
            updateTotals();
        } else {
            alert("You need at least one medicine in the invoice.");
        }
    });

    // New customer button
    $("#new_customer").click(function() {
        $("#customer_name").val('').removeClass('readonly').prop('readonly', false);
        $("#customer_address").val('').removeClass('readonly').prop('readonly', false);
        $("#customer_contact").val('').removeClass('readonly').prop('readonly', false);
    });

    // Calculate when quantity or discount changes
    $(document).on('input', 'input[name^="quantity"], input[name^="discount"]', function() {
        var row = $(this).closest('tr');
        var availableQty = parseInt(row.find("input[name^='available_qty']").val()) || 0;
        var enteredQty = parseInt(row.find("input[name^='quantity']").val()) || 0;
        
        if (enteredQty > availableQty) {
            alert("Quantity cannot exceed available quantity (" + availableQty + ")");
            row.find("input[name^='quantity']").val(availableQty);
        }
        
        calculateRowTotal(row);
        updateTotals();
    });

    // Calculate change when paid amount changes
    $("#paid_amount").on('input', function() {
        updateTotals();
    });

    // Form submission handling
    $("#invoiceForm").on('submit', function(e) {
        var valid = true;
        $(".medicine_name").each(function() {
            if ($(this).val() === "") {
                alert("Please select a medicine for all rows");
                valid = false;
                return false;
            }
        });
        
        return valid;
    });

    // Initialize totals
    updateTotals();
});
</script>

</body>
</html>