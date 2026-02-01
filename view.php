<?php
// public/view.php
require_once '../config/db.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$post_id = (int)$_GET['id'];

// Get post details
$stmt = $conn->prepare("SELECT p.*, u.username as author, c.name as category 
                       FROM posts p 
                       JOIN users u ON p.author_id = u.id 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.status = 'published'");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit();
}

// Get comments for this post
$stmt = $conn->prepare("SELECT c.*, u.username 
                       FROM comments c 
                       LEFT JOIN users u ON c.user_id = u.id 
                       WHERE c.post_id = ? AND c.is_approved = 1 
                       ORDER BY c.created_at DESC");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll();

// Handle comment submission
if (isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = clean_input($_POST['content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, content, is_approved) VALUES (?, ?, ?, ?)");
        // Auto-approve comments for admins, others need approval
        $is_approved = ($_SESSION['role'] == 'admin') ? 1 : 0;
        $stmt->execute([$post_id, $_SESSION['user_id'], $content, $is_approved]);
        
        $_SESSION['message'] = $is_approved ? 'Comment posted!' : 'Comment submitted for approval';
        $_SESSION['message_type'] = 'success';
        header("Location: view.php?id=$post_id");
        exit();
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <article class="card">
        <?php if($post['category']): ?>
            <span style="color: #2563eb; font-size: 0.875rem;"><?php echo htmlspecialchars($post['category']); ?></span>
        <?php endif; ?>
        
        <h1 style="margin: 1rem 0;"><?php echo htmlspecialchars($post['title']); ?></h1>
        
        <div class="post-meta" style="margin-bottom: 2rem;">
            <span>By <?php echo htmlspecialchars($post['author']); ?></span>
            <span><?php echo date('F d, Y', strtotime($post['created_at'])); ?></span>
        </div>
        
        <div style="line-height: 1.8; font-size: 1.1rem;">
            <?php echo nl2br(htmlspecialchars($post['content'])); ?>
        </div>
        
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <div style="margin-top: 2rem;">
                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn">Edit Post</a>
                <a href="delete.php?id=<?php echo $post['id']; ?>" 
                   class="btn btn-danger" 
                   onclick="return confirm('Are you sure?')">Delete Post</a>
            </div>
        <?php endif; ?>
    </article>
    
    <!-- Comments Section -->
    <div class="card" style="margin-top: 2rem;">
        <h2>Comments (<?php echo count($comments); ?>)</h2>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <form method="POST" action="" style="margin: 1.5rem 0;">
                <div class="form-group">
                    <label for="content">Add a comment:</label>
                    <textarea id="content" name="content" class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Post Comment</button>
            </form>
        <?php else: ?>
            <p><a href="login.php">Login</a> to post a comment.</p>
        <?php endif; ?>
        
        <div style="margin-top: 2rem;">
            <?php if(empty($comments)): ?>
                <p>No comments yet. Be the first to comment!</p>
            <?php else: ?>
                <?php foreach($comments as $comment): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid #eee;">
                        <strong><?php echo htmlspecialchars($comment['username'] ?: 'Anonymous'); ?></strong>
                        <span style="color: #888; font-size: 0.875rem; margin-left: 1rem;">
                            <?php echo date('M d, Y', strtotime($comment['created_at'])); ?>
                        </span>
                        <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>