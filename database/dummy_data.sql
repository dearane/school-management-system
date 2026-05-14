-- Sample Dummy Data for School Management System
-- This file contains realistic sample data for testing all features

-- Insert sample teachers
INSERT INTO users (username, email, password_hash, first_name, last_name, role, phone, address, is_active) VALUES
('jdoe', 'john.doe@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', 'teacher', '09123456789', '123 Main St, City', 1),
('jsmith', 'jane.smith@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', 'teacher', '09123456790', '456 Oak Ave, City', 1),
('rbrown', 'robert.brown@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Brown', 'teacher', '09123456791', '789 Pine Rd, City', 1),
('mwilson', 'mary.wilson@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mary', 'Wilson', 'teacher', '09123456792', '321 Elm St, City', 1),
('dlee', 'david.lee@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Lee', 'teacher', '09123456793', '654 Maple Dr, City', 1);

-- Insert teacher details
INSERT INTO teachers (user_id, employee_id, department, specialization, hire_date, salary) VALUES
(2, 'T001', 'Mathematics', 'Algebra, Geometry', '2020-06-15', 25000.00),
(3, 'T002', 'Science', 'Biology, Chemistry', '2019-08-20', 26000.00),
(4, 'T003', 'English', 'Literature, Grammar', '2021-01-10', 24000.00),
(5, 'T004', 'Filipino', 'Filipino Literature', '2020-03-25', 23500.00),
(6, 'T005', 'Social Studies', 'History, Geography', '2022-07-01', 24500.00);

-- Insert sample parents
INSERT INTO users (username, email, password_hash, first_name, last_name, role, phone, address, is_active) VALUES
('parent1', 'santos.parent@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan', 'Santos', 'parent', '09123456794', '789 Coconut St, City', 1),
('parent2', 'reyes.parent@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria', 'Reyes', 'parent', '09123456795', '456 Banana Ave, City', 1),
('parent3', 'cruz.parent@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pedro', 'Cruz', 'parent', '09123456796', '123 Mango Rd, City', 1),
('parent4', 'garcia.parent@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana', 'Garcia', 'parent', '09123456797', '654 Apple St, City', 1),
('parent5', 'torres.parent@school.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos', 'Torres', 'parent', '09123456798', '321 Orange Dr, City', 1);

-- Insert sample sections
INSERT INTO sections (section_name, grade_id, teacher_id, max_students, current_students, room_number, is_active) VALUES
('A', 1, 2, 30, 25, 'Room 101', 1),
('B', 1, 3, 30, 28, 'Room 102', 1),
('A', 2, 2, 30, 22, 'Room 201', 1),
('B', 2, 4, 30, 26, 'Room 202', 1),
('A', 3, 3, 30, 24, 'Room 301', 1),
('B', 3, 5, 30, 27, 'Room 302', 1),
('A', 4, 4, 30, 23, 'Room 401', 1),
('B', 4, 5, 30, 25, 'Room 402', 1);

