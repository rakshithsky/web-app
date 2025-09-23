<?php
include('db_connection.php');

if (!$conn) {
    die(json_encode(['error' => 'Database connection failed']));
}

$query = isset($_GET['query']) ? trim($_GET['query']) : '';

if (empty($query)) {
    echo json_encode([]);
    exit;
}

// Case-insensitive search with proper ordering
$sql = "SELECT name FROM medicines_stock 
        WHERE LOWER(name) LIKE LOWER(CONCAT('%', ?, '%'))
        AND quantity > 0
        ORDER BY 
          CASE 
            WHEN LOWER(name) LIKE LOWER(CONCAT(?, '%')) THEN 1 
            WHEN LOWER(name) LIKE LOWER(CONCAT('% ', ?, '%')) THEN 2 
            ELSE 3 
          END,
        name ASC
        LIMIT 10";

$stmt = mysqli_prepare($conn, $sql);
$searchParam = $_GET['query'];
mysqli_stmt_bind_param($stmt, "sss", $searchParam, $searchParam, $searchParam);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$suggestions = [];
while ($row = mysqli_fetch_assoc($result)) {
    $suggestions[] = $row['name']; // Returns exact case from database
}

header('Content-Type: application/json');
echo json_encode($suggestions);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>