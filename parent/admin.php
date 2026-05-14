// Admin Portal JavaScript

class AdminPortal {
    constructor() {
        this.currentAdmin = null;
        this.teachersData = [];
        this.parentsData = [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadAdminData();
        this.loadDashboardData();
    }

    setupEventListeners() {
        // Navigation buttons
        const navButtons = document.querySelectorAll('.nav-item');
        navButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchSection(e.target.dataset.section);
            });
        });

        // Quick action buttons
        document.getElementById('addTeacherBtn')?.addEventListener('click', () => this.openTeacherModal());
        document.getElementById('addParentBtn')?.addEventListener('click', () => this.openParentModal());
        document.getElementById('systemBackupBtn')?.addEventListener('click', () => this.systemBackup());
        document.getElementById('viewLogsBtn')?.addEventListener('click', () => this.viewLogs());

        // Header action buttons
        document.getElementById('addNewTeacher')?.addEventListener('click', () => this.openTeacherModal());
        document.getElementById('addNewParent')?.addEventListener('click', () => this.openParentModal());

        // System buttons
        document.getElementById('backupDbBtn')?.addEventListener('click', () => this.backupDatabase());
        document.getElementById('restoreDbBtn')?.addEventListener('click', () => this.restoreDatabase());
        document.getElementById('cleanDbBtn')?.addEventListener('click', () => this.cleanDatabase());
        document.getElementById('exportUsersBtn')?.addEventListener('click', () => this.exportUsers());
        document.getElementById('importUsersBtn')?.addEventListener('click', () => this.importUsers());
        document.getElementById('resetPasswordsBtn')?.addEventListener('click', () => this.resetPasswords());
        document.getElementById('systemSettingsBtn')?.addEventListener('click', () => this.systemSettings());
        document.getElementById('emailSettingsBtn')?.addEventListener('click', () => this.emailSettings());
        document.getElementById('securitySettingsBtn')?.addEventListener('click', () => this.securitySettings());
        document.getElementById('generateReportsBtn')?.addEventListener('click', () => this.generateReports());
        document.getElementById('auditTrailBtn')?.addEventListener('click', () => this.auditTrail());

        // Search functionality
        const teacherSearchBtn = document.querySelector('#teachers .search-btn');
        const teacherSearchInput = document.getElementById('teacherSearch');
        if (teacherSearchBtn) {
            teacherSearchBtn.addEventListener('click', () => this.searchTeachers());
        }
        if (teacherSearchInput) {
            teacherSearchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.searchTeachers();
            });
        }

        const parentSearchBtn = document.querySelector('#parents .search-btn');
        const parentSearchInput = document.getElementById('parentSearch');
        if (parentSearchBtn) {
            parentSearchBtn.addEventListener('click', () => this.searchParents());
        }
        if (parentSearchInput) {
            parentSearchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.searchParents();
            });
        }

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
        document.getElementById('addTeacherForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleAddTeacher(e.target);
        });

        document.getElementById('addParentForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleAddParent(e.target);
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal(e.target);
            }
        });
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

    async loadAdminData() {
        try {
            // Get current user info from localStorage
            const currentUser = JSON.parse(localStorage.getItem('currentUser') || '{}');
            
            this.currentAdmin = {
                id: currentUser.id || 'ADMIN001',
                name: currentUser.name || 'Admin User',
                role: 'Administrator',
                department: 'IT Department'
            };

            // Update UI
            document.getElementById('adminName').textContent = this.currentAdmin.name;
            document.getElementById('adminId').textContent = `Admin ID: ${this.currentAdmin.id}`;
            document.getElementById('adminRole').textContent = this.currentAdmin.role;
            document.getElementById('adminDepartment').textContent = this.currentAdmin.department;

        } catch (error) {
            console.error('Error loading admin data:', error);
            window.portalApp.showMessage('Error loading admin information', 'error');
        }
    }

    async loadDashboardData() {
        await Promise.all([
            this.loadTeachersData(),
            this.loadParentsData()
        ]);

        this.updateDashboardSummary();
        this.updateSystemStatistics();
    }

    async loadSectionData(sectionName) {
        switch (sectionName) {
            case 'teachers':
                await this.loadTeachersData();
                this.renderTeachersTable();
                break;
            case 'parents':
                await this.loadParentsData();
                this.renderParentsTable();
                break;
        }
    }

    async loadTeachersData() {
        try {
            // Fetch only active teachers from backend
            const response = await fetch('backend/api/get_active_teachers.php');
            const result = await response.json();
            
            if (result.success) {
                this.teachersData = result.teachers;
            } else {
                this.teachersData = [];
            }
        } catch (error) {
            console.error('Error loading teachers data:', error);
            this.teachersData = [];
        }
    }

    async loadParentsData() {
        try {
            // Fetch only active parents from backend
            const response = await fetch('backend/api/get_active_parents.php');
            const result = await response.json();
            
            if (result.success) {
                this.parentsData = result.parents;
            } else {
                this.parentsData = [];
            }
        } catch (error) {
            console.error('Error loading parents data:', error);
            this.parentsData = [];
        }
    }

    updateDashboardSummary() {
        // Update recent activities
        const activityList = document.querySelector('.activity-list');
        if (activityList) {
            const activities = [
                { text: 'New teacher account created', time: '2 hours ago' },
                { text: 'Parent registration approved', time: '5 hours ago' },
                { text: 'System backup completed', time: '1 day ago' }
            ];

            activityList.innerHTML = activities.map(activity => `
                <div class="activity-item">
                    <span class="activity-text">${activity.text}</span>
                    <span class="activity-time">${activity.time}</span>
                </div>
            `).join('');
        }
    }

    updateSystemStatistics() {
        // Update statistics
        const activeTeachers = this.teachersData.filter(t => t.status === 'active').length;
        const activeParents = this.parentsData.filter(p => p.status === 'active').length;
        
        document.getElementById('totalTeachers').textContent = activeTeachers;
        document.getElementById('totalParents').textContent = activeParents;
        document.getElementById('totalStudents').textContent = '150'; // Mock data
        document.getElementById('activeUsers').textContent = activeTeachers + activeParents;
    }

    renderTeachersTable() {
        const tbody = document.getElementById('teachersTableBody');
        if (!tbody) return;

        const filteredData = this.getFilteredTeachers();
        
        tbody.innerHTML = filteredData.map(teacher => `
            <tr>
                <td>${teacher.id}</td>
                <td>${teacher.name}</td>
                <td>${teacher.email}</td>
                <td>${teacher.subject}</td>
                <td>${teacher.department}</td>
                <td><span class="status-badge ${teacher.status}">${teacher.status.charAt(0).toUpperCase() + teacher.status.slice(1)}</span></td>
                <td>${this.formatDate(teacher.dateAdded)}</td>
                <td>
                    <button class="action-btn-small edit" onclick="adminPortal.editTeacher('${teacher.id}')">Edit</button>
                    <button class="action-btn-small delete" onclick="adminPortal.deleteTeacher('${teacher.id}')">Delete</button>
                    <button class="action-btn-small reset" onclick="adminPortal.resetPassword('${teacher.id}')">Reset</button>
                </td>
            </tr>
        `).join('');
    }

    renderParentsTable() {
        const tbody = document.getElementById('parentsTableBody');
        if (!tbody) return;

        const filteredData = this.getFilteredParents();
        
        tbody.innerHTML = filteredData.map(parent => `
            <tr>
                <td>${parent.id}</td>
                <td>${parent.name}</td>
                <td>${parent.email}</td>
                <td>${parent.phone}</td>
                <td>${parent.students || 0}</td>
                <td><span class="status-badge ${parent.status}">${parent.status.charAt(0).toUpperCase() + parent.status.slice(1)}</span></td>
                <td>${this.formatDate(parent.dateAdded)}</td>
                <td>
                    <button class="action-btn-small edit" onclick="adminPortal.editParent('${parent.id}')">Edit</button>
                    <button class="action-btn-small delete" onclick="adminPortal.deleteParent('${parent.id}')">Delete</button>
                    <button class="action-btn-small reset" onclick="adminPortal.resetPassword('${parent.id}')">Reset</button>
                </td>
            </tr>
        `).join('');
    }

    getFilteredTeachers() {
        const searchTerm = document.getElementById('teacherSearch')?.value.toLowerCase() || '';
        
        return this.teachersData.filter(teacher => {
            if (searchTerm && !teacher.name.toLowerCase().includes(searchTerm) && 
                !teacher.id.toLowerCase().includes(searchTerm) &&
                !teacher.email.toLowerCase().includes(searchTerm)) {
                return false;
            }
            return true;
        });
    }

    getFilteredParents() {
        const searchTerm = document.getElementById('parentSearch')?.value.toLowerCase() || '';
        
        return this.parentsData.filter(parent => {
            if (searchTerm && !parent.name.toLowerCase().includes(searchTerm) && 
                !parent.id.toLowerCase().includes(searchTerm) &&
                !parent.email.toLowerCase().includes(searchTerm)) {
                return false;
            }
            return true;
        });
    }

    searchTeachers() {
        this.renderTeachersTable();
    }

    searchParents() {
        this.renderParentsTable();
    }

    // Modal functions
    openTeacherModal() {
        const modal = document.getElementById('addTeacherModal');
        modal.style.display = 'block';
    }

    openParentModal() {
        const modal = document.getElementById('addParentModal');
        modal.style.display = 'block';
    }

    closeModal(modal) {
        if (modal) {
            modal.style.display = 'none';
            // Reset form
            const form = modal.querySelector('form');
            if (form) form.reset();
        }
    }

    // Form handlers
    async handleAddTeacher(form) {
        const formData = new FormData(form);
        const teacherData = {
            id: formData.get('teacherId'),
            name: formData.get('teacherName'),
            email: formData.get('teacherEmail'),
            password: formData.get('teacherPassword'),
            subject: formData.get('teacherSubject'),
            department: formData.get('teacherDepartment'),
            status: 'active',
            dateAdded: new Date().toISOString().split('T')[0]
        };

        try {
            // Replace with actual database call
            const response = await window.portalApp.postData('teachers', teacherData);
            
            if (response.success) {
                window.portalApp.showMessage('Teacher added successfully', 'success');
                this.closeModal(document.getElementById('addTeacherModal'));
                await this.loadTeachersData();
                this.renderTeachersTable();
                this.updateSystemStatistics();
                
                // Ask if admin wants to create teacher portal access immediately
                this.showTeacherAccessDialog(teacherData);
            } else {
                window.portalApp.showMessage('Failed to add teacher', 'error');
            }
        } catch (error) {
            console.error('Error adding teacher:', error);
            window.portalApp.showMessage('Error adding teacher', 'error');
        }
    }

    async handleAddParent(form) {
        const formData = new FormData(form);
        const parentData = {
            id: formData.get('parentId'),
            name: formData.get('parentName'),
            email: formData.get('parentEmail'),
            password: formData.get('parentPassword'),
            phone: formData.get('parentPhone'),
            address: formData.get('parentAddress'),
            status: 'active',
            dateAdded: new Date().toISOString().split('T')[0]
        };

        try {
            // Replace with actual database call
            const response = await window.portalApp.postData('parents', parentData);
            
            if (response.success) {
                window.portalApp.showMessage('Parent added successfully', 'success');
                this.closeModal(document.getElementById('addParentModal'));
                await this.loadParentsData();
                this.renderParentsTable();
                this.updateSystemStatistics();
                
                // Ask if admin wants to create parent portal access immediately
                this.showParentAccessDialog(parentData);
            } else {
                window.portalApp.showMessage('Failed to add parent', 'error');
            }
        } catch (error) {
            console.error('Error adding parent:', error);
            window.portalApp.showMessage('Error adding parent', 'error');
        }
    }

    // Action functions
    editTeacher(teacherId) {
        window.portalApp.showMessage(`Edit teacher ${teacherId} - Feature coming soon`, 'info');
    }

    async deleteTeacher(teacherId) {
        if (!confirm('Are you sure you want to delete this teacher?')) return;

        try {
            // Create form data
            const formData = new FormData();
            formData.append('form_action', 'delete_user');
            formData.append('user_id', teacherId);
            
            // Send delete request
            const response = await fetch('users.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success || result.message?.includes('deleted successfully')) {
                window.portalApp.showMessage('Teacher deleted successfully', 'success');
                await this.loadTeachersData();
                this.renderTeachersTable();
                this.updateSystemStatistics();
            } else {
                window.portalApp.showMessage('Failed to delete teacher', 'error');
            }
        } catch (error) {
            console.error('Error deleting teacher:', error);
            window.portalApp.showMessage('Error deleting teacher', 'error');
        }
    }

    editParent(parentId) {
        window.portalApp.showMessage(`Edit parent ${parentId} - Feature coming soon`, 'info');
    }

    async deleteParent(parentId) {
        if (!confirm('Are you sure you want to delete this parent?')) return;

        try {
            // Create form data
            const formData = new FormData();
            formData.append('form_action', 'delete_user');
            formData.append('user_id', parentId);
            
            // Send delete request
            const response = await fetch('users.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success || result.message?.includes('deleted successfully')) {
                window.portalApp.showMessage('Parent deleted successfully', 'success');
                await this.loadParentsData();
                this.renderParentsTable();
                this.updateSystemStatistics();
            } else {
                window.portalApp.showMessage('Failed to delete parent', 'error');
            }
        } catch (error) {
            console.error('Error deleting parent:', error);
            window.portalApp.showMessage('Error deleting parent', 'error');
        }
    }

    resetPassword(userId) {
        const newPassword = prompt('Enter new password:');
        if (newPassword) {
            window.portalApp.showMessage(`Password reset for user ${userId}`, 'success');
            // Implement actual password reset logic
        }
    }

    // System functions
    systemBackup() {
        window.portalApp.showMessage('System backup initiated', 'info');
    }

    viewLogs() {
        window.portalApp.showMessage('Opening system logs...', 'info');
    }

    backupDatabase() {
        window.portalApp.showMessage('Database backup started', 'info');
    }

    restoreDatabase() {
        window.portalApp.showMessage('Database restore feature coming soon', 'info');
    }

    cleanDatabase() {
        if (!confirm('Are you sure you want to clean the database? This will remove old records.')) return;
        window.portalApp.showMessage('Database cleanup initiated', 'info');
    }

    exportUsers() {
        window.portalApp.showMessage('Exporting user data...', 'info');
    }

    importUsers() {
        window.portalApp.showMessage('Import users feature coming soon', 'info');
    }

    resetPasswords() {
        if (!confirm('Are you sure you want to reset all user passwords?')) return;
        window.portalApp.showMessage('Password reset initiated for all users', 'warning');
    }

    systemSettings() {
        window.portalApp.showMessage('System settings feature coming soon', 'info');
    }

    emailSettings() {
        window.portalApp.showMessage('Email settings feature coming soon', 'info');
    }

    securitySettings() {
        window.portalApp.showMessage('Security settings feature coming soon', 'info');
    }

    generateReports() {
        window.portalApp.showMessage('Generating reports...', 'info');
    }

    auditTrail() {
        window.portalApp.showMessage('Opening audit trail...', 'info');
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

    showTeacherAccessDialog(teacherData) {
        const confirmAccess = confirm(
            `Teacher ${teacherData.name} has been added successfully!\n\n` +
            `Would you like to:\n` +
            `• Click OK to open Teacher Portal with full access\n` +
            `• Click Cancel to stay in Admin Portal\n\n` +
            `Login credentials:\n` +
            `Username: ${teacherData.email}\n` +
            `Password: [As created]`
        );

        if (confirmAccess) {
            // Simulate automatic login for the new teacher
            this.simulateUserLogin(teacherData, 'teacher');
        }
    }

    showParentAccessDialog(parentData) {
        const confirmAccess = confirm(
            `Parent ${parentData.name} has been added successfully!\n\n` +
            `Would you like to:\n` +
            `• Click OK to open Parent Portal with full access\n` +
            `• Click Cancel to stay in Admin Portal\n\n` +
            `Login credentials:\n` +
            `Username: ${parentData.email}\n` +
            `Password: [As created]`
        );

        if (confirmAccess) {
            // Simulate automatic login for the new parent
            this.simulateUserLogin(parentData, 'parent');
        }
    }

    simulateUserLogin(userData, role) {
        // Create user session for the new user
        const userSession = {
            id: userData.id,
            username: userData.email,
            name: userData.name,
            role: role
        };

        // Store in localStorage to simulate login
        localStorage.setItem('currentUser', JSON.stringify(userSession));
        localStorage.setItem('userRole', role);

        // Show success message
        window.portalApp.showMessage(`Redirecting to ${role} portal...`, 'success');

        // Redirect to appropriate portal after a short delay
        setTimeout(() => {
            if (role === 'teacher') {
                window.open('teacher.html', '_blank');
            } else if (role === 'parent') {
                window.open('parent.html', '_blank');
            }
        }, 1500);
    }
}

// Initialize admin portal when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.pathname.includes('admin.html')) {
        window.adminPortal = new AdminPortal();
    }
});
