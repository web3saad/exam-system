import express from 'express';
import jwt from 'jsonwebtoken';
import cors from 'cors';
import dotenv from 'dotenv';
import mysql from 'mysql2/promise';
import crypto from 'crypto';
import axios from 'axios';

dotenv.config();

const app = express();
const PORT = process.env.PORT || 3001;
const JWT_SECRET = process.env.JWT_SECRET;
const API_KEY = process.env.API_KEY;
const FRONTEND_URL = process.env.FRONTEND_URL || 'https://myfrontend.com';
const CRM_WEBHOOK_URL = process.env.CRM_WEBHOOK_URL;

// Debug: Log the CRM_WEBHOOK_URL to see what's being loaded
// console.log('DEBUG: CRM_WEBHOOK_URL from env:', CRM_WEBHOOK_URL);

if (!JWT_SECRET) {
  console.error('JWT_SECRET is not defined in environment variables');
  process.exit(1);
}

if (!API_KEY) {
  console.error('API_KEY is not defined in environment variables');
  process.exit(1);
}

app.use(cors());
app.use(express.json());

// API Key authentication middleware
const authenticateAPIKey = (req, res, next) => {
  const apiKey = req.headers['x-api-key'] || req.headers['authorization'];
  
  if (!apiKey || apiKey !== API_KEY) {
    return res.status(401).json({ 
      error: 'Unauthorized. Valid API key required.' 
    });
  }
  
  next();
};

// Function to send webhook notification to CRM
const notifyCRM = async (submissionData) => {
  if (!CRM_WEBHOOK_URL) {
    // console.log('CRM_WEBHOOK_URL not configured, skipping webhook notification');
    return;
  }

  if (!submissionData.leadId) {
    // console.log('Lead ID not found, skipping webhook notification');
    return;
  }

  try {
    // Append the lead_id to the base webhook URL
    const webhookUrl = `${CRM_WEBHOOK_URL}${encodeURIComponent(submissionData.leadId)}`;
    
    // LeadsSquared expects JSON with specific structure
    const webhookPayload = [
      {
        "Attribute": "mx_Exam_Score",
        "Value": submissionData.scorePercentage.toString()
      }
    ];

    console.log('Sending webhook to CRM:', webhookUrl);
    console.log('CRM Payload (LeadsSquared format):', JSON.stringify(webhookPayload, null, 2));
    
    const response = await axios.post(webhookUrl, webhookPayload, {
      headers: {
        'Content-Type': 'application/json'
      },
      timeout: 10000 // 10 second timeout
    });

    console.log('CRM webhook sent successfully:', response.status);
  } catch (error) {
    console.error('Failed to send CRM webhook:', error.message);
    
    // Log the detailed error response from LeadsSquared
    if (error.response) {
      console.error('CRM Error Status:', error.response.status);
      console.error('CRM Error Data:', error.response.data);
      console.error('CRM Error Headers:', error.response.headers);
    }
    
    // Don't throw error - webhook failure shouldn't stop exam submission
  }
};

// MySQL connection pool
const pool = mysql.createPool({
  host: process.env.DB_HOST || 'localhost',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  database: process.env.DB_NAME || 'exam_portal',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
});

// Endpoint to generate a unique access link for a student
app.post('/generate-link', authenticateAPIKey, (req, res) => {
  try {
    const { studentName, studentEmail, studentPhone, lead_id } = req.body;
    
    if (!studentName || !studentEmail || !studentPhone || !lead_id) {
      return res.status(400).json({ error: 'Missing student information. Please provide studentName, studentEmail, studentPhone, and lead_id.' });
    }
    
    // Validate lead_id format (should be up to 50 characters)
    if (typeof lead_id !== 'string' || lead_id.length > 50) {
      return res.status(400).json({ error: 'lead_id must be a string with maximum 50 characters.' });
    }
    
    // Create JWT token with student info and expiry in 2 days
    const payload = {
      access: 'exam-portal',
      studentName,
      studentEmail,
      studentPhone,
      lead_id,
      issuedAt: Date.now()
    };
    const token = jwt.sign(payload, JWT_SECRET, { expiresIn: '2d' });

    // Generate the link (assuming frontend URL)
    const link = `${FRONTEND_URL}/exam-access?token=${token}`;

    res.json({ 
      link,
      studentName,
      studentEmail,
      studentPhone,
      lead_id,
      expiresIn: '2 days'
    });
  } catch (error) {
    console.error('Error generating link:', error);
    res.status(500).json({ error: 'Failed to generate link' });
  }
});

// Helper function to hash tokens for secure storage
function hashToken(token) {
  return crypto.createHash('sha256').update(token).digest('hex');
}

