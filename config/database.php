<?php
require_once __DIR__ . '/../includes/errors.php';

$server = "localhost";
$username = "root";
$password = "";
$database = "ecommerce_diar";

// Any database error throws an exception: it is logged and a friendly page is shown
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connect = mysqli_connect($server, $username, $password);

try {
    mysqli_select_db($connect, $database);
} catch (mysqli_sql_exception $e) {
    $sql_file = __DIR__ . '/../setup_database.sql';
    if ($e->getCode() !== 1049 || !is_file($sql_file)) { // 1049 = unknown database
        throw $e;
    }
    // New device: create the database and its tables from setup_database.sql
    mysqli_multi_query($connect, file_get_contents($sql_file));
    do {
        if ($result = mysqli_store_result($connect)) {
            mysqli_free_result($result);
        }
    } while (mysqli_more_results($connect) && mysqli_next_result($connect));
    mysqli_select_db($connect, $database);
}
mysqli_set_charset($connect, 'utf8mb4');
