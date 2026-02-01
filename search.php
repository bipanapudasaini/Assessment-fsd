<?php
// public/search.php
require_once '../config/db.php';

$search = isset($_GET['q']) ? clean_input($_GET['q']) : '';

if (!$search) {
    header('Location: index.php');
    exit();
}

// Search in posts
$stmt = $conn->prepare("SELECT p.*, u.username as author, c.name as category 
                       FROM posts p 
                       JOIN users u ON p.author_id = u.id 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.status = 'published' 
                       AND (p.title LIKE ? OR p.content LIKE ? OR u.username LIKE ?) 
                       ORDER BY p.created_at DESC");
$stmt->execute(["%$search%", "%$search%", "%$search%"]);
$results = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <h1 style="margin: 2rem 0;">Search Results for "<?php echo htmlspecialchars($search); ?>"</h1>
    
    <p style="margin-bottom: 2rem;">Found <?php echo count($results); ?> results</p>
    
    <?php if(empty($results)): ?>
        <div class="card">
            <p>No results found. Try different keywords.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-2">
            <?php foreach($results as $post): ?>
                <article class="post-card">
                    <div class="post-content">
                        <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                        
                        <div class="post-excerpt">
                            <?php 
                                $excerpt = $post['excerpt'] ?: substr($post['content'], 0, 150);
                                echo htmlspecialchars($excerpt) . '...';
                            ?>
                        </div>
                        
                        <div class="post-meta">
                            <span>By <?php echo htmlspecialchars($post['author']); ?></span>
                            <span><?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                        </div>
                        
                        <a href="view.php?id=<?php echo $post['id']; ?>" class="btn btn-primary">Read More</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>