<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Email Verification - SimDive</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #2c3e50;">Email Verification - SimDive</h2>
        
        <p>Hello!</p>
        
        <p>Thank you for registering with SimDive. Please use the following 6-digit code to verify your email address:</p>
        
        <div style="background-color: #f8f9fa; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px;">
            <h1 style="font-size: 36px; margin: 0; color: #e67e22; letter-spacing: 5px;">{{ $code }}</h1>
        </div>
        
        <p>This code will expire in 15 minutes.</p>
        
        <p>If you didn't create an account with SimDive, please ignore this email.</p>
        
        <hr style="border: 1px solid #eee; margin: 20px 0;">
        
        <p style="color: #666; font-size: 14px;">
            Best regards,<br>
            The SimDive Team
        </p>
    </div>
</body>
</html>
