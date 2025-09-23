<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your database connection
include('db_connection.php');

// Initialize message variables
$message = '';
$message_type = ''; // 'success' or 'error'

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = mysqli_real_escape_string($conn, $_POST['supplier_name']);
    $email = mysqli_real_escape_string($conn, $_POST['supplier_email']);
    $address = mysqli_real_escape_string($conn, $_POST['supplier_address']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['supplier_number']);

    // Basic validation
    $errors = [];
    if (empty($name)) $errors[] = "Supplier name is required";
    if (empty($email)) $errors[] = "Supplier email is required";
    if (empty($address)) $errors[] = "Supplier address is required";
    if (empty($contact_number)) $errors[] = "Contact number is required";
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (!preg_match('/^[0-9]{10,15}$/', $contact_number)) {
        $errors[] = "Phone number must be 10-15 digits";
    }

    if (empty($errors)) {
        $sql = "INSERT INTO suppliers (NAME, EMAIL, CONTACT_NUMBER, ADDRESS)
                VALUES ('$name', '$email', '$contact_number', '$address')";

        if (mysqli_query($conn, $sql)) {
            $message = 'Supplier added successfully!';
            $message_type = 'success';
            
            // Clear form fields
            $_POST = array();
        } else {
            $message = 'Error adding supplier: ' . mysqli_error($conn);
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Supplier - Pharmacy Dashboard</title>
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
        
        input, select, textarea {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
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
            border-left: 4px solid;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-color: var(--success-color);
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: var(--danger-color);
        }
        
        /* Error message styles */
        .error-message {
            color: var(--danger-color);
            font-size: 14px;
            margin-top: 5px;
            display: none;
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
        <h1><i class="fas fa-truck"></i> Add New Supplier</h1>
    </div>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-info-circle"></i> Supplier Information</h3>
        </div>
        
        <form method="POST" action="add_supplier.php">
            <div class="form-group">
                <div class="form-row">
                    <div class="form-col">
                        <label for="supplier_name">Supplier Name *</label>
                        <input type="text" id="supplier_name" name="supplier_name" value="<?php echo isset($_POST['supplier_name']) ? htmlspecialchars($_POST['supplier_name']) : ''; ?>" required>
                    </div>
                    <div class="form-col">
                        <label for="supplier_email">Supplier Email *</label>
                        <input type="email" id="supplier_email" name="supplier_email" value="<?php echo isset($_POST['supplier_email']) ? htmlspecialchars($_POST['supplier_email']) : ''; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <label for="supplier_address">Supplier Address *</label>
                        <input type="text" id="supplier_address" name="supplier_address" value="<?php echo isset($_POST['supplier_address']) ? htmlspecialchars($_POST['supplier_address']) : ''; ?>" required>
                    </div>
                    <div class="form-col">
                        <label for="supplier_number">Supplier Phone Number *</label>
                        <input type="tel" id="supplier_number" name="supplier_number" value="<?php echo isset($_POST['supplier_number']) ? htmlspecialchars($_POST['supplier_number']) : ''; ?>" required 
                               pattern="[0-9]{10,15}" title="Please enter a valid phone number (10-15 digits)">
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <a href="home.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Go Back
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Supplier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleDropdown(id) {
    const menu = document.getElementById(id);
    if (menu.style.display === "flex") {
        menu.style.display = "none";
    } else {
        menu.style.display = "flex";
    }
}

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    let isValid = true;
    const inputs = this.querySelectorAll('input[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            isValid = false;
            input.classList.add('invalid');
            const errorMsg = input.nextElementSibling;
            if (errorMsg) errorMsg.style.display = 'block';
        }
    });
    
    // Additional validation for email format
    const emailInput = document.getElementById('supplier_email');
    if (emailInput.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value)) {
        isValid = false;
        emailInput.classList.add('invalid');
        alert('Please enter a valid email address');
    }
    
    // Additional validation for phone number
    const phoneInput = document.getElementById('supplier_number');
    if (phoneInput.value && !/^[0-9]{10,15}$/.test(phoneInput.value)) {
        isValid = false;
        phoneInput.classList.add('invalid');
        alert('Phone number must be 10-15 digits');
    }
    
    if (!isValid) {
        e.preventDefault();
    }
});

// Real-time validation
document.querySelectorAll('input[required]').forEach(input => {
    input.addEventListener('input', function() {
        if (this.value.trim()) {
            this.classList.remove('invalid');
            const errorMsg = this.nextElementSibling;
            if (errorMsg) errorMsg.style.display = 'none';
        }
    });
});
</script>

</body>
</html>
<?php mysqli_close($conn); ?>