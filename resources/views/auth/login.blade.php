<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Models\Setting::shopName() }} — Login</title>
    <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100dvh;overflow:hidden}
        body{font-family:Figtree,ui-sans-serif,system-ui,sans-serif;color:#FFF7E8}
        .dry-login-design2{position:relative;height:100dvh;overflow:hidden;background:#2B1607 url('{{ \App\Support\DryFruitPhotos::url('pista') }}') center/cover no-repeat}
        .dry-login-design2::before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(43,22,7,.55),rgba(43,22,7,.08) 45%,rgba(43,22,7,.62))}
        .login-card{position:absolute;left:80px;top:50%;transform:translateY(-50%);width:400px;max-width:calc(100vw - 32px);background:rgba(43,22,7,.92);border:1px solid #C9962E;border-radius:24px;padding:36px 38px;box-shadow:0 24px 60px rgba(0,0,0,.45)}
        .login-card h1{font-size:32px;font-weight:800;white-space:nowrap}
        .login-card .sub{margin-top:6px;font-size:12.5px;color:#E8C98A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .field{margin-top:20px}
        .field label{display:block;font-size:14px;font-weight:700;margin-bottom:7px}
        .field input{width:100%;height:48px;border-radius:12px;border:1px solid rgba(201,150,46,.65);background:rgba(255,247,232,.08);color:#FFF7E8;padding:0 14px;font-size:15px;outline:none}
        .field input:focus{border-color:#E8B84B;box-shadow:0 0 0 3px rgba(201,150,46,.3)}
        .field input::placeholder{color:rgba(255,247,232,.55)}
        .pass-wrap{position:relative}
        .pass-wrap button{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;color:#E8C98A;cursor:pointer;font-size:12px;font-weight:700;padding:6px}
        .error{margin-top:6px;font-size:13px;color:#FCA5A5}
        .row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;font-size:14px;white-space:nowrap}
        .row label{display:flex;align-items:center;gap:7px;font-weight:600;cursor:pointer}
        .row input{accent-color:#C9962E;width:16px;height:16px}
        .row a{color:#FFF7E8;text-decoration:none}
        .row a:hover{text-decoration:underline}
        .login-btn{margin-top:22px;width:100%;height:52px;border:0;border-radius:14px;background:linear-gradient(90deg,#C9962E,#E8B84B);color:#2B1607;font-size:17px;font-weight:800;cursor:pointer;white-space:nowrap}
        .login-btn:hover{filter:brightness(1.06)}
        .card-foot{margin-top:18px;text-align:center;font-size:13px;color:#E8C98A;white-space:nowrap}
        .home-icon{position:absolute;top:28px;right:32px;width:44px;height:44px;border-radius:50%;border:1px solid #C9962E;background:rgba(201,150,46,.16);color:#E8B84B;display:flex;align-items:center;justify-content:center;text-decoration:none}
        .home-icon:hover{background:#C9962E;color:#2B1607}
        .home-icon svg{width:21px;height:21px}
        .status{margin-top:14px;background:rgba(201,150,46,.18);border:1px solid rgba(201,150,46,.5);border-radius:10px;padding:9px 12px;font-size:13px}
        .brand{position:absolute;right:56px;top:50%;transform:translateY(-50%);text-align:right;max-width:760px}
        .brand .mark{margin-left:auto;width:64px;height:64px;border-radius:50%;background:#C9962E;border:3px solid #E8C98A;color:#2B1607;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;overflow:hidden}
        .brand .mark img{width:100%;height:100%;object-fit:cover}
        .brand h2{margin-top:14px;font-size:33px;font-weight:800;line-height:1.05;text-shadow:0 3px 14px rgba(0,0,0,.55);white-space:nowrap}
        .brand p{margin-top:8px;font-size:17px;color:#F3D9A4;white-space:nowrap;text-shadow:0 2px 8px rgba(0,0,0,.6)}
        .chips{margin-top:18px;display:flex;gap:10px;justify-content:flex-end;flex-wrap:nowrap}
        .chips span{background:rgba(43,22,7,.88);border:1px solid #C9962E;color:#F3D9A4;border-radius:999px;padding:7px 18px;font-size:14px;font-weight:700;white-space:nowrap}
        @media (max-width:1023px){.brand{display:none}.login-card{left:50%;transform:translate(-50%,-50%)}}
        @media (max-width:480px){.login-card{padding:28px 24px}.login-card h1{font-size:27px}}
    </style>
</head>
<body>
<div class="dry-login-design2">
    <div class="login-card">
        <a href="{{ route('home') }}" class="home-icon" title="Homepage" aria-label="Homepage">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
        </a>
        <h1>Welcome Back</h1>
        <p class="sub">{{ \App\Models\Setting::shopName() }}</p>

        @if (session('status'))
            <div class="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="pass-wrap">
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                    <button type="button" id="toggle-password" aria-label="Show password">Show</button>
                </div>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="row">
                <label for="remember_me"><input id="remember_me" type="checkbox" name="remember"> Remember me</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <button type="submit" class="login-btn">Login &rarr;</button>
        </form>

        <p class="card-foot">
            @if (\App\Models\Setting::get('shop_phone')){{ \App\Models\Setting::get('shop_phone') }} &bull; @endif Fresh &amp; Pure
        </p>
    </div>

    <div class="brand">
        <a href="{{ route('home') }}" style="text-decoration:none;color:inherit">
            <span class="mark">
                @if (\App\Models\Setting::logoUrl())
                    <img src="{{ \App\Models\Setting::logoUrl() }}" alt="">
                @else
                    {{ mb_substr(\App\Models\Setting::shopName(), 0, 1) }}
                @endif
            </span>
            <h2>{{ \App\Models\Setting::shopName() }}</h2>
            <p>{{ \App\Models\Setting::tagline() }}</p>
        </a>
        <div class="chips"><span>Kaju</span><span>Pista</span><span>Badam</span><span>Khajoor</span></div>
    </div>
</div>
<script>
    document.getElementById('toggle-password').addEventListener('click', function () {
        var input = document.getElementById('password');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.textContent = show ? 'Hide' : 'Show';
    });
</script>
</body>
</html>
