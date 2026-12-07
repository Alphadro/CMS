<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود | AFPedia CMS</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f6fb;color:#17243a;font-family:Tahoma,Arial,sans-serif;padding:20px}
        main{width:min(100%,420px);background:#fff;border:1px solid #e3e9f2;border-radius:16px;padding:32px;box-shadow:0 16px 48px rgba(24,42,70,.08)}
        h1{font-size:22px;margin:0 0 8px}.muted{color:#66758a;margin:0 0 26px;font-size:13px}
        form{display:grid;gap:14px}label{display:grid;gap:8px;font-size:13px;color:#344054}
        input[type=email],input[type=password]{width:100%;padding:12px;border:1px solid #cfd8e5;border-radius:8px;font:inherit}
        .remember{display:flex;align-items:center;gap:8px}.remember input{width:auto}
        button{border:0;border-radius:8px;padding:12px;background:#2457a6;color:white;font:inherit;cursor:pointer}
        .error{padding:11px;border-radius:8px;background:#fef3f2;color:#b42318;font-size:13px;margin-bottom:14px}
    </style>
</head>
<body>
<main>
    <h1>ورود به مدیریت AFPedia</h1>
    <p class="muted">برای ادامه، با حساب کاربری خود وارد شوید.</p>
    @if ($errors->any())
        <div class="error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label for="email">ایمیل
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </label>
        <label for="password">گذرواژه
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </label>
        <label class="remember"><input type="checkbox" name="remember" value="1"> مرا به خاطر بسپار</label>
        <button type="submit">ورود به سامانه</button>
    </form>
</main>
</body>
</html>
