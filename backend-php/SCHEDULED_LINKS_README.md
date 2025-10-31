# 📅 Scheduled Exam Link Generation System

## ✨ Overview

This system allows you to schedule exam link generation for a specific date and time in the future. When the scheduled time arrives, the system automatically generates and stores the exam link.

### Key Features
- ✅ Schedule exam links for future dates/times
- ✅ Automatic link generation via cron job
- ✅ Status tracking (pending, processing, generated, failed)
- ✅ Support for immediate link generation
- ✅ Check status by Schedule ID or Lead ID
- ✅ Prevents duplicate requests
- ✅ 48-hour link validity
- ✅ Built-in test interface

---

## 🚀 Installation & Setup

### Step 1: Upload Files to Server

Upload all the new PHP files to your `backend-php` directory:
- ✅ `schedule-exam-link.php`
- ✅ `process-scheduled-links.php`
- ✅ `get-schedule-status.php`
- ✅ `setup-scheduled-links.php`
- ✅ `test-scheduled-links.html`

### Step 2: Run Database Setup

**Option A: Via Command Line (SSH)**
```bash
cd /path/to/backend-php
php setup-scheduled-links.php
```

**Option B: Via Browser**
```
http://yourdomain.com/backend-php/setup-scheduled-links.php
```

This creates the `scheduled_exam_links` table in your database.

### Step 3: Setup Cron Job

**Access cPanel or Server SSH:**

1. **Via cPanel:**
   - Go to cPanel → Cron Jobs
   - Add new cron job:
     - **Minute**: `*/5` (every 5 minutes)
     - **Hour**: `*`
     - **Day**: `*`
     - **Month**: `*`
     - **Weekday**: `*`
     - **Command**: `/usr/bin/php /home/username/public_html/backend-php/process-scheduled-links.php >> /home/username/logs/exam-cron.log 2>&1`

2. **Via SSH:**
   ```bash
   crontab -e
   ```
   
   Add this line:
   ```
   */5 * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
   ```

### Step 4: Test the System

Open the test page in your browser:
```
http://yourdomain.com/backend-php/test-scheduled-links.html
```

Try scheduling a link for a few minutes in the future and check if it gets generated.

---

## 📖 How It Works

### Workflow Diagram

```
1. API Request → Schedule Link
   ↓
2. Store in Database (status: pending)
   ↓
3. Cron Job Runs Every 5 Minutes
   ↓
4. Check for Due Schedules
   ↓
5. Generate Exam Links
   ↓
6. Update Database (status: generated)
   ↓
7. Link Available via Status API
```

### Database Schema

```sql
CREATE TABLE scheduled_exam_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(255) NOT NULL,
    student_email VARCHAR(255) NOT NULL,
    student_phone VARCHAR(20) NOT NULL,
    lead_id VARCHAR(255) NOT NULL,
    scheduled_datetime DATETIME NOT NULL,
    status ENUM('pending', 'processing', 'generated', 'failed'),
    generated_link TEXT NULL,
    generated_at DATETIME NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 🔌 API Usage

### 1. Schedule an Exam Link

**Request:**
```javascript
fetch('http://yourdomain.com/backend-php/schedule-exam-link.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    studentName: "John Doe",
    studentEmail: "john@example.com",
    studentPhone: "9876543210",
    leadId: "LEAD123456",
    scheduledDate: "2025-11-15",
    scheduledTime: "10:00:00"
  })
})
```

**Response (Success):**
```json
{
  "success": true,
  "message": "Exam link scheduled successfully",
  "scheduleId": 123,
  "studentDetails": {
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "leadId": "LEAD123456"
  },
  "scheduledFor": "2025-11-15 10:00:00",
  "status": "pending"
}
```

### 2. Check Status

**Request:**
```javascript
// By Schedule ID
fetch('http://yourdomain.com/backend-php/get-schedule-status.php?scheduleId=123')

// By Lead ID
fetch('http://yourdomain.com/backend-php/get-schedule-status.php?leadId=LEAD123456')
```

**Response:**
```json
{
  "success": true,
  "schedule": {
    "scheduleId": 123,
    "studentDetails": { ... },
    "scheduledFor": "2025-11-15 10:00:00",
    "status": "generated",
    "statusMessage": "Exam link has been generated successfully",
    "examLink": "https://yourdomain.com/exam-access?token=...",
    "generatedAt": "2025-11-15 10:00:05"
  }
}
```

### 3. Immediate Link Generation (Backward Compatible)

**Request:**
```javascript
fetch('http://yourdomain.com/backend-php/create-exam-url.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    studentName: "John Doe",
    studentEmail: "john@example.com",
    studentPhone: "9876543210",
    leadId: "LEAD123456"
    // No scheduledDate/scheduledTime = immediate generation
  })
})
```

---

## 🧪 Testing

### Test 1: Schedule a Link for 10 Minutes from Now

1. Open `test-scheduled-links.html`
2. Fill in student details
3. Set date to today
4. Set time to 10 minutes from now
5. Click "Schedule Exam Link"
6. Wait 10 minutes
7. Check status using the "Check Status" tab

### Test 2: Manual Cron Processing

Run the cron processor manually:
```bash
php /path/to/backend-php/process-scheduled-links.php
```

Expected output:
```
[2025-10-30 14:30:00] Starting scheduled exam link processing...
[2025-10-30 14:30:00] Found 1 scheduled link(s) to process.
[2025-10-30 14:30:00] Processing schedule ID: 123 for Lead: LEAD123456
[2025-10-30 14:30:01] ✅ Successfully generated exam link for schedule ID: 123
[2025-10-30 14:30:01] Scheduled exam link processing completed.
```

### Test 3: Check Database

```sql
-- View all scheduled links
SELECT * FROM scheduled_exam_links ORDER BY created_at DESC;

