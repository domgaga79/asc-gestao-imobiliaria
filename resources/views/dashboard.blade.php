@extends('layout')
@section('main')
<div class="page-head">
    <div><div class="eyebrow">Operação imobiliária</div><h1>Visão geral</h1><p>Acompanhe sua carteira, seus retornos e os processos de regularização.</p></div>
    <a class="primary" href="{{ route('module.new', 'opportunities') }}">Nova oportunidade</a>
</div>
<div class="cards">
    @foreach($cards as [$label, $count, $module, $filter])
        <a class="metric" href="{{ $module === 'legaliza' ? route('legaliza.index') : route('module.index', [$module, 'status' => $filter]) }}">
            <span>{{ $label }}</span><strong>{{ $count }}</strong><span class="arrow" aria-hidden="true">↗</span>
        </a>
    @endforeach
</div>
<div class="split">
    <section class="panel">
        <h2>Funil comercial</h2>
        @foreach(config('asc.opportunities.2.status.3') as $key => $label)
            @php($count = $stages[$key] ?? 0)
            <a class="stage" href="{{ route('module.index', ['opportunities', 'status' => $key]) }}"><span>{{ $label }}</span>
                <meter aria-label="{{ $label }}" value="{{ $count }}" min="0" max="{{ max(1, $stages->max()) }}">{{ $count }}</meter><strong>{{ $count }}</strong>
            </a>
        @endforeach
    </section>
    <section class="panel">
        <h2>Regulariza · atendimentos por imóvel</h2>
        @forelse($recent as $case)
            <a class="record" href="{{ route('module.edit', ['cases', $case->id]) }}"><strong>{{ $case->title }} <small>{{ $case->property_title ? $case->property_title.' · ' : '' }}{{ config("asc.cases.2.procedure.3.{$case->procedure}", 'Aguardando classificação') }}</small></strong><span class="pill {{ $case->status }}">{{ config("asc.cases.2.status.3.{$case->status}") }}</span></a>
        @empty
            <p class="empty">Nenhum atendimento cadastrado no Regulariza.</p>
        @endforelse
        <a class="secondary" href="{{ route('module.index', 'cases') }}">Abrir Regulariza</a>
        @if(in_array(auth()->user()->role, ['admin', 'atendimento'], true))
            <hr class="section-divider">
            <h2>Legaliza · núcleos REURB</h2>
            @forelse($recentLegaliza as $process)
                <a class="record" href="{{ route('legaliza.show', $process->id) }}">
                    <strong>{{ $process->code }} · {{ $process->name }}<small>{{ $process->municipality }}</small></strong>
                    <span class="pill">{{ config('legaliza.phases')[$process->phase] ?? 'Concluído' }}</span>
                </a>
            @empty
                <p class="empty">Nenhum núcleo REURB cadastrado no Legaliza.</p>
            @endforelse
            <a class="secondary" href="{{ route('legaliza.index') }}">Abrir Legaliza</a>
        @endif
    </section>
</div>
<section class="panel radar">
    <h2>Radar de captação</h2>
    @forelse($radar as $search)
        <div class="record">
            <a href="{{ route('module.index', ['prospects', 'city' => $search->city, 'district' => $search->district, 'purpose' => $search->purpose]) }}">
                {{ $search->name }} <span class="pill">{{ $search->matches }} desde a criação</span>
            </a>
            <form action="{{ route('radar.delete', $search->id) }}" method="post">@csrf<button class="quiet">Remover</button></form>
        </div>
    @empty
        <p>Salve uma pesquisa na tela de captações para acompanhar novos imóveis da carteira.</p>
    @endforelse
</section>
@endsection
