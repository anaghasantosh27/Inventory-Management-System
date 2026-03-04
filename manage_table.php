<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

// Get table name from URL
$table = $_GET['table'];

// Fetch table columns
$columns_query = $conn->query("SHOW COLUMNS FROM $table");
$columns = [];
while ($row = $columns_query->fetch_assoc()) {
    $columns[] = $row['Field'];
}

// Fetch primary keys
$primary_keys = [];
$index_query = $conn->query("SHOW INDEX FROM $table WHERE Key_name = 'PRIMARY'");
while ($row = $index_query->fetch_assoc()) {
    $primary_keys[] = $row['Column_name'];
}

// Fetch table data
$data_query = $conn->query("SELECT * FROM $table");

// Fetch foreign key relationships (for display purposes)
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - Manage <?php echo $table; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100">
   <?php if (isset($_SESSION['notification'])): ?>
<script>
    Swal.fire({
        icon: '<?php echo $_SESSION['notification']['type']; ?>',
        title: '<?php echo $_SESSION['notification']['title']; ?>',
        html: `
            <div style="text-align: left; padding: 10px;">
                <?php 
                $lines = explode("\n", $_SESSION['notification']['message']);
                foreach ($lines as $line) {
                    if (strpos($line, '💡') !== false) {
                        echo '<div style="background: #EBF5FF; padding: 12px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #3b82f6;">';
                        echo '<strong style="color: #3b82f6;">AI Suggestion:</strong><br>';
                        echo '<span style="color: #1e40af;">' . htmlspecialchars(str_replace('💡', '', $line)) . '</span>';
                        echo '</div>';
                    } else {
                        echo '<p style="margin: 5px 0; color: #374151;">' . htmlspecialchars($line) . '</p>';
                    }
                }
                ?>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: '👍 Got it!',
        confirmButtonColor: '#3b82f6',
        showCancelButton: true,
        cancelButtonText: 'View Suggestions',
        cancelButtonColor: '#10b981',
        timer: 6000,
        timerProgressBar: true,
        position: 'center',
        width: '650px',
        customClass: {
            popup: 'animated-popup'
        }
    }).then((result) => {
        if (result.dismiss === Swal.DismissReason.cancel) {
            // User clicked "View Suggestions" - you can redirect to products page
            window.location.href = 'manage_table.php?table=products';
        }
    });
</script>
<style>
    .animated-popup {
        animation: slideIn 0.3s ease-out;
    }
    @keyframes slideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>
<?php unset($_SESSION['notification']); endif; ?>
 
    <div class="container mx-auto p-6">
    
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold mb-4">Manage <?php echo $table; ?></h2>
        <a href="dashboard.php" class="text-blue-500 hover:underline mb-4 inline-block">Back to Dashboard</a>

        <!-- Create Form -->
        <form action="crud.php" method="POST" class="bg-white p-4 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-2">Add New Record</h3>
            <input type="hidden" name="table" value="<?php echo $table; ?>">
            <?php foreach ($columns as $column): ?>
                <?php if (!in_array($column, $primary_keys) || $table == 'salesorderdetails' || $table == 'purchaseorderdetails'): ?>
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
                                    <option value="<?php echo $fk_row[$fk_column]; ?>"><?php echo $fk_row[$fk_display]; ?></option>
                                <?php endwhile; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="<?php echo $column; ?>" name="<?php echo $column; ?>" class="mt-1 p-2 w-full border rounded-md">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <button type="submit" name="create" class="bg-blue-500 text-white p-2 rounded-md hover:bg-blue-600">Add Record</button>
        </form>

        <!-- Table Data -->
        <table class="w-full bg-white rounded-lg shadow">
            <thead>
                <tr class="bg-gray-200">
                    <?php foreach ($columns as $column): ?>
                        <th class="p-2 text-left"><?php echo $column; ?></th>
                    <?php endforeach; ?>
                    <th class="p-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $data_query->fetch_assoc()): ?>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <td class="p-2">
                                <?php
                                if (isset($foreign_keys[$column])) {
                                    $fk_table = $foreign_keys[$column]['referenced_table'];
                                    $fk_column = $foreign_keys[$column]['referenced_column'];
                                    $fk_display = ($fk_table == 'products') ? 'ProductName' : ($fk_table == 'users' ? 'Username' : $fk_column);
                                    $fk_value = $row[$column];
                                    $fk_lookup = $conn->query("SELECT $fk_display FROM $fk_table WHERE $fk_column = '$fk_value'");
                                    $fk_row = $fk_lookup->fetch_assoc();
                                    echo $fk_row[$fk_display] ?? $fk_value;
                                } else {
                                    echo $row[$column];
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="p-2">
                            <?php
                            $key_params = [];
                            foreach ($primary_keys as $pk) {
                                $key_params[] = "$pk=" . urlencode($row[$pk]);
                            }
                            $key_string = implode("&", $key_params);
                            ?>
                            <a href="edit.php?table=<?php echo $table; ?>&<?php echo $key_string; ?>" class="text-blue-500 hover:underline">Edit</a>
                            <a href="crud.php?table=<?php echo $table; ?>&<?php echo $key_string; ?>&delete=1" class="text-red-500 hover:underline ml-2" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php $conn->close(); ?>