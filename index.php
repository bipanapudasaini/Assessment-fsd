<?php
// public/index.php
require_once '../config/db.php';

// Get search query if exists
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$author = isset($_GET['author']) ? clean_input($_GET['author']) : '';

// Get posts with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 3;
$offset = ($page - 1) * $limit;

// Build query for posts
$query = "SELECT p.*, u.username as author, c.name as category 
          FROM posts p 
          JOIN users u ON p.author_id = u.id 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.status = 'published'";

$params = [];

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($author) {
    $query .= " AND u.username = ?";
    $params[] = $author;
}

$query .= " ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM posts p 
               JOIN users u ON p.author_id = u.id 
               WHERE p.status = 'published'";

if ($search) {
    $countQuery .= " AND (p.title LIKE ? OR p.content LIKE ?)";
}

if ($author) {
    $countQuery .= " AND u.username = ?";
}

$stmt = $conn->prepare($countQuery);
$stmt->execute($params);
$totalPosts = $stmt->fetch()['total'];
$totalPages = ceil($totalPosts / $limit);
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin: 2rem 0;">
        <h1>Latest Posts</h1>
        
        <form method="GET" action="" class="search-form">
            <input type="text" name="search" class="search-input" 
                   placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">Search</button>
        </form>
    </div>
    
    <?php if($search): ?>
        <p>Search results for: <strong><?php echo htmlspecialchars($search); ?></strong></p>
    <?php endif; ?>
    
    <div id="posts-container" class="grid grid-2">
        <?php if(empty($posts)): ?>
            <div class="card">
                <p>No posts found.</p>
            </div>
        <?php else: ?>
            <?php foreach($posts as $post): ?>
                <article class="post-card">
                    <div class="post-content">
                        <?php if($post['category']): ?>
                            <span style="color: #2563eb; font-size: 0.875rem;"><?php echo htmlspecialchars($post['category']); ?></span>
                        <?php endif; ?>
                        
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
                        
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <div style="margin-top: 1rem;">
                                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn">Edit</a>
                                <a href="delete.php?id=<?php echo $post['id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php if($totalPosts > count($posts)): ?>
        <div style="text-align: center; margin: 2rem 0;">
            <button id="load-more-btn" class="btn btn-primary" onclick="loadMorePosts()">
                Load More Posts
            </button>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>