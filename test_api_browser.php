<!DOCTYPE html>
<html>
<head>
    <title>API Browser Test</title>
</head>
<body>
    <h2>Testing API from Browser Perspective</h2>
    <div id="results"></div>
    
    <script>
        // Test the same way teacher.js does
        async function testAPI() {
            const url = 'backend/api/teacher_students.php'; // Same as teacher.js
            console.log('Testing URL:', url);
            
            try {
                const response = await fetch(url, {
                    credentials: 'include'
                });
                
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                const text = await response.text();
                console.log('Response text:', text);
                
                document.getElementById('results').innerHTML = `
                    <h3>Results:</h3>
                    <p><strong>URL:</strong> ${url}</p>
                    <p><strong>Status:</strong> ${response.status}</p>
                    <p><strong>Response:</strong></p>
                    <pre>${text}</pre>
                `;
            } catch (error) {
                console.error('Fetch error:', error);
                document.getElementById('results').innerHTML = `
                    <h3>Error:</h3>
                    <p><strong>URL:</strong> ${url}</p>
                    <p><strong>Error:</strong> ${error.message}</p>
                `;
            }
        }
        
        // Test on load
        testAPI();
        
        // Show current page info
        document.getElementById('results').innerHTML += `
            <h3>Current Page Info:</h3>
            <p><strong>Location:</strong> ${window.location.href}</p>
            <p><strong>Pathname:</strong> ${window.location.pathname}</p>
            <p><strong>Origin:</strong> ${window.location.origin}</p>
        `;
    </script>
</body>
</html>
