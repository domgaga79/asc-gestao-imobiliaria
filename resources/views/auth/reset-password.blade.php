@extends('layout')
@section('title', 'Criar nova senha')
@section('guest')
<section class="login-art"><div class="brand login-brand"><span class="brand-lockup"><img class="brand-logo" src="{{ asset('asc-marca.svg') }}" alt="ASC"><span class="brand-caption"><span>LEGALIZAÇÃO &amp;</span><strong>SOLUÇÕES IMOBILIÁRIAS</strong><small class="brand-creci">CRECI 38.258</small></span></span></div><p>Acesso seguro</p><span>Bacuri Digital</span></section>
<section class="login-panel"><form method="post" action="{{ route('password.update') }}">
    @csrf<h1>Crie uma nova senha</h1>
    @if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <input type="hidden" name="token" value="{{ $token }}">
    <label>E-mail<input type="email" name="email" autocomplete="username" value="{{ old('email', request('email')) }}" required autofocus></label>
    <label>Nova senha (mínimo 8 caracteres)<div class="password-entry"><input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><button class="secondary password-toggle" type="button" data-password-target="reset-password" aria-pressed="false">Mostrar</button></div></label>
    <label>Confirme a nova senha<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required></label>
    <button class="primary">Redefinir senha</button>
</form></section>
<script>
document.querySelectorAll('[data-password-target]').forEach((button) => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordTarget); const show = input.type === 'password';
    input.type = show ? 'text' : 'password'; button.textContent = show ? 'Ocultar' : 'Mostrar';
    button.setAttribute('aria-pressed', String(show));
}));
</script>
@endsection