-- Insert sample students
INSERT INTO students (lrn, first_name, last_name, middle_name, birth_date, gender, address, phone, email, parent_id, section_id, grade_id, enrollment_date, is_active) VALUES
('2024000001', 'Juan Miguel', 'Santos', 'Perez', '2018-03-15', 'male', '789 Coconut St, City', '09123456794', 'juan.santos@email.com', 7, 1, 1, '2024-06-01', 1),
('2024000002', 'Maria Sofia', 'Reyes', 'Gonzales', '2018-05-22', 'female', '456 Banana Ave, City', '09123456795', 'maria.reyes@email.com', 8, 1, 1, '2024-06-01', 1),
('2024000003', 'Antonio Jose', 'Cruz', 'Rivera', '2018-07-10', 'male', '123 Mango Rd, City', '09123456796', 'antonio.cruz@email.com', 9, 2, 1, '2024-06-01', 1),
('2024000004', 'Isabella Rose', 'Garcia', 'Martinez', '2018-09-05', 'female', '654 Apple St, City', '09123456797', 'isabella.garcia@email.com', 10, 2, 1, '2024-06-01', 1),
('2024000005', 'Gabriel Luis', 'Torres', 'Santos', '2018-11-20', 'male', '321 Orange Dr, City', '09123456798', 'gabriel.torres@email.com', 11, 1, 1, '2024-06-01', 1),
('2024000006', 'Sophia Marie', 'Santos', 'Reyes', '2017-01-15', 'female', '789 Coconut St, City', '09123456794', 'sophia.santos@email.com', 7, 3, 2, '2024-06-01', 1),
('2024000007', 'Miguel Angel', 'Reyes', 'Cruz', '2017-03-28', 'male', '456 Banana Ave, City', '09123456795', 'miguel.reyes@email.com', 8, 3, 2, '2024-06-01', 1),
('2024000008', 'Andrea Nicole', 'Cruz', 'Garcia', '2017-06-12', 'female', '123 Mango Rd, City', '09123456796', 'andrea.cruz@email.com', 9, 4, 2, '2024-06-01', 1),
('2024000009', 'Christopher James', 'Garcia', 'Torres', '2017-08-30', 'male', '654 Apple St, City', '09123456797', 'christopher.garcia@email.com', 10, 4, 2, '2024-06-01', 1),
('2024000010', 'Patricia Anne', 'Torres', 'Santos', '2017-10-18', 'female', '321 Orange Dr, City', '09123456798', 'patricia.torres@email.com', 11, 3, 2, '2024-06-01', 1);

-- Insert sample subjects
INSERT INTO subjects (subject_code, subject_name, description, grade_id, units, is_active) VALUES
('MATH1', 'Mathematics 1', 'Basic Mathematics for Grade 1', 1, 3, 1),
('ENG1', 'English 1', 'English Language for Grade 1', 1, 3, 1),
('FIL1', 'Filipino 1', 'Filipino Language for Grade 1', 1, 3, 1),
('SCI1', 'Science 1', 'Basic Science for Grade 1', 1, 2, 1),
('MAPEH1', 'MAPEH 1', 'Music, Arts, PE, Health for Grade 1', 1, 3, 1),
('MATH2', 'Mathematics 2', 'Mathematics for Grade 2', 2, 3, 1),
('ENG2', 'English 2', 'English Language for Grade 2', 2, 3, 1),
('FIL2', 'Filipino 2', 'Filipino Language for Grade 2', 2, 3, 1),
('SCI2', 'Science 2', 'Science for Grade 2', 2, 2, 1),
('MAPEH2', 'MAPEH 2', 'Music, Arts, PE, Health for Grade 2', 2, 3, 1),
('MATH3', 'Mathematics 3', 'Mathematics for Grade 3', 3, 3, 1),
('ENG3', 'English 3', 'English Language for Grade 3', 3, 3, 1),
('FIL3', 'Filipino 3', 'Filipino Language for Grade 3', 3, 3, 1),
('SCI3', 'Science 3', 'Science for Grade 3', 3, 2, 1),
('MAPEH3', 'MAPEH 3', 'Music, Arts, PE, Health for Grade 3', 3, 3, 1),
('MATH4', 'Mathematics 4', 'Mathematics for Grade 4', 4, 3, 1),
('ENG4', 'English 4', 'English Language for Grade 4', 4, 3, 1),
('FIL4', 'Filipino 4', 'Filipino Language for Grade 4', 4, 3, 1),
('SCI4', 'Science 4', 'Science for Grade 4', 4, 2, 1),
('MAPEH4', 'MAPEH 4', 'Music, Arts, PE, Health for Grade 4', 4, 3, 1);

