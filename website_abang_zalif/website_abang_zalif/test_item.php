<?php
echo "<pre>";

require_once __DIR__ . "/lib/db.php";

$conn = db_connection();

$sql = "SELECT [item_ID], [item], [price], [notes] FROM [Item]";

$result = odbc_exec($conn, $sql);

if (!$result) {
    die("Query failed: " . odbc_errormsg($conn));
}

while ($row = odbc_fetch_array($result)) {
    print_r($row);
    echo "\n";
}

echo "</pre>";