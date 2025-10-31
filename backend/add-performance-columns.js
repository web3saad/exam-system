// add-performance-columns.js - Script to add performance metrics columns to the exam_submissions table

import mysql from 'mysql2/promise';
import dotenv from 'dotenv';

dotenv.config();

async function addPerformanceColumns() {
  console.log('Adding performance metrics columns to exam_submissions table...');
  
  try {
    // Create connection
    const connection = await mysql.createConnection({
      host: process.env.DB_HOST || 'localhost',
      user: process.env.DB_USER || 'root',
      password: process.env.DB_PASSWORD || '',
      database: process.env.DB_NAME || 'exam_portal'
    });
    
    // Check existing columns
    const [columns] = await connection.query(`SHOW COLUMNS FROM exam_submissions`);
    console.log('Current columns:');
    columns.forEach(col => console.log(` - ${col.Field} (${col.Type})`));
    
    // Check and add questions_attempted column
    const attemptsColumn = columns.find(col => col.Field === 'questions_attempted');
    if (!attemptsColumn) {
      console.log('Adding questions_attempted column...');
      await connection.query(`ALTER TABLE exam_submissions ADD COLUMN questions_attempted INT DEFAULT 0`);
      console.log('questions_attempted column added successfully!');
    } else {
      console.log('questions_attempted column already exists.');
    }
    
    // Check and add correct_answers column
    const correctColumn = columns.find(col => col.Field === 'correct_answers');
    if (!correctColumn) {
      console.log('Adding correct_answers column...');
      await connection.query(`ALTER TABLE exam_submissions ADD COLUMN correct_answers INT DEFAULT 0`);
      console.log('correct_answers column added successfully!');
    } else {
      console.log('correct_answers column already exists.');
    }
    
    // Check and add score_percentage column
    const scoreColumn = columns.find(col => col.Field === 'score_percentage');
    if (!scoreColumn) {
      console.log('Adding score_percentage column...');
      await connection.query(`ALTER TABLE exam_submissions ADD COLUMN score_percentage DECIMAL(5,2) DEFAULT 0.00`);
      console.log('score_percentage column added successfully!');
    } else {
      console.log('score_percentage column already exists.');
    }
    
    // Show updated columns
    const [updatedColumns] = await connection.query(`SHOW COLUMNS FROM exam_submissions`);
    console.log('\nUpdated columns:');
    updatedColumns.forEach(col => console.log(` - ${col.Field} (${col.Type})`));
    
    // Close connection
    await connection.end();
    
  } catch (error) {
    console.error('Error adding performance columns:', error);
  }
}

// Run the function
addPerformanceColumns().then(() => {
  console.log('Performance columns addition completed.');
}).catch(err => {
  console.error('Performance columns addition failed:', err);
});