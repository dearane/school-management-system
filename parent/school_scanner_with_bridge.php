<?php
// School Scanner with Arduino Bridge Integration
session_start();
require_once '../backend/config/database.php';

// Check if user is logged in as teacher
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get current teacher info
$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];

// Get students with RFID cards
$students_query = "SELECT s.student_id, s.first_name, s.last_name, s.rfid_uid, 
                         gl.grade_name, sec.section_name
                  FROM students s
                  LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                  LEFT JOIN sections sec ON s.section_id = sec.section_id
                  WHERE s.teacher_id = :teacher_id AND s.is_active = 1
                  ORDER BY s.last_name, s.first_name";
$students_stmt = $db->prepare($students_query);
$students_stmt->bindParam(':teacher_id', $teacher_id);
$students_stmt->execute();
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School RFID Scanner with Bridge</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .scanner-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .scanner-display {
            background: #2c3e50;
            color: #00ff00;
            padding: 20px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            text-align: center;
            margin-bottom: 20px;
            min-height: 120px;
            border: 2px solid #34495e;
        }
        .scanner-status {
            font-size: 18px;
            margin-bottom: 10px;
        }
        .scan-result {
            font-size: 24px;
            font-weight: bold;
        }
        .bridge-status {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: center;
        }
        .bridge-connected {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .bridge-disconnected {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .test-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .test-btn {
            padding: 15px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .test-btn:hover {
            transform: translateY(-2px);
        }
        .btn-darel {
            background: #3498db;
            color: white;
        }
        .btn-jay {
            background: #27ae60;
            color: white;
        }
        .btn-bridge {
            background: #9b59b6;
            color: white;
        }
        .btn-clear {
            background: #e74c3c;
            color: white;
        }
        .students-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .students-table th,
        .students-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .students-table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        .rfid-uid {
            font-family: monospace;
            background: #f0f0f0;
            padding: 4px 8px;
            border-radius: 3px;
        }
        .status-success {
            color: #27ae60;
            font-weight: bold;
        }
        .status-error {
            color: #e74c3c;
            font-weight: bold;
        }
        .status-warning {
            color: #f39c12;
            font-weight: bold;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .header p {
            color: #7f8c8d;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #3498db;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .instructions {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .instructions h4 {
            margin-top: 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="scanner-container">
        <a href="teacher.php" class="back-link">← Back to Teacher Portal</a>
        
        <div class="header">
            <h1>🎯 School RFID Scanner with Arduino Bridge</h1>
            <p>Teacher: <?php echo htmlspecialchars($teacher_name); ?></p>
        </div>

        <div class="bridge-status" id="bridgeStatus">
            <strong>🔗 Bridge Status:</strong> <span id="bridgeConnection">Checking...</span>
        </div>

        <div class="scanner-display">
            <div class="scanner-status" id="scannerStatus">
                Ready to scan...
            </div>
            <div class="scan-result" id="scanResult">
                Waiting for Arduino bridge or test scan
            </div>
        </div>

        <div class="test-buttons">
            <button class="test-btn btn-darel" onclick="testScan('3110AB7B')">
                Test Darel's Card (3110AB7B)
            </button>
            <button class="test-btn btn-jay" onclick="testScan('C195F803')">
                Test Jay's Card (C195F803)
            </button>
            <button class="test-btn btn-bridge" onclick="checkBridge()">
                Check Arduino Bridge
            </button>
            <button class="test-btn btn-clear" onclick="clearScanner()">
                Clear Scanner
            </button>
        </div>

        <div class="instructions">
            <h4>📋 How This Works:</h4>
            <ol>
                <li><strong>Arduino Bridge:</strong> Your Node.js bridge on port 3000 reads Arduino scans</li>
                <li><strong>Web Scanner:</strong> This page connects to the bridge and shows results</li>
                <li><strong>Real Scans:</strong> Scan RFID cards with Arduino - results appear here automatically</li>
                <li><strong>Test Scans:</strong> Use test buttons to verify the system works</li>
            </ol>
            <p><strong>Make sure:</strong> Node.js bridge is running (`node arduino-bridge-working.js`)</p>
        </div>

        <h3>👥 Your Students with RFID Cards</h3>
        <table class="students-table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Grade & Section</th>
                    <th>RFID UID</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                <tr>
                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                    <td><?php echo htmlspecialchars(($student['grade_name'] ?? 'N/A') . ' - ' . ($student['section_name'] ?? 'N/A')); ?></td>
                    <td>
                        <?php if ($student['rfid_uid']): ?>
                            <span class="rfid-uid"><?php echo htmlspecialchars($student['rfid_uid']); ?></span>
                        <?php else: ?>
                            <span style="color: #999;">No RFID</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($student['rfid_uid']): ?>
                            <span class="status-success">✓ Active</span>
                        <?php else: ?>
                            <span style="color: #999;">No Card</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        let bridgeConnected = false;
        let scanCount = 0;
        
        function checkBridge() {
            const statusDiv = document.getElementById('bridgeConnection');
            const bridgeStatusDiv = document.getElementById('bridgeStatus');
            
            fetch('http://localhost:3000/api/latest-scan')
                .then(response => response.json())
                .then(data => {
                    bridgeConnected = true;
                    statusDiv.innerHTML = '✅ Connected';
                    bridgeStatusDiv.className = 'bridge-status bridge-connected';
                    document.getElementById('scannerStatus').innerHTML = '🎯 Bridge Connected - Ready for Arduino scans';
                    document.getElementById('scanResult').innerHTML = 'Scan RFID cards with Arduino...';
                })
                .catch(error => {
                    bridgeConnected = false;
                    statusDiv.innerHTML = '❌ Disconnected';
                    bridgeStatusDiv.className = 'bridge-status bridge-disconnected';
                    document.getElementById('scannerStatus').innerHTML = '⚠️ Bridge Not Connected';
                    document.getElementById('scanResult').innerHTML = 'Start Node.js bridge: node arduino-bridge-working.js';
                });
        }
        
        function testScan(rfid_uid) {
            const statusDiv = document.getElementById('scannerStatus');
            const resultDiv = document.getElementById('scanResult');
            
            statusDiv.innerHTML = '🔄 Testing...';
            resultDiv.innerHTML = 'Testing card: ' + rfid_uid;
            
            // Call your working API directly
            fetch('working_rfid_api_final.php?action=verify_rfid&rfid_uid=' + rfid_uid)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        statusDiv.innerHTML = '✅ SUCCESS';
                        resultDiv.innerHTML = 'Student: ' + data.student_name + '<br>RFID: ' + data.rfid_uid + '<br>Time: ' + new Date().toLocaleTimeString();
                        resultDiv.className = 'scan-result status-success';
                    } else {
                        statusDiv.innerHTML = '❌ ERROR';
                        resultDiv.innerHTML = 'Message: ' + data.message + '<br>RFID: ' + rfid_uid;
                        resultDiv.className = 'scan-result status-error';
                    }
                })
                .catch(error => {
                    statusDiv.innerHTML = '⚠️ CONNECTION ERROR';
                    resultDiv.innerHTML = 'Failed to connect to school system';
                    resultDiv.className = 'scan-result status-warning';
                    console.error('Error:', error);
                });
        }
        
        function clearScanner() {
            const statusDiv = document.getElementById('scannerStatus');
            const resultDiv = document.getElementById('scanResult');
            
            statusDiv.innerHTML = 'Ready to scan...';
            resultDiv.innerHTML = 'Waiting for Arduino bridge or test scan';
            resultDiv.className = 'scan-result';
        }
        
        function checkBridgeForScans() {
            if (!bridgeConnected) return;
            
            fetch('http://localhost:3000/api/latest-scan')
                .then(response => response.json())
                .then(data => {
                    if (data.rfid) {
                        // Got a real scan from Arduino bridge
                        const statusDiv = document.getElementById('scannerStatus');
                        const resultDiv = document.getElementById('scanResult');
                        
                        statusDiv.innerHTML = '🎯 ARDUINO SCAN DETECTED';
                        resultDiv.innerHTML = 'RFID: ' + data.rfid + '<br>Time: ' + new Date(data.timestamp).toLocaleTimeString() + '<br>Verifying...';
                        
                        // Now verify with school system
                        fetch('working_rfid_api_final.php?action=verify_rfid&rfid_uid=' + data.rfid)
                            .then(response => response.json())
                            .then(verifyData => {
                                if (verifyData.success) {
                                    statusDiv.innerHTML = '✅ ARDUINO SCAN SUCCESS';
                                    resultDiv.innerHTML = 'Student: ' + verifyData.student_name + '<br>RFID: ' + verifyData.rfid_uid + '<br>Time: ' + new Date().toLocaleTimeString();
                                    resultDiv.className = 'scan-result status-success';
                                } else {
                                    statusDiv.innerHTML = '❌ ARDUINO SCAN ERROR';
                                    resultDiv.innerHTML = 'RFID: ' + data.rfid + '<br>Message: ' + verifyData.message + '<br>Time: ' + new Date().toLocaleTimeString();
                                    resultDiv.className = 'scan-result status-error';
                                }
                            });
                    }
                })
                .catch(error => {
                    // Bridge disconnected
                    if (bridgeConnected) {
                        bridgeConnected = false;
                        checkBridge(); // Recheck bridge status
                    }
                });
        }
        
        // Check bridge status every 2 seconds
        setInterval(checkBridge, 2000);
        
        // Check for Arduino scans every 1 second (only if bridge is connected)
        setInterval(checkBridgeForScans, 1000);
        
        // Initial check
        checkBridge();
    </script>
</body>
</html>
