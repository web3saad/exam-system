# How to Get REAL Instagram Posts for @nsbeduindia

## The Problem
Instagram has completely blocked public scraping. **Demo posts are gone** - now you'll see an error message instead.

## The Solution: Instagram Basic Display API

### Step 1: Create Facebook App
1. Go to https://developers.facebook.com/
2. Click "Create App" → "Consumer" → "Instagram Basic Display"
3. Fill in app details

### Step 2: Configure Instagram Basic Display
1. Add Instagram Basic Display product to your app
2. In Instagram Basic Display settings:
   - **OAuth Redirect URIs**: `https://nsbedu.in/instagram-callback.php`
   - **Deauthorize Callback**: `https://nsbedu.in/instagram-deauth.php`
   - **Data Deletion Request**: `https://nsbedu.in/instagram-deletion.php`

### Step 3: Get Your Credentials
Copy these from your Facebook app:
- App ID: `XXXXXXXXX`
- App Secret: `XXXXXXXXX`

### Step 4: Create Config File
Create `instagram-config.php`:
```php
<?php
return [
    'app_id' => 'YOUR_APP_ID_HERE',
    'app_secret' => 'YOUR_APP_SECRET_HERE',
    'redirect_uri' => 'https://nsbedu.in/instagram-callback.php'
];
?>
```

### Step 5: Get Access Token
1. Upload `instagram-api-setup.php` to your server
2. Visit `https://nsbedu.in/instagram-api-setup.php`
3. Click "Authorize Instagram Access"
4. Login with @nsbeduindia Instagram account
5. Copy the access token

### Step 6: Store Token Securely
Save the access token in a secure file or database.

## Alternative: Use a Service (Recommended)

### Option A: Juicer.io
- Cost: $19/month
- Setup: 5 minutes
- Embed: Simple HTML code
- Benefits: Handles all API changes automatically

### Option B: SnapWidget
- Cost: Free tier available
- Setup: 10 minutes
- Features: Instagram feed widgets

### Option C: LightWidget
- Cost: Free with watermark
- Setup: Instant
- Easy Instagram feed integration

## Current Status
✅ **Error message** shown instead of demo posts
✅ **Header/Footer** includes restored
✅ **Professional design** maintained
❌ **Real Instagram posts** require API setup

## Quick Fix: Third-Party Service
If you want real posts TODAY:
1. Sign up for Juicer.io or SnapWidget
2. Connect your @nsbeduindia account
3. Get embed code
4. Replace the posts container with embed code

**Would you like me to help you set up the Instagram API, or would you prefer to use a third-party service?**