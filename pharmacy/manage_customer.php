<?php
session_start();
include('db_connection.php');

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM customer WHERE ID = '$delete_id'");
    $_SESSION['success_message'] = "Customer deleted successfully";
    header("Location: manage_customer.php");
    exit();
}

// Handle update action
// Handle update action
if (isset($_POST['update_id'])) {
    $update_id = $_POST['update_id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $doctorName = mysqli_real_escape_string($conn, $_POST['doctor_name']);
    $doctorAddress = mysqli_real_escape_string($conn, $_POST['doctor_address']);
    
    $update_query = "UPDATE customer SET 
                    NAME = '$name',
                    CONTACT_NUMBER = '$contact',
                    ADDRESS = '$address',
                    DOCTOR_NAME = '$doctorName',
                    DOCTOR_ADDRESS = '$doctorAddress'
                    WHERE ID = '$update_id'";
    
    if(mysqli_query($conn, $update_query)) {
        $_SESSION['success_message'] = "Customer updated successfully";
    } else {
        $_SESSION['error_message'] = "Error updating customer: " . mysqli_error($conn);
    }
    header("Location: manage_customer.php");
    exit();
}
// Search functionality
$search = '';
$where = '';
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "WHERE (NAME LIKE '%$search%' OR CONTACT_NUMBER LIKE '%$search%')";
}

// Fetch customers
$query = "SELECT * FROM customer $where ORDER BY NAME ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Customers - Pharmacy Dashboard</title>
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
        
        /* Customer Table */
        .customer-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .customer-table th {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 500;
        }
        
        .customer-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .customer-table tr:hover {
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
        input[type="text"], input[type="tel"] {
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
        
        /* Edit mode styles */
        .edit-mode {
            display: none !important;
        }

        .editing .view-mode {
            display: none !important;
        }

        .editing .edit-mode {
            display: block !important;
        }

        .editing .edit-btn {
            display: none !important;
        }

        .editing .save-btn {
            display: inline-flex !important;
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
        <h1><i class="fas fa-users"></i> Manage Customers</h1>
    </div>
    
    <!-- Search Bar -->
    <div class="search-bar">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search by Name or Contact" value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
            <?php if ($search): ?>
                <a href="manage_customer.php" style="margin-left: 10px; color: var(--danger-color); text-decoration: none;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Customer Table -->
    <table class="customer-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Contact</th>
                <th>Address</th>
                <th>Doctor</th>
                <th>Doctor Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($customer = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $customer['ID'] ?></td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($customer['NAME']) ?></span>
                        <input type="text" name="name" value="<?= htmlspecialchars($customer['NAME']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($customer['CONTACT_NUMBER']) ?></span>
                        <input type="tel" name="contact" value="<?= htmlspecialchars($customer['CONTACT_NUMBER']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($customer['ADDRESS']) ?></span>
                        <input type="text" name="address" value="<?= htmlspecialchars($customer['ADDRESS']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($customer['DOCTOR_NAME']) ?></span>
                        <input type="text" name="doctor_name" value="<?= htmlspecialchars($customer['DOCTOR_NAME']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <span class="view-mode"><?= htmlspecialchars($customer['DOCTOR_ADDRESS']) ?></span>
                        <input type="text" name="doctor_address" value="<?= htmlspecialchars($customer['DOCTOR_ADDRESS']) ?>" class="edit-mode">
                    </td>
                    <td>
                        <form method="POST" action="" class="edit-form">
                            <input type="hidden" name="update_id" value="<?= $customer['ID'] ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($customer['NAME']) ?>">
                            <input type="hidden" name="contact" value="<?= htmlspecialchars($customer['CONTACT_NUMBER']) ?>">
                            <input type="hidden" name="address" value="<?= htmlspecialchars($customer['ADDRESS']) ?>">
                            <input type="hidden" name="doctor_name" value="<?= htmlspecialchars($customer['DOCTOR_NAME']) ?>">
                            <input type="hidden" name="doctor_address" value="<?= htmlspecialchars($customer['DOCTOR_ADDRESS']) ?>">
                            
                            <button type="button" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="submit" class="action-btn save-btn" style="display: none;">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                        <form method="GET" action="" class="delete-form" style="display: inline;">
                            <input type="hidden" name="delete_id" value="<?= $customer['ID'] ?>">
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
    const form = button.closest('.edit-form');
    const editBtn = form.querySelector('.edit-btn');
    const saveBtn = form.querySelector('.save-btn');
    
    // Toggle editing class on the row
    row.classList.toggle('editing');
    
    // Toggle button visibility
    editBtn.style.display = editBtn.style.display === 'none' ? 'inline-flex' : 'none';
    saveBtn.style.display = saveBtn.style.display === 'none' ? 'inline-flex' : 'none';
    
    // Update form fields with current values
    form.querySelector('input[name="name"]').value = row.querySelector('input[name="name"].edit-mode').value;
    form.querySelector('input[name="contact"]').value = row.querySelector('input[name="contact"].edit-mode').value;
    form.querySelector('input[name="address"]').value = row.querySelector('input[name="address"].edit-mode').value;
    form.querySelector('input[name="doctor_name"]').value = row.querySelector('input[name="doctor_name"].edit-mode').value;
    form.querySelector('input[name="doctor_address"]').value = row.querySelector('input[name="doctor_address"].edit-mode').value;
}

// Add click event to all edit buttons
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        toggleEditMode(this);
    });
});

// Handle form submission to show edit button again
// Handle form submission to show edit button again
document.querySelectorAll('.edit-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault(); // Prevent default form submission
        
        const row = this.closest('tr');
        
        // Update the hidden form fields with current input values
        this.querySelector('input[name="name"]').value = row.querySelector('input[name="name"].edit-mode').value;
        this.querySelector('input[name="contact"]').value = row.querySelector('input[name="contact"].edit-mode').value;
        this.querySelector('input[name="address"]').value = row.querySelector('input[name="address"].edit-mode').value;
        this.querySelector('input[name="doctor_name"]').value = row.querySelector('input[name="doctor_name"].edit-mode').value;
        this.querySelector('input[name="doctor_address"]').value = row.querySelector('input[name="doctor_address"].edit-mode').value;
        
        // Return to view mode
        row.classList.remove('editing');
        const editBtn = this.querySelector('.edit-btn');
        const saveBtn = this.querySelector('.save-btn');
        editBtn.style.display = 'inline-flex';
        saveBtn.style.display = 'none';
        
        // Now submit the form
        this.submit();
    });
});
// Confirm delete function
function confirmDelete(button) {
    if (confirm('Are you sure you want to delete this customer?')) {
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

<?php mysqli_close($conn); ?>