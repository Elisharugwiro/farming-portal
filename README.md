# 🌾 Daily Farming Report System

A professional PHP/MySQL application for tracking gaming farming sessions with modern UI, mobile-friendly design, and comprehensive admin dashboard.

## ✨ Features

### Landing Page (`index.php`)
- Clean, modern form for submitting daily farming reports
- Fields: Account ID, Level, Combat Power, Start/End Time, Kinah Earned
- Optional notes and **multi-screenshot upload (up to 5 images)**
- Real-time file upload preview with image thumbnails
- Success/error notifications
- Mobile-responsive design

### Admin Dashboard (`admin.php`)
- **Summary Cards**: Total reports, kinah earned, hours played, paid/unpaid status
- **Top 5 Performers**: Ranked by Kinah/Hour efficiency
- **Complete Reports Table**: 
  - All farming sessions with hover effects
  - Clickable badges to toggle Paid/Unpaid status
  - Clickable badges to toggle Delivered/Not Delivered status
  - **Multi-screenshot gallery (up to 5 images per report)**
  - Screenshot preview on hover with numbered badges
  - Kinah/Hour calculation for each session
  - Date tracking
  - **CRUD Actions**: Edit ✏️ and Delete 🗑️ buttons for each report

### CRUD Operations
- **Create**: Submit new reports via `index.php` with up to 5 screenshots
- **Read**: View all reports in admin dashboard with image galleries
- **Update**: Edit existing reports via `edit.php` with full field editing and screenshot management
- **Delete**: Remove reports with confirmation dialog (auto-deletes all screenshots)

### Backend Processing
- **Secure Input Handling**: Filter & validate all inputs
- **SQL Injection Protection**: PDO prepared statements
- **File Upload Security**: Type validation, size limits, unique filenames
- **Automatic Calculations**: Time played in hours, Kinah/Hour rates
- **Error Handling**: Comprehensive try-catch blocks

## 🚀 Installation

### 1. Database Setup
```sql
-- For NEW installations:
mysql -u root -p < database_schema.sql

-- For EXISTING databases (already have farming_reports table):
mysql -u root -p < migration_add_screenshots.sql

-- Or run manually:
CREATE DATABASE farming_reports;
USE farming_reports;
-- [Copy SQL from farming_db_schema artifact]
```

### 2. File Structure
```
project/
├── index.php                      # Landing/submission page
├── admin.php                      # Admin dashboard
├── edit.php                       # Edit report page
├── submit.php                     # Form processing
├── delete.php                     # Delete report handler
├── update_status.php              # AJAX status updates
├── config.php                     # Database config
├── style.css                      # Professional styling
├── migration_add_screenshots.sql  # Migration for existing DBs
├── uploads/                       # Screenshot storage (auto-created)
└── README.md                      # This file
```

