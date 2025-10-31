import mysql from 'mysql2/promise';
import dotenv from 'dotenv';

dotenv.config();

const dbConfig = {
  host: process.env.DB_HOST || 'localhost',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  database: process.env.DB_NAME || 'exam_portal'
};

async function removeStudentIdColumn() {
  console.log('Removing student_id column from exam_submissions table...');
  
  let connection;
  
  try {
    connection = await mysql.createConnection(dbConfig);
    console.log('Connected to database successfully');

    // Check if student_id column exists
    const [columns] = await connection.execute(`
      SELECT COLUMN_NAME 
      FROM INFORMATION_SCHEMA.COLUMNS 
      WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'exam_submissions' AND COLUMN_NAME = 'student_id'
    `, [dbConfig.database]);

    if (columns.length > 0) {
      console.log('student_id column found. Removing it...');
      
      // Drop the student_id column
      await connection.execute('ALTER TABLE exam_submissions DROP COLUMN student_id');
      console.log('✅ student_id column removed successfully!');
      
      // Show updated table structure
      const [updatedColumns] = await connection.execute(`
        SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'exam_submissions'
        ORDER BY ORDINAL_POSITION
      `, [dbConfig.database]);
      
      console.log('\nUpdated table structure:');
      updatedColumns.forEach(col => {
        console.log(` - ${col.COLUMN_NAME} (${col.DATA_TYPE})`);
      });
      
    } else {
      console.log('student_id column not found in the table.');
    }

  } catch (error) {
    console.error('Error removing student_id column:', error);
    process.exit(1);
  } finally {
    if (connection) {
      await connection.end();
      console.log('Database connection closed');
    }
  }
  
  console.log('Operation completed.');
}

removeStudentIdColumn();