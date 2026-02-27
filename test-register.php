<?php
// Simple test page for registration
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Registration</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f0f0f0; }
        .container { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .result { margin-top: 20px; padding: 10px; border-radius: 4px; display: none; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Test Registration</h2>
        <form id="testForm">
            <div class="form-group">
                <label>Full Name:</label>
                <input type="text" name="fullname" id="fullname" value="Test Student" required>
            </div>
            
            <div class="form-group">
                <label>Student ID:</label>
                <input type="text" name="student_id" id="student_id" value="T<?php echo rand(100,999); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Class:</label>
                <select name="class" id="class">
                    <option value="Form 1">Form 1</option>
                    <option value="Form 2">Form 2</option>
                    <option value="Form 3">Form 3</option>
                    <option value="Form 4">Form 4</option>
                    <option value="Form 5">Form 5</option>
                    <option value="Form 6">Form 6</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" id="password" value="Test1234" required>
            </div>
            
            <button type="submit">Test Registration</button>
        </form>
        
        <div id="result" class="result"></div>
    </div>
    
    <script>
    document.getElementById('testForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('fullname', document.getElementById('fullname').value);
        formData.append('student_id', document.getElementById('student_id').value);
        formData.append('class', document.getElementById('class').value);
        formData.append('password', document.getElementById('password').value);
        
        const resultDiv = document.getElementById('result');
        resultDiv.style.display = 'block';
        resultDiv.className = 'result';
        resultDiv.innerHTML = 'Processing...';
        
        fetch('api/register.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                resultDiv.className = 'result success';
                resultDiv.innerHTML = '✅ Success: ' + data.message;
            } else {
                resultDiv.className = 'result error';
                resultDiv.innerHTML = '❌ Error: ' + data.message;
            }
        })
        .catch(error => {
            resultDiv.className = 'result error';
            resultDiv.innerHTML = '❌ Connection Error: ' + error.message;
        });
    });
    </script>
</body>
</html>