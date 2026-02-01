    </main>
    
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> SimpleBlog Platform. All rights reserved.</p>
        </div>
    </footer>
    
    <script>
    // Function for AJAX "Load More" posts
    let currentPage = 1;
    const postsPerPage = 3;
    let isLoading = false;
    
    async function loadMorePosts() {
        if (isLoading) return;
        
        isLoading = true;
        currentPage++;
        
        const loader = document.createElement('div');
        loader.className = 'loading';
        loader.textContent = 'Loading more posts...';
        document.getElementById('posts-container').appendChild(loader);
        
        try {
            const response = await fetch(`load_more.php?page=${currentPage}`);
            const data = await response.json();
            
            loader.remove();
            
            if (data.posts && data.posts.length > 0) {
                const postsContainer = document.getElementById('posts-container');
                
                data.posts.forEach(post => {
                    const postElement = document.createElement('article');
                    postElement.className = 'post-card';
                    postElement.innerHTML = `
                        <div class="post-content">
                            <h3 class="post-title">${escapeHtml(post.title)}</h3>
                            <div class="post-excerpt">${escapeHtml(post.excerpt || post.content.substring(0, 150))}...</div>
                            <div class="post-meta">
                                <span>By ${escapeHtml(post.author)}</span>
                                <span>${post.created_at}</span>
                            </div>
                            <a href="view.php?id=${post.id}" class="btn btn-primary">Read More</a>
                        </div>
                    `;
                    postsContainer.appendChild(postElement);
                });
                
                if (data.hasMore) {
                    document.getElementById('load-more-btn').style.display = 'block';
                } else {
                    document.getElementById('load-more-btn').style.display = 'none';
                }
            } else {
                document.getElementById('load-more-btn').style.display = 'none';
            }
        } catch (error) {
            console.error('Error loading more posts:', error);
            loader.remove();
        }
        
        isLoading = false;
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    </script>
</body>
</html>