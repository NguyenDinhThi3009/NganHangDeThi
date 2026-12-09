<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập - Ngân hàng đề thi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/giao-dien.css') }}?v={{ @filemtime(public_path('css/giao-dien.css')) }}">
</head>
<body>
    <div class="nen-dang-nhap">
        <div class="khung-dang-nhap">
            <div class="logo-lon">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.4 2.7 3 6 3s6-1.6 6-3v-4.5"/></svg>
            </div>
            <h1>Hệ thống ngân hàng đề thi</h1>
            <p class="phu-de">Đăng nhập để tiếp tục</p>
            <form method="POST" action="{{ route('dang-nhap') }}">
                @csrf
                <label for="email" style="margin-top:0;">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="ten@truong.edu.vn">
                @error('email') <div class="loi">{{ $message }}</div> @enderror

                <label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" required placeholder="••••••••">
                @error('password') <div class="loi">{{ $message }}</div> @enderror

                <button type="submit">Đăng nhập</button>
            </form>
            <div class="chan">Thẩm định &amp; sinh đề thi theo khung năng lực</div>
        </div>
    </div>
</body>
</html>