-- Insert subject assignments
INSERT INTO subject_assignments (teacher_id, subject_id, section_id, academic_year, is_active) VALUES
(2, 1, 1, '2024-2025', 1), -- John Doe - Math 1 - Section 1A
(2, 6, 3, '2024-2025', 1), -- John Doe - Math 2 - Section 2A
(3, 4, 1, '2024-2025', 1), -- Jane Smith - Science 1 - Section 1A
(3, 9, 3, '2024-2025', 1), -- Jane Smith - Science 2 - Section 2A
(4, 2, 1, '2024-2025', 1), -- Robert Brown - English 1 - Section 1A
(4, 7, 4, '2024-2025', 1), -- Robert Brown - English 2 - Section 2B
(5, 3, 2, '2024-2025', 1), -- Mary Wilson - Filipino 1 - Section 1B
(5, 8, 3, '2024-2025', 1), -- Mary Wilson - Filipino 2 - Section 2A
(6, 5, 1, '2024-2025', 1), -- David Lee - MAPEH 1 - Section 1A
(6, 10, 4, '2024-2025', 1); -- David Lee - MAPEH 2 - Section 2B

-- Insert sample attendance data (last week)
INSERT INTO attendance (student_id, subject_id, date, status, remarks, recorded_by) VALUES
(1, 1, '2024-03-18', 'present', '', 2),
(2, 1, '2024-03-18', 'present', '', 2),
(3, 1, '2024-03-18', 'absent', 'Sick', 2),
(4, 1, '2024-03-18', 'present', '', 2),
(5, 1, '2024-03-18', 'late', '5 minutes', 2),
(1, 1, '2024-03-19', 'present', '', 2),
(2, 1, '2024-03-19', 'present', '', 2),
(3, 1, '2024-03-19', 'present', '', 2),
(4, 1, '2024-03-19', 'present', '', 2),
(5, 1, '2024-03-19', 'present', '', 2),
(1, 1, '2024-03-20', 'present', '', 2),
(2, 1, '2024-03-20', 'late', '3 minutes', 2),
(3, 1, '2024-03-20', 'present', '', 2),
(4, 1, '2024-03-20', 'present', '', 2),
(5, 1, '2024-03-20', 'present', '', 2);

-- Insert sample fee structures
INSERT INTO fee_structures (fee_name, fee_type, amount, grade_id, due_date, academic_year, is_active) VALUES
('Tuition Fee', 'tuition', 15000.00, 1, '2024-07-31', '2024-2025', 1),
('Tuition Fee', 'tuition', 16000.00, 2, '2024-07-31', '2024-2025', 1),
('Tuition Fee', 'tuition', 17000.00, 3, '2024-07-31', '2024-2025', 1),
('Tuition Fee', 'tuition', 18000.00, 4, '2024-07-31', '2024-2025', 1),
('Miscellaneous Fee', 'miscellaneous', 3000.00, NULL, '2024-07-31', '2024-2025', 1),
('Laboratory Fee', 'miscellaneous', 1500.00, 3, '2024-07-31', '2024-2025', 1),
('Laboratory Fee', 'miscellaneous', 2000.00, 4, '2024-07-31', '2024-2025', 1),
('Books and Materials', 'miscellaneous', 2500.00, 1, '2024-07-31', '2024-2025', 1),
('Books and Materials', 'miscellaneous', 2800.00, 2, '2024-07-31', '2024-2025', 1),
('Books and Materials', 'miscellaneous', 3000.00, 3, '2024-07-31', '2024-2025', 1),
('Books and Materials', 'miscellaneous', 3200.00, 4, '2024-07-31', '2024-2025', 1);

