<?php
/**
 * Instagram Basic Display API Setup
 * Step-by-step setup for real Instagram posts
 */

// Step 1: Configuration
$config = [
    'app_id' => 'YOUR_INSTAGRAM_APP_ID', // Replace with your Instagram App ID
    'app_secret' => 'YOUR_INSTAGRAM_APP_SECRET', // Replace with your Instagram App Secret
    'redirect_uri' => 'https://nsb.edu.in/instagram-callback.php', // Your domain callback
    'scope' => 'user_profile,user_media'
];

// Step 2: Authorization URL Generator
function getInstagramAuthUrl($config) {
    $params = http_build_query([
        'client_id' => $config['app_id'],
        'redirect_uri' => $config['redirect_uri'],
        'scope' => $config['scope'],
        'response_type' => 'code'
    ]);
    
    return 'https://api.instagram.com/oauth/authorize?' . $params;
}

// Step 3: Exchange code for access token
function getAccessToken($code, $config) {
    $url = 'https://api.instagram.com/oauth/access_token';
    
    $data = [
        'client_id' => $config['app_id'],
        'client_secret' => $config['app_secret'],
        'grant_type' => 'authorization_code',
        'redirect_uri' => $config['redirect_uri'],
        'code' => $code
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return json_decode($response, true);
}

// Step 4: Get Instagram posts with access token
function getInstagramPosts($access_token, $limit = 25) {
    $url = 'https://graph.instagram.com/me/media';
    $params = http_build_query([
        'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
        'access_token' => $access_token,
        'limit' => $limit
    ]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url . '?' . $params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    }
    
    return false;
}

// Main logic
if (isset($_GET['code'])) {
    // Step 3: We have authorization code, get access token
    $token_response = getAccessToken($_GET['code'], $config);
    
    if (isset($token_response['access_token'])) {
        $access_token = $token_response['access_token'];
        
        // Save this token securely (you should save this to a file or database)
        file_put_contents('instagram_token.txt', $access_token);
        
        echo "<h2>✅ Success! Instagram Connected</h2>";
        echo "<p>Access token saved. You can now fetch real Instagram posts.</p>";
        echo "<p><strong>Access Token:</strong> " . substr($access_token, 0, 20) . "...</p>";
        echo "<p><a href='instagram-feed.php'>View Instagram Feed</a></p>";
        
        // Test getting posts immediately
        $posts = getInstagramPosts($access_token, 10);
        if ($posts && isset($posts['data'])) {
            echo "<h3>✅ Successfully fetched " . count($posts['data']) . " posts!</h3>";
            echo "<pre>" . json_encode($posts, JSON_PRETTY_PRINT) . "</pre>";
        }
        
    } else {
        echo "<h2>❌ Error getting access token</h2>";
        echo "<pre>" . json_encode($token_response, JSON_PRETTY_PRINT) . "</pre>";
    }
    
} else {
    // Step 1: Show authorization link
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Instagram API Setup - NSB Education</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
            .step { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 10px; }
            .button { background: #e1306c; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; }
            .code { background: #f0f0f0; padding: 10px; border-radius: 5px; font-family: monospace; }
        </style>
    </head>
    <body>
        <h1>🔧 Instagram API Setup for NSB Education</h1>
        
        <div class="step">
            <h2>📋 Step 1: Create Facebook App</h2>
            <ol>
                <li>Go to <a href="https://developers.facebook.com/" target="_blank">Facebook Developers</a></li>
                <li>Click "Create App" → "Consumer"</li>
                <li>Add "Instagram Basic Display" product</li>
                <li>Get your App ID and App Secret</li>
            </ol>
        </div>
        
        <div class="step">
            <h2>⚙️ Step 2: Configure Settings</h2>
            <p>Update the configuration in this file:</p>
            <div class="code">
                app_id: YOUR_INSTAGRAM_APP_ID<br>
                app_secret: YOUR_INSTAGRAM_APP_SECRET<br>
                redirect_uri: https://nsb.edu.in/instagram-setup.php
            </div>
        </div>
        
        <?php if ($config['app_id'] !== 'YOUR_INSTAGRAM_APP_ID'): ?>
        <div class="step">
            <h2>🔐 Step 3: Authorize Instagram Account</h2>
            <p>Click the button below to connect your @nsbeduindia Instagram account:</p>
            <a href="<?php echo getInstagramAuthUrl($config); ?>" class="button">
                📱 Connect Instagram Account
            </a>
        </div>
        <?php else: ?>
        <div class="step">
            <h2>⚠️ Configuration Required</h2>
            <p>Please update the App ID and App Secret in this file first.</p>
        </div>
        <?php endif; ?>
        
        <div class="step">
            <h2>📝 Next Steps</h2>
            <p>After authorization:</p>
            <ol>
                <li>You'll get an access token</li>
                <li>The token will be saved automatically</li>
                <li>Your Instagram feed will show real posts</li>
                <li>Posts will update automatically</li>
            </ol>
        </div>
    </body>
    </html>
    <?php
}
?>