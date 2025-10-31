# Scheduled Exam Link Generation - API Documentation

## Overview
This system allows you to schedule exam link generation for a specific date and time in the future. The exam link will be automatically generated at the specified time.

---

## API Endpoints

### 1. Schedule Exam Link Generation

**Endpoint:** `POST /backend-php/schedule-exam-link.php`

**Description:** Schedule an exam link to be generated at a specific date and time.

**Request Body:**
```json
{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "9876543210",
  "leadId": "LEAD123456",
  "scheduledDate": "2025-11-15",
  "scheduledTime": "10:00:00"
}
```

**Required Fields:**
- `studentName` (string): Student's full name
- `studentEmail` (string): Valid email address
- `studentPhone` (string): Contact phone number
- `leadId` (string): Unique lead identifier
- `scheduledDate` (string): Date in YYYY-MM-DD format
- `scheduledTime` (string): Time in HH:MM or HH:MM:SS format (24-hour)

**Success Response (201 Created):**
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
  "status": "pending",
  "note": "The exam link will be generated automatically at the scheduled time"
}
```

**Error Responses:**

*Missing Fields (400):*
```json
{
  "error": "Missing or empty fields: scheduledDate, scheduledTime",
  "receivedFields": ["studentName", "studentEmail", "studentPhone", "leadId"]
}
```

*Invalid Date/Time (400):*
```json
{
  "error": "Invalid date/time format",
  "message": "Error message",
  "expectedDateFormat": "YYYY-MM-DD",
  "expectedTimeFormat": "HH:MM or HH:MM:SS"
}
```

*Date in Past (400):*
```json
{
  "error": "Scheduled date/time must be in the future",
  "currentTime": "2025-10-30 14:30:00",
  "scheduledTime": "2025-10-30 10:00:00"
}
```

---

### 2. Create Exam URL (Immediate or Scheduled)

**Endpoint:** `POST /backend-php/create-exam-url.php`

**Description:** Create an exam link immediately or schedule it for later.

**For Immediate Generation:**
```json
{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "9876543210",
  "leadId": "LEAD123456"
}
```

**For Scheduled Generation:**
```json
{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "9876543210",
  "leadId": "LEAD123456",
  "scheduledDate": "2025-11-15",
  "scheduledTime": "10:00:00"
}
```

**Immediate Generation Response (200 OK):**
```json
{
  "examLink": "https://yourdomain.com/exam-access?token=eyJ...",
  "studentDetails": {
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "leadId": "LEAD123456"
  }
}
```

**Scheduled Generation Response (201 Created):**
Same as schedule-exam-link.php response

---

### 3. Get Schedule Status

**Endpoint:** `GET /backend-php/get-schedule-status.php`

**Description:** Check the status of a scheduled exam link request.

**Query by Schedule ID:**
```
GET /backend-php/get-schedule-status.php?scheduleId=123
```

**Query by Lead ID (returns latest 10):**
```
GET /backend-php/get-schedule-status.php?leadId=LEAD123456
```

**Response for Single Schedule (200 OK):**
```json
{
  "success": true,
  "schedule": {
    "scheduleId": 123,
    "studentDetails": {
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "9876543210",
      "leadId": "LEAD123456"
    },
    "scheduledFor": "2025-11-15 10:00:00",
    "status": "generated",
    "statusMessage": "Exam link has been generated successfully",
    "examLink": "https://yourdomain.com/exam-access?token=eyJ...",
    "generatedAt": "2025-11-15 10:00:05",
    "createdAt": "2025-10-30 14:30:00",
    "updatedAt": "2025-11-15 10:00:05"
  }
}
```

**Response for Multiple Schedules (200 OK):**
```json
{
  "success": true,
  "leadId": "LEAD123456",
  "count": 2,
  "schedules": [
    {
      "scheduleId": 124,
      "studentDetails": { ... },
      "scheduledFor": "2025-11-20 14:00:00",
      "status": "pending",
      "statusMessage": "Scheduled and waiting for the specified time",
      ...
    },
    {
      "scheduleId": 123,
      "studentDetails": { ... },
      "scheduledFor": "2025-11-15 10:00:00",
      "status": "generated",
      "statusMessage": "Exam link has been generated successfully",
      "examLink": "https://yourdomain.com/exam-access?token=eyJ...",
      ...
    }
  ]
}
```

**Status Values:**
- `pending`: Scheduled and waiting for the specified time
- `processing`: Currently being processed by the cron job
- `generated`: Exam link has been generated successfully
- `failed`: Failed to generate exam link (check errorMessage field)

---

## Setup Instructions

### 1. Database Setup

Run the database setup script:
```bash
php backend-php/setup-scheduled-links.php
```

This creates the `scheduled_exam_links` table with the following structure:
- `id`: Auto-increment primary key
- `student_name`: Student's name
- `student_email`: Student's email
- `student_phone`: Student's phone
- `lead_id`: Lead identifier (indexed)
- `scheduled_datetime`: When to generate the link (indexed)
- `status`: pending, processing, generated, or failed (indexed)
- `generated_link`: The generated exam URL (if successful)
- `generated_at`: When the link was generated
- `error_message`: Error details (if failed)
- `created_at`: Record creation timestamp
- `updated_at`: Last update timestamp

### 2. Cron Job Setup

The scheduled links are processed by a cron job that runs periodically.

**Option 1: Every 5 minutes (Recommended)**
```bash
*/5 * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
```

**Option 2: Every minute (For time-critical applications)**
```bash
* * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
```

**Option 3: Every 15 minutes**
```bash
*/15 * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
```

**To set up the cron job:**

1. Open crontab editor:
   ```bash
   crontab -e
   ```

2. Add one of the cron job lines above (adjust the path to match your installation)

3. Save and exit

4. Verify cron job is installed:
   ```bash
   crontab -l
   ```

### 3. Testing

**Test Manual Processing (Without Waiting for Cron):**
```bash
php backend-php/process-scheduled-links.php
```

---

## Usage Examples

### Example 1: Schedule Link for Tomorrow at 9 AM

```bash
curl -X POST https://yourdomain.com/backend-php/schedule-exam-link.php \
  -H "Content-Type: application/json" \
  -d '{
    "studentName": "Jane Smith",
    "studentEmail": "jane@example.com",
    "studentPhone": "9876543210",
    "leadId": "LEAD789",
    "scheduledDate": "2025-10-31",
    "scheduledTime": "09:00:00"
  }'
