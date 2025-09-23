<?php
// Include your database connection
include('db_connection.php');

// Initialize message
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $deleteId = mysqli_real_escape_string($conn, $_POST['delete_id']);

        // Check if customer exists
        $checkQuery = "SELECT * FROM customer WHERE ID = '$deleteId'";
        $result = mysqli_query($conn, $checkQuery);

        if ($result && mysqli_num_rows($result) > 0) {
            // Customer exists, proceed to delete
            $deleteQuery = "DELETE FROM customer WHERE ID = '$deleteId'";
            if (mysqli_query($conn, $deleteQuery)) {
                $message = "Customer deleted successfully!";
            } else {
                $message = "Error deleting customer: " . mysqli_error($conn);
            }
        } else {
            $message = "No customer with ID $deleteId found.";
        }
    }
}

// Close connection after process
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Customer</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fef9f0;
            padding: 30px;
        }
        .container {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px #ccc;
            text-align: center;
        }
        h2 {
            color: #c94c4c;
            margin-bottom: 20px;
        }
        form {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        label {
            margin-top: 10px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 80%;
        }
        button {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #c94c4c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background-color: #a63d3d;
        }
        .message {
            margin-top: 15px;
            color: red;
            font-size: 15px;
        }
        .success {
            color: green;
        }
        .back-button {
            margin-top: 15px;
            display: inline-block;
            padding: 10px 20px;
            background-color: #2c786c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
        }
        .back-button:hover {
            background-color: #1f5a4c;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Delete Customer</h2>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo (strpos($message, 'successfully') !== false) ? 'success' : ''; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label for="delete_id">Enter Customer ID to Delete:</label>
        <input type="text" name="delete_id" id="delete_id" required>

        <button type="submit">Delete</button>
    </form>

    <a href="manage_customer.php" class="back-button">Go Back to Manage Customers</a>
</div>

</body>
</html>

<?php
// Close connection finally
mysqli_close($conn);
?>
