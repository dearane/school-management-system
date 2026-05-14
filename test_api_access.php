<!DOCTYPE html>
<html>
<head>
    <title>API Access Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-result { margin: 10px 0; padding: 10px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Parent Grades API Access Test</h1>
    
    <div id="loading">Testing API access...</div>
    <div id="result"></div>
    
    <script>
        async function testAPI() {
            const loadingDiv = document.getElementById('loading');
            const resultDiv = document.getElementById('result');
            
            try {
                console.log('Testing API endpoint...');
                
                const response = await fetch('backend/api/parent_grades.php', {
                    method: 'GET',
                    credentials: 'include'
                });
                
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                console.log('API Response:', data);
                
                loadingDiv.style.display = 'none';
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <div class="test-result success">
                            <h3>✅ API Connected Successfully!</h3>
                            <p>Status: ${response.status}</p>
                            <p>Records found: ${data.data ? data.data.length : 0}</p>
                        </div>
                    `;
                    
                    if (data.data && data.data.length > 0) {
                        let tableHtml = '<h3>Grades Data:</h3><table><tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>';
                        
                        data.data.forEach(grade => {
                            tableHtml += '<tr>';
                            tableHtml += `<td>${grade.subject || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.teacher || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.quarter || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.finalGrade || 'N/A'}</td>`;
                            tableHtml += `<td>${grade.remarks || 'N/A'}</td>`;
                            tableHtml += '</tr>';
                        });
                        
                        tableHtml += '</table>';
                        resultDiv.innerHTML += tableHtml;
                    }
                } else {
                    resultDiv.innerHTML = `
                        <div class="test-result error">
                            <h3>❌ API Error</h3>
                            <p>${data.message || 'Unknown error occurred'}</p>
                        </div>
                    `;
                }
                
            } catch (error) {
                console.error('API Test Error:', error);
                loadingDiv.style.display = 'none';
                resultDiv.innerHTML = `
                    <div class="test-result error">
                        <h3>❌ Connection Failed</h3>
                        <p>Error: ${error.message}</p>
                        <p>This suggests a network or server configuration issue.</p>
                    </div>
                `;
            }
        }
        
        // Test API when page loads
        testAPI();
    </script>
</body>
</html>
