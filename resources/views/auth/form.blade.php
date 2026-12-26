<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $register ? 'Đăng ký' : 'Đăng nhập' }} · JobTrack</title>
    <link rel="icon" href="{{ asset('jobtrack.png') }}">
    @vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body>
<svg class="waves" viewBox="0 0 1440 900" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M-40 310 C310 320 255 815 735 655 S1100 65 1480 235"></path>
<path d="M-40 322 C310 324 255 806 735 650 S1100 78 1480 243"></path>
<path d="M-40 334 C310 328 255 797 735 645 S1100 91 1480 251"></path>
<path d="M-40 346 C310 332 255 788 735 640 S1100 104 1480 259"></path>
<path d="M-40 358 C310 336 255 779 735 635 S1100 117 1480 267"></path>
<path d="M-40 370 C310 340 255 770 735 630 S1100 130 1480 275"></path>
<path d="M-40 382 C310 344 255 761 735 625 S1100 143 1480 283"></path>
<path d="M-40 394 C310 348 255 752 735 620 S1100 156 1480 291"></path>
<path d="M-40 406 C310 352 255 743 735 615 S1100 169 1480 299"></path>
<path d="M-40 418 C310 356 255 734 735 610 S1100 182 1480 307"></path>
<path d="M-40 430 C310 360 255 725 735 605 S1100 195 1480 315"></path>
<path d="M-40 442 C310 364 255 716 735 600 S1100 208 1480 323"></path>
<path d="M-40 454 C310 368 255 707 735 595 S1100 221 1480 331"></path>
<path d="M-40 466 C310 372 255 698 735 590 S1100 234 1480 339"></path>
<path d="M-40 478 C310 376 255 689 735 585 S1100 247 1480 347"></path>
<path d="M-40 490 C310 380 255 680 735 580 S1100 260 1480 355"></path>
<path d="M-40 502 C310 384 255 671 735 575 S1100 273 1480 363"></path>
<path d="M-40 514 C310 388 255 662 735 570 S1100 286 1480 371"></path>
<path d="M-40 526 C310 392 255 653 735 565 S1100 299 1480 379"></path>
<path d="M-40 538 C310 396 255 644 735 560 S1100 312 1480 387"></path>
<path d="M-40 550 C310 400 255 635 735 555 S1100 325 1480 395"></path>
<path d="M-40 562 C310 404 255 626 735 550 S1100 338 1480 403"></path>
<path d="M-40 574 C310 408 255 617 735 545 S1100 351 1480 411"></path>
<path d="M-40 586 C310 412 255 608 735 540 S1100 364 1480 419"></path>
<path d="M-40 598 C310 416 255 599 735 535 S1100 377 1480 427"></path>
<path d="M-40 610 C310 420 255 590 735 530 S1100 390 1480 435"></path>
<path d="M-40 622 C310 424 255 581 735 525 S1100 403 1480 443"></path>
<path d="M-40 634 C310 428 255 572 735 520 S1100 416 1480 451"></path>
<path d="M-40 646 C310 432 255 563 735 515 S1100 429 1480 459"></path>
<path d="M-40 658 C310 436 255 554 735 510 S1100 442 1480 467"></path>
<path d="M-40 670 C310 440 255 545 735 505 S1100 455 1480 475"></path>
<path d="M-40 682 C310 444 255 536 735 500 S1100 468 1480 483"></path>
<path d="M-40 694 C310 448 255 527 735 495 S1100 481 1480 491"></path>
<path d="M-40 706 C310 452 255 518 735 490 S1100 494 1480 499"></path>
</svg>
<main>
    <a class="brand" href="/"><span class="brand-mark" style="width:38px;height:38px;border-radius:10px;background:#faf9f4;border:1px solid var(--hair);padding:3px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0"><img src="{{ asset('jobtrack.png') }}" alt="" style="width:100%;height:100%;object-fit:contain;display:block"></span> JobTrack</a>
    <section aria-labelledby="heading">
        <h1 id="heading">{{ $register ? 'Tạo tài khoản' : 'Đăng nhập' }}</h1>
        <button id="google" type="button" @if(config('services.google.enabled')) data-url="{{ route('google.start') }}" @else aria-disabled="true" title="Google chưa được cấu hình" @endif><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.6 12.2c0-.8-.1-1.5-.2-2.2H12v4.2h5.9a5 5 0 0 1-2.2 3.3v2.8h3.6c2.1-1.9 3.3-4.7 3.3-8.1Z"></path><path fill="#34A853" d="M12 23c3 0 5.5-1 7.3-2.7l-3.6-2.8a6.6 6.6 0 0 1-10-3.4H2v2.8A11 11 0 0 0 12 23Z"></path><path fill="#FBBC05" d="M5.7 14.1a7 7 0 0 1 0-4.2V7.1H2a11 11 0 0 0 0 9.8Z"></path><path fill="#EA4335" d="M12 5.3c1.6 0 3 .6 4.2 1.7l3.2-3.1A11 11 0 0 0 2 7.1l3.7 2.8A6.6 6.6 0 0 1 12 5.3Z"></path></svg>Tiếp tục với Google</button>
        <p class="error" id="google-notice" role="status"></p>
        <div class="or">hoặc</div>
        <form method="post" action="{{ route($register ? 'register' : 'login') }}">
            @csrf
            <div class="field"><label for="email">Email</label></div>
            <div class="entry"><input required id="email" name="email" aria-describedby="email-error" @error('email') aria-invalid="true" @enderror type="email" autocomplete="email" placeholder="ban@example.com" maxlength="254" value="{{ old('email') }}"></div>
            <p class="error" id="email-error">{{ $errors->first('email') }}</p>
            <div class="field"><label for="password">Mật khẩu</label></div>
            <div class="entry">
                <input required id="password" name="password" aria-describedby="{{ $register ? 'policy password-error' : 'password-error' }}" @error('password') aria-invalid="true" @enderror type="password" autocomplete="{{ $register?'new-password':'current-password' }}" @if($register) minlength="8" maxlength="72" @endif>
                <button class="eye" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" aria-controls="password"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="3" x2="21" y2="21"></line></svg></button>
            </div>
            @if($register)
                <p class="help" id="policy">Tối thiểu 8 ký tự, tối đa 72 byte.</p>
            @endif
            <p class="error" id="password-error">{{ $errors->first('password') }}</p>
            @if($register)
                <div id="registration-details">
                    <div class="field"><label for="name">Họ và tên</label></div>
                    <input name="name" id="name" autocomplete="name" value="{{ old('name') }}" @error('name') aria-invalid="true" @enderror required maxlength="100">
                    <p class="error">{{ $errors->first('name') }}</p>
                    <div class="field"><label for="password_confirmation">Xác nhận mật khẩu</label></div>
                    <input name="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" @enderror required>
                    <p class="error">{{ $errors->first('password_confirmation') }}</p>
                </div>
            @else
                <div class="forgot"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></div>
            @endif
            <button class="cta">{{ $register?'Tạo tài khoản':'Đăng nhập' }}</button>
        </form>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p>{{ $register?'Đã có tài khoản?':'Chưa có tài khoản?' }} <a href="{{ route($register?'login':'register') }}">{{ $register?'Đăng nhập':'Đăng ký' }}</a></p>
    </section>
    <a id="preview-link" href="{{ route('home') }}">Về trang giới thiệu</a>
</main>
</body>
</html>
