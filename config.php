<?php
require_once __DIR__ . '/vendor/autoload.php';

$mongoUri = 'mongodb+srv://junaidsayyed778_db_user:7XsxWfLBb2Iv5b0p@mini-projects.h0pi2ko.mongodb.net/php-tudo';
$dbName   = 'todo_db';
$collName = 'tasks';

try {
    $client     = new MongoDB\Client($mongoUri);
    $db         = $client->selectDatabase($dbName);
    $collection = $db->selectCollection($collName);
} catch (Throwable $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'DB Connection Failed: ' . $e->getMessage()]));
}
?>