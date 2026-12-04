<?php

$people = ['pessoa', 'people'];
$property = ['imóvel', 'properties'];
$assignee = ['responsável', 'users'];
$status = fn (array $options) => ['Situação', 'select', 'required|in:'.implode(',', array_keys($options)), $options];
$purpose = ['Finalidade', 'select', 'required|in:venda,locacao', ['venda' => 'Venda', 'locacao' => 'Locação']];
$propertyPurpose = ['Destinação comercial', 'select', 'required|in:venda,locacao,interno', [
    'venda' => 'Venda', 'locacao' => 'Locação', 'interno' => 'Cadastro interno — regularização',
]];
$notes = ['Observações', 'textarea', 'nullable|string|max:4000'];
$title = ['Título', 'text', 'required|string|max:180'];
$reference = fn (array $relation, bool $required = true) => [
    ucfirst($relation[0]), 'relation', ($required ? 'required' : 'nullable').'|integer|exists:'.$relation[1].',id', $relation[1],
];

return [
    'people' => ['Pessoas', 'name', [
        'name' => ['Nome', 'text', 'required|string|max:180'],
        'email' => ['E-mail', 'email', 'nullable|email:rfc|max:180'],
        'phone' => ['Telefone', 'tel', 'nullable|string|max:24'],
    ]],
    'properties' => ['Imóveis', 'title', [
        'title' => $title,
        'reference' => ['Referência', 'text', 'required|string|max:40'],
        'person_id' => $reference($people),
        'city' => ['Município', 'text', 'required|string|max:100'],
        'district' => ['Bairro', 'text', 'required|string|max:100'],
        'area_m2' => ['Área do terreno (m²)', 'number', 'nullable|numeric|min:0|max:1000000'],
        'municipal_registration' => ['Inscrição municipal', 'text', 'nullable|string|max:40'],
        'address' => ['Endereço interno', 'text', 'nullable|string|max:255'],
        'purpose' => $propertyPurpose,
        'price' => ['Preço em R$ (necessário para venda/locação)', 'number', 'nullable|numeric|min:0|max:999999999999.99'],
        'status' => $status(['available' => 'Disponível', 'closed' => 'Encerrado', 'archived' => 'Arquivado']),
        'published' => ['Publicação', 'select', 'required|in:0,1', ['0' => 'Privado', '1' => 'Público']],
    ]],
    'opportunities' => ['Oportunidades', 'id', [
        'person_id' => $reference($people),
        'property_id' => $reference($property, false),
        'assignee_id' => ['Corretor responsável', 'relation', 'nullable|integer|exists:users,id', 'users'],
        'source' => ['Origem', 'text', 'required|string|max:80'],
        'status' => $status(['new' => 'Novo', 'contacted' => 'Em atendimento', 'visit' => 'Visita agendada',
            'proposal' => 'Proposta', 'negotiation' => 'Negociação', 'closed' => 'Fechado', 'lost' => 'Perdido']),
        'next_action' => ['Próxima ação', 'text', 'nullable|string|max:255'],
        'due_on' => ['Prazo de retorno', 'date', 'nullable|date_format:Y-m-d'],
        'notes' => $notes,
    ]],
    'visits' => ['Visitas', 'id', [
        'opportunity_id' => $reference(['oportunidade', 'opportunities']),
        'starts_at' => ['Data e hora local', 'datetime-local', 'required|date_format:Y-m-d\TH:i'],
        'status' => $status(['scheduled' => 'Agendada', 'done' => 'Realizada', 'cancelled' => 'Cancelada']),
        'notes' => ['Resultado ou motivo', 'textarea', 'nullable|string|max:4000'],
    ]],
    'proposals' => ['Propostas', 'id', [
        'opportunity_id' => $reference(['oportunidade', 'opportunities']),
        'amount' => ['Valor em R$', 'number', 'required|numeric|min:0.01|max:999999999999.99'],
        'terms' => ['Condições', 'textarea', 'required|string|max:4000'],
        'status' => $status(['open' => 'Em análise', 'accepted' => 'Aceita', 'rejected' => 'Recusada']),
    ]],
    'prospects' => ['Captações', 'title', [
        'title' => $title,
        'city' => ['Município', 'text', 'required|string|max:100'],
        'district' => ['Bairro', 'text', 'required|string|max:100'],
        'purpose' => $purpose,
        'source' => ['Origem', 'text', 'required|string|max:80'],
        'source_url' => ['Link do anúncio', 'url', 'nullable|url:http,https|max:500'],
        'assignee_id' => ['Corretor responsável', 'relation', 'nullable|integer|exists:users,id', 'users'],
        'status' => $status(['new' => 'Identificada', 'contacted' => 'Contato iniciado',
            'review' => 'Em análise', 'approved' => 'Autorizada', 'discarded' => 'Descartada']),
        'next_action' => ['Próxima ação', 'text', 'nullable|string|max:255'],
        'notes' => $notes,
    ]],
    'cases' => ['Regulariza', 'title', [
        'title' => $title,
        'person_id' => $reference($people),
        'property_id' => $reference($property),
        'procedure' => ['Tipo de procedimento', 'select', 'required|in:regularizacao,reurb,revisar', [
            'regularizacao' => 'Regularização imobiliária', 'reurb' => 'REURB', 'revisar' => 'Revisar classificação',
        ]],
        'legaliza_case_id' => ['Núcleo REURB vinculado (Legaliza)', 'relation', 'nullable|integer|exists:legaliza_cases,id', 'legaliza_cases'],
        'assignee_id' => $reference($assignee),
        'status' => $status(['new' => 'Triagem', 'working' => 'Em andamento', 'waiting' => 'Aguardando retorno',
            'done' => 'Concluído']),
        'notes' => $notes,
    ]],
    'tasks' => ['Pendências', 'title', [
        'title' => $title,
        'case_id' => $reference(['processo', 'cases']),
        'pillar' => ['Pilar', 'select', 'required|in:city,registry,tax,engineering', [
            'city' => 'Prefeitura', 'registry' => 'Cartório', 'tax' => 'Receita Federal', 'engineering' => 'Engenharia',
        ]],
        'assignee_id' => $reference($assignee),
        'protocol' => ['Protocolo ou referência', 'text', 'nullable|string|max:100'],
        'due_on' => ['Prazo', 'date', 'nullable|date_format:Y-m-d'],
        'status' => $status(['open' => 'Pendente', 'working' => 'Em andamento', 'waiting' => 'Aguardando',
            'done' => 'Concluída']),
        'notes' => $notes,
    ]],
    'users' => ['Equipe', 'name', [
        'name' => ['Nome', 'text', 'required|string|max:180'],
        'email' => ['E-mail', 'email', 'required|email:rfc|max:180'],
        'role' => ['Perfil', 'select', 'required|in:admin,atendimento,corretor,cliente', [
            'admin' => 'Administrador', 'atendimento' => 'Atendimento', 'corretor' => 'Corretor', 'cliente' => 'Cliente',
        ]],
        'person_id' => ['Pessoa vinculada (obrigatória para cliente)', 'relation', 'nullable|integer|exists:people,id', 'people'],
        'active' => ['Conta', 'select', 'required|in:0,1', ['1' => 'Ativa', '0' => 'Desativada']],
        'password' => ['Senha (mínimo 8 caracteres)', 'password', 'nullable|string|min:8|max:72'],
    ]],
];
