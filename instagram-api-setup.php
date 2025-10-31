<?php
/**
 * Instagram Real Posts Fetcher
 * This file sets up real Instagram API integration
 */

// Instagram Basic Display API Configuration
class InstagramAPI {
    private $app_id;
    private $app_secret;
    private $redirect_uri;
    private $access_token;
    
    public function __construct($app_id, $app_secret, $redirect_uri) {
        $this->app_id = $app_id;
        $this->app_secret = $app_secret;
        $this->redirect_uri = $redirect_uri;
    }
    
    /**
     * Get authorization URL for Instagram login
     */
    public function getAuthUrl() {
        $params = array(
            'client_id' => $this->app_id,
            'redirect_uri' => $this->redirect_uri,
            'scope' => 'user_profile,user_media',
            'response_type' => 'code'
        );
        
        return 'https://api.instagram.com/oauth/authorize?' . http_build_query($params);
    }
    
    /**
     * Exchange authorization code for access token
     */
    public function getAccessToken($code) {
        $url = 'https://api.instagram.com/oauth/access_token';
        
        $params = array(
            'client_id' => $this->app_id,
            'client_secret' => $this->app_secret,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->redirect_uri,
            'code' => $code
        );
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    /**
     * Get user's Instagram media
     */
    public function getUserMedia($access_token, $limit = 25) {
        $url = "https://graph.instagram.com/me/media";
        $params = array(
            'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
            'access_token' => $access_token,
            'limit' => $limit
        );
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . '?' . http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    /**
     * Get media insights (likes, comments, etc.)
     */
    public function getMediaInsights($media_id, $access_token) {
        $url = "https://graph.instagram.com/{$media_id}/insights";
        $params = array(
            'metric' => 'engagement,impressions,reach',
            'access_token' => $access_token
        );
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . '?' . http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}

// Configuration - YOU NEED TO FILL THESE VALUES
$config = array(
    'app_id' => 'YOUR_INSTAGRAM_APP_ID',
    'app_secret' => 'YOUR_INSTAGRAM_APP_SECRET',
    'redirect_uri' => 'https://yourdomain.com/instagram-callback.php'
);

// Initialize Instagram API
$instagram = new InstagramAPI($config['app_id'], $config['app_secret'], $config['redirect_uri']);

// Example usage:
if (isset($_GET['code'])) {
    // Step 2: Exchange code for access token
    $token_data = $instagram->getAccessToken($_GET['code']);
    
    if (isset($token_data['access_token'])) {
        // Save this token securely (database, file, etc.)
        $access_token = $token_data['access_token'];
        
        // Step 3: Fetch user's media
        $media_data = $instagram->getUserMedia($access_token);
        
        // Output for debugging
        header('Content-Type: application/json');
        echo json_encode($media_data, JSON_PRETTY_PRINT);
    } else {
        echo "Error getting access token: " . json_encode($token_data);
    }
} else {
    // Step 1: Redirect to Instagram authorization
    echo '<h2>Instagram API Setup</h2>';
    echo '<p>Click the link below to authorize your Instagram account:</p>';
    echo '<a href="' . $instagram->getAuthUrl() . '" target="_blank">Authorize Instagram Access</a>';
}
?>