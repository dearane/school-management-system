<!DOCTYPE html>
<html>
<head>
    <title>Debug Parent Portal Console</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .debug-section { margin: 15px 0; padding: 15px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Debug Parent Portal Console</h1>
    <p>This page will help debug why grades aren't showing in the Academic Grades section.</p>
    
    <div class="debug-section">
        <h2>Instructions:</h2>
        <ol>
            <li>Open this page in the same browser where you're logged into the parent portal</li>
            <li>Navigate to the Academic Grades section in the parent portal</li>
            <li>Check the browser console (F12) for debug messages</li>
            <li>Look for API calls and data loading messages</li>
            <li>If you see "Loading grades data..." but no data appears, there's a frontend issue</li>
        </ol>
        
        <h2>Expected Console Output:</h2>
        <ul>
            <li><strong>Loading grades data...</strong></li>
            <li><strong>Response status: 200</strong> (or other status code)</li>
            <li><strong>API response:</strong> (should show JSON with grades data)</li>
            <li><strong>Grades data loaded successfully:</strong> (should show array of grades)</li>
            <li><strong>renderGradesTable called:</strong> (should appear when section loads)</li>
            <li><strong>Current grades data:</strong> (should show array with grade objects)</li>
            <li><strong>Filtered grades data:</strong> (should show filtered results)</li>
        </ul>
        
        <h2>If You See:</h2>
        <div style="background-color: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
            <h3>❌ No console messages or API calls happening</h3>
            <p>This means the JavaScript isn't executing properly when you navigate to the Academic Grades section.</p>
        </div>
        
        <div style="background-color: #d1ecf1; padding: 10px; border-left: 4px solid #bee5eb;">
            <h3>✅ Console messages appearing but no grades data</h3>
            <p>The JavaScript is working but the API isn't returning data for the logged-in parent.</p>
        </div>
        
        <div style="background-color: #d4edda; padding: 10px; border-left: 4px solid #155724;">
            <h3>✅ Grades data loaded and table populated</h3>
            <p>The system is working correctly! Grades should appear in the Academic Grades section.</p>
        </div>
    </div>
    
    <script>
        // This script will monitor console activity
        console.log('Debug page loaded - monitoring console activity...');
        
        // Override console.log to capture all messages
        const originalLog = console.log;
        const logs = [];
        
        console.log = function(...args) {
            logs.push({
                timestamp: new Date().toISOString(),
                message: args.join(' '),
                type: 'log'
            });
            originalLog.apply(console, args);
        };
        
        // Override console.error to capture errors
        const originalError = console.error;
        console.error = function(...args) {
            logs.push({
                timestamp: new Date().toISOString(),
                message: args.join(' '),
                type: 'error'
            });
            originalError.apply(console, args);
        };
        
        // Display logs in real-time
        setInterval(() => {
            if (logs.length > 0) {
                const logsDiv = document.createElement('div');
                logsDiv.style.cssText = `
                    position: fixed;
                    top: 10px;
                    right: 10px;
                    width: 400px;
                    max-height: 300px;
                    overflow-y: auto;
                    background: white;
                    border: 1px solid #ccc;
                    padding: 10px;
                    font-family: monospace;
                    font-size: 12px;
                    z-index: 9999;
                `;
                
                logsDiv.innerHTML = '<h4>Console Activity:</h4>' + 
                    logs.slice(-10).reverse().map(log => 
                        `<div style="color: ${log.type === 'error' ? 'red' : 'green'};">
                            <small>[${log.timestamp}]</small> ${log.message}
                        </div>`
                    ).join('');
                
                document.body.appendChild(logsDiv);
            }
        }, 1000);
    </script>
</body>
</html>