### 3. Configuration
Edit `config.php` with your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'farming_reports');
```

### 4. Permissions
```bash
chmod 755 uploads/
chmod 644 *.php
chmod 644 style.css
```

## 📊 Database Schema

```sql
farming_reports table:
- id (PK, AUTO_INCREMENT)
- account_id (VARCHAR 100)
- level (INT)
- combat_power (INT)
- start_time (TIME)
- end_time (TIME)
- kinah_earned (BIGINT)
- time_played (DECIMAL 5,2)
- delivered (TINYINT 0/1)
- paid (TINYINT 0/1)
- note (TEXT)
- screenshot_path (VARCHAR 255) - Image 1
- screenshot_path_2 (VARCHAR 255) - Image 2
- screenshot_path_3 (VARCHAR 255) - Image 3
- screenshot_path_4 (VARCHAR 255) - Image 4
- screenshot_path_5 (VARCHAR 255) - Image 5
- date_submitted (TIMESTAMP)
```

## 🎨 UI Features

- **Gradient Background**: Purple gradient theme
- **Modern Cards**: Clean white cards with shadows
- **Responsive Grid**: Auto-adjusts for mobile/tablet/desktop
- **Hover Effects**: Smooth transitions on tables and buttons
- **Badge System**: Color-coded status indicators
- **File Upload**: Custom styled with live preview
- **Alert System**: Success/error notifications
- **Top Performers**: Ranked list with medals
- **🆕 Modern Lightbox Gallery**:
  - Full-screen image viewer with smooth animations
  - Previous/Next navigation with arrow keys (← →)
  - Thumbnail strip at bottom
  - Image counter (e.g., "2 / 5")
  - Click thumbnails to jump to image
  - Close with X button or ESC key
  - Click background to close
  - Smooth zoom and fade animations
  - Loading spinner for large images

## 🔐 Security Features

1. **Input Validation**: All fields sanitized and validated
2. **SQL Injection Prevention**: PDO prepared statements
3. **File Upload Security**: 
   - Type checking (MIME type validation)
   - Size limits (5MB max per image)
   - Unique filenames (no overwrites)
   - Allowed extensions: JPG, PNG, WebP
   - Maximum 5 images per report
4. **Session Management**: Secure message passing
5. **Error Handling**: No sensitive data exposure
6. **Automatic Cleanup**: Orphaned screenshots deleted on report deletion

## 📱 Mobile Optimization

- Responsive grid layouts
- Touch-friendly buttons (min 44px)
- Optimized font sizes
- Stack columns on small screens
- Horizontal scroll for tables
- Mobile navigation menu

## 🎯 Usage

### Submitting a Report
1. Navigate to `index.php`
2. Fill in required fields (Account ID, Level, CP, Times, Kinah)
3. Optionally add notes and **select up to 5 screenshots**
4. Preview your images before submitting
5. Click "Submit Report"
6. System auto-calculates hours and Kinah/Hour

### Admin Functions
1. Navigate to `admin.php`
2. View summary statistics at top
3. Check top 5 performers by efficiency
4. Click "PAID"/"UNPAID" badges to toggle payment status
5. Click "YES"/"NO" badges to toggle delivery status
6. **🆕 Click any screenshot thumbnail to open modern lightbox gallery:**
   - View full-size images
   - Navigate with arrow buttons or keyboard (← →)
   - Jump between images using thumbnail strip
   - Close with X button or ESC key
7. Click ✏️ **Edit** button to modify any report
8. Click 🗑️ **Delete** button to remove a report (with confirmation)

### Editing Reports
1. Click the ✏️ edit icon on any report
2. Modify any fields (Account, Level, CP, Times, Kinah, Notes)
3. Toggle Delivered/Paid checkboxes
4. **Manage screenshots:**
   - View current screenshots (numbered 1-5)
   - Check boxes to delete specific images
   - Upload new images to fill empty slots
   - System shows available slots (e.g., "2/5 slots used")
5. Click "Save Changes" to update

### Deleting Reports
1. Click the 🗑️ delete icon on any report
2. Confirm deletion in the popup dialog
3. Report and **all associated screenshots** are permanently removed

## 🛠️ Customization

### Change Color Scheme
Edit CSS variables in `style.css`:
```css
:root {
    --primary: #6366f1;      /* Main brand color */
    --success: #10b981;      /* Success states */
    --danger: #ef4444;       /* Error/unpaid */
    --warning: #f59e0b;      /* Warning states */
}
```

### Modify Upload Limits
Edit `config.php`:
```php
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/webp']);
```

## 📈 Future Enhancements

- Export reports to CSV/Excel
- Date range filtering
- Search functionality
- User authentication
- Email notifications
- Charts and graphs
- Multi-language support
- Dark mode toggle

## 🐛 Troubleshooting

**Uploads folder not writable**
```bash
chmod 755 uploads/
```

**Database connection error**
- Check credentials in `config.php`
- Ensure MySQL is running
- Verify database exists

**Screenshots not displaying**
- Check file permissions
- Verify uploads/ directory exists
- Check browser console for errors

## 📝 License

Free to use and modify for personal or commercial projects.

## 👨‍💻 Support

For issues or questions, check:
1. PHP error logs
2. Browser console
3. Database connection
4. File permissions

---

Built with ❤️ using PHP, MySQL, and modern CSS