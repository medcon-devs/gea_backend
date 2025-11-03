<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Newsletter Subscription</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f9f9f9; font-family: Arial, sans-serif;">

<table width="100%" bgcolor="#f9f9f9" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <table width="600" cellpadding="40" cellspacing="0" bgcolor="#ffffff" style="margin: 40px 0; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <tr>
                    <td align="center">
                        <h2 style="color: #2b3a67;">Newsletter Suscribed</h2>
                        <p style="color: #555; font-size: 16px;">
                            Hello <strong>{{ $name }}</strong>,
                        </p>
                        <p style="color: #555; font-size: 16px;">
                            Thank you for subscribing to our newsletter! 🎉  
                            You are now part of our community and will start receiving the latest updates, news, and exclusive content straight to your inbox.
                        </p>
                        <p style="font-size: 16px; color: #333;">
                            We’re excited to keep you informed and engaged with our latest events, courses, and announcements.
                        </p>
                        <p style="font-size: 14px; color: #999;">
                            Best Regards,<br>
                        <strong>The GEA-CME Team</strong>
                        </p>
                        <p style="color: #aaa; font-size: 12px; margin-top: 40px;">
                            &copy; {{ now()->year }} GEA-CME. All rights reserved.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>
