<!DOCTYPE html>
<html>
<head>
    <title>API Access Test</title>
</head>
<body>
    <h2>API Access Test from Parent Directory</h2>
    
    <h3>Testing API URLs:</h3>
    
    <script>
        // Test different API URL constructions
        const testUrls = [
            'backend/api/teacher_students.php',
            '../backend/api/teacher_students.php',
            './backend/api/teacher_students.php',
            '/backend/api/teacher_students.php',
            'http://localhost/school-management-system/backend/api/teacher_students.php'
        ];
        
        testUrls.forEach(url => {
            fetch(url)
                .then(response => {
                    console.log(`URL: ${url} - Status: ${response.status}`);
                    document.body.innerHTML += `<p>URL: ${url} - Status: <span style="color: ${response.ok ? 'green' : 'red'}">${response.status}</span></p>`;
                })
                .catch(error => {
                    console.log(`URL: ${url} - Error: ${error.message}`);
                    document.body.innerHTML += `<p>URL: ${url} - Error: <span style="color: red">${error.message}</span></p>`;
                });
        });
        
        // Show current path info
        console.log('Current pathname:', window.location.pathname);
        console.log('Current origin:', window.location.origin);
        document.body.innerHTML += `<h3>Current Path Info:</h3>`;
        document.body.innerHTML += `<p>Pathname: ${window.location.pathname}</p>`;
        document.body.innerHTML += `<p>Origin: ${window.location.origin}</p>`;
    </script>
</body>
</html>
