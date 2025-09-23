<?php
include('db_connection.php');

if (!$conn) {
    die(json_encode(['error' => 'Database connection failed']));
}

$name = isset($_GET['name']) ? trim($_GET['name']) : '';

if (empty($name)) {
    echo json_encode(['error' => 'Medicine name is required']);
    exit;
}

// Case-insensitive search for medicine details
$sql = "SELECT name, batch_id, quantity, expiry_date, mrp 
        FROM medicines_stock 
        WHERE LOWER(name) = LOWER(?)
        AND quantity > 0 
        ORDER BY expiry_date ASC 
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    $medicine = mysqli_fetch_assoc($result);
    echo json_encode([
        'status' => 'success',
        'data' => [
            'name' => $medicine['name'], // Returns original case
            'batch_id' => $medicine['batch_id'],
            'quantity' => $medicine['quantity'],
            'expiry_date' => $medicine['expiry_date'],
            'mrp' => $medicine['mrp']
        ]
    ]);
} else {
    echo json_encode(['error' => 'Medicine not found or out of stock']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>