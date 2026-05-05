<?php
require_once 'config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            if ($method !== 'POST') throw new Exception('POST required');
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['title'])) throw new Exception('Title is required');

            $res = $collection->insertOne([
                'title'      => trim($data['title']),
                'completed'  => false,
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);
            echo json_encode(['success' => true, 'id' => $res->getInsertedId()]);
            break;

        case 'update':
            if ($method !== 'POST') throw new Exception('POST required');
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || !array_key_exists('completed', $data)) 
                throw new Exception('ID and completed status required');

            $res = $collection->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($data['id'])],
                ['$set' => ['completed' => (bool)$data['completed']]]
            );
            echo json_encode(['success' => $res->getModifiedCount() > 0]);
            break;

        case 'delete':
            if ($method !== 'POST') throw new Exception('POST required');
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id'])) throw new Exception('ID required');

            $res = $collection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($data['id'])]);
            echo json_encode(['success' => $res->getDeletedCount() > 0]);
            break;

        case 'list':
            $filter = $_GET['filter'] ?? 'all';
            $query = match($filter) {
                'completed' => ['completed' => true],
                'pending'   => ['completed' => false],
                default     => []
            };

            $cursor = $collection->find($query, ['sort' => ['created_at' => -1]]);
            $tasks = [];
            foreach ($cursor as $doc) {
                $doc['id'] = $doc['_id']->__toString();
                unset($doc['_id']);
                $tasks[] = $doc;
            }
            echo json_encode(['success' => true, 'tasks' => $tasks]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>