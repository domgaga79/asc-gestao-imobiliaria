@extends('layout')
@section('title', 'Minutas de notificações')
@section('main')
<div class="stack">
    <div><a href="{{ route('legaliza.show', $process->id) }}">← {{ $process->code }}</a><div class="eyebrow">Legaliza · REURB</div><h1>Minutas de notificações</h1>
        <p>Documentos de trabalho. Conferir destinatário, fundamento, marco, prazo e texto com o órgão responsável antes de expedir.</p>
    </div>
    @forelse($records->where('type', 'notice') as $notice)
        <section class="panel">
            <h2>{{ $notice->data['method'] }} · {{ $notice->label }}</h2>
            @if($process->demo)<p>Dados fictícios de homologação.</p>@endif
            <p>Processo {{ $process->code }} · {{ $process->name }} · {{ $process->municipality }}</p>
            <dl class="legaliza-entry">
                <dt>Destinatário e qualidade registrada</dt><dd>{{ $notice->data['recipient'] }} · {{ $notice->data['capacity'] }}</dd>
                <dt>Comprovante de referência</dt><dd>{{ $notice->data['proof'] }}</dd>
                <dt>Marco registrado e prazo conferido</dt><dd>{{ $notice->data['event_on'] }} · {{ $notice->data['due_on'] }}</dd>
            </dl>
            <p>Completar com a descrição da área, identificação do órgão, identificação do procedimento e instruções para eventual manifestação conforme o modelo oficial aplicável.</p>
        </section>
    @empty
        <p>Nenhuma notificação cadastrada.</p>
    @endforelse
</div>
@endsection
