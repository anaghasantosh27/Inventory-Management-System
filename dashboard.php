<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

// Fetch all tables in the database
$tables_query = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $tables_query->fetch_array()) {
    $tables[] = $row[0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100">
    <!-- NOTIFICATION CODE - ADD THIS -->
    <?php if (isset($_SESSION['notification'])): ?>
    <script>
        Swal.fire({
            icon: '<?php echo $_SESSION['notification']['type']; ?>',
            title: '<?php echo $_SESSION['notification']['title']; ?>',
            text: '<?php echo $_SESSION['notification']['message']; ?>',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            toast: false,
            position: 'center'
        });
    </script>
    <?php unset($_SESSION['notification']); endif; ?>
    
    <nav class="bg-blue-500 p-4 text-white">
        <div class="container mx-auto flex justify-between">
            <h1 class="text-xl font-bold">IMS Dashboard</h1>
            <div>
                <span>Welcome, <?php echo $_SESSION['email']; ?></span>
                <a href="logout.php" class="ml-4 hover:underline">Logout</a>
            </div>
        </div>
    </nav>
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold mb-4">Database Tables</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($tables as $table): ?>
                <div class="bg-white p-4 rounded-lg shadow">
                    <h3 class="text-lg font-semibold"><?php echo $table; ?></h3>
                    <a href="manage_table.php?table=<?php echo $table; ?>" class="text-blue-500 hover:underline">Manage</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>