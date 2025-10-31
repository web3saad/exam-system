# 🚀 cPanel Deployment Guide

## 📦 Files to Upload to cPanel

### **Step 1: Upload These Files**

Upload the following files to your `backend-php` folder on cPanel:

```
backend-php/
├── schedule-exam-link.php          ⬅️ NEW - Schedule API
├── process-scheduled-links.php     ⬅️ NEW - Cron processor
├── get-schedule-status.php         ⬅️ NEW - Status checker
├── setup-scheduled-links.php       ⬅️ NEW - Database setup
├── test-scheduled-links.html       ⬅️ NEW - Test interface
├── create-exam-url.php             ⬅️ UPDATED - Added scheduling support
└── config.php                      ⬅️ EXISTING - No changes needed
```

### **What Each File Does:**

| File | Purpose | Called By |
|------|---------|-----------|
| `schedule-exam-link.php` | Receives scheduling requests from API | Your frontend/app |
| `process-scheduled-links.php` | Generates links when time arrives | Cron job (automatic) |
| `get-schedule-status.php` | Checks if link is ready | Your frontend/app |
| `setup-scheduled-links.php` | Creates database table (run once) | You (one-time setup) |
| `test-scheduled-links.html` | Test all features | You (testing) |

---

## 🔧 Step-by-Step Deployment

### **Step 1: Upload Files to cPanel**

1. **Login to cPanel** at your hosting provider
2. Open **File Manager**
3. Navigate to: `public_html/backend-php/` (or wherever your backend-php folder is)
4. Click **Upload** button
5. **Upload these 6 files**:
   - `schedule-exam-link.php`
   - `process-scheduled-links.php`
   - `get-schedule-status.php`
   - `setup-scheduled-links.php`
   - `test-scheduled-links.html`
   - `create-exam-url.php` (replace existing)

### **Step 2: Create Database Table**

**Option A: Using Browser (Easiest)**
1. Open your browser
2. Go to: `https://nsb.edu.in/backend-php/setup-scheduled-links.php`
3. You should see: ✅ **"Database setup completed successfully!"**

**Option B: Using cPanel phpMyAdmin**
1. Open **phpMyAdmin** in cPanel
2. Select your database
3. Click **SQL** tab
4. Copy and paste this query:

```sql
CREATE TABLE IF NOT EXISTS scheduled_exam_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(255) NOT NULL,
    student_email VARCHAR(255) NOT NULL,
    student_phone VARCHAR(20) NOT NULL,
    lead_id VARCHAR(255) NOT NULL,
    scheduled_datetime DATETIME NOT NULL,
    status ENUM('pending', 'processing', 'generated', 'failed') DEFAULT 'pending',
    generated_link TEXT NULL,
    generated_at DATETIME NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_scheduled_datetime (scheduled_datetime),
    INDEX idx_lead_id (lead_id),
    INDEX idx_scheduled_status (scheduled_datetime, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

5. Click **Go**
6. Verify table exists: You'll see `scheduled_exam_links` in the table list

### **Step 3: Setup Cron Job**

1. In cPanel, find **Cron Jobs** (search for it)
2. Scroll to **Add New Cron Job**
3. Fill in these settings:

   **Common Settings**: Select "Every 5 minutes" (or configure manually below)

   **Manual Settings:**
   - Minute: `*/5`
   - Hour: `*`
   - Day: `*`
   - Month: `*`
   - Weekday: `*`

   **Command:**
   ```bash
   /usr/bin/php /home/youruser/public_html/backend-php/process-scheduled-links.php >> /home/youruser/logs/exam-cron.log 2>&1
   ```

   ⚠️ **Replace**:
   - `youruser` with your actual cPanel username
   - `/public_html/backend-php/` with your actual path

4. Click **Add New Cron Job**

**How to Find Your Path:**
- Look at the top of cPanel File Manager, it shows your path
- Usually: `/home/username/public_html/backend-php/`

### **Step 4: Verify Cron Job**

1. In cPanel, scroll down to **Current Cron Jobs**
2. You should see your new cron job listed
3. It will run every 5 minutes automatically

---

## 🧪 Testing the System

### **Test 1: Access Test Page**

1. Open browser and go to:
   ```
   https://nsb.edu.in/backend-php/test-scheduled-links.html
   ```

2. You should see a page with 3 tabs:
   - **Schedule Exam Link**
   - **Generate Immediate Link**
   - **Check Status**

### **Test 2: Schedule a Link (5 Minutes Test)**

1. Go to **Schedule Exam Link** tab
2. Fill in the form:
   ```
   Student Name: Test Student
   Email: test@example.com
   Phone: 9876543210
   Lead ID: TEST123
   
   Date: 2025-10-30 (today's date)
   Time: (set to 5 minutes from now)
   ```
   
   For example, if it's currently 2:30 PM, set time to `14:35:00`

3. Click **Schedule Exam Link**

4. You should get a response like:
   ```json
   {
     "success": true,
     "message": "Exam link scheduled successfully",
     "scheduleId": 1,
     "scheduledFor": "2025-10-30 14:35:00",
     "status": "pending"
   }
   ```

5. **Copy the `scheduleId`** (you'll need it)

### **Test 3: Check Status**

1. Go to **Check Status** tab
2. Paste the `scheduleId` you copied
3. Click **Check Status**
4. You should see:
   ```json
   {
     "success": true,
     "schedule": {
       "scheduleId": 1,
       "status": "pending",
       "statusMessage": "Scheduled and waiting for the specified time"
     }
   }
   ```

### **Test 4: Wait for Link Generation**

1. **Wait 5 minutes** (or whatever time you set)
2. The cron job runs every 5 minutes, so it might take up to 5 minutes after your scheduled time
3. Go back to **Check Status** tab
4. Click **Check Status** again
5. Now you should see:
   ```json
   {
     "success": true,
     "schedule": {
       "scheduleId": 1,
       "status": "generated",
       "statusMessage": "Exam link has been generated successfully",
       "examLink": "https://nsb.edu.in/exam-access?token=eyJ0eXAi...",
       "generatedAt": "2025-10-30 14:35:05"
     }
   }
   ```

6. **Copy the `examLink`** and open it in a new tab
7. You should be taken to the exam page! ✅

---

## 🔄 How Exam Links Get Generated After Time

### **The Complete Flow:**

```
┌─────────────────────────────────────────────────────────────┐
│  1. YOU: Schedule a Link via API                            │
│     POST schedule-exam-link.php                             │
│     { studentName, email, phone, leadId, date, time }       │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  2. DATABASE: Record Saved                                  │
│     scheduled_exam_links table                              │
│     status = "pending"                                      │
│     scheduled_datetime = "2025-10-30 14:35:00"              │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  3. WAITING: Nothing happens...                             │
│     System waits for scheduled time                         │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  4. CRON JOB: Runs Every 5 Minutes                          │
│     process-scheduled-links.php executes                    │
│                                                             │
│     Query: SELECT * FROM scheduled_exam_links               │
│            WHERE status = 'pending'                         │
│            AND scheduled_datetime <= NOW()                  │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  5. FOUND MATCH: Your scheduled link is due!                │
│     scheduled_datetime = "2025-10-30 14:35:00"              │
│     current_time = "2025-10-30 14:40:00" (cron just ran)    │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  6. PROCESSING: Generate the Link                           │
│     - Update status = "processing"                          │
│     - Create JWT token with student details                 │
│     - Generate exam URL with token                          │
│     - Update status = "generated"                           │
│     - Save generated_link in database                       │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  7. READY: Link Available                                   │
│     Database now has:                                       │
│     status = "generated"                                    │
│     generated_link = "https://nsb.edu.in/exam-access?..."   │
│     generated_at = "2025-10-30 14:40:05"                    │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│  8. YOU: Check Status                                       │
│     GET get-schedule-status.php?scheduleId=1                │
│     Response includes the generated exam link               │
└─────────────────────────────────────────────────────────────┘
```

### **Key Points:**

1. **Scheduling is Instant**: When you call the API, the request is saved immediately

2. **Cron Job Checks Every 5 Minutes**: 
   - At 2:00, 2:05, 2:10, 2:15, etc.
   - Looks for records where `scheduled_datetime <= NOW()`

3. **Link Generated When Time Arrives**:
   - If you schedule for 2:07 PM
   - Cron runs at 2:10 PM
   - Your link gets generated at 2:10 PM (3 minutes late)
   - For exact timing, set cron to run every minute: `* * * * *`

4. **You Can Check Status Anytime**:
   - Before time: status = "pending"
   - During generation: status = "processing"
   - After generation: status = "generated" + link available

---

## 🔍 Verification Commands

### **Check if Database Table Exists**

1. Open **phpMyAdmin** in cPanel
2. Select your database
3. Look for `scheduled_exam_links` table
4. Click on it to see the structure

### **Check Recent Scheduled Links**

In phpMyAdmin SQL tab, run:
```sql
SELECT id, lead_id, scheduled_datetime, status, generated_at 
FROM scheduled_exam_links 
ORDER BY created_at DESC 
LIMIT 10;
```

### **Check Pending Links**

```sql
SELECT id, lead_id, scheduled_datetime, status 
FROM scheduled_exam_links 
WHERE status = 'pending';
```

### **Check Generated Links**

```sql
SELECT id, lead_id, scheduled_datetime, generated_link, generated_at 
FROM scheduled_exam_links 
WHERE status = 'generated';
```

### **Check Cron Job Logs**

In cPanel File Manager:
1. Navigate to `/home/youruser/logs/`
2. Open `exam-cron.log`
3. You should see entries like:
   ```
   [2025-10-30 14:40:00] Starting scheduled exam link processing...
   [2025-10-30 14:40:00] Found 1 scheduled link(s) to process.
   [2025-10-30 14:40:01] ✅ Successfully generated exam link for schedule ID: 1
   ```

---

## 🐛 Troubleshooting

### **Problem: Can't Access test-scheduled-links.html**

**Solution**: Make sure the file is uploaded to the correct location and try:
```
https://nsb.edu.in/backend-php/test-scheduled-links.html
```

### **Problem: Database Setup Failed**

**Solution**: Use phpMyAdmin method instead (see Step 2, Option B)

### **Problem: Links Not Getting Generated**

**Check 1: Is Cron Job Running?**
- Go to cPanel → Cron Jobs
- Verify your cron job is listed
- Wait 5 minutes and check logs

**Check 2: Check Database**
```sql
SELECT * FROM scheduled_exam_links WHERE status = 'pending';
```
If you see pending records past their scheduled time, cron isn't working.

**Check 3: Test Manual Processing**
- Via SSH: `php /path/to/process-scheduled-links.php`
- Or visit: `https://nsb.edu.in/backend-php/process-scheduled-links.php` in browser

### **Problem: Cron Job Path Error**

**Find Correct PHP Path**:
In cPanel, create a test file `test.php`:
```php
<?php
echo PHP_BINARY;
```
Visit it in browser to see the correct PHP path, then use that in your cron job.

Common paths:
- `/usr/bin/php`
- `/usr/local/bin/php`
- `/opt/alt/php74/usr/bin/php` (for specific PHP version)

---

## 📋 Quick Checklist

Before testing, verify:

- [x] All 6 files uploaded to backend-php folder
- [x] Database table created (via setup-scheduled-links.php or phpMyAdmin)
- [x] Cron job added and active
- [x] test-scheduled-links.html accessible in browser
- [x] config.php has correct database credentials
- [x] CORS headers properly set in config.php

---

## 🎯 Example Integration in Your App

### **Schedule a Link from Your Frontend:**

```javascript
// When user registers or books exam
async function scheduleExamForStudent(studentData, examDateTime) {
  const response = await fetch('https://nsb.edu.in/backend-php/schedule-exam-link.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      studentName: studentData.name,
      studentEmail: studentData.email,
      studentPhone: studentData.phone,
      leadId: studentData.leadId,
      scheduledDate: examDateTime.date, // "2025-11-15"
      scheduledTime: examDateTime.time  // "10:00:00"
    })
  });
  
  const result = await response.json();
  
  if (result.success) {
    console.log('Exam scheduled! Schedule ID:', result.scheduleId);
    // Save scheduleId to your database
    // Show success message to user
  }
}

// Check if link is ready
async function getExamLink(scheduleId) {
  const response = await fetch(
    `https://nsb.edu.in/backend-php/get-schedule-status.php?scheduleId=${scheduleId}`
  );
  
  const result = await response.json();
  
  if (result.success && result.schedule.status === 'generated') {
    // Link is ready!
    const examLink = result.schedule.examLink;
    // Send email or display to student
    return examLink;
  } else {
    // Still pending
    console.log('Link not ready yet. Status:', result.schedule.status);
    return null;
  }
}
```

---

## ✅ Success Criteria

You'll know it's working when:

1. ✅ You can access the test page
2. ✅ You can schedule a link and get a scheduleId
3. ✅ Status shows "pending" before the time
4. ✅ After the scheduled time + cron delay, status shows "generated"
5. ✅ You receive a valid exam link
6. ✅ The exam link opens the exam page successfully
7. ✅ Cron logs show successful processing

---

## 📞 Need Help?

If you're stuck:

1. Check the troubleshooting section above
2. Review cron logs: `/home/youruser/logs/exam-cron.log`
3. Check database for error messages:
   ```sql
   SELECT * FROM scheduled_exam_links WHERE status = 'failed';
   ```
4. Try manual processing to test without cron

---

**That's it! Your scheduled exam link system is ready to use.** 🎉
