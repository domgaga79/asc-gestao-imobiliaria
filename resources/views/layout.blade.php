<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#10263a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=asc-brand-20261127-1">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/asc-app-brand-192.png') }}">
    <title>@yield('title', 'Visão geral') · ASC – Legalização &amp; Soluções Imobiliárias</title>
    <link rel="stylesheet" href="{{ asset('asc.css') }}?v=asc-login-mobile-v1-20261129">
</head>
<body>
@auth
<a class="skip" href="#conteudo">Ir para o conteúdo</a>
@if(auth()->user()->role === 'cliente')
<div class="client-shell">
    <header class="client-header">
        <a class="brand client-brand" href="{{ route('client.status') }}"><span class="brand-lockup"><img class="brand-logo" src="{{ asset('asc-marca.svg') }}" alt="ASC"><span class="brand-caption"><span>LEGALIZAÇÃO &amp;</span><strong>SOLUÇÕES IMOBILIÁRIAS</strong><small class="brand-creci">CRECI 38.258</small></span></span></a>
        <div class="account"><span>{{ auth()->user()->name }}</span><form action="{{ route('logout') }}" method="post">@csrf<button class="quiet">Sair</button></form></div>
    </header>
    <main id="conteudo" class="client-content">
        @if(session('message'))<div class="notice" role="status">{{ session('message') }}</div>@endif
        @if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('main')
    </main>
</div>
@else
<div class="shell">
    <aside>
        <a class="brand sidebar-brand" href="{{ route('dashboard') }}"><span class="brand-lockup"><img class="brand-logo" src="{{ asset('asc-marca.svg') }}" alt="ASC"><span class="brand-caption"><span>LEGALIZAÇÃO &amp;</span><strong>SOLUÇÕES IMOBILIÁRIAS</strong><small class="brand-creci">CRECI 38.258</small></span></span></a>
        <button class="menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false" aria-controls="primary-nav">
            <span class="menu-icon" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="menu-toggle-label">Menu</span>
        </button>
        <nav id="primary-nav" aria-label="Navegação principal">
            <a @if(request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}"><span>◫</span> Visão geral</a>
            <div class="nav-group">
                <div class="nav-label">Regularização</div>
                @if(in_array(auth()->user()->role, ['admin', 'atendimento'], true))
                    <a @if(request()->routeIs('legaliza.*')) aria-current="page" @endif href="{{ route('legaliza.index') }}"><span aria-hidden="true">▤</span> Legaliza <small>REURB</small></a>
                @endif
                <a @if(request()->route('module') === 'cases') aria-current="page" @endif href="{{ route('module.index', 'cases') }}"><span aria-hidden="true">▣</span> Regulariza</a>
            </div>
            <div class="nav-group">
                <div class="nav-label">Carteira</div>
                @foreach (['properties' => '⌂', 'people' => '◎'] as $item => $icon)
                    <a @if(request()->route('module') === $item) aria-current="page" @endif href="{{ route('module.index', $item) }}"><span aria-hidden="true">{{ $icon }}</span> {{ config("asc.$item.0") }}</a>
                @endforeach
            </div>
            <div class="nav-group">
                <div class="nav-label">Comercial</div>
                @foreach (['opportunities' => '◇', 'prospects' => '↗', 'visits' => '▦', 'proposals' => '≡'] as $item => $icon)
                    <a @if(request()->route('module') === $item) aria-current="page" @endif href="{{ route('module.index', $item) }}"><span aria-hidden="true">{{ $icon }}</span> {{ config("asc.$item.0") }}</a>
                @endforeach
            </div>
            <div class="nav-group">
                <div class="nav-label">Gestão</div>
                <a @if(request()->route('module') === 'tasks') aria-current="page" @endif href="{{ route('module.index', 'tasks') }}"><span aria-hidden="true">✓</span> {{ config('asc.tasks.0') }}</a>
                @if(auth()->user()->role === 'admin')
                    <a @if(request()->route('module') === 'users') aria-current="page" @endif href="{{ route('module.index', 'users') }}"><span aria-hidden="true">◉</span> {{ config('asc.users.0') }}</a>
                @endif
            </div>
        </nav>
        <footer>Bacuri Digital</footer>
    </aside>
    <div class="workspace">
        <header>
            <span class="system-name"><span class="system-name-full">ASC — Legalização &amp; Soluções Imobiliárias</span><span class="system-name-short">ASC</span></span>
            <div class="account"><span>{{ auth()->user()->name }}</span><form action="{{ route('logout') }}" method="post">@csrf<button class="quiet">Sair</button></form></div>
        </header>
        <main id="conteudo">
            @if(session('message'))<div class="notice" role="status">{{ session('message') }}</div>@endif
            @if($errors->any())
                <div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('main')
        </main>
    </div>
