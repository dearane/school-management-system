<!DOCTYPE html>
<html>
<head>
    <title>Test Parent Grades API</title>
</head>
<body>
    <h2>Testing Parent Grades API</h2>
    <div id="result"></div>
    
    <script>
    // Test API call
    fetch('backend/api/parent_grades.php', {
        method: 'GET',
        credentials: 'include'
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('result').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
        
        if (data.success && data.data) {
            console.log('Grades data:', data.data);
            
            // Test rendering to table
            let tableHtml = '<table border="1"><tr><th>Subject</th><th>Teacher</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>';
            
            data.data.forEach(grade => {
                tableHtml += '<tr>';
                tableHtml += '<td>' + grade.subject + '</td>';
                tableHtml += '<td>' + (grade.teacher || 'Assigned Teacher') + '</td>';
                tableHtml += '<td>' + grade.quarter + '</td>';
                tableHtml += '<td>' + grade.finalGrade + '</td>';
                tableHtml += '<td>' + grade.remarks + '</td>';
                tableHtml += '</tr>';
            });
            
            tableHtml += '</table>';
            document.getElementById('result').innerHTML += '<h3>Rendered Table:</h3>' + tableHtml;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('result').innerHTML = 'Error: ' + error.message;
    });
    </script>
</body>
</html>
