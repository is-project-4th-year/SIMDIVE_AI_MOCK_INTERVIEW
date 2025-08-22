<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify Your Email</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { background: #fff; max-width: 500px; margin: 40px auto; padding: 32px; border-radius: 8px; box-shadow: 0 2px 8px #0001; }
        .code { font-size: 2rem; font-weight: bold; color: #2c5364; letter-spacing: 0.2em; margin: 24px 0; }
        .cta { display: block; margin: 32px 0 0 0; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Welcome to SimDive, {{ $user->name }}!</h2>
        <p>Thank you for registering. To activate your account, please enter the following verification code in the app:</p>
        <div class="code">{{ $user->email_verification_code }}</div>
        <p>If you did not create an account, you can ignore this email.</p>
        <div class="cta">
            <small>&copy; {{ date('Y') }} SimDive</small>
        </div>
    </div>
</body>
</html>