-- Insert student fees
INSERT INTO student_fees (student_id, fee_id, amount_due, due_date, academic_year) VALUES
(1, 1, 15000.00, '2024-07-31', '2024-2025'),
(1, 5, 3000.00, '2024-07-31', '2024-2025'),
(1, 8, 2500.00, '2024-07-31', '2024-2025'),
(2, 1, 15000.00, '2024-07-31', '2024-2025'),
(2, 5, 3000.00, '2024-07-31', '2024-2025'),
(2, 8, 2500.00, '2024-07-31', '2024-2025'),
(3, 1, 15000.00, '2024-07-31', '2024-2025'),
(3, 5, 3000.00, '2024-07-31', '2024-2025'),
(3, 8, 2500.00, '2024-07-31', '2024-2025'),
(4, 1, 15000.00, '2024-07-31', '2024-2025'),
(4, 5, 3000.00, '2024-07-31', '2024-2025'),
(4, 8, 2500.00, '2024-07-31', '2024-2025'),
(5, 1, 15000.00, '2024-07-31', '2024-2025'),
(5, 5, 3000.00, '2024-07-31', '2024-2025'),
(5, 8, 2500.00, '2024-07-31', '2024-2025');

-- Insert sample payments
INSERT INTO payments (student_fee_id, student_id, amount_paid, payment_date, payment_method, receipt_number, payment_notes, recorded_by) VALUES
(1, 1, 5000.00, '2024-06-15', 'cash', 'RPT-2024-0001', 'Partial payment', 1),
(2, 1, 3000.00, '2024-06-15', 'cash', 'RPT-2024-0002', 'Full payment', 1),
(3, 1, 2500.00, '2024-06-15', 'bank_transfer', 'RPT-2024-0003', 'Full payment', 1),
(4, 2, 7500.00, '2024-06-20', 'cash', 'RPT-2024-0004', 'Partial payment', 1),
(5, 2, 3000.00, '2024-06-20', 'cash', 'RPT-2024-0005', 'Full payment', 1),
(6, 2, 2500.00, '2024-06-20', 'online', 'RPT-2024-0006', 'Full payment', 1);

-- Update student fees with paid amounts
UPDATE student_fees SET amount_paid = 5000.00, status = 'partial' WHERE student_fee_id = 1;
UPDATE student_fees SET amount_paid = 3000.00, status = 'paid' WHERE student_fee_id = 2;
UPDATE student_fees SET amount_paid = 2500.00, status = 'paid' WHERE student_fee_id = 3;
UPDATE student_fees SET amount_paid = 7500.00, status = 'partial' WHERE student_fee_id = 4;
UPDATE student_fees SET amount_paid = 3000.00, status = 'paid' WHERE student_fee_id = 5;
UPDATE student_fees SET amount_paid = 2500.00, status = 'paid' WHERE student_fee_id = 6;

-- Insert sample academic records
INSERT INTO academic_records (student_id, subject_id, grading_period, academic_year, written_works, performance_tasks, quarterly_assessment, final_grade, remarks, recorded_by) VALUES
(1, 1, 'first', '2024-2025', 85.5, 88.0, 90.0, 87.8, 'Good performance', 2),
(2, 1, 'first', '2024-2025', 92.0, 90.5, 94.0, 92.2, 'Excellent', 2),
(3, 1, 'first', '2024-2025', 78.0, 80.5, 82.0, 80.2, 'Needs improvement', 2),
(4, 1, 'first', '2024-2025', 95.0, 93.5, 96.0, 94.8, 'Outstanding', 2),
(5, 1, 'first', '2024-2025', 88.5, 87.0, 89.5, 88.3, 'Good', 2),
(1, 2, 'first', '2024-2025', 90.0, 89.0, 91.5, 90.2, 'Very good', 4),
(2, 2, 'first', '2024-2025', 87.5, 88.5, 89.0, 88.3, 'Good', 4),
(3, 2, 'first', '2024-2025', 82.0, 83.5, 85.0, 83.5, 'Good', 4),
(4, 2, 'first', '2024-2025', 94.0, 92.5, 95.0, 93.8, 'Excellent', 4),
(5, 2, 'first', '2024-2025', 89.0, 90.0, 88.5, 89.2, 'Very good', 4);

