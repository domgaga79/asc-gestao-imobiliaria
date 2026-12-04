@extends('layout')
@section('title', 'Legaliza')
@section('main')
<div class="page-head">
    <div><div class="eyebrow">Legaliza · REURB</div><h1>Legaliza</h1><p>Processos de regularização fundiária urbana por núcleo.</p></div>
</div>
<div class="split">
    <section class="panel">
        <h2>Processos</h2>
        @forelse($cases as $process)
            <a class="record" href="{{ route('legaliza.show', $process->id) }}">
                <span><strong>{{ $process->code }} · {{ $process->name }}</strong><br>{{ $process->municipality }}</span>
                <span class="pill">{{ config('legaliza.phases')[$process->phase] ?? 'Concluído' }}</span>
            </a>
        @empty
            <p class="empty">Nenhum processo disponível.</p>
        @endforelse
        <div class="pagination">
            @if(!$cases->onFirstPage())<a href="{{ $cases->previousPageUrl() }}">← Anterior</a>@endif
            @if($cases->hasMorePages())<a href="{{ $cases->nextPageUrl() }}">Próxima →</a>@endif
        </div>
    </section>
    @if(auth()->user()->role === 'admin')
        <section class="panel">
            <h2>Novo processo</h2>
            <details class="form-guide">
                <summary><span aria-hidden="true">ⓘ</span> Orientação para abrir um processo</summary>
                <div class="guide-content"><p>Use um processo por núcleo urbano informal. O código deve ser único e fácil de localizar. Atribua a alguém da equipe que acompanhará os registros e documentos.</p><p>O painel organiza informações e evidências; confirme dados, prazos e atos com a equipe técnica e o município responsável.</p></div>
            </details>
            <form method="post" action="{{ route('legaliza.create') }}">
                @csrf
                <label>Código<small class="field-hint">Identificador único, por exemplo ASC-NU-001. Use letras, números, hífen ou sublinhado.</small><input name="code" value="{{ old('code') }}" maxlength="40" required></label>
                <label>Núcleo urbano informal<small class="field-hint">Nome pelo qual o núcleo é conhecido nos levantamentos e documentos.</small><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                <label>Município / UF<small class="field-hint">Informe município e sigla do estado.</small><input name="municipality" value="{{ old('municipality') }}" maxlength="120" required></label>
                <label>Responsável<select name="assignee_id" required>
                    <option value="">Selecione</option>
                    @foreach($assignees as $id => $name)
                        <option value="{{ $id }}" @selected((string) old('assignee_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select></label>
                <button class="primary">Criar processo</button>
            </form>
        </section>
    @endif
</div>
@endsection
