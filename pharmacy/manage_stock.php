<?php
session_start();
include('db_connection.php');

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Handle update
    if (isset($_POST['update_id']) && isset($_POST['batch_id'])) {
        $id = mysqli_real_escape_string($conn, $_POST['update_id']);
        $batch_id = mysqli_real_escape_string($conn, $_POST['batch_id']);
        $field = mysqli_real_escape_string($conn, $_POST['field']);
        $value = mysqli_real_escape_string($conn, $_POST['value']);
        
        $allowed_fields = ['BATCH_ID', 'EXPIRY_DATE', 'QUANTITY', 'MRP', 'RATE'];
        if (in_array($field, $allowed_fields)) {
            $query = "UPDATE medicines_stock SET `$field` = '$value' WHERE ID = '$id' AND BATCH_ID = '$batch_id'";
            if (mysqli_query($conn, $query)) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid field']);
        }
        exit();
    }
    
    // Handle delete
    if (isset($_POST['delete_id']) && isset($_POST['batch_id'])) {
        $id = mysqli_real_escape_string($conn, $_POST['delete_id']);
        $batch_id = mysqli_real_escape_string($conn, $_POST['batch_id']);
        
        $query = "DELETE FROM medicines_stock WHERE ID = '$id' AND BATCH_ID = '$batch_id'";
        if (mysqli_query($conn, $query)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
        }
        exit();
    }
}

// Search and filter functionality
// Search and filter functionality
$search = '';
$where = '';
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "WHERE (m.ID LIKE '%$search%' OR m.NAME LIKE '%$search%' OR m.GENERIC_NAME LIKE '%$search%' OR s.BATCH_ID LIKE '%$search%')";
}

// Handle filter from dashboard (expired or out_of_stock)
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$stock_filter = '';

if ($filter == 'expired') {
    $stock_filter = $where ? " AND s.EXPIRY_DATE < CURDATE()" : "WHERE s.EXPIRY_DATE < CURDATE()";
    $pageTitle = "Expired Medicines";
} elseif ($filter == 'out_of_stock') {
    $stock_filter = $where ? " AND s.QUANTITY <= 0" : "WHERE s.QUANTITY <= 0";
    $pageTitle = "Out of Stock Medicines";
} else {
    // Handle stock status filter from the page itself
    if (isset($_GET['stock_status']) && in_array($_GET['stock_status'], ['out', 'expired'])) {
        $stock_status = mysqli_real_escape_string($conn, $_GET['stock_status']);
        if ($where) {
            $stock_filter = " AND ";
        } else {
            $stock_filter = "WHERE ";
        }
        
        if ($stock_status == 'out') {
            $stock_filter .= "s.QUANTITY <= 0";
            $pageTitle = "Out of Stock Medicines";
        } else {
            $stock_filter .= "s.EXPIRY_DATE < CURDATE()";
            $pageTitle = "Expired Medicines";
        }
    } else {
        $pageTitle = "Manage Stock";
    }
}

