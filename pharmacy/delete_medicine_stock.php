<?php
include('db_connection.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicineId = $_POST['medicine_id'];
    $batchId = $_POST['batch_id'];
    
    // Delete the stock item
    $query = "DELETE FROM medicines_stock WHERE ID = ? AND BATCH_ID = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $medicineId, $batchId);
    $result = mysqli_stmt_execute($stmt);
    
    if ($result) {
        echo "success";
    } else {
        echo "Error deleting record: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    echo "Invalid request method";
}
?>