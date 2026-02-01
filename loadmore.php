<?php
// public/load_more.php
require_once '../config/db.php';

header('Content-Type: application/json');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 2;
$limit = 3;
$offset = ($page - 1) * $limit;

try {
    $stmt = $conn->prepare("SELECT p.*, u.username as author, c.name as category 
                           FROM posts p 
                           JOIN users u ON p.author_id = u.id 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.status = 'published' 
                           ORDER BY p.created_at DESC 
                           LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
    // Check if there are more posts
    $total = $conn->query("SELECT COUNT(*) as count FROM posts WHERE status = 'published'")->fetch()['count'];
    $hasMore = ($page * $limit) < $total;
    
    echo json_encode([
        'success' => true,
        'posts' => $posts,
        'hasMore' => $hasMore
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>