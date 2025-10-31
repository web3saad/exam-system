// setup-database.js - Script to setup the MySQL database for the Exam Portal

import mysql from 'mysql2/promise';
import dotenv from 'dotenv';
import { fileURLToPath } from 'url';
import { dirname } from 'path';

// Get current file's directory
const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

dotenv.config();

async function setupDatabase() {
  console.log('Setting up exam portal database...');
  
  // Create connection pool
  const pool = mysql.createPool({
    host: process.env.DB_HOST || 'localhost',
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    database: process.env.DB_NAME || 'exam_portal',
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
  });

  try {
    // Get connection
    console.log('Checking database connection...');
    const connection = await pool.getConnection();
    console.log('Connection successful!');
    
    // Check if database exists, if not create it
    console.log('Checking if database exists...');
    await connection.query(`CREATE DATABASE IF NOT EXISTS ${process.env.DB_NAME || 'exam_portal'}`);
    
    // Use the database
    await connection.query(`USE ${process.env.DB_NAME || 'exam_portal'}`);
    
    // Check if table exists
    console.log('Checking if exam_submissions table exists...');
    const [tables] = await connection.query(
      `SELECT TABLE_NAME FROM information_schema.TABLES 
       WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'exam_submissions'`,
      [process.env.DB_NAME || 'exam_portal']
    );
    
    if (tables.length === 0) {
      console.log('Table exam_submissions does not exist. Creating it...');
      await connection.query(`
        CREATE TABLE exam_submissions (
          id INT AUTO_INCREMENT PRIMARY KEY,
          submitted_at DATETIME NOT NULL,
          time_spent INT NOT NULL,
          completion_percentage DECIMAL(5,2) NOT NULL,
          answers JSON,
          student_name VARCHAR(255) NOT NULL,
          student_email VARCHAR(255) NOT NULL,
          student_phone VARCHAR(20),
          lead_id VARCHAR(50),
          exam_access_link TEXT,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
      `);
      console.log('Table created successfully!');
    } else {
      // Check table structure
      console.log('Table exists. Checking its structure...');
      const [columns] = await connection.query(`SHOW COLUMNS FROM exam_submissions`);
      console.log('Current columns:');
      columns.forEach(col => console.log(` - ${col.Field} (${col.Type})`));
      
      // Check if student_phone column exists
      const phoneColumn = columns.find(col => col.Field === 'student_phone');
      if (!phoneColumn) {
        console.log('Adding student_phone column...');
        await connection.query(`ALTER TABLE exam_submissions ADD COLUMN student_phone VARCHAR(20)`);
        console.log('Column added successfully!');
      }

      // Check if exam_access_link column exists
      const linkColumn = columns.find(col => col.Field === 'exam_access_link');
      if (!linkColumn) {
        console.log('Adding exam_access_link column...');
        await connection.query(`ALTER TABLE exam_submissions ADD COLUMN exam_access_link TEXT`);
        console.log('exam_access_link column added successfully!');
      }

      // Check if lead_id column exists
      const leadIdColumn = columns.find(col => col.Field === 'lead_id');
      if (!leadIdColumn) {
        console.log('Adding lead_id column...');
        await connection.query(`ALTER TABLE exam_submissions ADD COLUMN lead_id VARCHAR(50)`);
        console.log('lead_id column added successfully!');
      }
      
      // Check if student_id column exists but we don't need it anymore
      const idColumn = columns.find(col => col.Field === 'student_id');
      if (idColumn) {
        console.log('Student ID column exists but we\'re using phone instead. This is fine.');
      }
    }
    
    // Add an index on student_email for faster lookups
    console.log('Ensuring indexes are set up...');
    await connection.query(`
      CREATE INDEX IF NOT EXISTS idx_student_email ON exam_submissions(student_email)
    `);
    
    // Check if used_tokens table exists
    console.log('Checking if used_tokens table exists...');
    const [tokenTables] = await connection.query(
      `SELECT TABLE_NAME FROM information_schema.TABLES 
       WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'used_tokens'`,
      [process.env.DB_NAME || 'exam_portal']
    );
    
    if (tokenTables.length === 0) {
      console.log('Table used_tokens does not exist. Creating it...');
      await connection.query(`
        CREATE TABLE used_tokens (
          id INT AUTO_INCREMENT PRIMARY KEY,
          token_hash VARCHAR(255) UNIQUE NOT NULL,
          student_email VARCHAR(255) NOT NULL,
          used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_token_hash (token_hash),
          INDEX idx_student_email (student_email)
        )
      `);
      console.log('Used tokens table created successfully!');
    } else {
      console.log('Used tokens table already exists.');
    }

    console.log('Database setup complete!');
    connection.release();
  } catch (error) {
    console.error('Database setup error:', error);
  } finally {
    await pool.end();
  }
}

// Run the setup function
setupDatabase().then(() => {
  console.log('Setup completed.');
}).catch(err => {
  console.error('Setup failed:', err);
});
