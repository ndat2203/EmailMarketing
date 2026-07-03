<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $campaign->subject ?? $campaign->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .wrapper { max-width: 600px; margin: 30px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { background: #2563eb; padding: 24px 32px; color: #fff; }
        .header h1 { margin: 0; font-size: 20px; }
        .body { padding: 32px; color: #333; line-height: 1.6; }
        .footer { background: #f4f4f4; padding: 16px 32px; font-size: 12px; color: #888; text-align: center; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>{{ $campaign->subject ?? $campaign->name }}</h1>
        </div>
        <div class="body">
            {!! nl2br(e($campaign->content)) !!}
        </div>
        <div class="footer">
            Bạn nhận email này vì đã đăng ký nhận thông tin từ chúng tôi.
        </div>
    </div>
</body>
</html>
