# NSB Exam Portal - PHP Backend

This is the PHP version of the NSB Exam Portal backend, converted from Node.js to work with shared hosting.

## Files Structure

- `config.php` - Database configuration and common functions
- `index.php` - API root endpoint
- `generate-link.php` - Generate exam access links for students
- `validate-token.php` - Validate exam tokens
- `submit-exam.php` - Handle exam submissions

## Setup

1. **Database**: Make sure your MySQL database is set up with the required tables:
   - `exam_submissions`
   - `used_tokens`

2. **Configuration**: Update `config.php` with your database credentials and other settings.

3. **Upload**: Upload all PHP files to your web server (shared hosting).

## API Endpoints

### POST /generate-link.php
Generate an exam access link for a student.

**Request Body:**
```json
{
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "1234567890"
}
```

### GET /validate-token.php?token=YOUR_TOKEN
Validate an exam token and get student information.

### POST /submit-exam.php
Submit exam answers.

**Request Body:**
```json
{
  "submittedAt": "2025-09-25T10:00:00.000Z",
  "timeSpent": 1800,
  "completionPercentage": 100,
  "answers": {"1": ["A"], "2": ["B", "C"]},
  "studentName": "John Doe",
  "studentEmail": "john@example.com",
  "studentPhone": "1234567890",
  "questionsAttempted": 2,
  "correctAnswers": 1,
  "scorePercentage": 50,
  "token": "YOUR_JWT_TOKEN"
}
```

## Features

- ✅ JWT-like token authentication
- ✅ Database integration with PDO
- ✅ CORS headers for React frontend
- ✅ CRM webhook integration (LeadsSquared)
- ✅ Token-based exam access control
- ✅ Duplicate submission prevention
- ✅ Error handling and logging

## Testing

You can test the API using:
- Postman
- cURL commands
- Your React frontend (update the API URLs)

## Frontend Integration

Update your React frontend to call these PHP endpoints:
- Change `http://localhost:3001/generate-link` to `http://localhost/backend-php/generate-link.php`
- Change `http://localhost:3001/validate-token` to `http://localhost/backend-php/validate-token.php`
- Change `http://localhost:3001/submit-exam` to `http://localhost/backend-php/submit-exam.php`