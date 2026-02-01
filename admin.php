<?php
// public/admin.php
require_once '../config/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['message'] = 'Access denied. Admin only.';
    $_SESSION['message_type'] = 'error';
    header('Location: index.php');
    exit();
}

// Get stats
$usersCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
$postsCount = $conn->query("SELECT COUNT(*) as count FROM posts")->fetch()['count'];
$commentsCount = $conn->query("SELECT COUNT(*) as count FROM comments")->fetch()['count'];
$pendingComments = $conn->query("SELECT COUNT(*) as count FROM comments WHERE is_approved = 0")->fetch()['count'];

// Get recent posts
$recentPosts = $conn->query("SELECT p.*, u.username FROM posts p 
                            JOIN users u ON p.author_id = u.id 
                            ORDER BY p.created_at DESC LIMIT 5")->fetchAll();

// Get recent comments
$recentComments = $conn->query("SELECT c.*, u.username, p.title FROM comments c 
                               LEFT JOIN users u ON c.user_id = u.id 
                               JOIN posts p ON c.post_id = p.id 
                               ORDER BY c.created_at DESC LIMIT 5")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <h1 style="margin: 2rem 0;">Admin Dashboard</h1>
    
    <!-- Stats Cards -->
    <div class="grid grid-3" style="margin-bottom: 2rem;">
        <div class="card" style="text-align: center;">
            <h3><?php echo $usersCount; ?></h3>
            <p>Total Users</p>
        </div>
        
        <div class="card" style="text-align: center;">
            <h3><?php echo $postsCount; ?></h3>
            <p>Total Posts</p>
        </div>
        
        <div class="card" style="text-align: center;">
            <h3><?php echo $commentsCount; ?></h3>
            <p>Total Comments</p>
        </div>
    </div>
    
    <div class="grid grid-2" style="gap: 2rem;">
        <!-- Recent Posts -->
        <div class="card">
            <h3>Recent Posts</h3>
            <div style="margin-top: 1rem;">
                <?php foreach($recentPosts as $post): ?>
                    <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                        <strong><?php echo htmlspecialchars($post['title']); ?></strong>
                        <div style="font-size: 0.875rem; color: #666;">
                            By <?php echo htmlspecialchars($post['username']); ?> | 
                            <?php echo date('M d', strtotime($post['created_at'])); ?>
                            <span style="float: right; color: <?php echo $post['status'] == 'published' ? '#059669' : '#dc2626'; ?>;">
                                <?php echo ucfirst($post['status']); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Add New Post</a>
        </div>
        
        <!-- Recent Comments -->
        <div class="card">
            <h3>Recent Comments</h3>
            <?php if($pendingComments > 0): ?>
                <div class="alert alert-error" style="margin: 1rem 0;">
                    <?php echo $pendingComments; ?> comments pending approval
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 1rem;">
                <?php foreach($recentComments as $comment): ?>
                    <div style="padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                        <strong><?php echo htmlspecialchars($comment['username'] ?: 'Anonymous'); ?></strong>
                        <span style="font-size: 0.875rem; color: #666;">
                            on "<?php echo htmlspecialchars($comment['title']); ?>"
                        </span>
                        <p style="margin-top: 0.5rem; font-size: 0.9rem;">
                            <?php echo substr(htmlspecialchars($comment['content']), 0, 100); ?>...
                        </p>
                        <div style="font-size: 0.75rem; color: #888;">
                            <?php echo date('M d, H:i', strtotime($comment['created_at'])); ?>
                            <span style="color: <?php echo $comment['is_approved'] ? '#059669' : '#dc2626'; ?>; margin-left: 1rem;">
                                <?php echo $comment['is_approved'] ? 'Approved' : 'Pending'; ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card" style="margin-top: 2rem;">
        <h3>Quick Actions</h3>
        <div style="display: flex; gap: 1rem; margin-top: 1rem; flex-wrap: wrap;">
            <a href="add.php" class="btn btn-primary">Create New Post</a>
            <a href="index.php" class="btn">View All Posts</a>
            <a href="#" class="btn">Manage Categories</a>
            <a href="#" class="btn">Manage Users</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>