// Fetch data with proper joins and filters
$query = "SELECT m.ID, m.NAME, m.PACKING, m.GENERIC_NAME, s.BATCH_ID, s.EXPIRY_DATE, s.QUANTITY, s.MRP, s.RATE 
          FROM medicines m
          JOIN medicines_stock s ON m.ID = s.ID
          $where $stock_filter
          ORDER BY m.NAME ASC, s.EXPIRY_DATE ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $pageTitle; ?> - Pharmacy Dashboard</title>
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
        
        .medicine-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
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
        
        input[type="text"], input[type="date"], input[type="number"] {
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
        
        .status-out {
            background-color: var(--danger-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .status-expired {
            background-color: var(--warning-color);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .status-low {
            background-color: #fd7e14;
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
    <div id="alert-container"></div>

    <div class="header">
        <h1><i class="fas fa-pills"></i> <?php echo $pageTitle; ?></h1>
    </div>
    
    <div class="search-bar">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search by ID, Name, Generic Name or Batch ID" value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
            <?php if ($search || $filter || isset($_GET['stock_status'])): ?>
                <a href="manage_stock.php" style="margin-left: 10px; color: var(--danger-color); text-decoration: none;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="filter-bar">
        <form method="GET" action="">
            <select name="stock_status" onchange="this.form.submit()">
                <option value="">All Stock Status</option>
                <option value="out" <?= (isset($_GET['stock_status']) && $_GET['stock_status'] == 'out') ? 'selected' : '' ?>>Out of Stock</option>
                <option value="expired" <?= (isset($_GET['stock_status']) && $_GET['stock_status'] == 'expired') ? 'selected' : '' ?>>Expired</option>
            </select>
            <?php if (isset($_GET['search'])) { ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search']) ?>">
            <?php } ?>
            <?php if (isset($_GET['filter'])) { ?>
                <input type="hidden" name="filter" value="<?= htmlspecialchars($_GET['filter']) ?>">
            <?php } ?>
        </form>
    </div>
    
    <table class="medicine-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Packing</th>
                <th>Generic Name</th>
                <th>Batch ID</th>
                <th>Expiry Date</th>
                <th>Quantity</th>
                <th>MRP</th>
                <th>Rate</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($medicine = mysqli_fetch_assoc($result)): 
                    $is_expired = strtotime($medicine['EXPIRY_DATE']) < time();
                    $is_out_of_stock = $medicine['QUANTITY'] <= 0;
                    $is_low_stock = $medicine['QUANTITY'] > 0 && $medicine['QUANTITY'] <= 10;
                ?>
                    <tr id="row-<?= $medicine['ID'] ?>-<?= $medicine['BATCH_ID'] ?>">
                        <td><?= $medicine['ID'] ?></td>
                        <td><?= htmlspecialchars($medicine['NAME']) ?></td>
                        <td><?= htmlspecialchars($medicine['PACKING']) ?></td>
                        <td><?= htmlspecialchars($medicine['GENERIC_NAME']) ?></td>
                        <td>
                            <span class="view-mode"><?= $medicine['BATCH_ID'] ?></span>
                            <input type="text" name="batch_id" value="<?= $medicine['BATCH_ID'] ?>" class="edit-mode">
                        </td>
                        <td>
                            <span class="view-mode">
                                <?= date('d M Y', strtotime($medicine['EXPIRY_DATE'])) ?>
                                <?php if ($is_expired): ?>
                                    <span class="status-expired">Expired</span>
                                <?php endif; ?>
                            </span>
                            <input type="date" name="expiry_date" value="<?= $medicine['EXPIRY_DATE'] ?>" class="edit-mode">
                        </td>
                        <td>
                            <span class="view-mode">
                                <?= $medicine['QUANTITY'] ?>
                                <?php if ($is_out_of_stock): ?>
                                    <span class="status-out">Out</span>
                                <?php elseif ($is_low_stock): ?>
                                    <span class="status-low">Low</span>
                                <?php endif; ?>
                            </span>
                            <input type="number" name="quantity" value="<?= $medicine['QUANTITY'] ?>" class="edit-mode">
                        </td>
                        <td>
                            <span class="view-mode">₹<?= number_format($medicine['MRP'], 2) ?></span>
                            <input type="number" step="0.01" name="mrp" value="<?= $medicine['MRP'] ?>" class="edit-mode">
                        </td>
                        <td>
                            <span class="view-mode">₹<?= number_format($medicine['RATE'], 2) ?></span>
                            <input type="number" step="0.01" name="rate" value="<?= $medicine['RATE'] ?>" class="edit-mode">
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn edit-btn" onclick="toggleEditMode(this)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn save-btn" style="display: none;" onclick="saveChanges(this)">
                                    <i class="fas fa-save"></i>
                                </button>
                                <button class="action-btn delete-btn" onclick="deleteStockItem('<?= $medicine['ID'] ?>', '<?= $medicine['BATCH_ID'] ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10" style="text-align: center;">No medicine stock data found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <a href="home.php" class="btn-back">Go Back</a>
</div>

<script>
// Your existing JavaScript code remains unchanged
// Toggle edit mode function
function toggleEditMode(button) {
    const row = button.closest('tr');
    const editBtn = row.querySelector('.edit-btn');
    const saveBtn = row.querySelector('.save-btn');
    
    // Toggle editing class on the row
    row.classList.toggle('editing');
    
    // Toggle button visibility
    editBtn.style.display = editBtn.style.display === 'none' ? 'inline-flex' : 'none';
    saveBtn.style.display = saveBtn.style.display === 'none' ? 'inline-flex' : 'none';
}

// Save changes function
function saveChanges(button) {
    const row = button.closest('tr');
    const id = row.id.split('-')[1];
    const batch_id = row.id.split('-')[2];
    
    // Get all editable fields
    const fields = [
        { name: 'BATCH_ID', input: row.querySelector('input[name="batch_id"]') },
        { name: 'EXPIRY_DATE', input: row.querySelector('input[name="expiry_date"]') },
        { name: 'QUANTITY', input: row.querySelector('input[name="quantity"]') },
        { name: 'MRP', input: row.querySelector('input[name="mrp"]') },
        { name: 'RATE', input: row.querySelector('input[name="rate"]') }
    ];
    
    // Prepare updates
    const updates = fields.map(field => {
        return {
            field: field.name,
            value: field.input.value
        };
    });
    
    // Send updates to server
    Promise.all(updates.map(update => {
        return fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `update_id=${encodeURIComponent(id)}&batch_id=${encodeURIComponent(batch_id)}&field=${encodeURIComponent(update.field)}&value=${encodeURIComponent(update.value)}`
        })
        .then(response => response.json());
    }))
    .then(results => {
        if (results.every(result => result.status === 'success')) {
            // Update the view mode displays
            updates.forEach(update => {
                const field = update.field.toLowerCase().replace('_', '');
                const span = row.querySelector(`td:nth-child(${getColumnIndex(update.field)}) .view-mode`);
                if (span) {
                    if (update.field === 'EXPIRY_DATE') {
                        span.innerHTML = formatDate(update.value);
                        updateExpiryBadge(row, update.value);
                    } else if (update.field === 'MRP' || update.field === 'RATE') {
                        span.textContent = '₹' + parseFloat(update.value).toFixed(2);
                    } else if (update.field === 'QUANTITY') {
                        span.innerHTML = update.value;
                        updateQuantityBadge(row, update.value);
                    } else {
                        span.textContent = update.value;
                    }
                }
            });
            
            // Return to view mode
            toggleEditMode(button);
            
            // Show success message
            showAlert('Medicine stock updated successfully', 'success');
        } else {
            const errors = results.filter(r => r.status === 'error').map(r => r.message);
            showAlert('Error updating: ' + errors.join(', '), 'error');
        }
    })
    .catch(error => {
        showAlert('Error: ' + error, 'error');
    });
}

// Delete stock item
function deleteStockItem(id, batch_id) {
    if (confirm('Are you sure you want to delete this medicine stock?')) {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `delete_id=${encodeURIComponent(id)}&batch_id=${encodeURIComponent(batch_id)}`
        })
        .then(response => response.json())
        .then(result => {
            if (result.status === 'success') {
                // Remove the row from the table
                const row = document.getElementById(`row-${id}-${batch_id}`);
                if (row) {
                    row.remove();
                    showAlert('Medicine stock deleted successfully', 'success');
                    
                    // Check if table is empty now
                    const tbody = document.querySelector('tbody');
                    if (tbody.children.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="10" style="text-align: center;">No medicine stock data found</td></tr>';
                    }
                }
            } else {
                showAlert('Error deleting: ' + (result.message || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            showAlert('Error: ' + error, 'error');
        });
    }
}

// Helper functions
function getColumnIndex(field) {
    const fieldsOrder = ['ID', 'NAME', 'PACKING', 'GENERIC_NAME', 'BATCH_ID', 'EXPIRY_DATE', 'QUANTITY', 'MRP', 'RATE'];
    return fieldsOrder.indexOf(field) + 1;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' });
}

function updateQuantityBadge(row, quantity) {
    const quantityCell = row.querySelector('td:nth-child(7) .view-mode');
    const qty = parseInt(quantity);
    
    // Remove existing badges
    const existingBadge = quantityCell.querySelector('.status-out, .status-low');
    if (existingBadge) {
        existingBadge.remove();
    }
    
    // Add new badge if needed
    if (qty <= 0) {
        quantityCell.innerHTML += '<span class="status-out">Out</span>';
    } else if (qty <= 10) {
        quantityCell.innerHTML += '<span class="status-low">Low</span>';
    }
}

function updateExpiryBadge(row, expiryDate) {
    const expiryCell = row.querySelector('td:nth-child(6) .view-mode');
    const isExpired = new Date(expiryDate) < new Date();
    
    // Remove existing badge
    const existingBadge = expiryCell.querySelector('.status-expired');
    if (existingBadge) {
        existingBadge.remove();
    }
    
    // Add new badge if expired
    if (isExpired) {
        expiryCell.innerHTML += '<span class="status-expired">Expired</span>';
    }
}

function showAlert(message, type) {
    const alertContainer = document.getElementById('alert-container');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    alertContainer.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script>

</body>
</html>

<?php mysqli_close($conn); ?>