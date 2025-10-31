<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NSB Education - Instagram Feed</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
            min-height: 100vh;
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .page-title h2 {
            color: #1f2937;
            font-size: 2.25rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .page-title p {
            color: #6b7280;
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .instagram-handle {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .instagram-handle a {
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #e1306c, #f56040, #fcaf45);
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .instagram-handle a:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(225, 48, 108, 0.3);
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .spinner {
            border: 4px solid #f3f4f6;
            border-radius: 50%;
            border-top: 4px solid #3b82f6;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Posts Grid */
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .post-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }

        .post-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .post-placeholder {
            width: 100%;
            height: 220px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
            text-align: center;
            padding: 1rem;
        }

        .post-content {
            padding: 1.25rem;
        }

        .post-date {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .post-date i {
            color: #9ca3af;
        }

        .post-caption {
            color: #374151;
            line-height: 1.6;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .post-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #f3f4f6;
        }

        .post-stats-left {
            display: flex;
            gap: 1rem;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .stat-item i {
            color: #ef4444;
            font-size: 1rem;
        }

        .stat-item.comments i {
            color: #3b82f6;
        }

        .view-post-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .view-post-btn:hover {
            background: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
        }

        /* Error Message */
        .error-message {
            text-align: center;
            color: #dc2626;
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin: 2rem 0;
            border-left: 4px solid #dc2626;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                padding: 2rem 1rem;
            }

            .page-title h2 {
                font-size: 2rem;
            }

            .posts-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include "header.html"; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="page-title">
            <h2>Our Instagram Feed</h2>
            <p>Stay connected with NSB Education through our latest updates, achievements, and educational content on Instagram.</p>
            
            <div class="instagram-handle">
                <a href="https://www.instagram.com/nsbeduindia?igsh=ZzdqbHR0NTdkMzk3" target="_blank">
                    <i class="fab fa-instagram"></i>
                    @nsbeduindia
                </a>
            </div>
        </div>

        <!-- Loading State -->
        <div id="loading" class="loading">
            <div class="spinner"></div>
            <p>Loading Instagram posts...</p>
        </div>

        <!-- Error Message -->
        <div id="error-message" class="error-message" style="display: none;">
            <h3><i class="fas fa-exclamation-triangle"></i> Instagram Setup Required</h3>
            <p><strong>To display real Instagram posts, please complete the setup process.</strong></p>
            <div style="margin: 1.5rem 0;">
                <p>Click the button below to connect your Instagram account:</p>
            </div>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="instagram-setup.php" class="view-post-btn">
                    <i class="fas fa-cog"></i> Setup Instagram API
                </a>
                <a href="https://www.instagram.com/nsbeduindia?igsh=ZzdqbHR0NTdkMzk3" target="_blank" class="view-post-btn">
                    <i class="fab fa-instagram"></i> Visit @nsbeduindia
                </a>
            </div>
        </div>

        <!-- Posts Grid -->
        <div id="posts-container" class="posts-grid" style="display: none;">
            <!-- Posts will be dynamically inserted here -->
        </div>
    </main>

    <?php include "footer.html"; ?>

    <script>
        // Function to fetch real Instagram posts  
        async function fetchRealInstagramPosts() {
            try {
                // Try to fetch from the real Instagram API endpoint
                const response = await fetch('fetch-real-instagram.php');
                
                if (!response.ok) {
                    throw new Error('API not available');
                }
                
                const result = await response.json();
                
                if (result.success && result.data && result.data.length > 0) {
                    console.log('Successfully fetched Instagram posts:', result.method);
                    if (result.message) {
                        console.log('Note:', result.message);
                    }
                    return result.data;
                } else {
                    console.error('Instagram API failed:', result.error || result.message);
                    if (result.setup_url) {
                        console.log('Setup required. Visit:', result.setup_url);
                    }
                    throw new Error('Instagram setup required: ' + (result.error || result.message));
                }
            } catch (error) {
                console.error('Error fetching Instagram posts:', error);
                // Don't return demo posts - let the error bubble up
                throw error;
            }
        }

        // Function to format date
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Function to truncate caption
        function truncateCaption(caption, maxLength = 150) {
            if (caption.length <= maxLength) return caption;
            return caption.substring(0, maxLength) + '...';
        }

        // Function to create post card HTML
        function createPostCard(post) {
            // Create a simple colored placeholder instead of trying to load external images
            const placeholderColors = [
                '#4f46e5', '#7c3aed', '#dc2626', '#059669', '#ea580c', 
                '#1d4ed8', '#be185d', '#0891b2', '#16a34a', '#be123c',
                '#6366f1', '#0f766e', '#a21caf', '#b45309', '#ec4899',
                '#0d9488', '#7c2d12'
            ];
            const colorIndex = parseInt(post.id) % placeholderColors.length;
            const bgColor = placeholderColors[colorIndex];
            
            // Extract topic from caption for placeholder text
            let placeholderText = 'NSB Education';
            if (post.caption.includes('🎓')) placeholderText = 'Academic Excellence';
            else if (post.caption.includes('📚')) placeholderText = 'New Semester';
            else if (post.caption.includes('🏆')) placeholderText = 'Champions';
            else if (post.caption.includes('💡')) placeholderText = 'Innovation';
            else if (post.caption.includes('🌟')) placeholderText = 'Faculty Spotlight';
            else if (post.caption.includes('📖')) placeholderText = 'Library Update';
            else if (post.caption.includes('🎭')) placeholderText = 'Cultural Fest';
            else if (post.caption.includes('🔬')) placeholderText = 'Science Lab';
            else if (post.caption.includes('🌱')) placeholderText = 'Green Campus';
            else if (post.caption.includes('🏅')) placeholderText = 'Sports Champions';
            
            return `
                <article class="post-card">
                    <div class="post-placeholder" style="background: ${bgColor};">
                        <div>${placeholderText}</div>
                    </div>
                    
                    <div class="post-content">
                        <div class="post-date">
                            <i class="far fa-calendar"></i>
                            ${formatDate(post.timestamp)}
                        </div>
                        
                        <p class="post-caption">${truncateCaption(post.caption, 120)}</p>
                        
                        <div class="post-stats">
                            <div class="post-stats-left">
                                <div class="stat-item">
                                    <i class="fas fa-heart"></i>
                                    <span>${post.like_count}</span>
                                </div>
                                <div class="stat-item comments">
                                    <i class="fas fa-comment"></i>
                                    <span>${post.comments_count}</span>
                                </div>
                            </div>
                            <a href="${post.permalink}" target="_blank" class="view-post-btn">
                                <i class="fab fa-instagram"></i> View Post
                            </a>
                        </div>
                    </div>
                </article>
            `;
        }

        // Function to load Instagram posts
        async function loadInstagramPosts() {
            const loadingElement = document.getElementById('loading');
            const errorElement = document.getElementById('error-message');
            const postsContainer = document.getElementById('posts-container');

            try {
                // Show loading
                loadingElement.style.display = 'block';
                errorElement.style.display = 'none';
                postsContainer.style.display = 'none';

                // Attempt to fetch real Instagram posts
                const posts = await fetchRealInstagramPosts();

                if (!posts || posts.length === 0) {
                    throw new Error('No posts found');
                }

                // Generate HTML for all posts
                const postsHTML = posts.map(post => createPostCard(post)).join('');
                postsContainer.innerHTML = postsHTML;

                // Hide loading and show posts
                loadingElement.style.display = 'none';
                postsContainer.style.display = 'grid';

            } catch (error) {
                console.error('Error loading Instagram posts:', error);
                
                // Show error message
                loadingElement.style.display = 'none';
                errorElement.style.display = 'block';
                postsContainer.style.display = 'none';
            }
        }

        // Load posts when page loads
        document.addEventListener('DOMContentLoaded', loadInstagramPosts);

        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>