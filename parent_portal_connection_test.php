<!DOCTYPE html>
<html>
<head>
    <title>Parent Portal Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ccc; border-radius: 8px; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        .warning { background-color: #fff3cd; color: #856404; }
        table { border-collapse: collapse; width: 100%; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        button { padding: 12px 24px; margin: 8px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        .step { background-color: #e3f2fd; padding: 15px; margin: 10px 0; border-left: 4px solid #2196f3; }
        .step h3 { margin-top: 0; color: #1976d2; }
    </style>
</head>
<body>
    <h1>🔗 Parent Portal Connection Test</h1>
    <p>This comprehensive test will help identify and resolve connection issues with the parent portal.</p>
    
    <div class="test-section">
        <div class="step">
            <h3>Step 1: Test Parent Login</h3>
            <button onclick="testParentLogin()">Test Parent Login</button>
            <div id="loginResult"></div>
        </div>
        
        <div class="step">
            <h3>Step 2: Test Grades API</h3>
            <button onclick="testGradesAPI()">Test Grades API</button>
            <div id="gradesResult"></div>
        </div>
        
        <div class="step">
            <h3>Step 3: Test Announcements API</h3>
            <button onclick="testAnnouncementsAPI()">Test Announcements API</button>
            <div id="announcementsResult"></div>
        </div>
        
        <div class="step">
            <h3>Step 4: Test Parent Portal Access</h3>
            <button onclick="testParentPortal()">Test Parent Portal</button>
            <div id="portalResult"></div>
        </div>
    </div>
    
    <script>
        async function testParentLogin() {
            const resultDiv = document.getElementById('loginResult');
            resultDiv.innerHTML = 'Testing parent login...';
            
            try {
                const response = await fetch('parent/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'username=parent_G01-007&password=test123'
                });
                
                if (response.ok) {
                    const text = await response.text();
                    if (text.includes('parent.php') || text.includes('dashboard')) {
                        resultDiv.innerHTML = `
                            <div class="success">
                                <h3>✅ Parent Login Working</h3>
                                <p>Parent login page is accessible</p>
                                <p>Response indicates successful login redirect</p>
                            </div>
                        `;
                    } else {
                        resultDiv.innerHTML = `
                            <div class="error">
                                <h3>❌ Login Issue</h3>
                                <p>Unexpected response: ${text}</p>
                            </div>
                        `;
                    }
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ HTTP Error: ${response.status}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
            }
        }
        
        async function testGradesAPI() {
            const resultDiv = document.getElementById('gradesResult');
            resultDiv.innerHTML = 'Testing grades API...';
            
            try {
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    resultDiv.innerHTML = `
                        <div class="success">
                            <h3>✅ Grades API Working</h3>
                            <p>Found ${data.data.length} grade records</p>
                            <table border="1">
                                <tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th></tr>
                                ${data.data.slice(0, 3).map(grade => `
                                    <tr>
                                        <td>${grade.subject || 'N/A'}</td>
                                        <td>${grade.teacher || 'N/A'}</td>
                                        <td>${grade.quarter || 'N/A'}</td>
                                        <td>${grade.finalGrade || 'N/A'}</td>
                                    </tr>
                                `).join('')}
                            </table>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ Grades API Error: ${data.message || 'No data'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
            }
        }
        
        async function testAnnouncementsAPI() {
            const resultDiv = document.getElementById('announcementsResult');
            resultDiv.innerHTML = 'Testing announcements API...';
            
            try {
                const response = await fetch('backend/api/parent_announcements.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    resultDiv.innerHTML = `
                        <div class="success">
                            <h3>✅ Announcements API Working</h3>
                            <p>Found ${data.data.length} announcements</p>
                            <table border="1">
                                <tr><th>Title</th><th>Content</th><th>Teacher</th></tr>
                                ${data.data.slice(0, 3).map(announcement => `
                                    <tr>
                                        <td>${announcement.title || 'N/A'}</td>
                                        <td>${announcement.content || 'N/A'}</td>
                                        <td>${announcement.teacher_name || 'N/A'}</td>
                                    </tr>
                                `).join('')}
                            </table>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ Announcements API Error: ${data.message || 'No data'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
            }
        }
        
        async function testParentPortal() {
            const resultDiv = document.getElementById('portalResult');
            resultDiv.innerHTML = 'Testing parent portal access...';
            
            try {
                const response = await fetch('parent/parent.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                if (response.ok) {
                    const text = await response.text();
                    if (text.includes('parent portal') || text.includes('Academic Grades')) {
                        resultDiv.innerHTML = `
                            <div class="success">
                                <h3>✅ Parent Portal Accessible</h3>
                                <p>Parent portal is loading correctly</p>
                                <p>Found parent portal interface with grades and announcements sections</p>
                            </div>
                        `;
                    } else {
                        resultDiv.innerHTML = `
                            <div class="warning">
                                <h3>⚠️ Partial Access</h3>
                                <p>Parent portal accessible but may have loading issues</p>
                                <p>Response: ${text.substring(0, 200)}...</p>
                            </div>
                        `;
                    }
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ Parent Portal Error: ${response.status}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>
