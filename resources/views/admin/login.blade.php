<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Acceso administrativo | EJEGO</title>



    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">



    <style>

        :root {

            --navy-900: #0a1a57;

            --blue-600: #1e4fe0;

            --blue-500: #3b66f5;

            --blue-100: #e4ecff;

            --yellow: #ffcb05;

            --red: #e23b4e;

            --red-100: #ffe1e5;

            --red-700: #b3122f;

            --bg: #f3f6fd;

            --ink: #0e1a4a;

            --muted: #62709b;

            --line: #d9e1f5;

        }



        * { box-sizing: border-box; }



        body {

            margin: 0;

            min-height: 100vh;

            background: var(--bg);

            color: var(--ink);

            font-family: 'DM Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;

            line-height: 1.5;

        }



        h1, h2 {

            font-family: 'Bricolage Grotesque', 'DM Sans', system-ui, sans-serif;

            letter-spacing: -0.02em;

            margin: 0;

        }



        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }



        /* Franja de chiva que recorre el borde superior */

        body::before {

            content: ''; position: fixed; inset: 0 0 auto 0; height: 4px; z-index: 60;

            background: linear-gradient(90deg, var(--yellow), var(--blue-600), var(--red), var(--yellow));

            background-size: 300% 100%;

            animation: stripe 9s linear infinite;

        }

        @keyframes stripe { to { background-position: 300% 0; } }



        .shell { display: grid; grid-template-columns: 1.1fr 1fr; min-height: 100vh; }



        /* ── Panel de marca ── */

        .brand-panel {

            position: relative; overflow: hidden; color: #fff;

            background: linear-gradient(125deg, #0a1a57 0%, #1634a8 45%, #2f5bf0 100%);

            background-size: 220% 220%;

            animation: drift 16s ease-in-out infinite alternate;

            padding: clamp(28px, 5vw, 64px);

            padding-bottom: 120px;

            display: flex; flex-direction: column; justify-content: space-between; gap: 40px;

        }

        @keyframes drift { to { background-position: 100% 100%; } }



        .brand-bg { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }

        .brand-panel > *:not(.brand-bg):not(.blob):not(.road):not(.car) { position: relative; }



        .blob { position: absolute; border-radius: 50%; filter: blur(44px); pointer-events: none; }

        .blob.b1 { width: 260px; height: 260px; right: -60px; top: -80px; background: var(--yellow); opacity: .32; animation: floaty 9s ease-in-out infinite alternate; }

        .blob.b2 { width: 210px; height: 210px; left: 30%; bottom: -100px; background: var(--red); opacity: .35; animation: floaty 11s ease-in-out infinite alternate-reverse; }

        @keyframes floaty { to { transform: translate(-30px, 24px) scale(1.15); } }



        .brand { display: flex; align-items: center; gap: 12px; }

        .brand-mark {
            width: clamp(150px, 19vw, 220px);
            height: 116px;
            flex: 0 0 auto;
            padding: 8px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            overflow: hidden;
            background: rgba(2, 9, 20, .78);
            border: 1px solid rgba(255, 203, 5, .55);
            box-shadow: 0 12px 30px rgba(0, 0, 0, .28), 0 0 24px rgba(255, 203, 5, .16);
            animation: logoEntrance .9s cubic-bezier(.2,.7,.2,1) both,
                       logoFloat 4.5s ease-in-out 1s infinite;
        }
        .brand-mark img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 5px 10px rgba(0,0,0,.35));
        }
        .brand-copy { min-width: 0; }
        @keyframes logoEntrance {
            from { opacity: 0; transform: translateY(14px) scale(.92); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes logoFloat {
            0%, 100% { translate: 0 0; }
            50% { translate: 0 -5px; }
        } }

        .brand-name { font-family: 'Bricolage Grotesque', sans-serif; font-weight: 800; font-size: 22px; line-height: 1.05; }

        .brand-sub { font-size: 13px; color: #b8c4ee; }



        .pitch h2 {

            font-size: clamp(32px, 4vw, 56px); font-weight: 800; line-height: 1.03; max-width: 16ch;

            animation: rise .8s .15s cubic-bezier(.2,.7,.2,1) both;

        }

        .pitch h2 em { font-style: normal; color: var(--yellow); }

        .pitch p {

            margin: 16px 0 0; max-width: 42ch; color: #cbd6fa; font-size: 17px;

            animation: rise .8s .3s cubic-bezier(.2,.7,.2,1) both;

        }



        .road {

            position: absolute; left: 0; right: 0; bottom: 34px; height: 3px;

            background-image: linear-gradient(90deg, rgba(255,255,255,.55) 50%, transparent 50%);

            background-size: 28px 3px;

            animation: road 1s linear infinite;

        }

        @keyframes road { to { background-position: -28px 0; } }

        .car { position: absolute; bottom: 36px; left: -90px; width: 82px; animation: drive 9s linear infinite; }

        @keyframes drive { from { left: -90px; } to { left: 100%; } }

        .wheel { transform-box: fill-box; transform-origin: center; animation: spin .6s linear infinite; }

        @keyframes spin { to { transform: rotate(360deg); } }



        /* ── Formulario ── */

        .form-panel {

            display: grid; place-items: center; padding: 40px 24px;

            background:

                radial-gradient(60% 40% at 100% 0%, rgba(59,102,245,.10), transparent 70%),

                radial-gradient(50% 40% at 0% 100%, rgba(255,203,5,.14), transparent 70%),

                var(--bg);

        }

        .form-card {

            width: min(440px, 100%);

            background: #fff; border-radius: 24px; padding: clamp(26px, 4vw, 38px);

            box-shadow: 0 1px 2px rgba(10,26,87,.05), 0 24px 60px -18px rgba(10,26,87,.28);

            animation: rise .7s .05s cubic-bezier(.2,.7,.2,1) both;

        }

        @keyframes rise { from { opacity: 0; transform: translateY(18px); } }



        .form-card h1 { font-size: 30px; font-weight: 800; line-height: 1.1; }

        .form-card h1::after {

            content: ''; display: block; width: 64px; height: 5px; border-radius: 9px; margin-top: 12px;

            background: linear-gradient(90deg, var(--yellow) 0 33%, var(--blue-600) 33% 66%, var(--red) 66%);

            transform-origin: left; animation: grow-x .8s .4s cubic-bezier(.2,.7,.2,1) both;

        }

        @keyframes grow-x { from { transform: scaleX(0); } }

        .lead { margin: 14px 0 0; color: var(--muted); }



        .field { margin-top: 20px; }

        .field label { display: block; font-weight: 700; font-size: 14px; margin-bottom: 8px; }

        .control { position: relative; }

        .control .lead-icon {

            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);

            width: 20px; height: 20px; color: var(--muted); pointer-events: none; transition: color .15s;

        }

        .control input {

            width: 100%; padding: 14px 14px 14px 46px;

            border: 1.5px solid var(--line); border-radius: 12px;

            background: #f8faff; color: var(--ink); font: inherit;

            transition: border-color .15s, *background* .15s, box-shadow .15s;

        }

        .control input::placeholder { color: #9aa7cc; }

        .control input:hover { border-color: #b9c6ec; }

        .control input:focus {

            outline: none; background: #fff; border-color: var(--blue-600);

            box-shadow: 0 0 0 4px rgba(30,79,224,.14);

        }

        .control:focus-within .lead-icon { color: var(--blue-600); }

        .control input.invalid { border-color: var(--red); background: #fff8f9; }

        .control input.invalid:focus { box-shadow: 0 0 0 4px rgba(226,59,78,.16); }



        .toggle {

            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);

            width: 38px; height: 38px; border: 0; border-radius: 10px; background: transparent;

            color: var(--muted); cursor: pointer; display: grid; place-items: center;

            transition: *background* .15s, color .15s;

        }

        .toggle:hover { background: var(--blue-100); color: var(--blue-600); }

        .toggle svg { width: 20px; height: 20px; }

        .control input.has-toggle { padding-right: 52px; }



        .error {

            display: flex; gap: 10px; align-items: flex-start;

            margin-top: 18px; padding: 12px 14px; border-radius: 12px;

            background: var(--red-100); color: var(--red-700); font-size: 14px; font-weight: 500;

            animation: shake .5s cubic-bezier(.36,.07,.19,.97) both;

        }

        .error svg { width: 20px; height: 20px; flex: none; margin-top: 1px; }

        @keyframes shake {

            10%, 90% { transform: translateX(-1px); }

            20%, 80% { transform: translateX(3px); }

            30%, 50%, 70% { transform: translateX(-5px); }

            40%, 60% { transform: translateX(5px); }

        }



        .submit {

            position: relative; overflow: hidden;

            width: 100%; margin-top: 26px; padding: 15px 20px;

            border: 0; border-radius: 12px; cursor: pointer;

            background: var(--yellow); color: var(--navy-900);

            font: inherit; font-weight: 800; font-size: 16px;

            box-shadow: 0 10px 22px -10px rgba(10,26,87,.6);

            display: flex; align-items: center; justify-content: center; gap: 10px;

            transition: transform .15s, box-shadow .15s;

        }

        .submit::after {

            content: ''; position: absolute; inset: 0;

            background: linear-gradient(110deg, transparent 30%, rgba(255,255,255,.55) 50%, transparent 70%);

            transform: translateX(-120%);

            animation: sweep 3.4s 1s ease-in-out infinite;

        }

        @keyframes sweep { 0% { transform: translateX(-120%); } 35%, 100% { transform: translateX(120%); } }

        .submit:hover { transform: translateY(-2px); box-shadow: 0 14px 26px -10px rgba(10,26,87,.65); }

        .submit:active { transform: scale(.98); }

        .submit[disabled] { cursor: progress; opacity: .85; transform: none; }

        .submit .spinner {

            display: none; width: 18px; height: 18px; border-radius: 50%;

            border: 2.5px solid rgba(10,26,87,.25); border-top-color: var(--navy-900);

            animation: spin 0.7s linear infinite;

        }

        .submit.loading .spinner { display: block; }

        .submit.loading::after { display: none; }



        .foot { margin: 22px 0 0; text-align: center; font-size: 13px; color: var(--muted); }



        /* ── Móvil ── */

        @media (max-width: 900px) {

            .shell { display: block; }

            .brand-panel { padding: 24px 22px 92px; gap: 20px; }
            .brand-mark { width: 150px; height: 88px; }
            .brand { gap: 14px; }

            .pitch p { display: none; }

            .pitch h2 { font-size: 28px; max-width: 20ch; }

            .form-panel { padding: 0 16px 32px; }

            .form-card { margin-top: -44px; position: relative; z-index: 2; }

            .car { width: 66px; }

        }



        @media (prefers-reduced-motion: reduce) {

            *, *::before, *::after { animation: none !important; transition: none !important; }

            .car { left: 12%; }
            .brand-mark { translate: none !important; }

        }

    </style>

</head>

<body>



<div class="shell">



    {{-- PANEL DE MARCA --}}

    <aside class="brand-panel" aria-hidden="true">

        <svg class="brand-bg" viewBox="0 0 800 800" preserveAspectRatio="xMaxYMin slice">

            <g fill="none" stroke="#ffffff" stroke-opacity=".07" stroke-width="1.5">

                <ellipse cx="640" cy="150" rx="50" ry="34"/><ellipse cx="640" cy="150" rx="100" ry="68"/>

                <ellipse cx="640" cy="150" rx="150" ry="102"/><ellipse cx="640" cy="150" rx="200" ry="136"/>

                <ellipse cx="640" cy="150" rx="250" ry="170"/><ellipse cx="640" cy="150" rx="300" ry="204"/>

                <ellipse cx="640" cy="150" rx="350" ry="238"/><ellipse cx="640" cy="150" rx="400" ry="272"/>

                <ellipse cx="160" cy="680" rx="50" ry="32"/><ellipse cx="160" cy="680" rx="105" ry="68"/>

                <ellipse cx="160" cy="680" rx="160" ry="104"/><ellipse cx="160" cy="680" rx="215" ry="140"/>

            </g>

        </svg>

        <span class="blob b1"></span>

        <span class="blob b2"></span>



        <div class="brand">

            <span class="brand-mark">
                <img src="{{ asset('images/logodrive.png') }}" alt="Logo oficial de EJEGO">
            </span>
            <div class="brand-copy">
                <div class="brand-name">EJEGO</div>
                <div class="brand-sub">Panel de administración</div>
            </div>

        </div>



        <div class="pitch">

            <h2>Cada viaje seguro empieza con un <em>conductor verificado</em></h2>

            <p>Revisa los documentos de cada solicitud y decide con toda la información a la mano.</p>

        </div>



        <span class="road"></span>

        <svg class="car" viewBox="0 0 74 34">

            <ellipse cx="37" cy="31.5" rx="31" ry="2.4" fill="#000" opacity=".25"/>

            <path d="M3 24V19Q3 16 7 15L18 13L26 6Q28 4 32 4H46Q50 4 53 7L58 13L67 15Q71 16 71 20V24Z" fill="#ffcb05"/>

            <path d="M4 20.5H70" stroke="#e23b4e" stroke-width="1.6"/>

            <path d="M24 13L29 7Q30 6 32 6H37V13ZM40 6H46Q48 6 50 8L54 13H40Z" fill="#0a1a57" opacity=".88"/>

            <rect x="68" y="18" width="4" height="3" rx="1" fill="#fff7c2"/>

            <rect x="2" y="18" width="3" height="3" rx="1" fill="#e23b4e"/>

            <g class="wheel"><circle cx="20" cy="25" r="6" fill="#0a1a57"/><circle cx="20" cy="25" r="3" fill="#cbd6fa"/><path d="M20 22v6M17 25h6" stroke="#0a1a57" stroke-width="1.2"/></g>

            <g class="wheel"><circle cx="54" cy="25" r="6" fill="#0a1a57"/><circle cx="54" cy="25" r="3" fill="#cbd6fa"/><path d="M54 22v6M51 25h6" stroke="#0a1a57" stroke-width="1.2"/></g>

        </svg>

    </aside>



    {{-- FORMULARIO --}}

    <main class="form-panel">

        <div class="form-card">

            <h1>Acceso administrativo</h1>

            <p class="lead">Ingresa con tu cuenta de administrador para continuar.</p>



            <form method="POST" action="{{ route('admin.login.submit') }}" id="formLogin" novalidate>

                @csrf



                <div class="field">

                    <label for="correo">Correo electrónico</label>

                    <div class="control">

                        <svg class="lead-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>

                        <input

                            id="correo"

                            type="email"

                            name="correo"

                            value="{{ old('correo') }}"

                            placeholder="admin@ejego.com"

                            required

                            autofocus

                            autocomplete="username"

                            class="{{ $errors->any() ? 'invalid' : '' }}"

                            @if($errors->any()) aria-invalid="true" @endif

                        >

                    </div>

                </div>



                <div class="field">

                    <label for="password">Contraseña</label>

                    <div class="control">

                        <svg class="lead-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>

                        <input

                            id="password"

                            type="password"

                            name="password"

                            placeholder="Tu contraseña"

                            required

                            autocomplete="current-password"

                            class="has-toggle {{ $errors->any() ? 'invalid' : '' }}"

                            @if($errors->any()) aria-invalid="true" @endif

                        >

                        <button type="button" class="toggle" id="verClave" aria-label="Mostrar contraseña" aria-pressed="false">

                            <svg id="iconoOjo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>

                        </button>

                    </div>

                </div>



                @if ($errors->any())

                    <div class="error" role="alert">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>

                        <span>{{ $errors->first() }}</span>

                    </div>

                @endif



                <button type="submit" class="submit" id="botonIngresar">

                    <span class="spinner" aria-hidden="true"></span>

                    <span id="textoIngresar">Iniciar sesión</span>

                </button>

            </form>



            <p class="foot">Acceso exclusivo para el equipo de EJEGO</p>

        </div>

    </main>

</div>



<script>

    (function () {

        var clave = document.getElementById('password');

        var ver = document.getElementById('verClave');

        var ojo = document.getElementById('iconoOjo');

        var form = document.getElementById('formLogin');

        var boton = document.getElementById('botonIngresar');

        var texto = document.getElementById('textoIngresar');



        var abierto = '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>';

        var tachado = '<path d="M3 3l18 18"/><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a17.7 17.7 0 0 1-3.2 4.2M6.3 6.4C3.7 8.1 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>';



        // Mostrar u ocultar la contraseña

        ver.addEventListener('click', function () {

            var visible = clave.type === 'text';

            clave.type = visible ? 'password' : 'text';

            ojo.innerHTML = visible ? abierto : tachado;

            ver.setAttribute('aria-pressed', visible ? 'false' : 'true');

            ver.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');

            clave.focus();

        });



        // Al corregir un campo con error, se quita el resalte rojo

        document.querySelectorAll('input.invalid').forEach(function (campo) {

            campo.addEventListener('input', function () { campo.classList.remove('invalid'); });

        });



        // Estado de carga al enviar para evitar clics repetidos

        form.addEventListener('submit', function () {

            if (!form.checkValidity()) return;

            boton.classList.add('loading');

            boton.setAttribute('disabled', 'disabled');

            texto.textContent = 'Ingresando…';

        });



        // Si el navegador restaura la página desde el historial, el botón vuelve a su estado normal

        window.addEventListener('pageshow', function (e) {

            if (e.persisted) {

                boton.classList.remove('loading');

                boton.removeAttribute('disabled');

                texto.textContent = 'Iniciar sesión';

            }

        });

    })();

</script>

</body>

</html>