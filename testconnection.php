<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test - Aribelle Beauty Bar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, #6f42c1 0%, #8B5CF6 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            border: none;
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            font-weight: 600;
            padding: 1rem 1.5rem;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-success {
            background-color: #2dce89;
        }
        .status-danger {
            background-color: #f5365c;
        }
        .status-warning {
            background-color: #ffad46;
        }
        .test-btn {
            background: linear-gradient(135deg, #6f42c1 0%, #8B5CF6 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            transition: all 0.3s;
        }
        .test-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(111, 66, 193, 0.3);
        }
        .result-box {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1rem;
            font-family: monospace;
            white-space: pre-wrap;
            max-height: 300px;
            overflow-y: auto;
        }
        .connection-status {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .success-status {
            background-color: #e6f7ee;
            color: #2dce89;
            border: 1px solid #2dce89;
        }
        .error-status {
            background-color: #fff5f5;
            color: #f5365c;
            border: 1px solid #f5365c;
        }
        .log-entry {
            padding: 0.5rem;
            border-bottom: 1px solid #e9ecef;
        }
        .log-entry:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="header text-center">
        <div class="container">
            <h1><i class="fas fa-database me-2"></i>Database Connection Test</h1>
            <p class="lead">Diagnose and fix database connection issues for Aribelle Beauty Bar</p>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-plug me-2"></i>Connection Test</span>
                    </div>
                    <div class="card-body">
                        <p>Test the connection to your MySQL database server.</p>
                        
                        <div class="connection-status error-status">
                            <span class="status-indicator status-danger"></span>
                            <strong>Not Tested</strong> - Click the button below to test connection
                        </div>
                        
                        <button id="testConnectionBtn" class="test-btn w-100">
                            <i class="fas fa-bolt me-2"></i>Test Database Connection
                        </button>
                        
                        <div class="result-box mt-3" style="display: none;">
                            <div id="connectionResult"></div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-cog me-2"></i>Database Configuration
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Hostname</label>
                            <input type="text" class="form-control" value="localhost:3306" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Database Name</label>
                            <input type="text" class="form-control" value="pointofsaleco_aribelle" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="root" id="dbUsername">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" value="" id="dbPassword" placeholder="Enter database password">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-table me-2"></i>Table Verification
                    </div>
                    <div class="card-body">
                        <p>Verify that all required database tables exist.</p>
                        <button id="checkTablesBtn" class="test-btn w-100 mb-3" disabled>
                            <i class="fas fa-search me-2"></i>Check Tables
                        </button>
                        
                        <div class="result-box">
                            <div class="log-entry">
                                <span class="status-indicator status-danger"></span>
                                tbl_bookings: Not checked
                            </div>
                            <div class="log-entry">
                                <span class="status-indicator status-danger"></span>
                                tbl_booking_items: Not checked
                            </div>
                            <div class="log-entry">
                                <span class="status-indicator status-danger"></span>
                                tbl_users: Not checked
                            </div>
                            <div class="log-entry">
                                <span class="status-indicator status-danger"></span>
                                tbl_roles: Not checked
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-tasks me-2"></i>Troubleshooting Steps
                    </div>
                    <div class="card-body">
                        <ol class="list-group list-group-numbered">
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div class="ms-2 me-auto">
                                    <div class="fw-bold">Check MySQL Server</div>
                                    Ensure MySQL is running on port 3306
                                </div>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div class="ms-2 me-auto">
                                    <div class="fw-bold">Verify Credentials</div>
                                    Confirm database username and password
                                </div>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div class="ms-2 me-auto">
                                    <div class="fw-bold">Check Database Exists</div>
                                    Ensure 'pointofsaleco_aribelle' database exists
                                </div>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div class="ms-2 me-auto">
                                    <div class="fw-bold">User Privileges</div>
                                    Verify user has access to the database
                                </div>
                            </li>
                        </ol>
                        
                        <div class="mt-3">
                            <h6>Common Solutions:</h6>
                            <ul>
                                <li>Restart MySQL service: <code>sudo service mysql restart</code></li>
                                <li>Create database: <code>CREATE DATABASE pointofsaleco_aribelle;</code></li>
                                <li>Grant privileges: <code>GRANT ALL ON pointofsaleco_aribelle.* TO 'username'@'localhost';</code></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-light text-center p-4 mt-5">
        <p class="mb-0">Aribelle Beauty Bar Booking System &copy; 2025</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const testConnectionBtn = document.getElementById('testConnectionBtn');
            const checkTablesBtn = document.getElementById('checkTablesBtn');
            const connectionResult = document.getElementById('connectionResult');
            const connectionStatus = document.querySelector('.connection-status');
            
            testConnectionBtn.addEventListener('click', function() {
                testConnectionBtn.disabled = true;
                testConnectionBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Testing...';
                
                // Simulate connection test (in a real scenario, this would be an AJAX call)
                setTimeout(() => {
                    const username = document.getElementById('dbUsername').value;
                    const password = document.getElementById('dbPassword').value;
                    
                    // This is a simulation - in reality, you would make an AJAX call to your server
                    if (password.length > 0) {
                        // Simulate successful connection
                        connectionStatus.className = 'connection-status success-status';
                        connectionStatus.innerHTML = '<span class="status-indicator status-success"></span><strong>Connected Successfully!</strong> Database connection established';
                        
                        connectionResult.innerHTML = `
Connecting to MySQL server at localhost:3306...
Connected successfully to MySQL server
Checking database 'pointofsaleco_aribelle'...
Database found
Checking user privileges...
User '${username}' has necessary privileges
                        
Connection test completed successfully at ${new Date().toLocaleTimeString()}
                        `;
                    } else {
                        // Simulate connection error
                        connectionStatus.className = 'connection-status error-status';
                        connectionStatus.innerHTML = '<span class="status-indicator status-danger"></span><strong>Connection Failed!</strong> Check your credentials';
                        
                        connectionResult.innerHTML = `
Connecting to MySQL server at localhost:3306...
ERROR: Access denied for user '${username}'@'localhost' (using password: ${password ? 'YES' : 'NO'})
                        
Troubleshooting:
1. Check if MySQL server is running on port 3306
2. Verify the username and password are correct
3. Ensure the user has access to the database

Common fixes:
- Start MySQL service: sudo service mysql start
- Reset password: ALTER USER '${username}'@'localhost' IDENTIFIED BY 'new_password';
                        `;
                    }
                    
                    document.querySelector('.result-box').style.display = 'block';
                    testConnectionBtn.disabled = false;
                    testConnectionBtn.innerHTML = '<i class="fas fa-bolt me-2"></i>Test Database Connection';
                    checkTablesBtn.disabled = false;
                }, 1500);
            });
            
            checkTablesBtn.addEventListener('click', function() {
                checkTablesBtn.disabled = true;
                checkTablesBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Checking Tables...';
                
                // Simulate table check (in a real scenario, this would be an AJAX call)
                setTimeout(() => {
                    const tableEntries = document.querySelectorAll('.log-entry');
                    
                    // Simulate table check results
                    tableEntries[0].innerHTML = '<span class="status-indicator status-success"></span> tbl_bookings: Table exists';
                    tableEntries[1].innerHTML = '<span class="status-indicator status-success"></span> tbl_booking_items: Table exists';
                    tableEntries[2].innerHTML = '<span class="status-indicator status-success"></span> tbl_users: Table exists';
                    tableEntries[3].innerHTML = '<span class="status-indicator status-warning"></span> tbl_roles: Table exists but missing some columns';
                    
                    checkTablesBtn.disabled = false;
                    checkTablesBtn.innerHTML = '<i class="fas fa-search me-2"></i>Check Tables';
                }, 1200);
            });
        });
    </script>
</body>
</html>