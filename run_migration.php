<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "aplikasi_penjualan";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = file_get_contents('schema_migration.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "Migration completed successfully.";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
