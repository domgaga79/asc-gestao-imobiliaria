<?php

namespace App\Http\Controllers;

use App\Legaliza\Geometry;
use App\Legaliza\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LegalizaController
{
    private const OFFICIAL = ['classification', 'notice_review', 'sanitation', 'approval', 'crf', 'filing', 'post'];

    private function query(Request $request)
    {
        $user = $request->user();
        abort_unless($user->active && in_array($user->role, ['admin', 'atendimento'], true), 403);
        return DB::table('legaliza_cases')->when($user->role !== 'admin',
            fn ($query) => $query->where('assignee_id', $user->id));
    }

    private function records(int $case): Collection
    {
        return DB::table('legaliza_records')->where('case_id', $case)->orderBy('id')->get()
            ->each(fn ($record) => $record->data = json_decode($record->data, true, flags: JSON_THROW_ON_ERROR));
    }

    private function files(int $case): Collection
    {
        return DB::table('legaliza_files')->whereIn('record_id',
            DB::table('legaliza_records')->where('case_id', $case)->select('id'))
            ->whereNull('deleted_at')->orderByDesc('id')->get();
    }

    private function event(Request $request, int $case, string $message): void
    {
        DB::table('legaliza_events')->insert(['case_id' => $case, 'actor_id' => $request->user()->id,
            'message' => $message, 'created_at' => now()]);
    }

    public function index(Request $request)
    {
        $cases = $this->query($request)->orderByDesc('id')->paginate(20);
        $assignees = DB::table('users')->where('active', true)->whereIn('role', ['admin', 'atendimento'])
            ->orderBy('name')->pluck('name', 'id');
        return view('legaliza.index', compact('cases', 'assignees'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->active && $request->user()->role === 'admin', 403);
        $data = $request->validate([
            'code' => 'required|alpha_dash:ascii|max:40|unique:legaliza_cases',
            'name' => 'required|string|max:255', 'municipality' => 'required|string|max:120',
            'assignee_id' => ['required', 'integer', Rule::exists('users', 'id')->where(
                fn ($q) => $q->where('active', true)->whereIn('role', ['admin', 'atendimento']))],
        ]);
        $id = DB::transaction(function () use ($request, $data) {
            $id = DB::table('legaliza_cases')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            $this->event($request, $id, 'Processo criado');
            return $id;
        });
        return redirect()->route('legaliza.show', $id);
    }

    public function show(Request $request, int $case)
    {
        $process = $this->query($request)->find($case);
        abort_unless($process, 404);
        $records = $this->records($case);
        $files = $this->files($case);
        $blockers = Workflow::blockers($process->phase, $records->groupBy('type'), $files->pluck('record_id'));
        $events = DB::table('legaliza_events')->join('users', 'users.id', '=', 'legaliza_events.actor_id')
            ->where('case_id', $case)->orderByDesc('legaliza_events.id')->limit(50)
            ->get(['legaliza_events.*', 'users.name as actor']);
        $linkedCases = DB::table('cases')->join('properties', 'properties.id', '=', 'cases.property_id')
            ->where('cases.legaliza_case_id', $case)
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('cases.assignee_id', $request->user()->id))
            ->orderByDesc('cases.id')->get(['cases.id', 'cases.title', 'cases.procedure', 'cases.status', 'properties.title as property_title']);
        $admin = $request->user()->role === 'admin';
        $types = collect(config('legaliza.types'))->filter(fn ($definition, $type) =>
            $definition[1] === $process->phase && ($admin || !in_array($type, self::OFFICIAL, true)));
        $shapes = Geometry::preview($records->filter(fn ($r) => is_array($r->data['geometry'] ?? null)
            && in_array($r->type, ['diagnosis', 'lot'], true)));
        return view('legaliza.show', compact('process', 'records', 'files', 'blockers', 'events', 'types', 'admin', 'shapes', 'linkedCases'));
    }

    public function recordForm(Request $request, int $case, string $type, ?int $record = null)
    {
        [$process, $definition] = $this->authorizeRecord($request, $case, $type);
        $records = $this->records($case);
        $entry = $record ? $records->first(fn ($item) => $item->id === $record && $item->type === $type) : null;
        abort_if($record && !$entry, 404);
        $lots = $records->where('type', 'lot');
        $registries = $records->where('type', 'registry');
        return view('legaliza.record', compact('process', 'type', 'definition', 'entry', 'lots', 'registries'));
    }

    private function authorizeRecord(Request $request, int $case, string $type, bool $lock = false): array
    {
        $process = $this->query($request)->when($lock, fn ($q) => $q->lockForUpdate())->find($case);
        $definition = config('legaliza.types')[$type] ?? null;
        abort_unless($process && $definition, 404);
        abort_unless($process->phase === $definition[1], 409, 'O registro pertence a uma etapa diferente da atual.');
        abort_if(in_array($type, self::OFFICIAL, true) && $request->user()->role !== 'admin', 403);
        return [$process, $definition];
    }

    public function saveRecord(Request $request, int $case, string $type, ?int $record = null)
    {
        [, $definition] = $this->authorizeRecord($request, $case, $type);
        [$label, , $singleton, $fields] = $definition;
        $rules = ['label' => 'required|string|max:255'] + array_map(fn ($field) => $field[1], $fields);
        $data = $request->validate($rules, [], array_map(fn ($field) => $field[0], $fields));
        $title = $data['label'];
        unset($data['label']);
        if (filled($data['geometry'] ?? null)) {
            $data['geometry'] = Geometry::parse($data['geometry']);
        }
        if ($type === 'notice' && $data['due_on'] < $data['event_on']) {
            throw ValidationException::withMessages(['due_on' => 'O prazo não pode ser anterior ao marco registrado.']);
        }
        if (in_array($type, ['review', 'return_note'], true) && $data['outcome'] !== 'Aberta'
            && blank($data['response'] ?? null)) {
            throw ValidationException::withMessages(['response' => 'Registre a resposta antes de mudar a situação.']);
        }
        DB::transaction(function () use ($request, $case, $type, $record, $data, $title, $label, $singleton) {
            $this->authorizeRecord($request, $case, $type, true);
            $related = DB::table('legaliza_records')->where('case_id', $case)->where('type', $type);
            if (isset($data['lot_id'])) {
                abort_unless(DB::table('legaliza_records')->where('case_id', $case)->where('type', 'lot')->where('id', $data['lot_id'])->exists(), 422);
            }
            if (isset($data['registry_id'])) {
                abort_unless(DB::table('legaliza_records')->where('case_id', $case)->where('type', 'registry')
                    ->where('id', $data['registry_id'])->exists(), 422);
            }
            $key = ['lot' => 'code', 'title' => 'lot_id'][$type] ?? null;
            if ($key && $related->get()->contains(fn ($r) => (int) $r->id !== $record
                && (string) json_decode($r->data, true)[$key] === (string) $data[$key])) {
                throw ValidationException::withMessages([$key => 'Já existe um registro com este identificador no processo.']);
            }
            $values = ['label' => $title, 'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'actor_id' => $request->user()->id, 'updated_at' => now()];
            if ($record) {
                abort_unless((clone $related)->where('id', $record)->exists(), 404);
                // Official evidence and project revisions retain prior records in full.
                abort_if(in_array($type, [...self::OFFICIAL, 'project'], true), 409, 'Cadastre uma nova versão deste registro.');
                $before = (clone $related)->where('id', $record)->first();
                (clone $related)->where('id', $record)->update($values);
                DB::table('legaliza_records')->insert([
                    'case_id' => $case, 'type' => '_history', 'label' => $label.' · registro #'.$record,
                    'data' => $before->data, 'actor_id' => $before->actor_id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                $replaceable = in_array($type, [...self::OFFICIAL, 'project'], true);
                if ($singleton && !$replaceable && $related->exists()) {
                    throw ValidationException::withMessages(['label' => 'Este registro já existe. Edite o existente.']);
                }
                DB::table('legaliza_records')->insert($values + [
                    'case_id' => $case, 'type' => $type, 'created_at' => now(),
                ]);
            }
            $this->event($request, $case, $label.($record ? ' atualizado' : ' registrado'));
        }, 3);
        return redirect()->route('legaliza.show', $case)->with('message', 'Registro Legaliza salvo.');
    }

    public function advance(Request $request, int $case)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['phase' => 'required|integer|min:0|max:8']);
        DB::transaction(function () use ($request, $case, $data) {
            $process = $this->query($request)->lockForUpdate()->find($case);
            abort_unless($process, 404);
            abort_unless($process->phase === (int) $data['phase'], 409);
            $blockers = Workflow::blockers($process->phase,
                $this->records($case)->groupBy('type'), $this->files($case)->pluck('record_id'));
            if ($blockers) {
                throw ValidationException::withMessages(['phase' => $blockers]);
            }
            DB::table('legaliza_cases')->where('id', $case)->update(['phase' => $process->phase + 1, 'updated_at' => now()]);
            $this->event($request, $case, 'Etapa encerrada: '.config('legaliza.phases')[$process->phase]);
        }, 3);
        return back()->with('message', 'Etapa concluída.');
    }

    public function upload(Request $request, int $case, int $record)
    {
        $process = $this->query($request)->find($case);
        $entry = DB::table('legaliza_records')->where('case_id', $case)->find($record);
        abort_unless($process && $entry, 404);
        $this->authorizeRecord($request, $case, $entry->type);
        $request->validate(['file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240']);
        $file = $request->file('file');
        $name = mb_substr(str_replace(["/", "\\", "\r", "\n"], '_', $file->getClientOriginalName()), 0, 180);
        $path = $file->store('legaliza/'.$case, 'local');
        try {
            DB::transaction(function () use ($request, $case, $record, $entry, $name, $path) {
                $this->authorizeRecord($request, $case, $entry->type, true);
                $files = DB::table('legaliza_files')->where('record_id', $record);
                abort_if((clone $files)->whereNull('deleted_at')->count() >= 100, 422);
                $version = (int) (clone $files)->where('name', $name)->max('version') + 1;
                DB::table('legaliza_files')->insert(['record_id' => $record, 'actor_id' => $request->user()->id,
                    'name' => $name, 'path' => $path, 'version' => $version, 'created_at' => now()]);
                $this->event($request, $case, 'Documento privado anexado, versão '.$version);
            }, 3);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return back()->with('message', 'Documento anexado.');
    }

    public function deleteFile(Request $request, int $case, int $file)
    {
        $process = $this->query($request)->find($case);
        $attachment = DB::table('legaliza_files')->whereNull('deleted_at')->find($file);
        abort_unless($process && $attachment, 404);
        $entry = DB::table('legaliza_records')->where('case_id', $case)->find($attachment->record_id);
        abort_unless($entry, 404);
        $this->authorizeRecord($request, $case, $entry->type);

        $path = DB::transaction(function () use ($request, $case, $file, $entry, $attachment) {
            $this->authorizeRecord($request, $case, $entry->type, true);
            $locked = DB::table('legaliza_files')->where('id', $file)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($locked && (int) $locked->record_id === (int) $entry->id, 404);
            DB::table('legaliza_files')->where('id', $file)->update(['deleted_at' => now()]);
            $this->event($request, $case, 'Documento removido · '.$locked->name.' · versão '.$locked->version);
            return $locked->path;
        }, 3);

        Storage::disk('local')->delete($path);
        return back()->with('message', 'Anexo removido.');
    }

    public function download(Request $request, int $case, int $file)
    {
        abort_unless($this->query($request)->where('id', $case)->exists(), 404);
        $attachment = $this->files($case)->firstWhere('id', $file);
        abort_unless($attachment, 404);
        return Storage::disk('local')->download($attachment->path, $attachment->name, ['Cache-Control' => 'private, no-store']);
    }

    public function export(Request $request, int $case, string $format)
    {
        $process = $this->query($request)->find($case);
        abort_unless($process, 404);
        $records = $this->records($case)->where('type', '<>', '_history')->values();
        $files = $this->files($case)->map(fn ($f) => [
            'id' => $f->id, 'record_id' => $f->record_id, 'name' => $f->name, 'version' => $f->version,
            'url' => route('legaliza.download', [$case, $f->id]),
        ]);
        if ($format === 'minutas-notificacao') {
            return response()->view('legaliza.notices', compact('process', 'records'))
                ->header('Cache-Control', 'private, no-store');
        }
        if ($format === 'minuta-crf') {
            return response()->view('legaliza.crf', compact('process', 'records'))
                ->header('Cache-Control', 'private, no-store');
        }
        $features = $records->filter(fn ($r) => !empty($r->data['geometry']))->map(fn ($r) => [
            'type' => 'Feature', 'geometry' => $r->data['geometry'], 'properties' => ['name' => $r->label, 'type' => $r->type],
        ])->values();
        if ($format === 'tar') {
            $directory = Storage::disk('local')->path('legaliza-exports');
            if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
                abort(500, 'Não foi possível preparar a exportação.');
            }
            $path = $directory.'/'.\Illuminate\Support\Str::uuid().'.tar';
            try {
                $archive = new \PharData($path);
                $archive->addFromString('dossie.json', json_encode([
                    'case' => $process, 'records' => $records, 'attachments' => $files,
                ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $archive->addFromString('mapa.geojson', json_encode([
                    'type' => 'FeatureCollection', 'features' => $features,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                $disk = Storage::disk('local');
                foreach ($this->files($case) as $attachment) {
                    $extension = pathinfo($attachment->path, PATHINFO_EXTENSION);
                    $archive->addFile($disk->path($attachment->path), 'documentos/'.$attachment->id.'.'.$extension);
                }
                unset($archive);
            } catch (\Throwable $error) {
                if (is_file($path)) unlink($path);
                throw $error;
            }
            return response()->download($path, $process->code.'.tar', ['Cache-Control' => 'private, no-store'])->setPrivate()->deleteFileAfterSend();
        }
        $data = $format === 'geojson' ? ['type' => 'FeatureCollection', 'features' => $features]
            : ['case' => $process, 'records' => $records, 'attachments' => $files];
        return response()->json($data)->header('Cache-Control', 'private, no-store')
            ->header('Content-Disposition', 'attachment; filename="'.$process->code.'.'.$format.'"');
    }
}
