# MZ Blood Bridge - Complete Installation Guide

## 🩸 Welcome to MZ Blood Bridge!

MZ Blood Bridge is a complete Facebook-style blood donation social network built with pure PHP/MySQL.

---

## 📋 Requirements

- PHP 8.1 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- mod_rewrite enabled (for clean URLs)
- File upload permissions

---

## 🚀 One-Click Installation

### Step 1: Upload Files
1. Upload all files from this package to your web hosting (public_html or www directory)
2. Ensure the `uploads/` folder has write permissions (755 or 777)

### Step 2: Run Installer
1. Open your browser and navigate to: `http://yourdomain.com/install.php`
2. Fill in the installation form:
   - **Database Host**: Usually `localhost`
   - **Database Username**: Your MySQL username
   - **Database Password**: Your MySQL password
   - **Database Name**: e.g., `mz_blood_bridge`
   - **Admin Email**: Your admin email address
   - **Admin Password**: Minimum 6 characters

3. Click "Install MZ Blood Bridge"

### Step 3: Login
After successful installation:
- You'll see your admin credentials
- Click "Go to Login Page" or visit `http://yourdomain.com/login.php`
- Login with the admin credentials you set during installation

### Step 4: Security (Important!)
Delete the install.php file after installation:
```bash
rm install.php
```

---

## 📁 Project Structure

```
mz-blood-bridge/
├── install.php          # Auto-installer (delete after use)
├── database.sql         # Complete database schema
├── index.php           # Homepage
├── login.php           # Login page
├── register.php        # Registration page
├── profile.php         # User profiles
├── feed.php            # News feed
├── donors.php          # Find donors
├── emergency.php       # Emergency requests
├── chat.php            # Messenger chat
├── api/                # API endpoints
├── admin/              # Admin panel
├── includes/           # PHP includes
│   ├── db.php         # Database connection
│   ├── security.php   # Security functions
│   ├── auth.php       # Authentication
│   └── functions.php  # Helper functions
├── assets/             # CSS, JS, Images
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/            # User uploads
│   ├── profiles/
│   ├── posts/
│   ├── stories/
│   └── ...
└── email-templates/    # Email templates
```

---

## 🔧 Configuration

### Database Settings
The installer automatically creates `config.php` with your database credentials. If you need to edit manually:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'mz_blood_bridge');
```

### File Permissions
Ensure these folders are writable:
```bash
chmod 755 uploads/
chmod 755 uploads/profiles/
chmod 755 uploads/posts/
chmod 755 uploads/stories/
chmod 755 uploads/ads/
chmod 755 uploads/reports/
```

---

## ✨ Features

### User Features
- ✅ User registration & login
- ✅ Complete user profiles with photos
- ✅ Blood group & city-based filtering
- ✅ Friend system (send/accept/reject requests)
- ✅ Follow system
- ✅ Dark mode toggle
- ✅ Mobile-responsive design

### Posts & Feed
- ✅ Create posts (text, image, video)
- ✅ Blood need posts
- ✅ Donor availability posts
- ✅ Success stories
- ✅ Like/React (5 reaction types)
- ✅ Comment system with replies
- ✅ Share posts
- ✅ Save posts
- ✅ Report posts

### Emergency System
- ✅ Emergency blood requests
- ✅ Urgency levels (Critical, High, Medium, Low)
- ✅ Real-time notifications
- ✅ SMS/Email alerts

### Chat System (Khoon Se Rishta)
- ✅ One-to-one messaging
- ✅ Group chats
- ✅ Emergency donor groups
- ✅ Typing indicators
- ✅ Read receipts
- ✅ Image sharing

### Stories & Reels
- ✅ 24-hour stories
- ✅ Story views tracking
- ✅ Instagram-style reels
- ✅ Vertical video scrolling

### Referral System
- ✅ Unique referral codes
- ✅ Referral dashboard
- ✅ Badges & rewards
- ✅ Leaderboards

### Ads System
- ✅ Create & manage ads
- ✅ Target by city/blood group
- ✅ Track impressions & clicks
- ✅ Sponsored posts

### Admin Panel
- ✅ Dashboard with statistics
- ✅ User management
- ✅ Post moderation
- ✅ Request management
- ✅ Reports handling
- ✅ Ad management
- ✅ Analytics

---

## 🎨 Customization

### Colors
Edit `assets/css/style.css`:
```css
:root {
    --primary-red: #DC2626;
    --medical-green: #10B981;
    --dark-bg: #1A1A2E;
}
```

### Logo
Replace `assets/images/logo.png` with your logo.

### Email Templates
Edit HTML files in `email-templates/` folder.

---

## 🔒 Security Features

- ✅ CSRF protection on all forms
- ✅ XSS prevention (htmlspecialchars)
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ Password hashing (bcrypt)
- ✅ Session security
- ✅ File upload validation
- ✅ Rate limiting
- ✅ Role-based access control

---

## 📧 Email Configuration

To enable email notifications, configure SMTP in `includes/mailer.php`:

```php
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your@email.com';
$mail->Password = 'your-password';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;
```

---

## 🐛 Troubleshooting

### Installation fails
- Check database credentials
- Ensure MySQL version is 8.0+
- Check file permissions

### Pages show errors
- Enable error reporting in config.php:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Uploads not working
- Check folder permissions (755)
- Verify PHP upload settings in php.ini:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_file_uploads = 20
```

---

## 📞 Support

For support and updates, contact the development team.

---

## 📄 License

This software is proprietary. All rights reserved.

---

## 🙏 Credits

Developed with ❤️ for saving lives through blood donation.

**MZ Blood Bridge - Be a Hero, Donate Blood, Save Lives!**
