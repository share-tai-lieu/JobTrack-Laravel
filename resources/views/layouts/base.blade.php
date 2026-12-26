<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#294edb">
    <title>@yield('title', 'Theo dõi ứng tuyển') · JobTrack</title>
    <link rel="icon" type="image/png" href="{{ asset('jobtrack.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip" href="#main">Đến nội dung chính</a>
    @yield('body')
</body>
</html>
