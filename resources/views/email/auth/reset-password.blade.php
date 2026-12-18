
<!DOCTYPE html>
<html>
<body style="background:#f1f5f9;padding:30px;font-family:Arial">

<div style="max-width:550px;margin:auto;background:white;padding:35px;border-radius:12px">

    <h1 style="color:#111827">MEET'S SHOP</h1>

    <hr>

    <h2>Hello {{ $user->name ?? 'Customer' }}!</h2>

    <p>We received a password reset request for your account.</p>

    <p>Click the button below to reset your password.</p>

    <a href="{{ $url }}"
       style="display:inline-block;background:#2563eb;color:white;
       padding:15px 25px;text-decoration:none;border-radius:8px">
       RESET PASSWORD
    </a>

    <p>If you didn't request this, ignore this email.</p>

    <hr>

    <p>Meet's Shop | Customer Support</p>

</div>

</body>
</html>
