<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reset Your Password</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f9f9f9; font-family: Arial, sans-serif;">

<table width="100%" bgcolor="#f9f9f9" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <table width="600" cellpadding="40" cellspacing="0" bgcolor="#ffffff" style="margin: 40px 0; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <tr>
                    <td align="center">
                        <h2 style="color: #2b3a67;">Reset Your Password</h2>
                        <p style="color: #555; font-size: 16px;">
                            Hello <strong>{{ $name }}</strong>,
                        </p>
                        <p style="color: #555; font-size: 16px;">
                            You recently requested to reset your password for your GEA account. Click the button below to reset it.
                        </p>
                        <p>
                            <a href="{{ $url }}" 
                               style="background-color:#2b3a67;color:#fff;padding:12px 20px;
                                      border-radius:4px;text-decoration:none;font-weight:bold;">
                                Reset Password
                            </a>
                        </p>
                        {{-- <p> --}}
                            {{-- <a href="https://www.gea-cme.com/reset" 
                               style="background-color:#2b3a67;color:#fff;padding:12px 20px;
                                      border-radius:4px;text-decoration:none;font-weight:bold;">
                                Reset Password
                            </a> --}}
                        {{-- </p> --}}
                        
                        {{-- <strong>{{ $url }}</strong> --}}
                        <p style="color: #888; font-size: 14px;">
                            If you didn’t request a password reset, you can safely ignore this email.
                        </p>
                        <p style="color: #aaa; font-size: 12px; margin-top: 40px;">
                            &copy; {{ now()->year }} GEA CME. All rights reserved.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>
