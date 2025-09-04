# Google OAuth Setup Guide

This guide will help you set up Google OAuth for your Event Management Portal.

## Step 1: Create Google Cloud Project

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the Google+ API and Google OAuth2 API

## Step 2: Configure OAuth 2.0 Credentials

1. In Google Cloud Console, go to "APIs & Services" > "Credentials"
2. Click "Create Credentials" > "OAuth 2.0 Client IDs"
3. Choose "Web application" as the application type
4. Set the following:
   - **Name**: Event Management Portal
   - **Authorized JavaScript origins**: 
     - `http://localhost`
     - `http://localhost:8080` (if using different port)
   - **Authorized redirect URIs**:
     - `http://localhost/EventManagement/google_callback.php`
     - `http://localhost:8080/EventManagement/google_callback.php` (if using different port)

## Step 3: Update Configuration

1. Copy your Client ID and Client Secret from Google Cloud Console
2. Open `config/google_config.php`
3. Replace the placeholder values:
   ```php
   define('GOOGLE_CLIENT_ID', 'YOUR_ACTUAL_CLIENT_ID.apps.googleusercontent.com');
   define('GOOGLE_CLIENT_SECRET', 'YOUR_ACTUAL_CLIENT_SECRET');
   ```

## Step 4: Update Database

Run the SQL commands in `db/update_user_table.sql` to add Google OAuth support:

```sql
-- Run this in your MySQL database
ALTER TABLE `user` 
ADD COLUMN `google_id` VARCHAR(255) NULL AFTER `id`,
ADD COLUMN `google_email` VARCHAR(100) NULL AFTER `google_id`,
ADD COLUMN `google_name` VARCHAR(100) NULL AFTER `google_email`,
ADD COLUMN `google_picture` VARCHAR(500) NULL AFTER `google_name`,
ADD COLUMN `auth_provider` ENUM('local', 'google') DEFAULT 'local' AFTER `google_picture`,
ADD UNIQUE KEY `google_id_unique` (`google_id`),
ADD UNIQUE KEY `email_unique` (`email`);

CREATE INDEX idx_google_id ON user(google_id);
CREATE INDEX idx_email ON user(email);
```

## Step 5: Test the Integration

1. Start your XAMPP server
2. Navigate to `http://localhost/EventManagement/register.html`
3. Click "Sign up with Google"
4. You should be redirected to Google's OAuth consent screen
5. After authorization, you'll be redirected back and logged in

## Troubleshooting

### Common Issues:

1. **"Invalid redirect URI" error**:
   - Make sure the redirect URI in Google Cloud Console exactly matches your callback URL
   - Check for trailing slashes and port numbers

2. **"Client ID not found" error**:
   - Verify your Client ID is correct in `config/google_config.php`
   - Make sure you're using the correct project in Google Cloud Console

3. **Database errors**:
   - Ensure you've run the database update SQL
   - Check that your database connection is working

4. **CURL errors**:
   - Make sure CURL is enabled in your PHP installation
   - Check your internet connection

### Security Notes:

- Never commit your Client Secret to version control
- Use environment variables in production
- Always validate the state parameter in production
- Use HTTPS in production

## Production Deployment

For production deployment:

1. Update the redirect URI to your production domain
2. Use environment variables for sensitive data
3. Enable HTTPS
4. Add proper error logging
5. Implement rate limiting
6. Add CSRF protection

## Files Created/Modified:

- `config/google_config.php` - Google OAuth configuration
- `google_auth.php` - Initiates Google OAuth flow
- `google_callback.php` - Handles OAuth callback
- `register.html` - Updated with functional Google button
- `register_submit.php` - Updated for new database structure
- `db/update_user_table.sql` - Database schema updates

## Support

If you encounter issues:
1. Check the browser console for JavaScript errors
2. Check your server error logs
3. Verify all configuration values are correct
4. Test with a simple Google OAuth example first 