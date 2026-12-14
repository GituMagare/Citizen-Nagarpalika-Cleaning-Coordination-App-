
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host     = "127.0.0.1";
$user     = "root";
$password = "Gitu@2026";
$database = "nagarpalika_cleaning";
$port     = 3306;

try {
    $conn = new mysqli(
        $host,
        $user,
        $password,
        $database,
        $port
    );

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {
    error_log("DB connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Could not connect to the database. Please try again later.");
}
