<?php
require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

function connectDB() {
    $uri = $_ENV['MONGODB_URI'] ?? $_SERVER['MONGODB_URI'] ?? getenv('MONGODB_URI') ?: null;

    if (!$uri) {
        throw new RuntimeException('MONGODB_URI is not configured.');
    }
    
    $client = new MongoDB\Client($uri);
    return $client->VaidyaMitra;
}
