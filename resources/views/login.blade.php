<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Connectez-vous via Keycloak SSO">
    <title>Connexion — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        *{font-family:'Inter',system-ui,sans-serif}
        .login-bg{background:linear-gradient(135deg,#0c0e1a,#1a1d3a 40%,#2d3250 60%,#0c0e1a)}
        .orb{position:absolute;border-radius:50%;filter:blur(80px);opacity:.3}
        .glass-card{background:rgba(255,255,255,.04);backdrop-filter:blur(24px);border:1px solid rgba(255,255,255,.08)}
        .kc-btn{background:linear-gradient(135deg,#4c6ef5,#748ffc);transition:all .3s}
        .kc-btn:hover{transform:translateY(-2px);box-shadow:0 12px 40px rgba(76,110,245,.4)}
        @keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-20px)}}
        .anim-float{animation:fl 6s ease-in-out infinite}
    </style>
</head>
<body class="h-full login-bg text-white antialiased overflow-hidden">
    <div class="orb w-96 h-96 bg-indigo-600 -top-20 -left-20 anim-float"></div>
    <div class="orb w-80 h-80 bg-blue-500 -bottom-20 -right-20 anim-float" style="animation-delay:2s"></div>

    <div class="relative z-10 flex items-center justify-center min-h-screen px-4">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 shadow-2xl mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <h1 class="text-3xl font-bold text-white">{{ config('app.name') }}</h1>
                <p class="text-gray-400 mt-2 text-sm">Portail d'authentification sécurisé</p>
            </div>

            <div class="glass-card rounded-2xl p-8">
                <h2 class="text-xl font-semibold text-center mb-1">Bienvenue</h2>
                <p class="text-sm text-gray-400 text-center mb-6">Connectez-vous pour accéder à votre espace</p>

                @if(session('error'))
                <div class="mb-6 rounded-xl bg-red-500/10 border border-red-500/20 p-3 flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-sm text-red-300">{{ session('error') }}</p>
                </div>
                @endif

                <a href="{{ route('auth.redirect') }}" id="keycloak-login-btn" class="kc-btn w-full flex items-center justify-center gap-3 px-6 py-4 rounded-xl text-white font-semibold shadow-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Se connecter via Keycloak
                </a>

                <div class="mt-6 pt-6 border-t border-white/5 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <p class="text-xs text-gray-400"><span class="text-gray-300 font-medium">SSO sécurisé</span><br>Redirection vers Keycloak pour authentification centralisée.</p>
                </div>
            </div>
            <p class="text-center text-xs text-gray-500 mt-8">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </div>
</body>
</html>
