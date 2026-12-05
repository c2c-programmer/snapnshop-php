
<?php

$databaseUrl = getenv("DATABASE_URL");

if (!$databaseUrl) {
    error_log("DATABASE_URL environment variable is missing.");
    http_response_code(500);
    die("Database configuration error.");
}

try {

    $db = parse_url($databaseUrl);

    $host = $db["host"];
    $port = $db["port"] ?? 5432;
    $dbname = ltrim($db["path"], "/");
    $username = urldecode($db["user"]);
    $password = urldecode($db["pass"]);

    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (Throwable $e) {

    error_log("Database connection failed: " . $e->getMessage());

    http_response_code(500);
    die("Database connection failed. Please try again later.");

}

?>
