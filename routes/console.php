<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('asc:admin {email} {--name=Administrador}', function () {
    $email = strtolower($this->argument('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
        $this->error('Informe um e-mail válido ainda não cadastrado.');
        return 1;
    }
    $password = $this->secret('Senha (mínimo 8 caracteres)');
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $this->error('Informe uma senha de 8 a 72 caracteres.');
        return 1;
    }
    User::create(['name' => $this->option('name'), 'email' => $email,
        'password' => $password, 'role' => 'admin', 'active' => true]);
    $this->info('Administrador criado.');
    return 0;
});

Artisan::command('legaliza:demo {admin_email}', function () {
    $admin = User::where('email', $this->argument('admin_email'))->where('role', 'admin')->where('active', true)->first();
    if (!$admin) {
        $this->error('Informe o e-mail de um administrador ativo.');
        return 1;
    }

    $database = Illuminate\Support\Facades\DB::class;
    $storage = Illuminate\Support\Facades\Storage::disk('local');
    if ($database::table('legaliza_cases')->where('code', 'LEGALIZA-DEMO-001')->exists()) {
        $this->info('O processo de demonstração já existe.');
        return 0;
    }
    $fixtures = json_decode(file_get_contents(database_path('fixtures/legaliza-demo.json')), true, flags: JSON_THROW_ON_ERROR);
    $proof = file_get_contents(database_path('fixtures/comprovante-ficticio.pdf'));
    $finishPhase = function (int $case, int $phase, int $actor) use ($database): void {
        $records = $database::table('legaliza_records')->where('case_id', $case)->orderBy('id')->get()
            ->each(fn ($r) => $r->data = json_decode($r->data, true, flags: JSON_THROW_ON_ERROR));
        $evidence = $database::table('legaliza_files')->whereNull('deleted_at')
            ->whereIn('record_id', $records->pluck('id'))->pluck('record_id');
        $errors = App\Legaliza\Workflow::blockers($phase, $records->groupBy('type'), $evidence);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors));
        }
        $database::table('legaliza_cases')->where('id', $case)->update(['phase' => $phase + 1, 'updated_at' => now()]);
        $database::table('legaliza_events')->insert([
            'case_id' => $case, 'actor_id' => $actor, 'created_at' => now(),
            'message' => 'Simulação concluída: '.config('legaliza.phases')[$phase],
        ]);
    };
    $paths = [];
    try {
        $case = $database::transaction(function () use ($database, $admin, $fixtures, $proof, $storage, $finishPhase, &$paths) {
            $case = $database::table('legaliza_cases')->insertGetId([
                'code' => 'LEGALIZA-DEMO-001', 'name' => 'Núcleo Horizonte (fictício)', 'municipality' => 'Salvador / BA (simulação)',
                'assignee_id' => $admin->id, 'phase' => 0, 'demo' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $phase = 0;
            $references = [];
            foreach ($fixtures as $fixture) {
                $step = config('legaliza.types')[$fixture['type']][1];
                if ($step !== $phase) {
                    $finishPhase($case, $phase++, $admin->id);
                }
                $data = $fixture['data'];
                foreach (['lot_id', 'registry_id'] as $key) {
                    if (isset($data[$key])) {
                        $data[$key] = $references[$data[$key]];
                    }
                }
                $id = $database::table('legaliza_records')->insertGetId([
                    'case_id' => $case, 'type' => $fixture['type'], 'label' => $fixture['label'],
                    'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'actor_id' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($fixture['type'] === 'registry') {
                    $references['@origem'] = $id;
                }
                if ($fixture['type'] === 'lot') {
                    $references['@'.$data['code']] = $id;
                }
                if ($fixture['evidence']) {
                    $path = 'legaliza/'.$case.'/demo-'.$id.'-'.Illuminate\Support\Str::uuid().'.pdf';
                    $storage->put($path, $proof);
                    $paths[] = $path;
                    $database::table('legaliza_files')->insert([
                        'record_id' => $id, 'actor_id' => $admin->id, 'name' => 'comprovante-ficticio.pdf',
                        'path' => $path, 'version' => 1, 'created_at' => now(),
                    ]);
                }
            }
            $finishPhase($case, $phase, $admin->id);
            return $case;
        });
    } catch (\Throwable $error) {
        $storage->delete($paths);
        throw $error;
    }

    $this->info('Processo fictício concluído: LEGALIZA-DEMO-001 (#'.$case.').');
    return 0;
})->purpose('Carregar um caso inteiramente fictício de homologação do Legaliza');

