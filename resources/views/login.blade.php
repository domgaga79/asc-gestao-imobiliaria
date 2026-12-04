@extends('layout')
@section('title', 'Entrar')
@section('guest')
<section class="login-art">
    <div class="brand login-brand"><span class="brand-lockup"><img class="brand-logo" src="{{ asset('asc-marca.svg') }}" alt="ASC"><span class="brand-caption"><span>LEGALIZAÇÃO &amp;</span><strong>SOLUÇÕES IMOBILIÁRIAS</strong><small class="brand-creci">CRECI 38.258</small></span></span></div>
    <p>Gestão imobiliária</p>
    <span>Bacuri Digital</span>
</section>
<section class="login-panel">
    <form method="post" action="{{ route('login') }}">
        @csrf
        <h1>Acesse seu painel</h1>
        @if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <label>E-mail<input type="email" name="email" autocomplete="username" value="{{ old('email') }}" required autofocus></label>
        <label>Senha<div class="password-entry"><input id="login-password" type="password" name="password" autocomplete="current-password" required><button class="secondary password-toggle" type="button" data-password-target="login-password" aria-pressed="false">Mostrar</button></div></label>
        <button class="primary">Entrar</button>
        <p class="password-help"><a href="{{ route('password.request') }}">Esqueceu a senha?</a></p>
    </form>
</section>
<script>
document.querySelectorAll('[data-password-target]').forEach((button) => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordTarget);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Ocultar' : 'Mostrar';
    button.setAttribute('aria-pressed', String(show));
}));
</script>
@endsection
