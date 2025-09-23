<?php
include('db_connection.php');

$name = $_GET['name'];
$sql = "SELECT address, contact FROM customer WHERE NAME = '$name' LIMIT 1";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    echo json_encode(array(
        'address' => $row['address'],
        'contact' => $row['contact']
    ));
} else {
    echo json_encode(null);
}
?>