// Endpoint to validate the token
app.post('/validate-link', async (req, res) => {
  try {
    const { token } = req.body;

    if (!token) {
      return res.json({ valid: false, reason: 'No token provided' });
    }

    // Check if token has been used (blacklisted)
    const connection = await pool.getConnection();
    try {
      const tokenHash = hashToken(token);
      const [usedTokens] = await connection.execute(
        'SELECT id FROM used_tokens WHERE token_hash = ?',
        [tokenHash]
      );
      
      if (usedTokens.length > 0) {
        connection.release();
        return res.json({ 
          valid: false, 
          reason: 'This exam link has already been used and is no longer valid.' 
        });
      }
    } catch (dbError) {
      console.error('Database error checking used tokens:', dbError);
      // Continue with token validation even if DB check fails
    } finally {
      connection.release();
    }

    // Verify the token
    jwt.verify(token, JWT_SECRET, (err, decoded) => {
      if (err) {
        // Token is invalid or expired
        return res.json({ 
          valid: false, 
          reason: err.name === 'TokenExpiredError' ? 'Token has expired' : 'Invalid token' 
        });
      }

      // Token is valid and not used, return student info from token
      res.json({ 
        valid: true, 
        studentName: decoded.studentName,
        studentEmail: decoded.studentEmail,
        studentPhone: decoded.studentPhone
      });
    });
  } catch (error) {
    console.error('Error validating token:', error);
    res.status(500).json({ error: 'Failed to validate token' });
  }
});

// New endpoint to receive and store exam submissions
app.post('/submit-exam', async (req, res) => {
  try {
    // Debug: Log the incoming request body
    // console.log('Received submission data:', JSON.stringify(req.body, null, 2));
    
    const {
      submittedAt,
      timeSpent,
      completionPercentage,
      answers,
      questionsAttempted,
      correctAnswers: receivedCorrectAnswers,
      scorePercentage: receivedScorePercentage,
      token // Add token to the destructured fields
    } = req.body;

    if (!token) {
      return res.status(400).json({ error: 'Missing authentication token' });
    }

    // Verify the token is valid before processing submission
    let decoded;
    try {
      decoded = jwt.verify(token, JWT_SECRET);
    } catch (jwtError) {
      return res.status(401).json({ error: 'Invalid or expired token' });
    }

    // Extract lead_id from the token
    const leadId = decoded.lead_id;

    // Extract student information from the token (original data from generate-link request)
    const studentName = decoded.studentName;
    const studentEmail = decoded.studentEmail;
    const studentPhone = decoded.studentPhone;

    // Reconstruct the exam access link from the token
    const examAccessLink = `${FRONTEND_URL}/exam-access?token=${token}`;

    // Calculate performance metrics
    const actualQuestionsAttempted = Object.keys(answers || {}).length;
    let correctAnswers = 0;
    let scorePercentage = 0;

    // Use the values from the frontend if provided
    if (receivedCorrectAnswers !== undefined && receivedScorePercentage !== undefined) {
      correctAnswers = receivedCorrectAnswers;
      scorePercentage = receivedScorePercentage;
    }

    const connection = await pool.getConnection();

    try {
      // Start transaction
      await connection.beginTransaction();

      // First, check if this token has already been used
      const tokenHash = hashToken(token);
      const [existingUsage] = await connection.execute(
        'SELECT id FROM used_tokens WHERE token_hash = ?',
        [tokenHash]
      );

      if (existingUsage.length > 0) {
        await connection.rollback();
        connection.release();
        return res.status(409).json({ error: 'This exam has already been submitted' });
      }

      // Insert exam submission
      const query = `
        INSERT INTO exam_submissions
        (submitted_at, time_spent, completion_percentage, answers, 
         student_name, student_email, student_phone, lead_id,
         questions_attempted, correct_answers, score_percentage, exam_access_link)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      `;

      const queryParams = [
        new Date(submittedAt),
        timeSpent,
        completionPercentage,
        JSON.stringify(answers),
        studentName,
        studentEmail,
        studentPhone,
        leadId,
        actualQuestionsAttempted,
        correctAnswers,
        scorePercentage,
        examAccessLink
      ];

      await connection.execute(query, queryParams);

      // Mark token as used
      await connection.execute(
        'INSERT INTO used_tokens (token_hash, student_email) VALUES (?, ?)',
        [tokenHash, studentEmail]
      );

      // Commit transaction
      await connection.commit();
      connection.release();

      // Send webhook notification to CRM (async, don't wait for response)
      notifyCRM({
        studentName,
        studentEmail, 
        studentPhone,
        leadId,
        scorePercentage,
        questionsAttempted: actualQuestionsAttempted,
        correctAnswers,
        timeSpent,
        completionPercentage,
        submittedAt
      }).catch(error => {
        console.error('Webhook notification failed:', error.message);
      });

      res.status(201).json({ 
        message: 'Exam submission saved successfully',
        note: 'Your exam link has been permanently deactivated'
      });
    } catch (dbError) {
      await connection.rollback();
      connection.release();
      throw dbError;
    }
  } catch (error) {
    console.error('Error saving exam submission:', error);
    res.status(500).json({ error: 'Failed to save exam submission' });
  }
});

app.get('/', (req, res) => {
  try {
    res.send(`
      <h1>Exam Portal API</h1>
      <p>Use POST /generate-link with student details to create a unique exam link</p>
      <p>Example payload:</p>
      <pre>
      {
        "studentName": "John Doe",
        "studentEmail": "john.doe@example.com",
        "studentPhone": "1234567890",
        "lead_id": "e8db221d-537a-4144-bb91-96e7c108983a"
      }
      </pre>
    `);
  } catch (error) {
    console.error('Error:', error);
    res.status(500).send('Server error');
  }
});

app.listen(PORT, () => {
  console.log(`Server running on port ${PORT}`);
});
