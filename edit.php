<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$table = $_GET['table'];

$primary_keys = [];
$index_query = $conn->query("SHOW INDEX FROM $table WHERE Key_name = 'PRIMARY'");
while ($row = $index_query->fetch_assoc()) {
    $primary_keys[] = $row['Column_name'];
}

$conditions = [];
foreach ($primary_keys as $pk) {
    if (isset($_GET[$pk])) {
        $conditions[] = "$pk = '" . $_GET[$pk] . "'";
    }
}
$condition_str = implode(" AND ", $conditions);

$record_query = $conn->query("SELECT * FROM $table WHERE $condition_str");
$record = $record_query->fetch_assoc();

$columns_query = $conn->query("SHOW COLUMNS FROM $table");
$columns = [];
while ($row = $columns_query->fetch_assoc()) {
    $columns[] = $row['Field'];
}

$fk_query = $conn->query("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
                          FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                          WHERE TABLE_NAME = '$table' AND REFERENCED_TABLE_NAME IS NOT NULL");
$foreign_keys = [];
while ($row = $fk_query->fetch_assoc()) {
    $foreign_keys[$row['COLUMN_NAME']] = [
        'referenced_table' => $row['REFERENCED_TABLE_NAME'],
        'referenced_column' => $row['REFERENCED_COLUMN_NAME']
    ];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $updates = [];
    $item_name = '';
    
    foreach ($_POST as $key => $value) {
        if ($key != 'table' && $key != 'update' && $value !== '') {
            $updates[] = "$key = '" . $conn->real_escape_string($value) . "'";
            
            if (stripos($key, 'name') !== false) {
                $item_name = $value;
            }
        }
    }
    
    $update_str = implode(", ", $updates);
    $sql = "UPDATE $table SET $update_str WHERE $condition_str";
    
    if ($conn->query($sql) === TRUE) {
        setNotification(
            'Updated Successfully! ✓',
            "$item_name has been updated in " . ucfirst($table),
            'success'
        );
    } else {
        setNotification(
            'Error!',
            'Failed to update record: ' . $conn->error,
            'error'
        );
    }
    header("Location: manage_table.php?table=$table");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - Edit <?php echo $table; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold mb-4">Edit Record in <?php echo $table; ?></h2>
        <a href="manage_table.php?table=<?php echo $table; ?>" class="text-blue-500 hover:underline mb-4 inline-block">Back to Manage <?php echo $table; ?></a>

        <form action="edit.php?table=<?php echo $table; ?>&<?php echo http_build_query(array_combine($primary_keys, array_map(fn($pk) => $_GET[$pk], $primary_keys))); ?>" method="POST" class="bg-white p-4 rounded-lg shadow">
            <input type="hidden" name="table" value="<?php echo $table; ?>">
            <?php foreach ($columns as $column): ?>
                <?php if (!in_array($column, $primary_keys)): ?>
                    <div class="mb-4">
                        <label for="<?php echo $column; ?>" class="block text-sm font-medium text-gray-700"><?php echo $column; ?></label>
                        <?php if (isset($foreign_keys[$column])): ?>
                            <?php
                            $fk_table = $foreign_keys[$column]['referenced_table'];
                            $fk_column = $foreign_keys[$column]['referenced_column'];
                            $fk_display = ($fk_table == 'products') ? 'ProductName' : ($fk_table == 'users' ? 'Username' : $fk_column);
                            $fk_data = $conn->query("SELECT $fk_column, $fk_display FROM $fk_table");
                            ?>
                            <select name="<?php echo $column; ?>" class="mt-1 p-2 w-full border rounded-md">
                                <option value="">Select <?php echo $column; ?></option>
                                <?php while ($fk_row = $fk_data->fetch_assoc()): ?>
                                    <option value="<?php echo $fk_row[$fk_column]; ?>" <?php if ($fk_row[$fk_column] == $record[$column]) echo 'selected'; ?>>
                                        <?php echo $fk_row[$fk_display]; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="<?php echo $column; ?>" name="<?php echo $column; ?>" value="<?php echo $record[$column]; ?>" class="mt-1 p-2 w-full border rounded-md">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <button type="submit" name="update" class="bg-blue-500 text-white p-2 rounded-md hover:bg-blue-600">Update Record</button>
        </form>
    </div>
</body>
</html>
<?php $conn->close(); ?>