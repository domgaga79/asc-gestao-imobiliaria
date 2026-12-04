<?php

namespace App\Http\Controllers;

use App\Crm\LeadDistributor;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Workspace
{
    private const TERMINAL = ['closed', 'lost'];

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && $user->active, 403);
        return $user;
    }

    private function query(Request $request, string $module): Builder
    {
        $user = $this->user($request);
        abort_if($user->role === 'cliente', 403);
        abort_unless(array_key_exists($module, config('asc')), 404);
        abort_if($module === 'users' && $user->role !== 'admin', 403);
        $query = DB::table($module);

        if ($user->role !== 'corretor') {
            return $query;
        }

        return match ($module) {
            'opportunities', 'prospects', 'cases' => $query->where('assignee_id', $user->id),
            'visits', 'proposals' => $query->whereIn('opportunity_id',
                DB::table('opportunities')->where('assignee_id', $user->id)->select('id')),
            'tasks' => $query->whereIn('case_id', DB::table('cases')->where('assignee_id', $user->id)->select('id')),
            'people' => $query->where(function (Builder $q) use ($user) {
                $q->whereIn('id', DB::table('opportunities')->where('assignee_id', $user->id)->select('person_id'))
                    ->orWhereIn('id', DB::table('cases')->where('assignee_id', $user->id)->select('person_id'));
            }),
            default => $query,
        };
    }

    private function canWrite(Request $request, string $module): bool
    {
        $role = $this->user($request)->role;
        return !($role === 'corretor' && in_array($module, ['people', 'properties', 'users'], true))
            && !($role === 'atendimento' && in_array($module, ['proposals', 'users'], true));
    }

    public function dashboard(Request $request)
    {
        if ($request->user()->role === 'cliente') {
            return redirect()->route('client.status');
        }
        $today = now('America/Sao_Paulo')->toDateString();
        $opportunities = $this->query($request, 'opportunities')->whereNotIn('status', self::TERMINAL);
        $cards = [
            ['Oportunidades ativas', (clone $opportunities)->count(), 'opportunities', 'active'],
            ['Retornos vencidos', (clone $opportunities)->where('due_on', '<', $today)->count(), 'opportunities', 'overdue'],
            ['Visitas futuras', $this->query($request, 'visits')->where('status', 'scheduled')->where('starts_at', '>=', now('America/Sao_Paulo')->toDateTimeString())->count(), 'visits', 'future'],
            ['Imóveis comerciais disponíveis', $this->query($request, 'properties')->where('status', 'available')->whereIn('purpose', ['venda', 'locacao'])->count(), 'properties', 'available'],
            ['Captações em análise', $this->query($request, 'prospects')->where('status', 'review')->count(), 'prospects', 'review'],
            ['Atendimentos Regulariza ativos', $this->query($request, 'cases')->whereIn('status', ['new', 'working', 'waiting'])->count(), 'cases', 'active'],
        ];
        $recentLegaliza = collect();
        if (in_array($request->user()->role, ['admin', 'atendimento'], true)) {
            $legalizaQuery = DB::table('legaliza_cases');
            if ($request->user()->role !== 'admin') {
                $legalizaQuery->where('assignee_id', $request->user()->id);
            }
            $cards[] = ['Núcleos REURB no Legaliza', (clone $legalizaQuery)->count(), 'legaliza', 'all'];
            $recentLegaliza = $legalizaQuery->orderByDesc('id')->limit(5)->get();
        }
        $stages = $this->query($request, 'opportunities')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $recent = $this->query($request, 'cases')->leftJoin('properties', 'properties.id', '=', 'cases.property_id')
            ->select('cases.*', 'properties.title as property_title')->orderByDesc('cases.id')->limit(5)->get();
        $radar = DB::table('saved_searches')->where('user_id', $request->user()->id)->orderBy('name')->get();
        foreach ($radar as $search) {
            $search->matches = $this->prospectFilter($this->query($request, 'prospects'), (array) $search)
                ->where('created_at', '>=', $search->created_at)->count();
        }
        return view('dashboard', compact('cards', 'stages', 'recent', 'recentLegaliza', 'radar'));
    }

    public function clientStatus(Request $request)
    {
        $user = $this->user($request);
        abort_unless($user->role === 'cliente', 403);
        $cases = collect();
        if ($user->person_id) {
            $cases = DB::table('cases')
                ->join('properties', 'properties.id', '=', 'cases.property_id')
                ->where('cases.person_id', $user->person_id)
                ->orderByDesc('cases.updated_at')
                ->get([
                    'cases.id', 'cases.title', 'cases.procedure', 'cases.status', 'cases.updated_at',
                    'properties.title as property_title', 'properties.city', 'properties.district',
                ]);
        }
        $labels = config('asc.cases.2.status.3', []);
        $procedureLabels = config('asc.cases.2.procedure.3', []);
        return view('client.status', compact('cases', 'labels', 'procedureLabels'));
    }

    public function index(Request $request, string $module)
    {
        $query = $this->query($request, $module);
        [$title, $heading, $fields] = config("asc.$module");
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('status', '');
        if ($search !== '' && $heading !== 'id') {
            $query->where($heading, 'like', '%'.$search.'%');
        }
        if ($module === 'opportunities' && in_array($filter, ['active', 'overdue'], true)) {
            $query->whereNotIn('status', self::TERMINAL);
            if ($filter === 'overdue') {
                $query->where('due_on', '<', now('America/Sao_Paulo')->toDateString());
            }
        } elseif ($module === 'visits' && $filter === 'future') {
            $query->where('status', 'scheduled')->where('starts_at', '>=', now('America/Sao_Paulo')->toDateTimeString());
        } elseif ($module === 'cases' && $filter === 'active') {
            $query->whereIn('status', ['new', 'working', 'waiting']);
        } elseif (isset($fields['status'][3][$filter])) {
            $query->where('status', $filter);
        }
        $criteria = [];
        if ($module === 'prospects') {
            $criteria = $request->validate([
                'city' => 'nullable|string|max:100', 'district' => 'nullable|string|max:100',
                'purpose' => 'nullable|in:venda,locacao',
            ]);
            $this->prospectFilter($query, $criteria);
        }
        $parentFilters = ['visits' => 'opportunity_id', 'proposals' => 'opportunity_id', 'tasks' => 'case_id'];
        $parent = $parentFilters[$module] ?? null;
        if ($parent && $request->integer($parent)) {
            $query->where($parent, $request->integer($parent));
        }
        $columns = array_slice(array_values(array_intersect(array_keys($fields),
            ['name', 'title', 'reference', 'city', 'district', 'source', 'starts_at', 'pillar', 'purpose', 'procedure', 'status', 'amount', 'role', 'active', 'due_on'])), 0, 6);
        $rows = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $writable = $this->canWrite($request, $module);
        return view('list', compact('module', 'title', 'heading', 'fields', 'rows', 'columns', 'search', 'filter', 'writable', 'parent', 'criteria'));
    }

    public function form(Request $request, string $module, ?int $id = null)
    {
        $query = $this->query($request, $module);
        $row = $id ? $query->find($id) : null;
        abort_if($id && !$row, 404);
        $writable = $this->canWrite($request, $module);
        abort_if(!$row && !$writable, 403);
        [$title, $heading, $fields] = config("asc.$module");
        if ($module === 'properties' && $request->user()->role === 'corretor') {
            unset($fields['person_id'], $fields['address']);
        }

        foreach ($fields as $key => &$field) {
            if ($field[1] !== 'relation') {
                continue;
            }
            $related = $field[3];
            if ($related === 'users') {
                $choices = DB::table('users')->where('active', true);
                if (in_array($module, ['opportunities', 'prospects'], true) && $key === 'assignee_id') {
                    $choices->where(function (Builder $q) use ($row) {
                        $q->where('role', 'corretor');
                        if ($row) {
                            $q->orWhere('id', $row->assignee_id);
                        }
                    });
                }
                if ($request->user()->role === 'corretor') {
                    $choices->where('id', $request->user()->id);
                }
                $field[3] = $choices->orderBy('name')->pluck('name', 'id')->all();
                continue;
            }
            if ($related === 'legaliza_cases') {
                $choices = DB::table('legaliza_cases');
                if ($request->user()->role === 'atendimento') {
                    $choices->where('assignee_id', $request->user()->id);
                } elseif ($request->user()->role !== 'admin') {
                    $choices->whereRaw('1 = 0');
                }
                $phaseLabels = config('legaliza.phases', []);
                $field[3] = $choices->orderByDesc('id')->get(['id', 'code', 'name', 'municipality', 'phase'])
                    ->mapWithKeys(fn ($process) => [$process->id => $process->code.' · '.$process->name.' · '.$process->municipality.' · '.($phaseLabels[$process->phase] ?? 'Concluído')])
                    ->all();
                continue;
            }
            $label = config("asc.$related.1");
            $choiceQuery = $this->query($request, $related);
            if ($module === 'opportunities' && $related === 'properties') {
                $choiceQuery->whereIn('purpose', ['venda', 'locacao']);
            }
            $choices = $choiceQuery->select('id', $label)->orderBy($label)->get();
            $field[3] = $choices->mapWithKeys(fn ($item) => [$item->id => $label === 'id' ? '#'.$item->id : $item->$label])->all();
        }
        unset($field);
        $events = $row ? DB::table('events')->join('users', 'users.id', '=', 'events.user_id')
            ->where('module', $module)->where('record_id', $row->id)->orderByDesc('events.id')->limit(30)
            ->get(['events.*', 'users.name as actor']) : collect();
        $documents = $row && in_array($module, ['properties', 'cases'], true)
            ? DB::table('documents')->where($module === 'cases' ? 'case_id' : 'property_id', $row->id)
                ->whereNull('deleted_at')->orderByDesc('id')->get()
            : collect();
        $propertyChoices = $module === 'prospects' && $row && $row->status === 'approved'
            ? DB::table('properties')->where('status', 'available')->whereIn('purpose', ['venda', 'locacao'])->orderBy('title')->pluck('title', 'id')
            : collect();
        return view('form', compact('module', 'title', 'fields', 'row', 'writable', 'events', 'documents', 'propertyChoices'));
    }

    public function save(Request $request, string $module, ?int $id = null)
    {
        $this->query($request, $module);
        abort_unless($this->canWrite($request, $module), 403);
        $fields = config("asc.$module.2");
        $rules = array_map(fn ($field) => explode('|', $field[2]), $fields);
        if ($module === 'properties') {
            $rules['reference'][] = Rule::unique('properties')->ignore($id);
            $rules['price'] = $request->input('purpose') === 'interno'
                ? ['nullable', 'numeric', 'min:0', 'max:999999999999.99']
                : ['required', 'numeric', 'min:0', 'max:999999999999.99'];
        }
        if ($module === 'cases') {
            $rules['legaliza_case_id'] = ['nullable', 'integer', 'exists:legaliza_cases,id'];
        }
        if ($module === 'users') {
            $request->merge(['email' => strtolower((string) $request->input('email'))]);
            $rules['email'][] = Rule::unique('users')->ignore($id);
            $rules['password'] = ['nullable', 'string', 'min:8', 'max:72'];
            if (!$id) {
                $rules['password'][] = 'required';
            }
            $rules['person_id'] = ['nullable', 'integer', 'exists:people,id'];
        }
        $data = $request->validate($rules, [], array_map(fn ($field) => $field[0], $fields));
        $autoAssigned = null;
        $fallbackAssigned = false;
        $autoRegularizaCaseId = null;
        $recordId = DB::transaction(function () use ($request, $module, $id, $data, &$autoAssigned, &$fallbackAssigned, &$autoRegularizaCaseId) {
            $query = $this->query($request, $module);
            $row = $id ? $query->lockForUpdate()->find($id) : null;
            abort_if($id && !$row, 404);
            $leadModule = in_array($module, ['opportunities', 'prospects'], true);

            if ($leadModule && $row && empty($data['assignee_id'])) {
                $data['assignee_id'] = $row->assignee_id;
            } elseif ($leadModule && !$row && empty($data['assignee_id'])) {
                $autoAssigned = app(LeadDistributor::class)->next($module, $request->user());
                if ($autoAssigned) {
                    $data['assignee_id'] = $autoAssigned->id;
                } else {
                    $data['assignee_id'] = $request->user()->id;
                    $fallbackAssigned = true;
                }
            }

            foreach (config("asc.$module.2") as $key => $field) {
                if ($field[1] !== 'relation' || empty($data[$key])) {
                    continue;
                }
                if ($field[3] === 'users') {
                    $assigned = User::where('active', true)->find($data[$key]);
                    abort_unless($assigned, 422);
                    abort_if($request->user()->role === 'corretor' && $assigned->id !== $request->user()->id, 403);
                    if ($leadModule && $assigned->role !== 'corretor') {
                        $legacyAssignment = $row && (int) $row->assignee_id === (int) $assigned->id;
                        $provisionalFallback = $fallbackAssigned && (int) $request->user()->id === (int) $assigned->id;
                        abort_unless($legacyAssignment || $provisionalFallback, 422);
                    }
                } else {
                    abort_unless($this->query($request, $field[3])->where('id', $data[$key])->exists(), 403);
                }
            }

            $data = $this->applyRules($request, $module, $data, $row);
            $now = now();
            if ($row) {
                DB::table($module)->where('id', $row->id)->update($data + ['updated_at' => $now]);
                $recordId = $row->id;
            } else {
                $recordId = DB::table($module)->insertGetId($data + ['created_at' => $now, 'updated_at' => $now]);
            }
            $description = $row ? 'Registro atualizado' : 'Registro criado';
            if ($row && isset($data['assignee_id']) && (int) $data['assignee_id'] !== $row->assignee_id) {
                $previous = User::find($row->assignee_id)?->name ?? 'responsável anterior';
                $current = User::find($data['assignee_id'])?->name ?? 'novo responsável';
                $description .= ' · responsável alterado: '.$previous.' → '.$current;
            } elseif ($autoAssigned) {
                $description .= ' · rodízio automático para '.$autoAssigned->name;
            } elseif ($fallbackAssigned) {
                $description .= ' · sem corretor ativo; atribuído provisoriamente a '.$request->user()->name;
            } elseif (!$row && $leadModule && !empty($data['assignee_id'])) {
                $description .= ' · atribuído para '.(User::find($data['assignee_id'])?->name ?? 'corretor');
            }
            if (isset($data['status']) && $data['status'] !== ($row->status ?? null)) {
                $label = config("asc.$module.2.status.3.{$data['status']}", $data['status']);
                $description .= ' · '.$label;
            }
            if ($module === 'visits' && $row && $row->starts_at !== $data['starts_at']) {
                $description .= ' · reagendada de '.$row->starts_at.' para '.$data['starts_at'];
            }
            $this->event($request, $module, $recordId, $description);

            if ($module === 'properties' && $data['purpose'] === 'interno'
                && !DB::table('cases')->where('property_id', $recordId)->exists()) {
                $autoRegularizaCaseId = DB::table('cases')->insertGetId([
                    'title' => $data['title'], 'person_id' => $data['person_id'], 'property_id' => $recordId,
                    'procedure' => 'revisar', 'legaliza_case_id' => null,
                    'assignee_id' => $request->user()->id, 'status' => 'new',
                    'notes' => 'Atendimento aberto automaticamente pelo cadastro interno do imóvel; classifique como Regularização imobiliária ou REURB.',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $this->event($request, 'cases', $autoRegularizaCaseId,
                    'Triagem criada automaticamente pelo cadastro interno do imóvel; classificação pendente.');
            }
            return $recordId;
        }, 3);
        if ($autoRegularizaCaseId) {
            return redirect()->route('module.edit', ['cases', $autoRegularizaCaseId])
                ->with('message', 'Atendimento criado no Regulariza. Classifique como Regularização imobiliária ou REURB.');
        }
        $message = $fallbackAssigned
            ? 'Nenhum corretor ativo. Lead atribuído provisoriamente a você.'
            : ($autoAssigned
                ? 'Lead distribuído por rodízio para '.$autoAssigned->name.'.'
                : 'Registro salvo.');
        return redirect()->route('module.edit', [$module, $recordId])->with('message', $message);
    }

    private function requireRule(bool $allowed, string $key, string $message): void
    {
        if (!$allowed) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }

    private function applyRules(Request $request, string $module, array $data, ?object $row): array
    {
        if ($module === 'cases') {
            if ($data['procedure'] !== 'reurb') {
                $data['legaliza_case_id'] = null;
            } elseif (!empty($data['legaliza_case_id'])) {
                $this->requireRule(in_array($request->user()->role, ['admin', 'atendimento'], true),
                    'legaliza_case_id', 'Somente Administração ou Atendimento pode vincular um núcleo REURB.');
                $legaliza = DB::table('legaliza_cases')->where('id', $data['legaliza_case_id']);
                if ($request->user()->role === 'atendimento') {
                    $legaliza->where('assignee_id', $request->user()->id);
                }
                $this->requireRule($legaliza->exists(), 'legaliza_case_id', 'Selecione um núcleo Legaliza atribuído a você.');
            }
        }
        if ($module === 'users') {
            $this->requireRule($data['role'] !== 'cliente' || !empty($data['person_id']),
                'person_id', 'Vincule o acesso do cliente a um cadastro de pessoa.');
            if ($data['role'] !== 'cliente') {
                $data['person_id'] = null;
            }
            $this->requireRule(!$row || $row->id !== $request->user()->id || ($data['active'] && $data['role'] === 'admin'),
                'role', 'A conta em uso deve permanecer ativa e administradora.');
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = bcrypt($data['password']);
            }
            if ($row && (!$data['active'] || isset($data['password']))) {
                DB::table('sessions')->where('user_id', $row->id)->delete();
            }
        }

        if ($module === 'properties') {
            $this->requireRule($request->user()->role === 'admin' || (int) $data['published'] === (int) ($row->published ?? 0),
                'published', 'A publicação é restrita à administração.');
            $this->requireRule($row?->status !== 'closed' || $data['status'] === 'closed',
                'status', 'Um imóvel com fechamento registrado permanece encerrado.');
            if ($data['status'] !== 'available') {
                $data['published'] = false;
            }
            if ($data['purpose'] === 'interno') {
                $data['price'] = null;
                $data['published'] = false;
            }
        }

        if ($module === 'opportunities') {
            $this->requireRule(!$row || !in_array($row->status, self::TERMINAL, true), 'status', 'A oportunidade está encerrada.');
            if ($data['status'] === 'closed') {
                $this->requireRule($request->user()->role !== 'atendimento', 'status', 'O fechamento exige corretor ou administração.');
                $property = !empty($data['property_id']) ? DB::table('properties')->lockForUpdate()->find($data['property_id']) : null;
                $accepted = $row && (int) $row->property_id === (int) ($data['property_id'] ?? 0)
                    && DB::table('proposals')->where('opportunity_id', $row->id)->where('status', 'accepted')->exists();
                $this->requireRule($property?->status === 'available' && in_array($property?->purpose, ['venda', 'locacao'], true) && $accepted,
                    'status', 'Selecione um imóvel disponível para venda ou locação com proposta aceita.');
                DB::table('properties')->where('id', $property->id)->update(['status' => 'closed', 'published' => false, 'updated_at' => now()]);
                $this->event($request, 'properties', $property->id, 'Disponibilidade encerrada por fechamento comercial');
            }
            if ($data['status'] === 'lost') {
                $this->requireRule(filled($data['notes'] ?? null), 'notes', 'Registre o motivo da perda.');
            }
            if (in_array($data['status'], self::TERMINAL, true)) {
                $data['next_action'] = null;
                $data['due_on'] = null;
            }
            if ($row && (int) $row->property_id !== (int) ($data['property_id'] ?? 0)) {
                $hasChildren = DB::table('visits')->where('opportunity_id', $row->id)->exists()
                    || DB::table('proposals')->where('opportunity_id', $row->id)->exists();
                $this->requireRule(!$hasChildren, 'property_id', 'O imóvel já tem visitas ou propostas nesta oportunidade.');
            }
        }

        if (in_array($module, ['visits', 'proposals'], true)) {
            $opportunity = $this->query($request, 'opportunities')->lockForUpdate()->find($data['opportunity_id']);
            $this->requireRule($opportunity && $opportunity->property_id && !in_array($opportunity->status, self::TERMINAL, true),
                'opportunity_id', 'Escolha uma oportunidade ativa com imóvel vinculado.');
            $this->requireRule(!$row || (int) $row->opportunity_id === (int) $opportunity->id,
                'opportunity_id', 'A oportunidade vinculada é fixa.');
            if ($module === 'visits') {
                $data['starts_at'] = str_replace('T', ' ', $data['starts_at']).':00';
                $conflict = DB::table('visits')->join('opportunities', 'opportunities.id', '=', 'visits.opportunity_id')
                    ->where('opportunities.assignee_id', $opportunity->assignee_id)->where('visits.status', 'scheduled')
                    ->where('starts_at', $data['starts_at'])->when($row, fn ($q) => $q->where('visits.id', '<>', $row->id))->exists();
                $this->requireRule($data['status'] !== 'scheduled' || !$conflict, 'starts_at', 'Já existe visita neste horário para o responsável.');
                $this->requireRule($data['status'] === 'scheduled' || filled($data['notes'] ?? null), 'notes', 'Informe o resultado ou motivo.');
            } else {
                $this->requireRule(!$row || $row->status === 'open', 'status', 'Uma proposta decidida permanece no histórico. Cadastre outra proposta se necessário.');
                $this->requireRule(!$row || ((float) $row->amount === (float) $data['amount'] && $row->terms === $data['terms']),
                    'terms', 'Cadastre uma nova proposta para revisar o valor ou as condições.');
                if ($data['status'] === 'accepted') {
                    $other = DB::table('proposals')->where('opportunity_id', $opportunity->id)->where('status', 'accepted')->exists();
                    $this->requireRule(!$other, 'status', 'Já existe proposta aceita para esta oportunidade.');
                    $latest = DB::table('proposals')->where('opportunity_id', $opportunity->id)->max('id');
                    $this->requireRule(!$row || (int) $latest === $row->id, 'status', 'Aceite somente a proposta mais recente.');
                }
            }
        }

        if ($module === 'prospects') {
            $this->requireRule(!$row?->property_id, 'status', 'A captação já foi convertida.');
            $this->requireRule($data['status'] !== 'discarded' || filled($data['notes'] ?? null), 'notes', 'Informe o motivo do descarte.');
            if (!empty($data['source_url'])) {
                $duplicate = DB::table('prospects')->where('source_url', $data['source_url'])
                    ->when($row, fn ($q) => $q->where('id', '<>', $row->id))->exists();
                $this->requireRule(!$duplicate, 'source_url', 'Já existe uma captação com este anúncio.');
            }
        }

        if ($module === 'cases' && $data['status'] === 'done') {
            $tasks = DB::table('tasks')->where('case_id', $row?->id);
            $this->requireRule($row && (clone $tasks)->exists() && !$tasks->where('status', '<>', 'done')->exists(),
                'status', 'Cadastre e conclua as pendências dos pilares aplicáveis.');
        }
        if ($module === 'cases') {
            $this->requireRule($data['procedure'] !== 'revisar', 'procedure', 'Classifique como Regularização imobiliária ou REURB para salvar.');
        }
        if ($module === 'tasks') {
            $case = $this->query($request, 'cases')->lockForUpdate()->find($data['case_id']);
            $this->requireRule($case && $case->status !== 'done' && (!$row || (int) $row->case_id === (int) $case->id),
                'case_id', 'Mantenha a pendência no processo aberto de origem.');
        }

        return $data;
    }

    private function prospectFilter(Builder $query, array $criteria): Builder
    {
        foreach (['city', 'district', 'purpose'] as $key) {
            if (!empty($criteria[$key])) {
                $query->where($key, $criteria[$key]);
            }
        }
        return $query;
    }

    public function saveSearch(Request $request)
    {
        abort_if($request->user()->role === 'cliente', 403);
        $owner = $this->user($request)->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('saved_searches')->where('user_id', $owner)],
            'city' => 'nullable|string|max:100', 'district' => 'nullable|string|max:100',
            'purpose' => 'nullable|in:venda,locacao',
        ]);
        $this->requireRule(DB::table('saved_searches')->where('user_id', $owner)->count() < 20,
            'name', 'Limite de vinte pesquisas salvas.');
        DB::table('saved_searches')->insert($data + ['user_id' => $owner, 'created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('dashboard')->with('message', 'Pesquisa salva no radar.');
    }

    public function deleteSearch(Request $request, int $id)
    {
        abort_if($request->user()->role === 'cliente', 403);
        abort_unless(DB::table('saved_searches')->where('user_id', $this->user($request)->id)->where('id', $id)->delete(), 404);
        return back()->with('message', 'Pesquisa removida.');
    }

    public function convert(Request $request, int $id)
    {
        abort_if($this->user($request)->role === 'corretor', 403);
        $data = $request->validate(['property_id' => 'required|integer|exists:properties,id']);
        DB::transaction(function () use ($request, $id, $data) {
            $record = $this->query($request, 'prospects')->lockForUpdate()->find($id);
            abort_unless($record, 404);
            $property = DB::table('properties')->lockForUpdate()->find($data['property_id']);
            $this->requireRule($record->status === 'approved' && !$record->property_id && $property?->status === 'available'
                && in_array($property?->purpose, ['venda', 'locacao'], true),
                'property_id', 'Vincule um imóvel disponível para venda ou locação a uma captação autorizada.');
            DB::table('prospects')->where('id', $id)->update(['property_id' => $property->id, 'status' => 'converted', 'updated_at' => now()]);
            $this->event($request, 'prospects', $id, 'Convertida no imóvel '.$property->reference);
        }, 3);
        return back()->with('message', 'Captação convertida.');
    }

    public function upload(Request $request, string $module, int $id)
    {
        abort_unless(in_array($module, ['properties', 'cases'], true) && $this->canWrite($request, $module), 403);
        abort_unless($this->query($request, $module)->where('id', $id)->exists(), 404);
        $types = 'pdf,jpg,jpeg,png,webp';
        $request->validate(['file' => 'required|file|mimes:'.$types.'|max:10240']);
        $file = $request->file('file');
        $path = $file->store($module.'/'.$id, 'local');
        abort_unless($path, 500);
        try {
            DB::transaction(function () use ($request, $module, $id, $file, $path) {
                $record = $this->query($request, $module)->lockForUpdate()->find($id);
                abort_unless($record, 404);
                $this->requireRule($module !== 'cases' || $record->status !== 'done', 'file', 'Reabra o processo para anexar documentos.');
                $fk = $module === 'cases' ? 'case_id' : 'property_id';
                $name = mb_substr(str_replace(['/', '\\', '\r', '\n'], '_', $file->getClientOriginalName()), 0, 180);
                $query = DB::table('documents')->where($fk, $id);
                $this->requireRule((clone $query)->whereNull('deleted_at')->count() < 100, 'file', 'Limite de 100 anexos por registro atingido.');
                $version = (int) (clone $query)->where('name', $name)->max('version') + 1;
                DB::table('documents')->insert([$fk => $id, 'name' => $name, 'version' => $version,
                    'path' => $path, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                $this->event($request, $module, $id, 'Arquivo anexado · versão '.$version);
            }, 3);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return back()->with('message', 'Arquivo anexado.');
    }

    public function download(Request $request, int $id)
    {
        $this->user($request);
        $file = DB::table('documents')->whereNull('deleted_at')->find($id);
        abort_unless($file, 404);
        $module = $file->case_id ? 'cases' : 'properties';
        abort_unless($this->query($request, $module)->where('id', $file->case_id ?? $file->property_id)->exists(), 404);
        return Storage::disk('local')->download($file->path, $file->name, ['Cache-Control' => 'private, no-store']);
    }

    public function deleteDocument(Request $request, int $id)
    {
        $this->user($request);
        $file = DB::table('documents')->whereNull('deleted_at')->find($id);
        abort_unless($file, 404);
        $module = $file->case_id ? 'cases' : 'properties';
        abort_unless($this->canWrite($request, $module), 403);
        $recordId = (int) ($file->case_id ?? $file->property_id);
        abort_unless($this->query($request, $module)->where('id', $recordId)->exists(), 404);

        $path = DB::transaction(function () use ($request, $id, $module, $recordId) {
            $attachment = DB::table('documents')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($attachment, 404);
            DB::table('documents')->where('id', $id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            $this->event($request, $module, $recordId, 'Arquivo removido · '.$attachment->name.' · versão '.$attachment->version);
            return $attachment->path;
        }, 3);

        Storage::disk('local')->delete($path);
        return back()->with('message', 'Anexo removido.');
    }

    private function event(Request $request, string $module, int $id, string $description): void
    {
        DB::table('events')->insert([
            'user_id' => $request->user()->id, 'module' => $module, 'record_id' => $id,
            'description' => $description, 'created_at' => now(),
        ]);
    }

    public function catalog()
    {
        return response()->json(DB::table('properties')->where('published', true)->where('status', 'available')
            ->whereIn('purpose', ['venda', 'locacao'])
            ->orderBy('id')->paginate(20, ['reference', 'title', 'city', 'district', 'area_m2', 'purpose', 'price']))
            ->header('Cache-Control', 'no-store');
    }
}
