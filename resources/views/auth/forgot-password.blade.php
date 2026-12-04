@extends('layout')
@section('title', 'Recuperar senha')
@section('guest')
<section class="login-art"><div class="brand login-brand"><span class="brand-lockup"><img class="brand-logo" src="{{ asset('asc-marca.svg') }}" alt="ASC"><span class="brand-caption"><span>LEGALIZAÇÃO &amp;</span><strong>SOLUÇÕES IMOBILIÁRIAS</strong><small class="brand-creci">CRECI 38.258</small></span></span></div><p>Acesso seguro</p><span>Bacuri Digital</span></section>
<section class="login-panel"><form method="post" action="{{ route('password.email') }}">
    @csrf<h1>Esqueceu a senha?</h1><p>Informe seu e-mail cadastrado para receber um link de redefinição.</p>
    @if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    <label>E-mail<input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required autofocus></label>
    <button class="primary">Enviar link</button><p class="password-help"><a href="{{ route('login') }}">Voltar para entrar</a></p>
</form></section>
@endsection