-- View pending links
SELECT * FROM scheduled_exam_links WHERE status = 'pending';

-- View generated links
SELECT * FROM scheduled_exam_links WHERE status = 'generated';
```

---

## 🔧 Configuration

### Timezone Configuration

Default timezone is `Asia/Kolkata`. To change it, edit:

**In `schedule-exam-link.php` (line ~53):**
```php
$dateTimeObj = new DateTime($scheduledDateTime, new DateTimeZone('Asia/Kolkata'));
```

**In `process-scheduled-links.php` (line ~13):**
```php
date_default_timezone_set('Asia/Kolkata');
```

### Cron Frequency Options

**Every minute (most accurate):**
```
* * * * * /usr/bin/php /path/to/process-scheduled-links.php
```

**Every 5 minutes (recommended):**
```
*/5 * * * * /usr/bin/php /path/to/process-scheduled-links.php
```

**Every 15 minutes (light load):**
```
*/15 * * * * /usr/bin/php /path/to/process-scheduled-links.php
```

### Link Validity Period

Default is 48 hours. To change it, edit `process-scheduled-links.php` (line ~140):
```php
'exp' => time() + (48 * 60 * 60) // Change 48 to desired hours
```

---

## 📊 Status Values

| Status | Description |
|--------|-------------|
| `pending` | Scheduled and waiting for the specified time |
| `processing` | Currently being processed by the cron job |
| `generated` | Exam link has been generated successfully |
| `failed` | Failed to generate (check error_message field) |

---

## 🐛 Troubleshooting

### Problem: Links Not Being Generated

**Solution 1: Check Cron Job**
```bash
# Check if cron is running
ps aux | grep cron

# View cron logs
tail -f /var/log/exam-cron.log

# Check crontab
crontab -l
```

**Solution 2: Manual Test**
```bash
php /path/to/backend-php/process-scheduled-links.php
```

**Solution 3: Check Database**
```sql
SELECT * FROM scheduled_exam_links WHERE status = 'pending' AND scheduled_datetime <= NOW();
```

### Problem: Invalid Date/Time Format

**Valid Formats:**
- Date: `YYYY-MM-DD` (e.g., `2025-11-15`)
- Time: `HH:MM:SS` or `HH:MM` (24-hour format, e.g., `14:30:00`)

### Problem: Scheduled Time Must Be in Future

Make sure:
1. Server timezone matches your timezone
2. Date/time is correctly formatted
3. Time is actually in the future

### Problem: Database Connection Error

Check `config.php` has correct database credentials.

---

## 📈 Monitoring

### View Cron Logs
```bash
tail -f /var/log/exam-cron.log
```

### Check Recent Schedules
```sql
SELECT id, lead_id, scheduled_datetime, status, generated_at 
FROM scheduled_exam_links 
ORDER BY created_at DESC 
LIMIT 20;
```

### Check Failed Schedules
```sql
SELECT id, lead_id, scheduled_datetime, error_message 
FROM scheduled_exam_links 
WHERE status = 'failed';
```

### Performance Stats
```sql
-- Count by status
SELECT status, COUNT(*) as count 
FROM scheduled_exam_links 
GROUP BY status;

-- Average processing time
SELECT AVG(TIMESTAMPDIFF(SECOND, scheduled_datetime, generated_at)) as avg_seconds
FROM scheduled_exam_links 
WHERE status = 'generated';
```

---

## 🔐 Security Considerations

1. **CORS Headers**: Configured in `config.php`
2. **Input Validation**: All inputs sanitized and validated
3. **SQL Injection**: Using prepared statements
4. **Email Validation**: Built-in email validation
5. **Rate Limiting**: Consider adding rate limiting for production

---

## 📧 Email Notifications (Optional)

To send automatic email notifications when links are generated:

1. Uncomment the `sendExamLinkEmail()` function in `process-scheduled-links.php`
2. Configure email settings (SMTP recommended for production)
3. Customize email template as needed

Example location: `process-scheduled-links.php` lines 165-195

---

## 🎯 Use Cases

### Use Case 1: Scheduled Exams
Schedule exam links to be generated 1 hour before the exam starts.

### Use Case 2: Batch Processing
Import a CSV of students and schedule links for each.

### Use Case 3: Automated Reminders
Generate links at specific times and trigger email notifications.

### Use Case 4: Time-Sensitive Access
Control when students can access their exam links.

---

## 📚 Additional Resources

- **Full API Documentation**: `SCHEDULED_LINKS_API.md`
- **Quick Start Guide**: `QUICK_START.md`
- **Test Interface**: `test-scheduled-links.html`

---

## 🆘 Support

If you encounter issues:

1. Check the troubleshooting section above
2. Review cron logs: `/var/log/exam-cron.log`
3. Check database for error messages
4. Verify cron job is running
5. Test manual processing script

---

## 📝 Changelog

### Version 1.0 (2025-10-30)
- Initial release
- Schedule exam link generation
- Status checking API
- Cron job processor
- Test interface
- Full documentation

---

## ✅ Checklist

- [ ] Files uploaded to server
- [ ] Database table created (`setup-scheduled-links.php`)
- [ ] Cron job configured and running
- [ ] Timezone configured correctly
- [ ] Test page accessible
- [ ] Manual test successful
- [ ] API endpoints working
- [ ] Cron logs being written

---

**System Ready!** 🎉

For quick reference, see `QUICK_START.md`

For detailed API documentation, see `SCHEDULED_LINKS_API.md`
