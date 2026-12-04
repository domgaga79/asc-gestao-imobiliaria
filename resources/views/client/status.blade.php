@extends('layout')
@section('title', 'Meus procedimentos')
@section('main')
<div class="page-head">
    <div><span class="eyebrow">Área do cliente</span><h1>Meus procedimentos</h1>
        <p>Acompanhe as atualizações compartilhadas pela equipe da ASC.</p></div>
</div>
@forelse($cases as $case)
    <section class="panel client-case">
        <div class="client-case-head"><div><span class="eyebrow">Procedimento</span><h2>{{ $case->title }}</h2></div>
            <span class="status-pill">{{ $labels[$case->status] ?? 'Em acompanhamento' }}</span></div>
        <p><strong>Procedimento:</strong> {{ $procedureLabels[$case->procedure] ?? 'Aguardando classificação pela ASC' }}</p>
        <p><strong>Imóvel:</strong> {{ $case->property_title }} · {{ $case->district }}, {{ $case->city }}</p>
        <small>Última atualização: {{ \Illuminate\Support\Carbon::parse($case->updated_at)->timezone('America/Sao_Paulo')->format('d/m/Y') }}</small>
        <p class="client-note">Para dúvidas sobre documentos ou próximos passos, fale diretamente com seu responsável na ASC.</p>
    </section>
@empty
    <section class="panel"><h2>Nenhum procedimento vinculado</h2>
        <p>Esta conta ainda não tem um procedimento associado. Entre em contato com a equipe da ASC para conferir o vínculo.</p></section>
@endforelse
@endsection
