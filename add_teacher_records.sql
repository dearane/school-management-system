-- Add sample academic records for current teacher
-- Replace TEACHER_ID with the actual teacher_id from your users table
-- Replace STUDENT_IDs with actual student_id values from your students table

-- First, check what teacher_id you have:
-- SELECT user_id, username FROM users WHERE role = 'teacher';

-- Then check what students are assigned to that teacher:
-- SELECT student_id, first_name, last_name FROM students WHERE teacher_id = TEACHER_ID;

-- Finally, insert sample academic records:
INSERT INTO academic_records (student_id, subject_id, grading_period, academic_year, final_grade, remarks, recorded_by) VALUES
-- Replace the values below with actual IDs from your database
(1, 1, 'first', '2024-2025', 87.5, 'Good performance', TEACHER_ID),
(1, 1, 'second', '2024-2025', 89.0, 'Very good', TEACHER_ID),
(1, 1, 'third', '2024-2025', 91.5, 'Excellent', TEACHER_ID),
(1, 1, 'fourth', '2024-2025', 88.0, 'Very good', TEACHER_ID),

(2, 1, 'first', '2024-2025', 92.2, 'Excellent', TEACHER_ID),
(2, 1, 'second', '2024-2025', 88.3, 'Good', TEACHER_ID),
(2, 1, 'third', '2024-2025', 85.5, 'Good', TEACHER_ID),
(2, 1, 'fourth', '2024-2025', 90.0, 'Very good', TEACHER_ID),

(1, 2, 'first', '2024-2025', 90.2, 'Very good', TEACHER_ID),
(1, 2, 'second', '2024-2025', 88.3, 'Good', TEACHER_ID),
(1, 2, 'third', '2024-2025', 92.5, 'Excellent', TEACHER_ID),
(1, 2, 'fourth', '2024-2025', 89.0, 'Very good', TEACHER_ID);

-- After running this SQL, refresh your teacher portal and the quarter should show 'first', 'second', 'third', 'fourth' instead of 'N/A'
