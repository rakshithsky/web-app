<?php
include('db_connection.php');

$query = $_GET['query'];
$sql = "SELECT NAME FROM customer WHERE NAME LIKE '%$query%' LIMIT 10";
$result = mysqli_query($conn, $sql);

$suggestions = array();
while ($row = mysqli_fetch_assoc($result)) {
    $suggestions[] = $row['NAME'];
}

echo json_encode($suggestions);
?>