-- Insert sample calendar events
INSERT INTO calendar_events (event_title, event_description, event_date, event_time, event_type, target_audience, grade_ids, location, is_active, created_by) VALUES
('First Day of Classes', 'Start of Academic Year 2024-2025', '2024-06-03', '07:30:00', 'activity', 'all', NULL, 'All Classrooms', 1, 1),
('First Quarterly Examinations', 'Assessment Period for First Quarter', '2024-08-19', '08:00:00', 'exam', 'all', NULL, 'All Classrooms', 1, 1),
('Parent-Teacher Conference', 'First Quarter Meetings', '2024-08-30', '13:00:00', 'meeting', 'parents', NULL, 'School Auditorium', 1, 1),
('Science Fair', 'Annual Science Exhibition', '2024-09-20', '09:00:00', 'activity', 'specific_grades', '[3,4]', 'School Gymnasium', 1, 1),
('Semestral Break', 'No Classes', '2024-10-28', NULL, 'holiday', 'all', NULL, 'School Wide', 1, 1),
('Second Quarterly Examinations', 'Assessment Period for Second Quarter', '2024-11-11', '08:00:00', 'exam', 'all', NULL, 'All Classrooms', 1, 1),
('Christmas Program', 'Holiday Celebration', '2024-12-20', '10:00:00', 'activity', 'all', NULL, 'School Auditorium', 1, 1),
('Christmas Break', 'No Classes', '2024-12-21', NULL, 'holiday', 'all', NULL, 'School Wide', 1, 1),
('Resume Classes', 'Post-Holiday Classes', '2025-01-06', '07:30:00', 'activity', 'all', NULL, 'All Classrooms', 1, 1),
('Third Quarterly Examinations', 'Assessment Period for Third Quarter', '2025-01-27', '08:00:00', 'exam', 'all', NULL, 'All Classrooms', 1, 1);

-- Insert sample announcements
INSERT INTO announcements (title, content, announcement_type, target_audience, grade_ids, priority, created_by) VALUES
('Welcome to Academic Year 2024-2025', 'We are excited to welcome all students back to school for another year of learning and growth. Classes begin on June 3, 2024.', 'general', 'all', NULL, 'high', 1),
('New School Uniform Policy', 'Please be informed of the updated school uniform policy for this academic year. All students are required to wear the complete uniform starting June 3.', 'urgent', 'all', NULL, 'high', 1),
('Enrollment Still Open', 'Enrollment for all grade levels is still ongoing. Please visit the registrar\'s office for inquiries.', 'general', 'parents', NULL, 'medium', 1),
('Science Fair Registration', 'Students from Grades 3-4 are invited to participate in this year\'s Science Fair. Registration forms are available at the Science Department.', 'academic', 'specific_grades', '[3,4]', 'medium', 1),
('Parent-Teacher Conference Schedule', 'First Quarter Parent-Teacher Conferences are scheduled for August 30, 2024. Appointment slips will be sent home with students.', 'general', 'parents', NULL, 'medium', 1),
('Holiday Schedule Update', 'Please note the updated holiday schedule for the upcoming months. Check the school calendar for important dates.', 'general', 'all', NULL, 'low', 1);

-- Insert sample documents
INSERT INTO documents (document_name, document_type, file_path, file_size, file_type, student_id, description, uploaded_by) VALUES
('Report Card - Q1 2024', 'report_card', '/documents/report_cards/student1_q1_2024.pdf', 245760, 'application/pdf', 1, 'First Quarter Report Card for Juan Miguel Santos', 1),
('Report Card - Q1 2024', 'report_card', '/documents/report_cards/student2_q1_2024.pdf', 245760, 'application/pdf', 2, 'First Quarter Report Card for Maria Sofia Reyes', 1),
('Enrollment Form 2024', 'form', '/documents/forms/enrollment_student1_2024.pdf', 327680, 'application/pdf', 1, 'Enrollment Form for Juan Miguel Santos', 1),
('Good Moral Certificate', 'certificate', '/documents/certificates/good_moral_student3.pdf', 196608, 'application/pdf', 3, 'Good Moral Certificate for Antonio Jose Cruz', 1),
('Transfer Certificate', 'certificate', '/documents/certificates/transfer_student4.pdf', 163840, 'application/pdf', 4, 'Transfer Certificate for Isabella Rose Garcia', 1);

