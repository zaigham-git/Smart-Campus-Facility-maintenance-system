<?php
// Vercel Environment Variables se values lega (local ke liye fallback bhi hai)
$host     = getenv('DB_HOST') ?: 'aws-0-eu-west-2.pooler.supabase.com';
$port     = getenv('DB_PORT') ?: '6543'; // Transaction Pooler ke liye 6543, Direct ke liye 5432
$database = getenv('DB_NAME') ?: 'postgres';
$username = getenv('DB_USER') ?: 'postgres.izlcwtsdvtgicgunrtuh';
$password = getenv('DB_PASS') ?: 'ZaighamSoftware';

$dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=require";

try {
    $conn = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}
?>