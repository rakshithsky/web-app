<?php
session_start();
require 'db_connection.php';

$message = "";
$showStockForm = false;
$medicine_id = "";

// Step 1: Check medicine ID
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['check_medicine'])) {
    $medicine_id = trim($_POST['medicine_id']);
    $stmt = $conn->prepare("SELECT id FROM medicines WHERE id = ?");
    $stmt->bind_param("s", $medicine_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $showStockForm = true;
    } else {
        $message = "Medicine ID not found in the database.";
    }
}

// Step 2: Insert stock with name
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_stock'])) {
    $medicine_id = $_POST['medicine_id'];
    $batch_id = $_POST['batch_id'];
    $expiry_date = $_POST['expiry_date'];
    $mrp = $_POST['mrp'];
    $quantity = $_POST['quantity'];
    $rate = $_POST['rate'];

    if ($rate >= $mrp) {
        $message = "Rate must be less than MRP.";
        $showStockForm = true;
    } else {
        // Fetch the medicine name
        $name_stmt = $conn->prepare("SELECT name FROM medicines WHERE id = ?");
        $name_stmt->bind_param("s", $medicine_id);
        $name_stmt->execute();
        $name_result = $name_stmt->get_result();

        if ($name_result->num_rows > 0) {
            $row = $name_result->fetch_assoc();
            $medicine_name = $row['name'];

            $insert = $conn->prepare("INSERT INTO medicines_stock (id, name, batch_id, expiry_date, quantity, mrp, rate) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert->bind_param("ssssiii", $medicine_id, $medicine_name, $batch_id, $expiry_date, $quantity, $mrp, $rate);

            if ($insert->execute()) {
                $_SESSION['success_message'] = "Stock added successfully.";
                header("Location: manage_stock.php");
                exit();
            } else {
                $message = "Failed to add stock.";
                $showStockForm = true;
            }
        } else {
            $message = "Medicine name could not be fetched.";
            $showStockForm = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medicine Stock - Pharmacy Dashboard</title>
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
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f5f7fa;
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
        
        /* Card Styles */
        .card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 30px;
            max-width: 800px;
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
        
        /* Form Styles */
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
            min-width: 250px;
            margin-bottom: 15px;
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
            text-decoration: none;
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
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* Message Styles */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .form-col {
                min-width: 100%;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-cubes"></i> Add Medicine Stock</h1>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-box-open"></i> Stock Information</h3>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Step 1: Enter Medicine ID -->
        <?php if (!$showStockForm): ?>
            <form method="POST">
                <div class="form-group">
                    <div class="form-row">
                        <div class="form-col">
                            <label for="medicine_id">Medicine ID</label>
                            <input type="text" id="medicine_id" name="medicine_id" required>
                        </div>
                    </div>
                </div>
                
                <div class="button-group">
                    <a href="manage_stock.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </a>
                    <button type="submit" name="check_medicine" class="btn btn-primary">
                        <i class="fas fa-check"></i> Check Medicine
                    </button>
                </div>
            </form>

        <!-- Step 2: Stock Form -->
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="medicine_id" value="<?= htmlspecialchars($medicine_id) ?>">
                
                <div class="form-group">
                    <div class="form-row">
                        <div class="form-col">
                            <label for="batch_id">Batch ID</label>
                            <input type="text" id="batch_id" name="batch_id" required>
                        </div>
                        <div class="form-col">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="date" id="expiry_date" name="expiry_date" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" required>
                        </div>
                        <div class="form-col">
                            <label for="mrp">MRP</label>
                            <input type="number" step="0.01" id="mrp" name="mrp" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label for="rate">Rate (Must be less than MRP)</label>
                            <input type="number" step="0.01" id="rate" name="rate" required>
                        </div>
                    </div>
                </div>
                
                <div class="button-group">
                    <a href="home.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </a>
                    <button type="submit" name="add_stock" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Stock
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php mysqli_close($conn); ?>