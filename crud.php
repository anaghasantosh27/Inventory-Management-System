<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$table = $_POST['table'] ?? $_GET['table'];

// Fetch primary keys
$primary_keys = [];
$index_query = $conn->query("SHOW INDEX FROM $table WHERE Key_name = 'PRIMARY'");
while ($row = $index_query->fetch_assoc()) {
    $primary_keys[] = $row['Column_name'];
}

// Build conditions for DELETE
$conditions = [];
foreach ($primary_keys as $pk) {
    if (isset($_GET[$pk])) {
        $conditions[] = "$pk = '" . $conn->real_escape_string($_GET[$pk]) . "'";
    }
}
$condition_str = implode(" AND ", $conditions);

// Delete operation
if (isset($_GET['delete'])) {
    // Get item details before deleting
    $item_query = $conn->query("SELECT * FROM $table WHERE $condition_str");
    $item = $item_query->fetch_assoc();
    
    $sql = "DELETE FROM $table WHERE $condition_str";
    if ($conn->query($sql) === TRUE) {
        // Get item name for notification
        $item_name = $item['ProductName'] ?? $item['CategoryName'] ?? $item['SupplierName'] ?? $item['Username'] ?? $item['name'] ?? 'Record';
        
        setNotification(
            'Deleted Successfully!',
            "$item_name has been removed from " . ucfirst($table),
            'success'
        );
    } else {
        setNotification(
            'Error!',
            'Failed to delete record: ' . $conn->error,
            'error'
        );
    }
    header("Location: manage_table.php?table=$table");
    exit();
}

// Create operation
if (isset($_POST['create'])) {
    $columns = [];
    $values = [];
    $item_name = '';
    $item_price = '';
    $quantity = '';
    
    foreach ($_POST as $key => $value) {
        if ($key != 'table' && $key != 'create' && $value !== '') {
            $columns[] = $key;
            $values[] = "'" . $conn->real_escape_string($value) . "'";
            
            // Capture details for notification
            if (stripos($key, 'name') !== false || $key == 'CategoryName' || $key == 'ProductName' || $key == 'SupplierName') {
                $item_name = $value;
            }
            if (stripos($key, 'price') !== false || $key == 'UnitPrice') {
                $item_price = $value;
            }
            if (stripos($key, 'quantity') !== false || $key == 'QuantityOnHand' || $key == 'QuantityOrdered') {
                $quantity = $value;
            }
        }
    }
    
    $columns_str = implode(", ", $columns);
    $values_str = implode(", ", $values);
    $sql = "INSERT INTO $table ($columns_str) VALUES ($values_str)";
    
    if ($conn->query($sql) === TRUE) {
        // Build notification message
        $message = ($item_name ? $item_name : "New record") . " added to " . ucfirst($table);
        
        if ($item_price) {
            $message .= " for ₹" . number_format($item_price, 2);
        }
        if ($quantity) {
            $message .= " (Qty: $quantity)";
        }
        
        setNotification(
            'Added Successfully! ✓',
            $message,
            'success'
        );
    } else {
        setNotification(
            'Error!',
            'Failed to add record: ' . $conn->error,
            'error'
        );
    }
    header("Location: manage_table.php?table=$table");
    exit();
}

$conn->close();
?>