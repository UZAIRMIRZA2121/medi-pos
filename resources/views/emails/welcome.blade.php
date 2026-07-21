<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to MediPOS</title>
    <style>
        body {
            font-family: 'DM Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f4f8;
            color: #1a202c;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .email-container {
            max-width: 500px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        .header {
            padding: 40px 30px 20px;
            text-align: center;
            background-color: #ffffff;
        }
        .brand-icon {
            display: inline-block;
            background: linear-gradient(135deg, #3B82F6, #8B5CF6);
            width: 56px;
            height: 56px;
            border-radius: 10px;
            line-height: 56px;
            font-size: 28px;
            color: #ffffff;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: #1a202c;
        }
        .header h1 span {
            color: #60A5FA;
        }
        .content {
            padding: 20px 30px 40px;
            text-align: center;
        }
        .content h2 {
            margin-top: 0;
            font-size: 20px;
            font-weight: 600;
            color: #1a202c;
        }
        .content p {
            font-size: 15px;
            line-height: 1.6;
            color: #64748b;
            margin-bottom: 25px;
        }
        .button-wrapper {
            margin: 35px 0;
        }
        .btn {
            display: inline-block;
            background-color: #0066cc;
            color: #ffffff;
            text-decoration: none;
            padding: 12px 32px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            width: 200px;
        }
        .features {
            background-color: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
            border: 1px solid #f1f5f9;
        }
        .feature-item {
            margin-bottom: 10px;
            color: #64748b;
            font-size: 14px;
        }
        .feature-item strong {
            color: #1a202c;
        }
        .footer {
            padding: 20px 30px;
            text-align: center;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .footer p {
            margin: 0;
            font-size: 13px;
            color: #94a3b8;
        }
        .footer a {
            color: #0066cc;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="email-container">
    
    <div class="header">
        <div class="brand-icon">M</div>
        <h1>Medi<span>POS</span></h1>
    </div>

    <div class="content">
        <h2>Welcome to the Future of Medical Retail, {{ $user->name ?? 'Pharmacist' }}!</h2>
        
        <p>Thank you for joining MediPOS. We're thrilled to have you on board. You've just taken the first step towards transforming how you manage your pharmacy, saving time and maximizing your profits.</p>
        
        <div class="features">
            <div class="feature-item"><strong>📦 Smart Inventory:</strong> Never lose track of your stock or expiry dates again.</div>
            <div class="feature-item"><strong>⚡ Lightning POS:</strong> Process transactions faster than ever before.</div>
            <div class="feature-item"><strong>📊 Real-time Analytics:</strong> Get insights into your best-selling items and daily profits.</div>
        </div>
        
        <p>To get started, simply log in to your dashboard and complete your store setup. It only takes a few minutes to import your inventory.</p>
        
        <div class="button-wrapper">
            <a href="{{ route('login') }}" class="btn" style="color: #ffffff !important;">Go to Dashboard</a>
        </div>
        
        <p>If you have any questions or need a demo, our 24/7 support team is always here for you. Just reply to this email or reach us on WhatsApp!</p>
        
        <p style="margin-bottom:0;">Best regards,<br><strong style="color:#f8fafc;">The MediPOS Team</strong></p>
    </div>

    <div class="footer">
        <p>&copy; {{ date('Y') }} MediPOS. All rights reserved.</p>
        <p style="margin-top:8px;">
            <a href="mailto:mutechstudio1@gmail.com">mutechstudio1@gmail.com</a> | 
            <a href="https://wa.me/923086452242">+92 308 645 2242</a>
        </p>
    </div>

</div>

</body>
</html>
