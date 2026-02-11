<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Account Verified</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; text-align: center; padding: 50px; }
        .box { background: white; padding: 30px; max-width: 500px; margin: auto; border-radius: 8px; }
        h2 { color: #4CAF50; }
    </style>
    <script>
        setTimeout(function() {
            window.location.href = 'https://staging.gea-cme.com/doctor/login/';
        }, 2000);
    </script>
</head>
<body>
    <div class="box">
        <h2>🎉 Thank you for verifying your account!</h2>
        <p>Hi {{ $name }}, your account is now verified.</p>
        <p>You will be redirected to the login page shortly...</p>
    </div>
</body>
</html>
 