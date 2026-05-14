// Teacher Portal JavaScript

class TeacherPortal {
    constructor() {
        console.log('TeacherPortal constructor called');
        this.currentTeacher = null;
        this.studentsData = [];
        this.studentsDataLoaded = false;
        this.gradesData = [];
        this.announcementsData = [];
        this.editingGradeId = null;
        this.init();
    }

    init() {
        console.log('TeacherPortal init() called');
        this.setupEventListeners();
        this.loadTeacherData();
        // Remove automatic data loading to prevent API errors on page load
        // Data will be loaded when user clicks on sections
        this.setupColorCustomizer();
    }

    setupEventListeners() {
        console.log('Setting up event listeners...');
        // Navigation buttons
        const navButtons = document.querySelectorAll('.nav-item');
        navButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchSection(e.target.dataset.section);
            });
        });

        // Logout button - REMOVED to allow inline onclick to work
        // const logoutBtn = document.querySelector('.logout-btn');
        // console.log('Teacher logout button found:', logoutBtn);
        // if (logoutBtn) {
        //     logoutBtn.addEventListener('click', (e) => {
        //         console.log('Teacher logout button clicked!');
        //         e.preventDefault();
        //         this.logout();
        //     });
        // } else {
        //     console.error('Teacher logout button not found!');
        // }

        // Quick action buttons
        const addGradeBtn = document.getElementById('addGradeBtn');
        console.log('Add Grade button found:', !!addGradeBtn);
        
        document.getElementById('addStudentBtn')?.addEventListener('click', () => this.openStudentModal());
        
        if (addGradeBtn) {
            addGradeBtn.addEventListener('click', () => {
                console.log('Add Grade button clicked!');
                if (!this.studentsDataLoaded) {
                    console.log('Loading student data first...');
                    this.loadStudentsData().then(() => {
                        this.openGradeModal();
                    });
                } else {
                    this.openGradeModal();
                }
            });
        } else {
            console.error('Add Grade button not found in DOM!');
        }


        // Header action buttons
        document.getElementById('addNewGrade')?.addEventListener('click', () => this.openGradeModal());
        document.getElementById('createAnnouncement')?.addEventListener('click', () => {
            console.log('Create Announcement button clicked!');
            this.openAnnouncementModal();
        });

        // Statistics buttons
        document.getElementById('saveStatsBtn')?.addEventListener('click', () => this.saveStatistics());
        document.getElementById('resetStatsBtn')?.addEventListener('click', () => this.resetStatistics());

        // Search functionality
        const searchBtn = document.querySelector('.search-btn');
        const searchInput = document.getElementById('studentSearch');
        if (searchBtn) {
            searchBtn.addEventListener('click', () => this.searchStudents());
        }
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.searchStudents();
            });
        }

        // Filter change handlers
        document.getElementById('gradeSubject')?.addEventListener('change', () => this.filterGrades());
        document.getElementById('gradeQuarter')?.addEventListener('change', () => this.filterGrades());

        // Modal close buttons
        document.querySelectorAll('.close-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.closeModal(e.target.closest('.modal'));
            });
        });

        // Modal cancel buttons
        document.querySelectorAll('.cancel-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.closeModal(e.target.closest('.modal'));
            });
        });

        // Form submissions
        document.getElementById('addGradeForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleAddGrade(e.target);
        });

        // Auto-calculation for grade components
        document.getElementById('writtenWorks')?.addEventListener('input', () => this.calculateAndDisplayFinalGrade());
        document.getElementById('performanceTasks')?.addEventListener('input', () => this.calculateAndDisplayFinalGrade());
        document.getElementById('quarterlyAssessment')?.addEventListener('input', () => this.calculateAndDisplayFinalGrade());

        document.getElementById('announcementForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleCreateAnnouncement(e.target);
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal(e.target);
            }
        });
    }

    switchSection(sectionName) {
        // Hide all sections
        document.querySelectorAll('.section').forEach(section => {
            section.classList.remove('active');
        });
        
        // Remove active class from all nav items
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Show selected section
        const selectedSection = document.getElementById(sectionName);
        if (selectedSection) {
            selectedSection.classList.add('active');
        }
        
        // Add active class to selected nav item
        const selectedNav = document.querySelector(`[data-section="${sectionName}"]`);
        if (selectedNav) {
            selectedNav.classList.add('active');
        }
        
        // Initialize section-specific functionality
        if (sectionName === 'overview') {
            this.updateClassStatistics();
        } else if (sectionName === 'students') {
            this.loadStudentsData();
            if (this.studentsDataLoaded) {
                this.renderStudentsTable();
            } else {
                console.warn('Student data not loaded; keeping server-rendered rows.');
            }
        } else if (sectionName === 'attendance') {
            this.takeAttendance();
        } else if (sectionName === 'rfid') {
            this.initializeRFID();
        } else if (sectionName === 'grades') {
            this.loadGradesData();
            this.renderGradesTable();
        } else if (sectionName === 'announcements') {
            this.loadAnnouncementsData();
            this.renderAnnouncementsList();
        }
    }

    async loadTeacherData() {
        try {
            // Get current user info from PHP session data
            // The teacher data is already loaded in the PHP file, we just need to extract it
            const teacherNameElement = document.getElementById('teacherName');
            const teacherIdElement = document.getElementById('teacherId');
            
            if (teacherNameElement && teacherIdElement) {
                this.currentTeacher = {
                    id: teacherIdElement.textContent.replace('Teacher ID: ', ''),
                    name: teacherNameElement.textContent,
                    subject: 'Various Subjects',
                    department: 'Education'
                };
            } else {
                // Fallback data
                this.currentTeacher = {
                    id: 'T001',
                    name: 'Teacher Name',
                    subject: 'Various Subjects',
                    department: 'Education'
                };
            }

        } catch (error) {
            console.error('Error loading teacher data:', error);
            this.showMessage('Error loading teacher information', 'error');
        }
    }

    async loadDashboardData() {
        console.log('Loading dashboard data...');
        await Promise.all([
            this.loadStudentsData(),
            this.loadGradesData(),
            this.loadAnnouncementsData()
        ]);

        console.log('Dashboard data loaded. Students:', this.studentsData.length);
        this.updateDashboardSummary();
        this.updateClassStatistics();
    }

    async loadSectionData(sectionName) {
        switch (sectionName) {
            case 'students':
                await this.loadStudentsData();
                if (this.studentsDataLoaded) {
                    this.renderStudentsTable();
                } else {
                    console.warn('Student data not loaded; keeping server-rendered rows.');
                }
                break;
            case 'grades':
                await this.loadGradesData();
                this.renderGradesTable();
                break;
            case 'announcements':
                await this.loadAnnouncementsData();
                this.renderAnnouncementsList();
                break;
        }
    }

    async loadStudentsData() {
        console.log('loadStudentsData() called from:', new Error().stack.split('\n')[1]?.trim());
        try {
            const url = this.getApiUrl('teacher_students.php');
            console.log('Loading teacher-specific students from', url);
            const response = await fetch(url, {
                credentials: 'include',
            });
            console.log('Student API response status:', response.status);

            if (!response.ok) {
                console.error('HTTP error:', response.status);
                if (response.status === 400) {
                    this.showMessage('Authentication required. Please log in again.', 'error');
                } else if (response.status === 404) {
                    this.showMessage('API endpoint not found. Check server configuration.', 'error');
                } else {
                    this.showMessage('Error loading students: HTTP ' + response.status, 'error');
                }
                this.studentsDataLoaded = false;
                this.studentsData = [];
                return;
            }

            const text = await response.text();
            let result;
            try {
                result = JSON.parse(text);
            } catch (parseError) {
                console.error('Student API returned invalid JSON:', text);
                this.studentsDataLoaded = false;
                this.studentsData = [];
                return;
            }

            console.log('Student API response payload:', result);

            if (result.success) {
                this.studentsData = result.data;
                this.studentsDataLoaded = true;
                console.log('Students loaded:', this.studentsData.length, 'students');
                console.log('Sample student data:', this.studentsData[0]);
            } else {
                console.error('API error:', result.message);
                this.studentsDataLoaded = false;
                this.studentsData = [];
            }
        } catch (error) {
            console.error('Error loading students data:', error);
            this.studentsDataLoaded = false;
            this.studentsData = [];
        }
    }

    getApiUrl(fileName) {
        // Use correct path construction based on current location
        const currentPath = window.location.pathname;
        console.log('Current path:', currentPath);
        
        let apiUrl;
        
        // If we're in parent directory, construct path accordingly
        if (currentPath.includes('/parent/')) {
            // We're in parent/teacher.php, need to go up one level then to backend/api/
            apiUrl = '../backend/api/' + fileName;
        } else {
            // Default: assume we're at root level
            apiUrl = 'backend/api/' + fileName;
        }
        
        console.log('getApiUrl:', {
            currentPath,
            fileName,
            finalUrl: apiUrl
        });
        
        return apiUrl;
    }

    async loadGradesData() {
        console.log('loadGradesData() called from:', new Error().stack.split('\n')[1]?.trim());
        try {
            const url = this.getApiUrl('teacher_grades.php');
            console.log('Loading grades from', url);
            const response = await fetch(url, {
                credentials: 'include',
            }); 
            console.log('Grades API response status:', response.status);
            
            if (!response.ok) {
                console.error('HTTP error:', response.status);
                if (response.status === 400) {
                    this.showMessage('Authentication required. Please log in again.', 'error');
                } else if (response.status === 404) {
                    this.showMessage('API endpoint not found. Check server configuration.', 'error');
                } else {
                    this.showMessage('Error loading grades: HTTP ' + response.status, 'error');
                }
                return;
            }
            
            const result = await response.json();
            
            if (result.success) {
                this.gradesData = result.data;
            } else {
                console.error('API error:', result.message);
                this.gradesData = [];
            }
        } catch (error) {
            console.error('Error loading grades data:', error);
            this.gradesData = [];
        }
    }

    async loadAnnouncementsData() {
        console.log('loadAnnouncementsData() called from:', new Error().stack.split('\n')[1]?.trim());
        try {
            const url = '../backend/api/teacher_announcements_working.php';
            console.log('Loading announcements from', url);
            const response = await fetch(url, {
                credentials: 'include',
            });
            const result = await response.json();
            
            if (result.success) {
                this.announcementsData = result.data;
                console.log('Announcements loaded:', this.announcementsData.length);
            } else {
                console.error('API error:', result.message);
                this.announcementsData = [];
            }
        } catch (error) {
            console.error('Error loading announcements data:', error);
            this.announcementsData = [];
        }
    }

    updateDashboardSummary() {
        // Update recent activities
        const activityList = document.querySelector('.activity-list');
        if (activityList) {
            const activities = [
                { text: 'Grades posted for Mathematics', time: '2 hours ago' },
                { text: 'New announcement created', time: '1 day ago' },
                { text: 'Student enrollment updated', time: '3 days ago' }
            ];

            activityList.innerHTML = activities.map(activity => `
                <div class="activity-item">
                    <span class="activity-text">${activity.text}</span>
                    <span class="activity-time">${activity.time}</span>
                </div>
            `).join('');
        }

        // Update upcoming events - only show if there are announcements
        this.updateUpcomingEvents();
    }

    updateUpcomingEvents() {
        const eventsList = document.querySelector('.events-list');
        const eventsCard = eventsList?.closest('.dashboard-card');
        
        if (!eventsList) return;

        // Filter announcements that are events (meetings, holidays, special events)
        const eventAnnouncements = this.announcementsData.filter(announcement => 
            announcement.type === 'meeting' || announcement.type === 'event' || announcement.type === 'holiday'
        );

        if (eventAnnouncements.length === 0) {
            // Hide the events card if no event announcements
            if (eventsCard) {
                eventsCard.style.display = 'none';
            }
        } else {
            // Show the events card and display event announcements
            if (eventsCard) {
                eventsCard.style.display = 'block';
            }
            
            eventsList.innerHTML = eventAnnouncements.map(announcement => `
                <div class="event-item">
                    <span class="event-title">${announcement.title}</span>
                    <span class="event-date">${this.formatDate(announcement.date)}</span>
                </div>
            `).join('');
        }
    }

    updateClassStatistics() {
        // Update total students from the current student list
        const activeStudents = this.studentsData.filter(s => s.status === 'active').length;
        document.getElementById('totalStudents').value = activeStudents;

        // Calculate average grade for the whole class from current grade records
        const gradeValues = this.gradesData
            .map(g => parseFloat(g.finalGrade ?? g.grade ?? 0))
            .filter(value => Number.isFinite(value) && value > 0);

        const calculatedAverage = gradeValues.length > 0
            ? (gradeValues.reduce((sum, value) => sum + value, 0) / gradeValues.length).toFixed(1)
            : '0.0';

        document.getElementById('averageGrade').value = calculatedAverage;

        // Use the server-calculated attendance rate - don't override it
        // The attendance rate is now calculated in PHP and set as the initial value
    }

    loadSavedStatistics() {
        const saved = localStorage.getItem('classStatistics');
        return saved ? JSON.parse(saved) : {
            totalStudents: 0,
            averageGrade: 0.0,
            attendanceRate: 0
        };
    }

    saveStatistics() {
        const totalStudents = parseInt(document.getElementById('totalStudents').value) || 0;
        const averageGrade = parseFloat(document.getElementById('averageGrade').value) || 0.0;
        const attendanceRate = parseInt(document.getElementById('classAttendanceRate').value) || 0;

        const statistics = {
            totalStudents,
            averageGrade,
            attendanceRate
        };

        // Save to localStorage
        localStorage.setItem('classStatistics', JSON.stringify(statistics));
        
        // Show success message
        window.portalApp.showMessage('Class statistics saved successfully', 'success');
    }

    resetStatistics() {
        // Reset to calculated values from current data
        this.updateClassStatistics();

        // Clear saved statistics
        localStorage.removeItem('classStatistics');
        
        window.portalApp.showMessage('Class statistics reset to default values', 'info');
    }

    renderStudentsTable() {
        if (!this.studentsDataLoaded) {
            console.warn('Skipping student table rendering because student data was not loaded.');
            return;
        }

        const tbody = document.getElementById('studentsTableBody');
        if (!tbody) return;

        const filteredData = this.getFilteredStudents();
        
        tbody.innerHTML = filteredData.map(student => `
            <tr>
                <td>${student.id}</td>
                <td>${student.name}</td>
                <td>${student.grade}</td>
                <td>${student.section}</td>
                <td>${student.contact}</td>
                <td><span class="status-badge ${student.status}">${student.status.charAt(0).toUpperCase() + student.status.slice(1)}</span></td>
                <td>
                    <button class="action-btn-small edit" onclick="teacherPortal.editStudent('${student.id}')">Edit</button>
                    <button class="action-btn-small delete" onclick="teacherPortal.deleteStudent('${student.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    }

    renderGradesTable() {
        const tbody = document.getElementById('gradesTableBody');
        if (!tbody) return;

        const filteredData = this.getFilteredGrades();
        
        tbody.innerHTML = filteredData.map(grade => {
            const displayQuarter = this.formatGradeQuarter(grade.quarter);
            return `
            <tr>
                <td>${grade.studentId}</td>
                <td>${grade.studentName}</td>
                <td>${grade.subject}</td>
                <td>${displayQuarter}</td>
                <td><span class="grade-badge">${grade.finalGrade || grade.grade || 0}</span></td>
                <td>${grade.remarks || ''}</td>
                <td>
                    <button class="action-btn-small edit" onclick="teacherPortal.editGrade('${grade.id}')">Edit</button>
                    <button class="action-btn-small delete" onclick="teacherPortal.deleteGrade('${grade.id}')">Delete</button>
                </td>
            </tr>
        `;
        }).join('');
    }

    renderAnnouncementsList() {
        const container = document.getElementById('announcementsList');
        if (!container) return;

        if (!this.announcementsData || this.announcementsData.length === 0) {
            container.innerHTML = `
                <div class="no-announcements">
                    <div class="empty-state">
                        <i class="fas fa-bullhorn" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3>No Announcements Yet</h3>
                        <p>Click "Create New Announcement" to post your first announcement.</p>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = this.announcementsData.map(announcement => `
            <div class="announcement-card ${announcement.type || 'general'}" data-id="${announcement.id}">
                <div class="announcement-header">
                    <h3 class="announcement-title">${announcement.title}</h3>
                    <span class="announcement-date">${this.formatDate(announcement.date)}</span>
                </div>
                <div class="announcement-content">
                    <span class="announcement-type">${announcement.type || 'general'}</span>
                    <p class="announcement-message">${announcement.message}</p>
                </div>
                <div class="announcement-footer">
                    <small>Posted by: ${announcement.author || 'Unknown'}</small>
                    <div class="announcement-actions">
                        <button class="action-btn edit-btn" onclick="teacherPortal.editAnnouncement(${announcement.id})">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="action-btn delete-btn" onclick="teacherPortal.deleteAnnouncement(${announcement.id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    getFilteredStudents() {
        const searchTerm = document.getElementById('studentSearch')?.value.toLowerCase() || '';
        
        return this.studentsData.filter(student => {
            if (searchTerm && !student.name.toLowerCase().includes(searchTerm) && 
                !student.id.toLowerCase().includes(searchTerm)) {
                return false;
            }
            return true;
        });
    }

    getFilteredGrades() {
        const subjectFilter = document.getElementById('gradeSubject')?.value || 'all';
        const quarterFilter = document.getElementById('gradeQuarter')?.value || 'all';

        const normalize = (value) => (value || '').toString().trim().toLowerCase();
        const quarterMap = {
            'q1': 'q1',
            'q2': 'q2',
            'q3': 'q3',
            'q4': 'q4',
            'first quarter': 'q1',
            'second quarter': 'q2',
            'third quarter': 'q3',
            'fourth quarter': 'q4',
            '1': 'q1',
            '2': 'q2',
            '3': 'q3',
            '4': 'q4'
        };

        return this.gradesData.filter(grade => {
            const gradeSubject = normalize(grade.subject);
            const gradeQuarter = quarterMap[normalize(grade.quarter)] || normalize(grade.quarter);

            if (subjectFilter !== 'all' && !gradeSubject.includes(subjectFilter)) return false;
            if (quarterFilter !== 'all' && gradeQuarter !== quarterFilter) return false;
            return true;
        });
    }

    searchStudents() {
        if (!this.studentsDataLoaded) {
            console.warn('Student search skipped because teacher student data is not loaded.');
            return;
        }
        this.renderStudentsTable();
    }

    filterGrades() {
        this.renderGradesTable();
    }

    // Modal functions
    openGradeModal(grade = null) {
        console.log('Opening grade modal...', grade);
        const modal = document.getElementById('addGradeModal');
        const form = document.getElementById('addGradeForm');
        const modalTitle = modal?.querySelector('.modal-header h3');
        const submitBtn = modal?.querySelector('.submit-btn');

        console.log('Modal element:', modal);
        console.log('Form element:', form);

        if (!modal || !form) {
            console.error('Grade modal or form not found');
            console.error('Modal found:', !!modal);
            console.error('Form found:', !!form);
            return;
        }

        form.reset();
        this.populateGradeStudentSelect();
        this.editingGradeId = grade ? grade.id : null;

        if (grade) {
            modalTitle.textContent = 'Edit Grade';
            submitBtn.textContent = 'Save Grade';
            document.getElementById('gradeRecordId').value = grade.id;
            document.getElementById('gradeStudent').value = grade.studentId;
            document.getElementById('gradeSubjectModal').value = grade.subject;
            document.getElementById('gradeQuarterModal').value = grade.quarter;
            document.getElementById('writtenWorks').value = grade.writtenWorks || 0;
            document.getElementById('performanceTasks').value = grade.performanceTasks || 0;
            document.getElementById('quarterlyAssessment').value = grade.quarterlyAssessment || 0;
            document.getElementById('gradeRemarks').value = grade.remarks || '';
            this.calculateAndDisplayFinalGrade();
        } else {
            modalTitle.textContent = 'Add Grade';
            submitBtn.textContent = 'Add Grade';
            document.getElementById('gradeRecordId').value = '';
        }

        console.log('Setting modal display to block');
        modal.style.display = 'block';
        console.log('Modal display set to:', modal.style.display);
    }

    openAnnouncementModal() {
        console.log('Opening announcement modal...');
        const modal = document.getElementById('announcementModal');
        if (modal) {
            modal.style.display = 'block';
            // Set today's date as default
            const dateInput = document.getElementById('announcementDate');
            if (dateInput) {
                dateInput.valueAsDate = new Date();
            }
            console.log('Announcement modal opened successfully');
        } else {
            console.error('Announcement modal not found!');
            window.portalApp.showMessage('Error: Announcement modal not found', 'error');
        }
    }

    openModal(modal) {
        if (modal) {
            modal.style.display = 'block';
        }
    }

    closeModal(modal) {
        if (modal) {
            modal.style.display = 'none';
            // Reset form
            const form = modal.querySelector('form');
            if (form) form.reset();
        }
    }

    showMessage(message, type = 'info') {
        // Create or update message container
        let messageContainer = document.getElementById('messageContainer');
        if (!messageContainer) {
            messageContainer = document.createElement('div');
            messageContainer.id = 'messageContainer';
            messageContainer.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 400px;
            `;
            document.body.appendChild(messageContainer);
        }

        // Create message element
        const messageElement = document.createElement('div');
        messageElement.textContent = message;
        messageElement.style.cssText = `
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 10px;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease-out;
        `;

        // Set color based on type
        switch (type) {
            case 'success':
                messageElement.style.backgroundColor = '#d4edda';
                messageElement.style.color = '#155724';
                messageElement.style.border = '1px solid #c3e6cb';
                break;
            case 'error':
                messageElement.style.backgroundColor = '#f8d7da';
                messageElement.style.color = '#721c24';
                messageElement.style.border = '1px solid #f5c6cb';
                break;
            case 'warning':
                messageElement.style.backgroundColor = '#fff3cd';
                messageElement.style.color = '#856404';
                messageElement.style.border = '1px solid #ffeaa7';
                break;
            default:
                messageElement.style.backgroundColor = '#d1ecf1';
                messageElement.style.color = '#0c5460';
                messageElement.style.border = '1px solid #bee5eb';
        }

        // Add to container
        messageContainer.appendChild(messageElement);

        // Auto remove after 5 seconds
        setTimeout(() => {
            if (messageElement.parentNode) {
                messageElement.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    if (messageElement.parentNode) {
                        messageElement.parentNode.removeChild(messageElement);
                    }
                }, 300);
            }
        }, 5000);
    }

    populateGradeStudentSelect() {
        const select = document.getElementById('gradeStudent');
        if (!select) return;

        let students = this.studentsData;
        if (!students || students.length === 0) {
            console.warn('No studentsData available; falling back to rendered student table rows.');
            students = Array.from(document.querySelectorAll('#studentsTableBody tr')).map(row => {
                const idCell = row.querySelector('td:nth-child(1)');
                const nameCell = row.querySelector('td:nth-child(2)');
                if (!idCell || !nameCell) return null;
                return {
                    id: idCell.textContent.trim(),
                    name: nameCell.textContent.trim()
                };
            }).filter(Boolean);
        }

        console.log('Populating student select with data:', students);
        
        select.innerHTML = '<option value="">Select Student</option>' + 
            students.map(student => 
                `<option value="${student.id}">${student.name} (${student.id})</option>`
            ).join('');
        
        console.log('Student select HTML:', select.innerHTML);
    }

    calculateFinalGrade(writtenWorks, performanceTasks, quarterlyAssessment) {
        // DepEd grading system: Written Works (40%) + Performance Tasks (40%) + Quarterly Assessment (20%)
        const finalGrade = (writtenWorks * 0.4) + (performanceTasks * 0.4) + (quarterlyAssessment * 0.2);
        return Math.round(finalGrade * 100) / 100; // Round to 2 decimal places
    }

    calculateAndDisplayFinalGrade() {
        const writtenWorks = parseFloat(document.getElementById('writtenWorks')?.value) || 0;
        const performanceTasks = parseFloat(document.getElementById('performanceTasks')?.value) || 0;
        const quarterlyAssessment = parseFloat(document.getElementById('quarterlyAssessment')?.value) || 0;
        const finalGrade = this.calculateFinalGrade(writtenWorks, performanceTasks, quarterlyAssessment);
        
        const finalGradeInput = document.getElementById('gradeValue');
        if (finalGradeInput) {
            finalGradeInput.value = finalGrade.toFixed(2);
        }
    }
    
    async handleAddGrade(form) {
        console.log('Handling grade submission...');
        const formData = new FormData(form);
        const writtenWorks = parseFloat(formData.get('writtenWorks')) || 0;
        const performanceTasks = parseFloat(formData.get('performanceTasks')) || 0;
        const quarterlyAssessment = parseFloat(formData.get('quarterlyAssessment')) || 0;
        const finalGrade = this.calculateFinalGrade(writtenWorks, performanceTasks, quarterlyAssessment);
        const recordId = formData.get('recordId');
        
        const gradeData = {
            studentId: formData.get('gradeStudent'),
            subject: formData.get('gradeSubject'),
            quarter: formData.get('gradeQuarter'),
            grade: finalGrade,
            written_works: writtenWorks,
            performance_tasks: performanceTasks,
            quarterly_assessment: quarterlyAssessment,
            remarks: formData.get('gradeRemarks')
        };

        if (recordId) {
            gradeData.recordId = recordId;
        }

        console.log('Grade data:', gradeData);

        // Get student name
        const student = this.studentsData.find(s => s.id === gradeData.studentId);
        gradeData.studentName = student ? student.name : 'Unknown';

        console.log('Final grade data to send:', gradeData);

        try {
            const gradeApiUrl = this.getApiUrl('teacher_grades.php');
            const method = recordId ? 'PUT' : 'POST';
            console.log('Sending grade to API at:', gradeApiUrl, 'method:', method);
            const response = await fetch(gradeApiUrl, {
                method,
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(gradeData)
            });
            
            console.log('Grade API response status:', response.status);
            
            if (!response.ok) {
                console.error('HTTP error:', response.status);
                if (response.status === 400) {
                    this.showMessage('Authentication required. Please log in again.', 'error');
                } else if (response.status === 404) {
                    this.showMessage('API endpoint not found. Check server configuration.', 'error');
                } else {
                    this.showMessage('Error loading grades: HTTP ' + response.status, 'error');
                }
                return;
            }
            
            const result = await response.json();
            console.log('Grade API response:', result);
            
            if (result.success) {
                this.showMessage(recordId ? 'Grade updated successfully' : 'Grade added successfully', 'success');
                this.closeModal(document.getElementById('addGradeModal'));
                await this.loadGradesData();
                this.renderGradesTable();
                this.updateClassStatistics();
            } else {
                this.showMessage(result.message || 'Failed to save grade', 'error');
            }
        } catch (error) {
            console.error('Error saving grade:', error);
            this.showMessage('Error saving grade: ' + error.message, 'error');
        }
    }

    async handleCreateAnnouncement(form) {
        const formData = new FormData(form);
        const editId = form.dataset.editId;
        
        // Debug: Log all form data
        console.log('Form elements:');
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        const announcementData = {
            title: formData.get('announcementTitle'),
            type: formData.get('announcementType'),
            message: formData.get('announcementMessage'),
            date: formData.get('announcementDate'),
            author: this.currentTeacher.name
        };
        
        // Debug: Log the announcement data being sent
        console.log('Announcement data being sent:', announcementData);
        console.log('Edit ID:', editId);

        try {
            let url = '../backend/api/teacher_announcements_working.php';
            let method = 'POST';
            
            // If editing, add ID to URL and use PUT method
            if (editId) {
                url += `?id=${editId}`;
                method = 'PUT';
            }
            
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(announcementData)
            });
            
            const result = await response.json();
            
            // Debug: Log the server response
            console.log('Server response:', result);
            
            if (result.success) {
                const message = editId ? 'Announcement updated successfully' : 'Announcement posted successfully';
                this.showMessage(message, 'success');
                this.closeModal(document.getElementById('announcementModal'));
                
                // Reset form data
                delete form.dataset.editId;
                form.reset();
                
                // Reset modal title and button
                document.querySelector('#announcementModal .modal-header h3').textContent = 'Create Announcement';
                document.querySelector('#announcementModal .submit-btn').textContent = 'Post Announcement';
                
                await this.loadAnnouncementsData();
                this.renderAnnouncementsList();
                this.updateUpcomingEvents(); // Update events after adding announcement
            } else {
                this.showMessage(result.message || 'Failed to save announcement', 'error');
            }
        } catch (error) {
            console.error('Error saving announcement:', error);
            this.showMessage('Error saving announcement', 'error');
        }
    }

    async editAnnouncement(announcementId) {
        try {
            // Find the announcement data
            const announcement = this.announcementsData.find(a => a.id === announcementId);
            if (!announcement) {
                this.showMessage('Announcement not found', 'error');
                return;
            }

            // Populate the modal with existing data
            document.getElementById('announcementTitle').value = announcement.title;
            document.getElementById('announcementType').value = announcement.type || 'general';
            document.getElementById('announcementMessage').value = announcement.message;
            document.getElementById('announcementDate').value = announcement.date ? announcement.date.split('T')[0] : '';

            // Change modal title and button text
            document.querySelector('#announcementModal .modal-header h3').textContent = 'Edit Announcement';
            document.querySelector('#announcementModal .submit-btn').textContent = 'Update Announcement';

            // Store the announcement ID for updating
            document.getElementById('announcementForm').dataset.editId = announcementId;

            // Open the modal
            this.openModal(document.getElementById('announcementModal'));
        } catch (error) {
            console.error('Error editing announcement:', error);
            this.showMessage('Error loading announcement for editing', 'error');
        }
    }

    async deleteAnnouncement(announcementId) {
        if (!confirm('Are you sure you want to delete this announcement? This action cannot be undone.')) {
            return;
        }

        try {
            const response = await fetch(`../backend/api/teacher_announcements_working.php?id=${announcementId}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.success) {
                this.showMessage('Announcement deleted successfully', 'success');
                await this.loadAnnouncementsData();
                this.renderAnnouncementsList();
            } else {
                this.showMessage(result.message || 'Failed to delete announcement', 'error');
            }
        } catch (error) {
            console.error('Error deleting announcement:', error);
            this.showMessage('Error deleting announcement', 'error');
        }
    }

    // Action functions
    takeAttendance() {
        // Navigate to attendance section
        this.switchSection('attendance');
        this.initializeAttendance();
    }

    // Attendance functionality
    initializeAttendance() {
        // Set up event listeners for attendance controls
        document.getElementById('loadAttendanceBtn')?.addEventListener('click', () => this.loadAttendanceStudents());
        document.getElementById('saveAttendanceBtn')?.addEventListener('click', () => this.saveAttendance());
        document.getElementById('attendanceDate')?.addEventListener('change', () => this.clearAttendanceTable());
        document.getElementById('attendanceClass')?.addEventListener('change', () => this.clearAttendanceTable());
    }

    loadAttendanceStudents() {
        const date = document.getElementById('attendanceDate').value;
        const selectedClass = document.getElementById('attendanceClass').value;
        
        if (!date) {
            this.showMessage('Please select a date', 'error');
            return;
        }

        // Filter students based on selected class
        let filteredStudents = this.studentsData;
        if (selectedClass) {
            filteredStudents = this.studentsData.filter(student => {
                const className = `${student.grade_name || 'N/A'} - ${student.section_name || 'N/A'}`;
                return className === selectedClass;
            });
        }

        this.displayAttendanceTable(filteredStudents, date);
    }

    displayAttendanceTable(students, date) {
        const tableBody = document.getElementById('attendanceTableBody');
        const attendanceContent = document.getElementById('attendanceContent');
        const saveBtn = document.getElementById('saveAttendanceBtn');

        if (!students || students.length === 0) {
            this.showMessage('No students found for the selected class', 'warning');
            return;
        }

        // Clear existing table
        tableBody.innerHTML = '';

        // Populate table with students
        students.forEach(student => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${student.lrn || 'N/A'}</td>
                <td>
                    <div class="student-info">
                        <strong>${student.first_name} ${student.last_name}</strong>
                        ${student.middle_name ? `<span>${student.middle_name}</span>` : ''}
                    </div>
                </td>
                <td>${student.grade_name || 'N/A'} - ${student.section_name || 'N/A'}</td>
                <td>
                    <select class="attendance-select" data-student-id="${student.student_id}">
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                        <option value="late">Late</option>
                        <option value="excused">Excused</option>
                    </select>
                </td>
                <td>
                    <textarea class="attendance-remarks" data-student-id="${student.student_id}" placeholder="Optional remarks..."></textarea>
                </td>
            `;
            tableBody.appendChild(row);
        });

        // Show attendance content and save button
        attendanceContent.style.display = 'block';
        saveBtn.style.display = 'inline-block';

        // Update summary
        this.updateAttendanceSummary(students.length);

        // Add change listeners to update summary
        const selects = tableBody.querySelectorAll('.attendance-select');
        selects.forEach(select => {
            select.addEventListener('change', () => this.updateAttendanceSummary(students.length));
        });
    }

    updateAttendanceSummary(totalStudents) {
        const selects = document.querySelectorAll('.attendance-select');
        let present = 0, absent = 0, late = 0;

        selects.forEach(select => {
            const value = select.value;
            if (value === 'present' || value === 'excused') present++;
            else if (value === 'absent') absent++;
            else if (value === 'late') late++;
        });

        document.getElementById('totalStudentsCount').textContent = totalStudents;
        document.getElementById('presentCount').textContent = present;
        document.getElementById('absentCount').textContent = absent;
        document.getElementById('lateCount').textContent = late;
    }

    clearAttendanceTable() {
        document.getElementById('attendanceContent').style.display = 'none';
        document.getElementById('attendanceTableBody').innerHTML = '';
        document.getElementById('saveAttendanceBtn').style.display = 'none';
    }

    async saveAttendance() {
        const date = document.getElementById('attendanceDate').value;
        const selectedClass = document.getElementById('attendanceClass').value;
        
        if (!date) {
            this.showMessage('Please select a date', 'error');
            return;
        }

        const attendanceData = [];
        const rows = document.querySelectorAll('#attendanceTableBody tr');

        rows.forEach(row => {
            const studentId = row.querySelector('.attendance-select').dataset.studentId;
            const status = row.querySelector('.attendance-select').value;
            const remarks = row.querySelector('.attendance-remarks').value;

            attendanceData.push({
                student_id: studentId,
                date: date,
                status: status,
                remarks: remarks,
                recorded_by: this.currentTeacherId
            });
        });

        if (attendanceData.length === 0) {
            this.showMessage('No attendance data to save', 'error');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'save_attendance');
            formData.append('date', date);
            formData.append('attendance_data', JSON.stringify(attendanceData));

            const response = await fetch('attendance_handler.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                // Update attendance rate in statistics
                this.updateClassStatistics();
                
                this.showMessage('Attendance saved successfully!', 'success');
                
                // Clear the form after successful save
                setTimeout(() => {
                    this.clearAttendanceTable();
                }, 2000);
            } else {
                this.showMessage(result.message || 'Error saving attendance', 'error');
            }
            
        } catch (error) {
            console.error('Error saving attendance:', error);
            this.showMessage('Error saving attendance. Please try again.', 'error');
        }
    }

    // RFID Management functionality
    initializeRFID() {
        // Set up event listeners for RFID controls
        document.getElementById('connectScannerBtn')?.addEventListener('click', () => this.connectRFIDScanner());
        document.getElementById('testScanBtn')?.addEventListener('click', () => this.testRFIDScan());
        document.getElementById('rfidSearchBtn')?.addEventListener('click', () => this.searchRFIDStudents());
        document.getElementById('rfidSearchInput')?.addEventListener('keyup', (e) => {
            if (e.key === 'Enter') this.searchRFIDStudents();
        });
        
        // Load initial RFID data
        this.loadRFIDStudents();
    }

    async connectRFIDScanner() {
        const statusIndicator = document.querySelector('.status-indicator');
        const statusText = document.querySelector('.status-text');
        
        try {
            statusIndicator.className = 'status-indicator scanning';
            statusText.textContent = 'Connecting...';
            
            // Simulate connection to Arduino/scanner
            await new Promise(resolve => setTimeout(resolve, 2000));
            
            statusIndicator.className = 'status-indicator connected';
            statusText.textContent = 'Scanner connected';
            
            this.showMessage('RFID scanner connected successfully!', 'success');
            
        } catch (error) {
            statusIndicator.className = 'status-indicator error';
            statusText.textContent = 'Connection failed';
            this.showMessage('Failed to connect to RFID scanner', 'error');
        }
    }

    testRFIDScan() {
        const statusIndicator = document.querySelector('.status-indicator');
        const statusText = document.querySelector('.status-text');
        
        statusIndicator.className = 'status-indicator scanning';
        statusText.textContent = 'Testing scan...';
        
        // Test with one of the working RFID cards
        setTimeout(() => {
            const testRFID = '3110AB7B'; // Darel Deez's card
            statusIndicator.className = 'status-indicator connected';
            statusText.textContent = 'Test scan: ' + testRFID;
            
            this.verifyRFIDCard(testRFID);
        }, 2000);
    }

    async verifyRFIDCard(rfid_uid) {
        try {
            // Use the working API
            const response = await fetch('working_rfid_api_final.php?action=verify_rfid&rfid_uid=' + rfid_uid);
            const result = await response.json();
            
            if (result.success) {
                this.showMessage(`Student found: ${result.student_name}`, 'success');
                this.highlightStudentRow(result.student_id);
                
                // Update scanner status
                const statusIndicator = document.querySelector('.status-indicator');
                const statusText = document.querySelector('.status-text');
                if (statusIndicator && statusText) {
                    statusIndicator.className = 'status-indicator connected';
                    statusText.textContent = `✓ ${result.student_name} - Present`;
                }
            } else {
                this.showMessage('RFID card not registered', 'warning');
                
                // Update scanner status
                const statusIndicator = document.querySelector('.status-indicator');
                const statusText = document.querySelector('.status-text');
                if (statusIndicator && statusText) {
                    statusIndicator.className = 'status-indicator error';
                    statusText.textContent = `✗ ${result.message}`;
                }
            }
            
        } catch (error) {
            console.error('Error verifying RFID:', error);
            this.showMessage('Error verifying RFID card', 'error');
            
            // Update scanner status
            const statusIndicator = document.querySelector('.status-indicator');
            const statusText = document.querySelector('.status-text');
            if (statusIndicator && statusText) {
                statusIndicator.className = 'status-indicator error';
                statusText.textContent = '⚠ Connection Error';
            }
        }
    }

    async loadRFIDStudents() {
        try {
            // Load teacher's students with RFID info
            const students = this.studentsData.map(student => ({
                ...student,
                rfid_uid: student.rfid_uid || null,
                rfid_status: student.rfid_uid ? 'assigned' : 'unassigned'
            }));
            
            this.displayRFIDTable(students);
            this.updateRFIDStats(students);
            
        } catch (error) {
            console.error('Error loading RFID students:', error);
            this.showMessage('Error loading RFID data', 'error');
        }
    }

    displayRFIDTable(students) {
        const tableBody = document.getElementById('rfidTableBody');
        tableBody.innerHTML = '';

        students.forEach(student => {
            const row = document.createElement('tr');
            row.dataset.studentId = student.student_id;
            
            row.innerHTML = `
                <td>${student.lrn || 'N/A'}</td>
                <td>
                    <div class="student-info">
                        <strong>${student.first_name} ${student.last_name}</strong>
                        ${student.middle_name ? `<span>${student.middle_name}</span>` : ''}
                    </div>
                </td>
                <td>${student.grade_name || 'N/A'} - ${student.section_name || 'N/A'}</td>
                <td>
                    <span class="rfid-status ${student.rfid_status}">
                        ${student.rfid_status}
                    </span>
                </td>
                <td>
                    ${student.rfid_uid ? `<span class="rfid-uid">${student.rfid_uid}</span>` : '<span style="color: #6b7280;">Not assigned</span>'}
                </td>
                <td>
                    <div class="rfid-actions">
                        ${student.rfid_uid ? 
                            `<button class="remove-btn" onclick="teacher.removeRFID('${student.student_id}')">Remove</button>` :
                            `<button class="assign-btn" onclick="teacher.assignRFID('${student.student_id}')">Assign</button>`
                        }
                    </div>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    updateRFIDStats(students) {
        const total = students.length;
        const withRFID = students.filter(s => s.rfid_uid).length;
        const withoutRFID = total - withRFID;

        document.getElementById('totalStudentsRfid').textContent = total;
        document.getElementById('studentsWithRfid').textContent = withRFID;
        document.getElementById('studentsWithoutRfid').textContent = withoutRFID;
    }

    searchRFIDStudents() {
        const searchTerm = document.getElementById('rfidSearchInput').value.toLowerCase();
        const rows = document.querySelectorAll('#rfidTableBody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }

    highlightStudentRow(studentId) {
        const row = document.querySelector(`#rfidTableBody tr[data-student-id="${studentId}"]`);
        if (row) {
            row.style.backgroundColor = 'rgba(255, 215, 0, 0.2)';
            setTimeout(() => {
                row.style.backgroundColor = '';
            }, 3000);
        }
    }

    async assignRFID(studentId) {
        const rfid_uid = prompt('Enter RFID UID:');
        if (!rfid_uid) return;

        try {
            // Here you would normally send this to your backend
            console.log(`Assigning RFID ${rfid_uid} to student ${studentId}`);
            
            this.showMessage('RFID card assigned successfully!', 'success');
            this.loadRFIDStudents(); // Reload the table
            
        } catch (error) {
            console.error('Error assigning RFID:', error);
            this.showMessage('Error assigning RFID card', 'error');
        }
    }

    async removeRFID(studentId) {
        if (!confirm('Are you sure you want to remove this RFID card?')) return;

        try {
            // Here you would normally send this to your backend
            console.log(`Removing RFID from student ${studentId}`);
            
            this.showMessage('RFID card removed successfully!', 'success');
            this.loadRFIDStudents(); // Reload the table
            
        } catch (error) {
            console.error('Error removing RFID:', error);
            this.showMessage('Error removing RFID card', 'error');
        }
    }

    editStudent(studentId) {
        this.showMessage(`Edit student ${studentId} - Feature coming soon`, 'info');
    }

    async deleteStudent(studentId) {
        if (!confirm('Are you sure you want to delete this student?')) return;

        try {
            // Delete functionality not implemented yet
            this.showMessage('Delete student feature coming soon', 'info');
        } catch (error) {
            console.error('Error deleting student:', error);
            this.showMessage('Error deleting student', 'error');
        }
    }

    editGrade(gradeId) {
        const grade = this.gradesData.find(g => g.id.toString() === gradeId.toString());
        if (!grade) {
            this.showMessage('Grade not found', 'error');
            return;
        }

        this.openGradeModal(grade);
    }

    async deleteGrade(gradeId) {
        if (!confirm('Are you sure you want to delete this grade?')) return;

        try {
            const gradeApiUrl = this.getApiUrl(`teacher_grades.php?id=${encodeURIComponent(gradeId)}`);
            const response = await fetch(gradeApiUrl, {
                method: 'DELETE',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                }
            });

            if (!response.ok) {
                this.showMessage('HTTP error: ' + response.status, 'error');
                return;
            }

            const result = await response.json();
            if (result.success) {
                this.showMessage('Grade deleted successfully', 'success');
                await this.loadGradesData();
                this.renderGradesTable();
                this.updateClassStatistics();
            } else {
                this.showMessage(result.message || 'Failed to delete grade', 'error');
            }
        } catch (error) {
            console.error('Error deleting grade:', error);
            this.showMessage('Error deleting grade: ' + error.message, 'error');
        }
    }

    
    // Utility functions
    showMessage(message, type = 'info') {
        // Create a simple message display
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;
        messageDiv.textContent = message;
        messageDiv.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 4px;
            color: white;
            font-weight: 500;
            z-index: 9999;
            max-width: 300px;
            word-wrap: break-word;
        `;
        
        switch(type) {
            case 'success':
                messageDiv.style.backgroundColor = '#22c55e';
                break;
            case 'error':
                messageDiv.style.backgroundColor = '#ef4444';
                break;
            case 'warning':
                messageDiv.style.backgroundColor = '#f59e0b';
                break;
            default:
                messageDiv.style.backgroundColor = '#3b82f6';
        }
        
        document.body.appendChild(messageDiv);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 3000);
    }

    formatDate(dateString) {
        if (!dateString) return 'Unknown date';
        // Convert PHP datetime format (2026-05-12 15:35:24) to ISO format (2026-05-12T15:35:24)
        const isoString = dateString.replace(' ', 'T');
        const date = new Date(isoString);
        if (isNaN(date.getTime())) return 'Invalid Date';
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    formatGradeQuarter(quarter) {
        const normalized = (quarter || '').toString().trim().toLowerCase();
        switch (normalized) {
            case 'q1':
            case 'first quarter':
                return 'First Quarter';
            case 'q2':
            case 'second quarter':
                return 'Second Quarter';
            case 'q3':
            case 'third quarter':
                return 'Third Quarter';
            case 'q4':
            case 'fourth quarter':
                return 'Fourth Quarter';
            default:
                return quarter || 'N/A';
        }
    }

    logout() {
        console.log('Teacher logout method called!');
        
        // Clear any stored data
        localStorage.removeItem('currentUser');
        localStorage.removeItem('selectedTheme');
        localStorage.removeItem('customTheme');
        localStorage.removeItem('classStatistics');
        
        // Try PHP logout first, then fallback to direct redirect
        console.log('Redirecting to logout...');
        window.location.href = '?logout=1';
    }

    setupColorCustomizer() {
        const colorToggleBtn = document.getElementById('colorToggleBtn');
        const colorPanel = document.getElementById('colorPanel');
        const themeOptions = document.querySelectorAll('.theme-option');
        const primaryColorInput = document.getElementById('primaryColor');
        const secondaryColorInput = document.getElementById('secondaryColor');
        const accentColorInput = document.getElementById('accentColor');
        const applyCustomThemeBtn = document.getElementById('applyCustomTheme');
        const resetThemeBtn = document.getElementById('resetTheme');

        // Toggle color panel
        colorToggleBtn?.addEventListener('click', () => {
            colorPanel.classList.toggle('show');
        });

        // Close panel when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.color-customizer')) {
                colorPanel.classList.remove('show');
            }
        });

        // Handle preset theme options
        themeOptions.forEach(option => {
            option.addEventListener('click', () => {
                const theme = option.dataset.theme;
                this.applyTheme(theme);
                colorPanel.classList.remove('show');
            });
        });

        // Handle custom theme
        applyCustomThemeBtn?.addEventListener('click', () => {
            const customTheme = {
                primary: primaryColorInput.value,
                secondary: secondaryColorInput.value,
                accent: accentColorInput.value
            };
            this.applyCustomTheme(customTheme);
            colorPanel.classList.remove('show');
        });

        // Handle reset theme
        resetThemeBtn?.addEventListener('click', () => {
            this.resetTheme();
            colorPanel.classList.remove('show');
        });
    }

    applyTheme(themeName) {
        const themes = {
            default: {
                primary: '#800000',
                primaryDark: '#5c0000',
                primaryLight: '#a52a2a',
                secondary: '#1a1a1a',
                secondaryDark: '#0f0f0f',
                secondaryLight: '#2d2d2d',
                accent: '#cc9900',
                accentLight: '#d4a017',
                accentDark: '#b38600'
            },
            ocean: {
                primary: '#0f4c75',
                primaryDark: '#0a3449',
                primaryLight: '#1e5f8e',
                secondary: '#0f3460',
                secondaryDark: '#082338',
                secondaryLight: '#164475',
                accent: '#3282b8',
                accentLight: '#4a9cd1',
                accentDark: '#256b9a'
            },
            forest: {
                primary: '#2d5016',
                primaryDark: '#1f360f',
                primaryLight: '#3a6b1f',
                secondary: '#1a2f0a',
                secondaryDark: '#0f1f06',
                secondaryLight: '#243f12',
                accent: '#4a7c2e',
                accentLight: '#5e8f3f',
                accentDark: '#3a5d24'
            },
            sunset: {
                primary: '#d35400',
                primaryDark: '#a04000',
                primaryLight: '#e67e22',
                secondary: '#7f4e0e',
                secondaryDark: '#5a3708',
                secondaryLight: '#9e6518',
                accent: '#f39c12',
                accentLight: '#f5b041',
                accentDark: '#dc8808'
            },
            purple: {
                primary: '#6c1c8e',
                primaryDark: '#4a145f',
                primaryLight: '#8e3bad',
                secondary: '#2d1b69',
                secondaryDark: '#1e1247',
                secondaryLight: '#3e2582',
                accent: '#9b59b6',
                accentLight: '#af7ac5',
                accentDark: '#8e44ad'
            },
            midnight: {
                primary: '#1a1a2e',
                primaryDark: '#0f0f1a',
                primaryLight: '#252543',
                secondary: '#0f0f0f',
                secondaryDark: '#000000',
                secondaryLight: '#1a1a1a',
                accent: '#16213e',
                accentLight: '#1e2d52',
                accentDark: '#0f1929'
            }
        };

        const theme = themes[themeName];
        if (theme) {
            this.updateCSSVariables(theme);
            this.saveTheme(themeName);
        }
    }

    applyCustomTheme(customColors) {
        const theme = {
            primary: customColors.primary,
            primaryDark: this.darkenColor(customColors.primary, 20),
            primaryLight: this.lightenColor(customColors.primary, 20),
            secondary: customColors.secondary,
            secondaryDark: this.darkenColor(customColors.secondary, 20),
            secondaryLight: this.lightenColor(customColors.secondary, 20),
            accent: customColors.accent,
            accentLight: this.lightenColor(customColors.accent, 20),
            accentDark: this.darkenColor(customColors.accent, 20)
        };

        this.updateCSSVariables(theme);
        this.saveCustomTheme(customColors);
    }

    updateCSSVariables(theme) {
        const root = document.documentElement;
        root.style.setProperty('--maroon-primary', theme.primary);
        root.style.setProperty('--maroon-dark', theme.primaryDark);
        root.style.setProperty('--maroon-light', theme.primaryLight);
        root.style.setProperty('--dark-bg', theme.secondary);
        root.style.setProperty('--dark-secondary', theme.secondaryLight);
        root.style.setProperty('--dark-tertiary', this.lightenColor(theme.secondary, 40));
        root.style.setProperty('--yellow-primary', theme.accent);
        root.style.setProperty('--yellow-light', theme.accentLight);
        root.style.setProperty('--yellow-dark', theme.accentDark);

        // Change text colors to black for better visibility
        root.style.setProperty('--text-light', '#000000');
        root.style.setProperty('--text-muted', '#333333');
        root.style.setProperty('--text-dark', '#000000');

        // Update body background
        document.body.style.background = `linear-gradient(135deg, ${theme.secondary} 0%, ${theme.secondaryLight} 100%)`;
    }

    resetTheme() {
        // Reset to default theme with original text colors
        const root = document.documentElement;
        root.style.setProperty('--text-light', '#ffffff');
        root.style.setProperty('--text-muted', '#cccccc');
        root.style.setProperty('--text-dark', '#ffffff');
        
        this.applyTheme('default');
        localStorage.removeItem('customTheme');
        localStorage.removeItem('selectedTheme');
    }

    saveTheme(themeName) {
        localStorage.setItem('selectedTheme', themeName);
        localStorage.removeItem('customTheme');
    }

    saveCustomTheme(customColors) {
        localStorage.setItem('customTheme', JSON.stringify(customColors));
        localStorage.removeItem('selectedTheme');
    }

    loadSavedTheme() {
        const savedTheme = localStorage.getItem('selectedTheme');
        const customTheme = localStorage.getItem('customTheme');

        if (savedTheme) {
            this.applyTheme(savedTheme);
        } else if (customTheme) {
            const colors = JSON.parse(customTheme);
            this.applyCustomTheme(colors);
        }
    }

    darkenColor(color, percent) {
        return this.adjustColor(color, -percent);
    }

    lightenColor(color, percent) {
        return this.adjustColor(color, percent);
    }

    adjustColor(color, percent) {
        const num = parseInt(color.replace('#', ''), 16);
        const amt = Math.round(2.55 * percent);
        const R = Math.max(0, Math.min(255, (num >> 16) + amt));
        const G = Math.max(0, Math.min(255, (num >> 8 & 0x00FF) + amt));
        const B = Math.max(0, Math.min(255, (num & 0x0000FF) + amt));
        return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
    }
}

// Initialize teacher portal when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.pathname.includes('teacher.php')) {
        window.teacherPortal = new TeacherPortal();
        // Load saved theme
        window.teacherPortal.loadSavedTheme();
    }
});
