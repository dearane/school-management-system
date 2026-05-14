<!DOCTYPE html>
<html>
<head>
    <title>Fix Grades Display</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .fix-section { margin: 20px 0; padding: 20px; border: 1px solid #ccc; border-radius: 8px; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        .warning { background-color: #fff3cd; color: #856404; }
        table { border-collapse: collapse; width: 100%; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .grade-badge { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 4px; }
        button { padding: 12px 24px; margin: 8px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <h1>🎯 Fix Grades Display Issue</h1>
    <p>This page will help resolve the "no grades" issue in Academic Grades section.</p>
    
    <div class="fix-section">
        <h2>Step 1: Test API Connection</h2>
        <button onclick="testAPI()">Test Grades API</button>
        <div id="apiResult"></div>
    </div>
    
    <div class="fix-section">
        <h2>Step 2: Force Load Grades</h2>
        <button onclick="forceLoadGrades()">Force Load Grades in Parent Portal</button>
        <div id="forceResult"></div>
    </div>
    
    <div class="fix-section">
        <h2>Step 3: Manual Grades Table</h2>
        <button onclick="showManualGrades()">Show Manual Grades Table</button>
        <div id="manualResult"></div>
    </div>
    
    <script>
        let gradesData = [];
        
        async function testAPI() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Testing API connection...';
            
            try {
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    gradesData = data.data;
                    resultDiv.innerHTML = `
                        <div class="success">
                            <h3>✅ API Working!</h3>
                            <p>Found ${gradesData.length} grade records</p>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ API Error: ${data.message || 'No data'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Connection Error: ${error.message}</div>`;
            }
        }
        
        async function forceLoadGrades() {
            const resultDiv = document.getElementById('forceResult');
            resultDiv.innerHTML = 'Force loading grades...';
            
            try {
                // Simulate exact same process as parent portal
                console.log('Force loading grades...');
                
                if (gradesData.length === 0) {
                    await testAPI(); // Load data first
                }
                
                // Simulate parent portal grades loading
                const tbody = document.createElement('tbody');
                tbody.id = 'gradesTableBody';
                
                if (gradesData.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 20px;">No grades data available</td></tr>';
                } else {
                    tbody.innerHTML = gradesData.map(grade => `
                        <tr>
                            <td>${grade.subject || 'N/A'}</td>
                            <td>${grade.teacher || 'N/A'}</td>
                            <td>${grade.quarter || 'N/A'}</td>
                            <td><span class="grade-badge">${grade.finalGrade || 'N/A'}</span></td>
                            <td>${grade.remarks || 'N/A'}</td>
                        </tr>
                    `).join('');
                }
                
                resultDiv.innerHTML = `
                    <div class="success">
                        <h3>✅ Grades Force-Loaded!</h3>
                        <p>Created grades table with ${gradesData.length} records</p>
                        <table>
                            <tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>
                            ${tbody.innerHTML}
                        </table>
                        <p><strong>✅ This should match what appears in parent portal!</strong></p>
                    </div>
                `;
                
                // Inject into parent portal if it exists
                if (window.opener && window.opener.document) {
                    const parentTbody = window.opener.document.getElementById('gradesTableBody');
                    if (parentTbody) {
                        parentTbody.innerHTML = tbody.innerHTML;
                        resultDiv.innerHTML += '<div class="success">✅ Injected into parent portal!</div>';
                    }
                }
                
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
            }
        }
        
        function showManualGrades() {
            const resultDiv = document.getElementById('manualResult');
            
            if (gradesData.length === 0) {
                resultDiv.innerHTML = '<div class="warning">⚠️ Please test API first (Step 1)</div>';
                return;
            }
            
            resultDiv.innerHTML = `
                <div class="success">
                    <h3>📊 Manual Grades Table</h3>
                    <p>This is what should appear in Academic Grades section:</p>
                    <table>
                        <tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>
                        ${gradesData.map(grade => `
                            <tr>
                                <td>${grade.subject || 'N/A'}</td>
                                <td>${grade.teacher || 'N/A'}</td>
                                <td>${grade.quarter || 'N/A'}</td>
                                <td><span class="grade-badge">${grade.finalGrade || 'N/A'}</span></td>
                                <td>${grade.remarks || 'N/A'}</td>
                            </tr>
                        `).join('')}
                    </table>
                    <p><strong>✅ Copy this table structure to parent portal if needed!</strong></p>
                </div>
            `;
        }
        
        // Auto-test API on page load
        window.addEventListener('load', () => {
            setTimeout(() => testAPI(), 1000);
        });
    </script>
</body>
</html>
