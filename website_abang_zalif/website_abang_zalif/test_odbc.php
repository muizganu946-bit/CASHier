<?php
echo "<pre>";

$dbPath = __DIR__ . DIRECTORY_SEPARATOR . "database" . DIRECTORY_SEPARATOR . "booth.accdb";

echo "Database path:\n";
echo $dbPath . "\n\n";

echo "File exists?\n";
var_dump(file_exists($dbPath));

echo "\nTest direct path connection:\n";

$dsn = "Driver={Microsoft Access Driver (*.mdb, *.accdb)};Dbq=" . $dbPath . ";";

$conn = odbc_connect($dsn, "", "");

if (!$conn) {
    echo "FAILED\n";
    echo odbc_errormsg();
} else {
    echo "SUCCESS direct path connection\n";
    odbc_close($conn);
}

echo "\n\nTest DSN connection:\n";

$conn2 = odbc_connect("DSN=booth_access_db;", "", "");

if (!$conn2) {
    echo "FAILED\n";
    echo odbc_errormsg();
} else {
    echo "SUCCESS DSN connection\n";
    odbc_close($conn2);
}

echo "</pre>";