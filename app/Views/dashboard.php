<!DOCTYPE html>
<html>
<head>
    <title>5S Audit Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px; }
        .btn-danger { background: #e74c3c; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>5S Audit System</h1>
            <div>
                Welcome, <?= $username ?>!
                <a href="/logout" style="background: #e74c3c; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px; margin-left: 10px;">Logout</a>
            </div>
        </div>
        
        <div class="card">
            <h2>Audit Dashboard</h2>
            <p>Select an option below to continue:</p>
            <a href="/audit" class="btn">Start New Audit</a>
        </div>
    </div>
</body>
</html>