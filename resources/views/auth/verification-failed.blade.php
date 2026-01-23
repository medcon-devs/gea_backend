<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verification Failed</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; text-align: center; padding: 50px; }
        .box { background: white; padding: 30px; max-width: 500px; margin: auto; border-radius: 8px; }
        h2 { color: #E53935; }
        a.btn {
            background: #2196F3;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>⚠️ Something went wrong!</h2>
        <p>The verification link is invalid or has already been used.</p>
        {{-- <a href="{{ route('resend.verification') }}" class="btn">Send Another Verification Email</a> --}}
    </div>
</body>
<script>
    setTimeout(function() {
        window.location.href = 'https://staging.gea-cme.com/doctor/login/';
    }, 2000);
</script>
</html>
