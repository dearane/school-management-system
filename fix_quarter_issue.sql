-- Fix Quarter Issue: Add Sample Academic Records for Current Teacher
-- This SQL will add sample academic records with proper quarter names

-- Step 1: Find your teacher_id (run this first)
SELECT user_id, username, email FROM users WHERE role = 'teacher';

-- Step 2: Find students assigned to your teacher_id (replace TEACHER_ID below)
SELECT student_id, lrn, first_name, last_name FROM students WHERE teacher_id = TEACHER_ID;

-- Step 3: Add sample academic records (replace TEACHER_ID and STUDENT_IDs)
INSERT INTO academic_records (student_id, subject_id, grading_period, academic_year, final_grade, remarks, recorded_by) VALUES
-- Mathematics records
(STUDENT_ID_1, 1, 'First', '2024-2025', 87.5, 'Good performance', TEACHER_ID),
(STUDENT_ID_1, 1, 'Second', '2024-2025', 89.0, 'Very good', TEACHER_ID),
(STUDENT_ID_1, 1, 'Third', '2024-2025', 91.5, 'Excellent', TEACHER_ID),
(STUDENT_ID_1, 1, 'Fourth', '2024-2025', 88.0, 'Very good', TEACHER_ID),

-- Science records  
(STUDENT_ID_2, 2, 'First', '2024-2025', 92.2, 'Excellent', TEACHER_ID),
(STUDENT_ID_2, 2, 'Second', '2024-2025', 88.3, 'Good', TEACHER_ID),
(STUDENT_ID_2, 2, 'Third', '2024-2025', 85.5, 'Good', TEACHER_ID),
(STUDENT_ID_2, 2, 'Fourth', '2024-2025', 90.0, 'Very good', TEACHER_ID);

-- After running this SQL:
-- 1. Refresh your teacher portal
-- 2. Quarter should show: 'first', 'second', 'third', 'fourth' instead of 'N/A'
-- 3. Final Grade should show actual numbers like: 87.5, 89.0, 91.5, 88.0