```

### Example 2: Check Status

```bash
curl https://yourdomain.com/backend-php/get-schedule-status.php?leadId=LEAD789
```

### Example 3: Immediate Generation

```bash
curl -X POST https://yourdomain.com/backend-php/create-exam-url.php \
  -H "Content-Type: application/json" \
  -d '{
    "studentName": "John Doe",
    "studentEmail": "john@example.com",
    "studentPhone": "9876543210",
    "leadId": "LEAD123"
  }'
```

### Example 4: Schedule via create-exam-url.php

```bash
curl -X POST https://yourdomain.com/backend-php/create-exam-url.php \
  -H "Content-Type: application/json" \
  -d '{
    "studentName": "Alice Johnson",
    "studentEmail": "alice@example.com",
    "studentPhone": "9876543210",
    "leadId": "LEAD456",
    "scheduledDate": "2025-11-01",
    "scheduledTime": "14:30:00"
  }'
```

---

## Important Notes

1. **Timezone**: By default, the system uses 'Asia/Kolkata' timezone. Update it in:
   - `schedule-exam-link.php`
   - `process-scheduled-links.php`

2. **Link Validity**: Generated exam links are valid for 48 hours from generation time.

3. **Duplicate Prevention**: 
   - If a pending request exists for a lead, it will be updated
   - If a generated link exists (within 48 hours), it will be returned

4. **Processing Buffer**: The cron job includes a 1-minute buffer to catch slightly delayed requests.

5. **Monitoring**: 
   - Check cron logs: `/var/log/exam-cron.log`
   - Check PHP error logs for any issues
   - Query the database to see scheduled links status

6. **Database Queries**:
   ```sql
   -- View all pending schedules
   SELECT * FROM scheduled_exam_links WHERE status = 'pending' ORDER BY scheduled_datetime;
   
   -- View all generated links
   SELECT * FROM scheduled_exam_links WHERE status = 'generated' ORDER BY generated_at DESC;
   
   -- View failed requests
   SELECT * FROM scheduled_exam_links WHERE status = 'failed';
   ```

---

## Troubleshooting

### Links Not Being Generated

1. **Check cron job is running:**
   ```bash
   grep CRON /var/log/syslog | tail -20
   ```

2. **Check cron job logs:**
   ```bash
   tail -f /var/log/exam-cron.log
   ```

3. **Manually run processing script:**
   ```bash
   php backend-php/process-scheduled-links.php
   ```

4. **Check database:**
   ```sql
   SELECT * FROM scheduled_exam_links WHERE status = 'pending';
   ```

### Invalid Date/Time Errors

- Ensure date format is `YYYY-MM-DD`
- Ensure time format is `HH:MM:SS` or `HH:MM` (24-hour format)
- Ensure the datetime is in the future

### Email Notifications (Optional)

To enable email notifications when links are generated, uncomment and configure the `sendExamLinkEmail()` function in `process-scheduled-links.php`.

---

## Security Considerations

1. **Rate Limiting**: Consider adding rate limiting to prevent abuse
2. **Authentication**: Add API authentication if needed
3. **Input Validation**: All inputs are validated and sanitized
4. **SQL Injection**: Using prepared statements for all database queries
5. **CORS**: Configure CORS headers in config.php as needed

---

## Support

For issues or questions, check:
1. PHP error logs
2. Cron job logs (`/var/log/exam-cron.log`)
3. Database `scheduled_exam_links` table
4. Server timezone settings
