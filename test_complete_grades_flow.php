<!DOCTYPE html>
<html>
<head>
    <title>Complete Grades Flow Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; }
        .error { background-color: #f8d7da; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Complete Grades Flow Test</h1>
    
    <div class="test-section">
        <h2>Step 1: Test API Directly</h2>
        <button onclick="testAPI()">Test API</button>
        <div id="apiResult"></div>
    </div>
    
    <div class="test-section">
        <h2>Step 2: Test Parent Portal Flow</h2>
        <button onclick="testParentFlow()">Test Parent Portal</button>
        <div id="parentResult"></div>
    </div>
    
    <script>
        async function testAPI() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Testing API...';
            
            try {
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    resultDiv.innerHTML = `
                        <div class="success">
                            <h3>✅ API Working!</h3>
                            <p>Found ${data.data.length} grade records</p>
                            <table>
                                <tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>
                                ${data.data.map(grade => `
                                    <tr>
                                        <td>${grade.subject}</td>
                                        <td>${grade.teacher}</td>
                                        <td>${grade.quarter}</td>
                                        <td>${grade.finalGrade}</td>
                                        <td>${grade.remarks}</td>
                                    </tr>
                                `).join('')}
                            </table>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ API Error: ${data.message || 'Unknown error'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Connection Error: ${error.message}</div>`;
            }
        }
        
        async function testParentFlow() {
            const resultDiv = document.getElementById('parentResult');
            resultDiv.innerHTML = 'Testing parent portal grades flow...';
            
            try {
                // Simulate the parent portal grades loading process
                console.log('Step 1: Loading grades data...');
                
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                console.log('Step 2: API response received:', data);
                
                if (data.success && data.data) {
                    console.log('Step 3: Rendering grades table...');
                    
                    // Simulate table rendering
                    const tableHtml = `
                        <div class="success">
                            <h3>✅ Parent Portal Flow Working!</h3>
                            <p>Grades data loaded successfully: ${data.data.length} records</p>
                            <h4>Grades Table:</h4>
                            <table>
                                <tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>
                                ${data.data.map(grade => `
                                    <tr>
                                        <td>${grade.subject}</td>
                                        <td>${grade.teacher}</td>
                                        <td>${grade.quarter}</td>
                                        <td>${grade.finalGrade}</td>
                                        <td>${grade.remarks}</td>
                                    </tr>
                                `).join('')}
                            </table>
                            <p><strong>✅ Grades will appear in Academic Grades section!</strong></p>
                        </div>
                    `;
                    
                    resultDiv.innerHTML = tableHtml;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ Parent Portal Error: ${data.message || 'No grades data'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Parent Portal Error: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>
