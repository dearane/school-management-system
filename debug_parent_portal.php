<!DOCTYPE html>
<html>
<head>
    <title>Debug Parent Portal</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .debug-section { margin: 15px 0; padding: 15px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Parent Portal Debug</h1>
    
    <div class="debug-section">
        <h2>Step 1: Test API Directly</h2>
        <button onclick="testAPI()">Test Grades API</button>
        <div id="apiResult"></div>
    </div>
    
    <div class="debug-section">
        <h2>Step 2: Simulate Parent Portal</h2>
        <button onclick="simulateParentPortal()">Simulate Grades Loading</button>
        <div id="simulationResult"></div>
    </div>
    
    <script>
        let gradesData = [];
        
        async function testAPI() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Testing API...';
            
            try {
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    gradesData = data.data || [];
                    resultDiv.innerHTML = `
                        <div class="success">
                            <h3>✅ API Success!</h3>
                            <p>Found ${gradesData.length} grade records</p>
                            <pre>${JSON.stringify(gradesData, null, 2)}</pre>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ API Error: ${data.message}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Connection Error: ${error.message}</div>`;
            }
        }
        
        function simulateParentPortal() {
            const resultDiv = document.getElementById('simulationResult');
            resultDiv.innerHTML = 'Simulating parent portal grades loading...';
            
            try {
                // Simulate the exact same process as parent portal
                console.log('Step 1: Loading grades data...');
                
                const response = await fetch('backend/api/parent_grades_simple.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                console.log('Step 2: Response received');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('Step 3: API response:', result);
                
                if (result.success) {
                    gradesData = result.data || [];
                    console.log('Step 4: Grades data loaded:', gradesData);
                    
                    // Simulate table rendering (same as parent.js)
                    const filteredData = gradesData; // No filters for now
                    
                    console.log('Step 5: Rendering table with data:', filteredData);
                    
                    if (filteredData.length === 0) {
                        resultDiv.innerHTML = `
                            <div class="error">
                                <h3>❌ No Grades Data</h3>
                                <p>API returned success but no grades found.</p>
                            </div>
                        `;
                    } else {
                        let tableHtml = '<table border="1"><tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>';
                        
                        filteredData.forEach(grade => {
                            tableHtml += '<tr>';
                            tableHtml += `<td>${grade.subject || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.teacher || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.quarter || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.finalGrade || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.remarks || 'N/A'}</td>`;
                            tableHtml += '</tr>';
                        });
                        
                        tableHtml += '</table>';
                        
                        resultDiv.innerHTML = `
                            <div class="success">
                                <h3>✅ Parent Portal Simulation Working!</h3>
                                <p>Successfully loaded ${filteredData.length} grade records</p>
                                <h4>Grades Table:</h4>
                                ${tableHtml}
                                <p><strong>This should match what appears in the actual parent portal!</strong></p>
                            </div>
                        `;
                    }
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ API Error: ${result.message}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Simulation Error: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>
