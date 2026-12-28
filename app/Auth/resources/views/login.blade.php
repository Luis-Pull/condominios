<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Iniciar sesión · {{ $tenant }}</title>
    {{-- The styles are here so the page asks nothing of another file or of another site. --}}
    <style>
        :root { color-scheme: light dark; --text: #1b1b18; --muted: #5c5b57; --page: #f4f4f1; --card: #fff; --line: #8a8984; --accent: #1d4ed8; --on-accent: #fff; --error: #b42318; }
        @media (prefers-color-scheme: dark) {
            :root { --text: #ededec; --muted: #a8a7a2; --page: #121211; --card: #1c1c1a; --line: #7a7974; --accent: #93b4ff; --on-accent: #10182b; --error: #ff9b8f; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: var(--page); color: var(--text); font: 1rem/1.5 system-ui, sans-serif; }
        main { width: 100%; max-width: 24rem; padding: 2rem; background: var(--card); border-radius: .75rem; overflow-wrap: anywhere; }
        h1 { margin: 0; font-size: 1.5rem; line-height: 1.25; }
        p { margin: .25rem 0 1.5rem; color: var(--muted); }
        label { display: block; margin-bottom: .25rem; font-weight: 600; }
        input { width: 100%; margin-bottom: 1rem; padding: .625rem .75rem; border: 1px solid var(--line); border-radius: .5rem; background: transparent; color: inherit; font: inherit; }
        button { width: 100%; padding: .75rem; border: 0; border-radius: .5rem; background: var(--accent); color: var(--on-accent); font: inherit; font-weight: 600; cursor: pointer; }
        :focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        .error { margin: 0 0 1rem; color: var(--error); font-weight: 600; }
    </style>
</head>
<body>
    <main>
        @if ($user)
            <h1>Ya iniciaste sesión</h1>
            <p>Entraste a {{ $tenant }} como {{ $user->email }}. Vuelve al portal para continuar.</p>

            <form method="POST" action="{{ route('tenants.logout', ['tenant' => tenant('id')]) }}">
                @csrf
                <button type="submit">Cerrar sesión</button>
            </form>
        @else
            <h1>Iniciar sesión</h1>
            <p>{{ $tenant }}</p>

            <form method="POST" action="{{ route('tenants.login.store', ['tenant' => tenant('id')]) }}">
                @csrf

                @if ($errors->any())
                    <p class="error" id="login-error" role="alert">{{ $errors->first() }}</p>
                @endif

                <label for="email">Correo</label>
                <input id="email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="username" autocapitalize="none" required autofocus @if ($errors->any()) aria-describedby="login-error" @endif>

                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <button type="submit">Entrar</button>
            </form>
        @endif
    </main>
</body>
</html>