</div>
<script>
(() => {
    const aside = document.querySelector('.shell aside');
    const toggle = document.querySelector('.menu-toggle');
    const nav = document.getElementById('primary-nav');
    if (!aside || !toggle || !nav) return;

    const mobile = window.matchMedia('(max-width: 700px)');
    aside.classList.add('menu-ready');

    const setMenuOpen = (open) => {
        const expanded = mobile.matches && open;
        aside.classList.toggle('menu-open', expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Fechar menu' : 'Abrir menu');
    };

    toggle.addEventListener('click', () => setMenuOpen(!aside.classList.contains('menu-open')));
    nav.addEventListener('click', (event) => {
        if (mobile.matches && event.target.closest('a')) setMenuOpen(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && aside.classList.contains('menu-open')) {
            setMenuOpen(false);
            toggle.focus();
        }
    });
    mobile.addEventListener('change', () => setMenuOpen(false));
})();
</script>
@endif
@else
<main id="conteudo" class="login">@yield('guest')</main>
@endauth
<script>
document.querySelectorAll('form[data-upload-progress]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const input = form.querySelector('input[type="file"]');
        if (!input || !input.files || input.files.length === 0 || form.dataset.uploading === 'true') return;

        event.preventDefault();
        form.dataset.uploading = 'true';

        const submitButton = form.querySelector('button[type="submit"], button:not([type])');
        const progressBox = document.createElement('div');
        progressBox.className = 'upload-progress';
        progressBox.setAttribute('role', 'status');

        const status = document.createElement('div');
        status.className = 'upload-progress-status';
        status.setAttribute('aria-live', 'polite');
        status.textContent = 'Preparando envio: 0%';

        const bar = document.createElement('progress');
        bar.max = 100;
        bar.value = 0;
        bar.setAttribute('aria-label', 'Percentual do anexo enviado');

        progressBox.append(status, bar);
        form.insertAdjacentElement('afterend', progressBox);
        if (submitButton) submitButton.disabled = true;

        const request = new XMLHttpRequest();
        request.open('POST', form.action, true);
        request.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) {
                status.textContent = 'Enviando arquivo…';
                return;
            }
            const percent = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
            bar.value = percent;
            status.textContent = percent < 100
                ? `Enviando arquivo: ${percent}%`
                : 'Arquivo enviado. Finalizando…';
        });
        request.addEventListener('load', () => {
            if (request.status >= 200 && request.status < 400 && request.responseURL && request.responseURL !== form.action) {
                bar.value = 100;
                status.textContent = 'Envio concluído: 100%';
                window.location.assign(request.responseURL);
                return;
            }
            form.dataset.uploading = 'false';
            if (submitButton) submitButton.disabled = false;
            progressBox.classList.add('upload-progress-error');
            status.textContent = request.status === 413
                ? 'O servidor recusou o arquivo por exceder o limite de envio configurado.'
                : 'Não foi possível concluir o envio. Confira o arquivo e tente novamente.';
        });
        request.addEventListener('error', () => {
            form.dataset.uploading = 'false';
            if (submitButton) submitButton.disabled = false;
            progressBox.classList.add('upload-progress-error');
            status.textContent = 'Falha de conexão durante o envio. Tente novamente.';
        });
        request.send(new FormData(form));
    });
});
</script>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('{{ asset('service-worker.js') }}').catch(() => {});
    });
}
</script>
</body>
</html>
