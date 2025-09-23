<?php
include('db_connection.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    
    $query = "DELETE FROM suppliers WHERE ID = '$id'";
    if (mysqli_query($conn, $query)) {
        echo "success";
    } else {
        echo "Error deleting supplier: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>