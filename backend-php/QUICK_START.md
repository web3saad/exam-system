# Scheduled Exam Link Generation - Quick Start Guide

## 🚀 Quick Setup (3 Steps)

### Step 1: Setup Database
```bash
cd /path/to/backend-php
php setup-scheduled-links.php
```

### Step 2: Setup Cron Job
```bash
crontab -e
```
Add this line (runs every 5 minutes):
```
*/5 * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
```

### Step 3: Test the System
Open in browser:
```
http://yourdomain.com/backend-php/test-scheduled-links.html
```

---

## 📋 API Quick Reference

### Schedule a Link
```bash
POST /backend-php/schedule-exam-link.php
Content-Type: application/json

{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "9876543210",
  "leadId": "LEAD123",
  "scheduledDate": "2025-11-15",
  "scheduledTime": "10:00:00"
}
```

### Check Status
```bash
GET /backend-php/get-schedule-status.php?leadId=LEAD123
```

### Generate Immediately
```bash
POST /backend-php/create-exam-url.php
Content-Type: application/json

{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "9876543210",
  "leadId": "LEAD123"
}
```

---

## 🔧 Troubleshooting

### Test Manual Processing
```bash
php /path/to/backend-php/process-scheduled-links.php
```

### Check Cron Logs
```bash
tail -f /var/log/exam-cron.log
```

### View Database Records
```sql
SELECT * FROM scheduled_exam_links ORDER BY created_at DESC LIMIT 10;
```

---

## 📁 Files Created

1. **schedule-exam-link.php** - API to schedule links
2. **process-scheduled-links.php** - Cron job processor
3. **get-schedule-status.php** - Status checking API
4. **setup-scheduled-links.php** - Database setup
5. **test-scheduled-links.html** - Testing interface
6. **SCHEDULED_LINKS_API.md** - Full documentation
7. **create-exam-url.php** - Updated to support scheduling

---

## ⚙️ Configuration

Update timezone in these files if needed (default: Asia/Kolkata):
- `schedule-exam-link.php`
- `process-scheduled-links.php`

---

## 📊 Status Values

- **pending** - Waiting for scheduled time
- **processing** - Being processed by cron
- **generated** - Link created successfully
- **failed** - Generation failed (check error_message)

---

## 💡 Tips

1. **Cron Frequency**: 
   - Every 5 minutes (recommended): `*/5 * * * *`
   - Every minute (precise): `* * * * *`
   - Every 15 minutes (light load): `*/15 * * * *`

2. **Link Validity**: Generated links are valid for 48 hours

3. **Duplicate Prevention**: System updates existing pending requests for same leadId

4. **Time Buffer**: Cron includes 1-minute buffer to catch delayed requests

---

## 🎯 Common Use Cases

### Use Case 1: Schedule Exam for Next Day
```json
{
  "scheduledDate": "2025-10-31",
  "scheduledTime": "09:00:00"
}
```

### Use Case 2: Schedule Multiple Students
Loop through student list and call API for each

### Use Case 3: Bulk Schedule Import
Create a script to read from CSV/Excel and schedule via API

---

## 📞 Support

For detailed documentation, see: `SCHEDULED_LINKS_API.md`

For testing, use: `test-scheduled-links.html`
