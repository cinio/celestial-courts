<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Celestial Courts</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f3f4f6; color: #111827; }
        main { max-width: 420px; margin: 0 auto; padding: 24px 16px; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px; }
        .test { background: #fef3c7; color: #92400e; border-radius: 10px; padding: 10px 12px; font-size: 14px; margin-bottom: 16px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: 14px; margin: 0; }
        .amount { font-size: 32px; font-weight: 700; margin: 16px 0; }
        .button { display: block; width: 100%; text-align: center; text-decoration: none; font-weight: 600; font-size: 16px; padding: 14px; border-radius: 12px; margin-top: 10px; }
        .primary { background: #2563eb; color: #fff; }
        .secondary { background: #fff; color: #111827; border: 1px solid #d1d5db; }
        .danger { background: #fff; color: #b91c1c; border: 1px solid #fecaca; }
        .center { text-align: center; }
    </style>
</head>
<body><main>@yield('content')</main></body>
</html>
