<!DOCTYPE html>
<html>
<head>
    <title>Real Parent Portal Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
        .grade-badge { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Real Parent Portal Grades Test</h1>
    <p>This test simulates the exact same code as the real parent portal.</p>
    
    <div class="test-section">
        <h2>Grades Section Test</h2>
        <button onclick="testGradesSection()">Load Grades Section</button>
        <div id="gradesResult"></div>
    </div>
    
    <script>
        // Simulate the exact same grades loading process as parent.js
        let gradesData = [];
        
        async function testGradesSection() {
            const resultDiv = document.getElementById('gradesResult');
            resultDiv.innerHTML = 'Loading grades...';
            
            try {
                console.log('Testing grades section loading...');
                
                // Exact same fetch as parent.js
                const response = await fetch('backend/api/parent_grades_simple.php', {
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
                    gradesData = result.data || [];
                    console.log('Grades data loaded:', gradesData);
                    
                    // Simulate exact same rendering as parent.js
                    const filteredData = gradesData; // No filters initially
                    
                    console.log('Rendering table with:', filteredData);
                    
                    if (filteredData.length === 0) {
                        resultDiv.innerHTML = `
                            <div class="error">
                                <h3>❌ No Grades Found</h3>
                                <p>API returned success but no grades data available.</p>
                            </div>
                        `;
                    } else {
                        let tableHtml = '<table border="1"><tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>';
                        
                        filteredData.forEach(grade => {
                            tableHtml += '<tr>';
                            tableHtml += `<td>${grade.subject || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.teacher || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.quarter || 'N/A'}</td>`;
                            tableHtml += `<td><span class="grade-badge">${grade.finalGrade || 'N/A'}</span></td>`;
                            tableHtml += `<td>${grade.remarks || 'N/A'}</td>`;
                            tableHtml += '</tr>';
                        });
                        
                        tableHtml += '</table>';
                        
                        resultDiv.innerHTML = `
                            <div class="success">
                                <h3>✅ Grades Section Working!</h3>
                                <p>Successfully loaded ${filteredData.length} grade records</p>
                                <h4>Academic Grades Table:</h4>
                                ${tableHtml}
                                <p><strong>✅ This should match what appears in the real parent portal!</strong></p>
                            </div>
                        `;
                    }
                } else {
                    resultDiv.innerHTML = `
                        <div class="error">
                            <h3>❌ API Error</h3>
                            <p>${result.message || 'Unknown error'}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error:', error);
                resultDiv.innerHTML = `
                    <div class="error">
                        <h3>❌ Connection Error</h3>
                        <p>${error.message}</p>
                    </div>
                `;
            }
        }
    </script>
</body>
</html>
