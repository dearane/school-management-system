// Parent Portal JavaScript

class ParentPortal {
    constructor() {
        this.currentStudent = null;
        this.attendanceData = [];
        this.gradesData = [];
        this.announcementsData = [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadStudentData();
        this.loadDashboardData();
        this.setupColorCustomizer();
    }

    setupEventListeners() {
        // Navigation buttons
        const navButtons = document.querySelectorAll('.nav-item');
        navButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchSection(e.target.dataset.section);
            });
        });

        // Logout button - REMOVED to allow inline onclick to work
        // const logoutBtn = document.querySelector('.logout-btn');
        // console.log('Parent logout button found:', logoutBtn);
        // if (logoutBtn) {
        //     logoutBtn.addEventListener('click', (e) => {
        //         console.log('Parent logout button clicked!');
        //         e.preventDefault();
        //         this.logout();
        //     });
        // } else {
        //     console.error('Parent logout button not found!');
        // }

        // Filter change handlers
        const attendanceMonth = document.getElementById('attendanceMonth');
        if (attendanceMonth) {
            attendanceMonth.addEventListener('change', () => this.filterAttendance());
        }

        const attendanceStatus = document.getElementById('attendanceStatus');
        if (attendanceStatus) {
            attendanceStatus.addEventListener('change', () => this.filterAttendance());
        }

        const gradeQuarter = document.getElementById('gradeQuarter');
        if (gradeQuarter) {
            gradeQuarter.addEventListener('change', () => this.filterGrades());
        }

        const gradeSubject = document.getElementById('gradeSubject');
        if (gradeSubject) {
            gradeSubject.addEventListener('change', () => this.filterGrades());
        }

        const announcementType = document.getElementById('announcementType');
        if (announcementType) {
            announcementType.addEventListener('change', () => this.filterAnnouncements());
        }
    }

    switchSection(sectionName) {
        // Update navigation
        const navButtons = document.querySelectorAll('.nav-item');
        navButtons.forEach(btn => {
            btn.classList.remove('active');
            if (btn.dataset.section === sectionName) {
                btn.classList.add('active');
            }
        });

        // Update sections
        const sections = document.querySelectorAll('.section');
        sections.forEach(section => {
            section.classList.remove('active');
            if (section.id === sectionName) {
                section.classList.add('active');
            }
        });

        // Load section-specific data
        this.loadSectionData(sectionName);
    }

    async loadStudentData() {
        try {
            // Get current user info from localStorage
            const currentUser = JSON.parse(localStorage.getItem('currentUser') || '{}');
            
            // In production, this would fetch from your database
            const studentData = await window.portalApp.fetchData('student/current');
            this.currentStudent = {
                id: 'S001',
                name: currentUser.name || 'Student Name',
                grade: 'Grade 10',
                section: 'Section A'
            };

            // Update UI
            document.getElementById('studentName').textContent = this.currentStudent.name;
            document.getElementById('studentId').textContent = `Student ID: ${this.currentStudent.id}`;
            document.getElementById('studentGrade').textContent = this.currentStudent.grade;
            document.getElementById('studentSection').textContent = this.currentStudent.section;

        } catch (error) {
            console.error('Error loading student data:', error);
            window.portalApp.showMessage('Error loading student information', 'error');
        }
    }

    async loadDashboardData() {
        await Promise.all([
            this.loadAttendanceData(),
            this.loadGradesData(),
            this.loadAnnouncementsData()
        ]);

        this.updateDashboardSummary();
    }

    async loadSectionData(sectionName) {
        switch (sectionName) {
            case 'attendance':
                await this.loadAttendanceData();
                this.renderAttendanceTable();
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

    async loadAttendanceData() {
        try {
            // Replace with actual database call
            this.attendanceData = await window.portalApp.fetchData('attendance', { 
                studentId: this.currentStudent?.id 
            });
        } catch (error) {
            console.error('Error loading attendance data:', error);
            this.attendanceData = [];
        }
    }

    async loadGradesData() {
        try {
            console.log('Loading grades data...');
            
            // Fetch grades data from parent API endpoint
            const response = await fetch(this.getApiUrl('parent_grades_simple.php'), {
                method: 'GET',
                credentials: 'include'
            });
            
            console.log('Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            console.log('API response:', result);
            
            if (result.success) {
                this.gradesData = result.data || [];
                console.log('Grades data loaded successfully:', this.gradesData);
                
                // Auto-render grades table after loading
                this.renderGradesTable();
            } else {
                console.error('Failed to load grades data:', result.message);
                this.gradesData = [];
                this.renderGradesTable(); // Still render empty table
            }
        } catch (error) {
            console.error('Error loading grades data:', error);
            this.gradesData = [];
            this.renderGradesTable(); // Still render empty table
        }
    }

    async loadAnnouncementsData() {
        try {
            console.log('Loading announcements data from parent API...');
            const response = await fetch(this.getApiUrl('parent_announcements.php'), {
                method: 'GET',
                credentials: 'include'
            });

            console.log('Announcements response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            console.log('Announcements API response:', result);

            if (result.success) {
                this.announcementsData = result.data || [];
            } else {
                console.error('Failed to load announcements data:', result.message);
                this.announcementsData = [];
            }
        } catch (error) {
            console.error('Error loading announcements data:', error);
            this.announcementsData = [];
        }
    }

    updateDashboardSummary() {
        // Update attendance summary
        const recentAttendance = this.attendanceData.slice(0, 3);
        const attendanceSummary = document.querySelector('.attendance-summary');
        if (attendanceSummary) {
            attendanceSummary.innerHTML = recentAttendance.map(record => `
                <div class="attendance-item ${record.status}">
                    <span class="date">${this.formatDate(record.date)}</span>
                    <span class="status">${record.status.charAt(0).toUpperCase() + record.status.slice(1)}</span>
                </div>
            `).join('');
        }

        // Update grades summary
        const recentGrades = this.gradesData.slice(0, 3);
        const gradesSummary = document.querySelector('.grades-summary');
        if (gradesSummary) {
            gradesSummary.innerHTML = recentGrades.map(grade => `
                <div class="grade-item">
                    <span class="subject">${grade.subject}</span>
                    <span class="grade">${this.letterGrade(grade.finalGrade)}</span>
                </div>
            `).join('');
        }

        // Update announcements summary
        const recentAnnouncements = this.announcementsData.slice(0, 2);
        const announcementsSummary = document.querySelector('.announcements-summary');
        if (announcementsSummary) {
            announcementsSummary.innerHTML = recentAnnouncements.map(announcement => `
                <div class="announcement-item">
                    <span class="title">${announcement.title}</span>
                    <span class="date">${this.getRelativeTime(announcement.created_at || announcement.date)}</span>
                </div>
            `).join('');
        }

        // Update quick stats
        this.updateQuickStats();
    }

    updateQuickStats() {
        // Calculate attendance rate
        const totalDays = this.attendanceData.length;
        const presentDays = this.attendanceData.filter(a => a.status === 'present').length;
        const attendanceRate = totalDays > 0 ? Math.round((presentDays / totalDays) * 100) : 0;
        document.getElementById('attendanceRate').textContent = `${attendanceRate}%`;

        // Calculate current GPA
        const validGrades = this.gradesData.filter(g => g.grade > 0);
        const averageGrade = validGrades.length > 0 
            ? (validGrades.reduce((sum, g) => sum + g.grade, 0) / validGrades.length).toFixed(1)
            : '0.0';
        document.getElementById('currentGPA').textContent = averageGrade;
    }

    renderAttendanceTable() {
        const tbody = document.getElementById('attendanceTableBody');
        if (!tbody) return;

        const filteredData = this.getFilteredAttendance();
        
        tbody.innerHTML = filteredData.map(record => `
            <tr>
                <td>${this.formatDate(record.date)}</td>
                <td><span class="status-badge ${record.status}">${record.status.charAt(0).toUpperCase() + record.status.slice(1)}</span></td>
                <td>${record.timeIn}</td>
                <td>${record.timeOut}</td>
                <td>${record.remarks}</td>
            </tr>
        `).join('');
    }

    renderGradesTable(filteredGrades = null) {
        const tbody = document.getElementById('gradesTableBody');
        if (!tbody) return;

        const filteredData = filteredGrades || this.getFilteredGrades();

        if (filteredData.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 20px;">No grades data available.</td></tr>';
            return;
        }

        // Render exactly like the announcement approach: pure JS DOM injection
        tbody.innerHTML = filteredData.map(grade => {
            const numeric = (grade.finalGrade !== undefined && grade.finalGrade !== null) ? grade.finalGrade : 0;
            return `
                <tr>
                    <td>${grade.subject ?? 'N/A'}</td>
                    <td>${grade.teacher || 'Assigned Teacher'}</td>
                    <td>${grade.quarter ?? 'N/A'}</td>
                    <td><span class="grade-badge">${this.letterGrade(numeric)}</span></td>
                    <td>${grade.remarks ?? ''}</td>
                </tr>
            `;
        }).join('');
    }

    renderAnnouncementsList(filteredAnnouncements = null) {
        const container = document.getElementById('announcementsList');
        if (!container) return;

        const announcements = filteredAnnouncements || this.getFilteredAnnouncements();
        
        if (!announcements || announcements.length === 0) {
            container.innerHTML = `
                <div class="no-announcements">
                    <i class="fas fa-bullhorn"></i>
                    <p>No announcements available at this time.</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = announcements.map(announcement => `
            <div class="announcement-item" data-type="${announcement.type || 'general'}">
                <div class="announcement-header">
                    <h3>${announcement.title}</h3>
                    <span class="announcement-type ${announcement.type || 'general'}">
                        ${this.capitalizeFirst(announcement.type || 'general')}
                    </span>
                </div>
                <div class="announcement-content">
                    <p>${announcement.content}</p>
                </div>
                <div class="announcement-footer">
                    <span class="announcement-date">
                        <i class="fas fa-calendar"></i>
                        ${this.formatDate(announcement.created_at)}
                    </span>
                    <span class="announcement-author">
                        <i class="fas fa-user"></i>
                        ${announcement.teacher_name || announcement.created_by_name || 'System'}
                    </span>
                </div>
            </div>
        `).join('');
    }

    getFilteredAttendance() {
        const monthFilter = document.getElementById('attendanceMonth')?.value || 'all';
        const statusFilter = document.getElementById('attendanceStatus')?.value || 'all';

        return this.attendanceData.filter(record => {
            if (monthFilter !== 'all') {
                const recordMonth = new Date(record.date).toLocaleString('default', { month: 'lowercase' });
                if (recordMonth !== monthFilter) return false;
            }
            if (statusFilter !== 'all' && record.status !== statusFilter) return false;
            return true;
        });
    }

    getFilteredGrades() {
        const quarterFilter = document.getElementById('gradeQuarter')?.value || 'all';
        const subjectFilter = document.getElementById('gradeSubject')?.value || 'all';

        return this.gradesData.filter(grade => {
            if (quarterFilter !== 'all' && (grade.quarter ?? '') !== quarterFilter) return false;
            const subject = (grade.subject ?? '').toString();
            if (subjectFilter !== 'all' && !subject.toLowerCase().includes(subjectFilter.toLowerCase())) return false;
            return true;
        });
    }

    getFilteredAnnouncements() {
        const typeFilter = document.getElementById('announcementType')?.value || 'all';

        return this.announcementsData.filter(announcement => {
            if (typeFilter !== 'all' && announcement.type !== typeFilter) return false;
            return true;
        });
    }

    filterAttendance() {
        this.renderAttendanceTable();
    }

    filterGrades() {
        const quarterFilter = document.getElementById('gradeQuarter')?.value || 'all';
        const subjectFilter = document.getElementById('gradeSubject')?.value || 'all';
        
        const filteredGrades = this.gradesData.filter(grade => {
            const quarterMatch = quarterFilter === 'all' || grade.quarter === quarterFilter;
            const subjectMatch = subjectFilter === 'all' || 
                (grade.subject && grade.subject.toLowerCase().includes(subjectFilter.toLowerCase()));
            return quarterMatch && subjectMatch;
        });
        
        this.renderGradesTable(filteredGrades);
    }

    filterAnnouncements() {
        const typeFilter = document.getElementById('announcementType')?.value || 'all';
        
        const filteredAnnouncements = this.announcementsData.filter(announcement => {
            const typeMatch = typeFilter === 'all' || announcement.type === typeFilter;
            return typeMatch;
        });
        
        this.renderAnnouncementsList(filteredAnnouncements);
    }

    // Utility functions
    formatDate(dateString) {
        if (!dateString) return 'Unknown date';
        // Convert PHP datetime format (2026-05-12 15:35:24) to ISO format (2026-05-12T15:35:24)
        const isoString = dateString.replace(' ', 'T');
        const date = new Date(isoString);
        if (isNaN(date.getTime())) return 'Invalid Date';
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    getApiUrl(fileName) {
        // Resolve API path relative to this page in a robust way
        return new URL(`../backend/api/${fileName}`, window.location.href).href;
    }

    logout() {
        console.log('Parent logout method called!');
        
        // Clear any stored data
        localStorage.removeItem('currentUser');
        localStorage.removeItem('selectedTheme');
        localStorage.removeItem('customTheme');
        
        // Try PHP logout first, then fallback to direct redirect
        console.log('Redirecting to logout...');
        window.location.href = '?logout=1';
    }

    getRelativeTime(dateString) {
        if (!dateString) return 'Unknown date';
        // Convert PHP datetime format (2026-05-12 15:35:24) to ISO format (2026-05-12T15:35:24)
        const isoString = dateString.replace(' ', 'T');
        const date = new Date(isoString);
        if (isNaN(date.getTime())) return 'Unknown date';
        
        const now = new Date();
        const diffTime = Math.abs(now - date);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

        if (diffDays === 1) return 'Yesterday';
        if (diffDays < 7) return `${diffDays} days ago`;
        if (diffDays < 30) return `${Math.floor(diffDays / 7)} week${Math.floor(diffDays / 7) > 1 ? 's' : ''} ago`;
        return this.formatDate(dateString);
    }

    letterGrade(numericGrade) {
        // Keeping function name for compatibility, but we now display numeric grades (e.g., 90)
        const grade = parseFloat(numericGrade);
        if (isNaN(grade)) return 'N/A';
        // Show without decimals if it is an integer, otherwise keep one decimal
        return Number.isInteger(grade) ? String(grade) : grade.toFixed(1);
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

// Initialize parent portal when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Match both /parent.php and /parent/parent.php
    const path = window.location.pathname || '';
    if (path.includes('parent.php')) {
        window.parentPortal = new ParentPortal();
        // Load saved theme
        window.parentPortal.loadSavedTheme();
    }
});