-- Insert sample behavior records
INSERT INTO behavior_records (student_id, incident_date, incident_type, description, severity, action_taken, recorded_by, parent_notified) VALUES
(1, '2024-06-10', 'positive', 'Helped classmate with Mathematics homework', 'low', 'Verbal praise in class', 2, 0),
(2, '2024-06-15', 'positive', 'Led group activity in English class', 'medium', 'Certificate of recognition', 4, 1),
(3, '2024-06-20', 'negative', 'Disruptive behavior during Science class', 'medium', 'Counseling session with teacher', 3, 1),
(4, '2024-06-25', 'positive', 'Perfect attendance for the month', 'low', 'Acknowledgment in assembly', 2, 0),
(5, '2024-07-01', 'negative', 'Late submission of homework', 'low', 'Reminder to submit on time', 4, 0),
(1, '2024-07-10', 'positive', 'Volunteered for school cleaning', 'medium', 'Service award nomination', 1, 1);

-- Insert sample messages
INSERT INTO messages (sender_id, recipient_id, subject, message_content, message_type, status) VALUES
(7, 2, 'Inquiry about Juan Miguel\'s Progress', 'Good day Teacher John, I would like to inquire about my son Juan Miguel\'s performance in Mathematics. Is there anything we can help with at home?', 'inquiry', 'replied'),
(2, 7, 'Re: Inquiry about Juan Miguel\'s Progress', 'Good day Mrs. Santos! Juan Miguel is doing well in Mathematics. He shows good understanding of the concepts. We encourage you to practice basic arithmetic operations at home.', 'inquiry', 'read'),
(8, 4, 'Concern about Maria Sofia\'s English', 'Hello Teacher Robert, I noticed Maria Sofia is having some difficulty with reading comprehension. Do you have any recommendations?', 'concern', 'read'),
(4, 8, 'Re: Concern about Maria Sofia\'s English', 'Hello Mrs. Reyes! I\'ve observed Maria Sofia\'s progress as well. I suggest reading English storybooks together for 15 minutes daily. I can also provide additional practice sheets.', 'inquiry', 'read'),
(1, 7, 'School Event Reminder', 'Dear Parents, please be reminded of the upcoming Parent-Teacher Conference on August 30, 2024.', 'announcement', 'unread'),
(1, 8, 'School Event Reminder', 'Dear Parents, please be reminded of the upcoming Parent-Teacher Conference on August 30, 2024.', 'announcement', 'unread');

-- Insert sample audit logs
INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES
(1, 'create', 'users', 2, NULL, '{"username": "jdoe", "role": "teacher"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'create', 'users', 3, NULL, '{"username": "jsmith", "role": "teacher"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'create', 'students', 1, NULL, '{"lrn": "2024000001", "first_name": "Juan Miguel"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'update', 'attendance', 1, '{"status": "absent"}', '{"status": "present"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'create', 'announcements', 1, NULL, '{"title": "Welcome to Academic Year 2024-2025"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'create', 'calendar_events', 1, NULL, '{"event_title": "First Day of Classes"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'login', NULL, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(3, 'login', NULL, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'create', 'payments', 1, NULL, '{"amount_paid": 5000.00}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'update', 'students', 1, '{"section_id": 1}', '{"section_id": 2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

-- Update current_students count in sections
UPDATE sections SET current_students = (
    SELECT COUNT(*) 
    FROM students 
    WHERE students.section_id = sections.section_id AND students.is_active = 1
) WHERE is_active = 1;
