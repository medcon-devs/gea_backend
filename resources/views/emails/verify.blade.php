<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify Your Account</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; padding: 20px; }
        .container { background: #ffffff; padding: 20px; max-width: 600px; margin: auto; border-radius: 8px; }
        .header { text-align: center; }
        .header img { max-width: 150px; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            font-weight: bold;
            border-radius: 6px;
        }
        .footer { font-size: 12px; text-align: center; color: #888; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Welcome, {{ $name }}!</h2>
        </div>
        <p>Thank you for registering. Please click the button below to verify your account:</p>

        <p style="text-align: center;">
            <a href="{{ $url }}" class="btn">Verify My Account</a>
        </p>

        <p>If you didn't create this account, please ignore this email.</p>
        <div class="footer">
            &copy; {{ date('Y') }} GEA-CME. All rights reserved.
        </div>
    </div>
</body>
</html>
