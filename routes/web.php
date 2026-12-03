<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RematriculaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. PORTAL PÚBLICO DA FAMÍLIA (Rota Raiz do GTEM)
|--------------------------------------------------------------------------
|
| A raiz do sistema entrega diretamente o Portal da Família para rematrícula
| e acompanhamento do transporte escolar municipal.
|
*/
Route::get('/', [RematriculaController::class, 'index'])->name('home');
Route::get('/rematricula', [RematriculaController::class, 'index'])->name('rematricula.index');
Route::get('/portal-da-familia', fn () => redirect()->route('home', [], 301));
Route::get('/familia', fn () => redirect()->route('home', [], 301));

Route::post('/rematricula/consultar', [RematriculaController::class, 'consultar'])->name('rematricula.consultar');
Route::post('/rematricula/acompanhar', [RematriculaController::class, 'acompanhar'])->name('rematricula.acompanhar');
Route::post('/rematricula/enviar', [RematriculaController::class, 'enviar'])->name('rematricula.enviar');
Route::get('/rematricula/protocolo/{protocolo}/itens/{item}/termo-pdf', [RematriculaController::class, 'termoPdf'])
    ->where('protocolo', '.+')
    ->name('rematricula.termo-pdf');

/*
|--------------------------------------------------------------------------
| 2. AUTENTICAÇÃO E CONVITES (Área de Acesso SEMED)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| 3. MÓDULOS OPERACIONAIS E ADMINISTRATIVOS PROTEGIDOS
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureActiveUser::class])->group(function () {
    Route::post('/ano-letivo/selecionar', [\App\Http\Controllers\AnoLetivoController::class, 'selecionar'])->name('ano-letivo.selecionar');
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');

    // 1. Consulta Essencial de Passageiros e Operação de Frequência (Admin, Atendente, Motorista, Monitor)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,atendente,motorista,monitor')->group(function () {
        Route::get('/frequencia', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('frequencia.index');
        Route::post('/frequencia', [\App\Http\Controllers\AttendanceController::class, 'store'])->name('frequencia.store');

        Route::resource('alunos', \App\Http\Controllers\StudentController::class)->only(['index']);
    });

    // 2. Consulta de Escalas de Trabalho (Admin, Atendente, Motorista)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,atendente,motorista')->group(function () {
        Route::get('/planejamento-escalas', [\App\Http\Controllers\EscalaPlanningController::class, 'index'])->name('planejamento-escalas.index');
    });

    // 3. Consulta de Rotas e Itinerários (Admin, Atendente)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,atendente')->group(function () {
        Route::resource('linhas', \App\Http\Controllers\RouteController::class)->only(['index', 'show']);
    });

    // 4. Consulta de Manutenções e Registro de Abastecimentos (Admin, Gestor de Frota, Atendente, Motorista)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,gestor_frota,atendente,motorista')->group(function () {
        Route::resource('abastecimentos', \App\Http\Controllers\AbastecimentoController::class)
            ->parameters(['abastecimentos' => 'abastecimento'])
            ->only(['index', 'store']);
        Route::resource('manutencoes', \App\Http\Controllers\MaintenanceController::class)
            ->parameters(['manutencoes' => 'manutencao'])
            ->only(['index']);
    });

    // 5. Gestão Plena de Frota, Manutenções, Abastecimentos e Relatórios (Admin, Gestor de Frota, Atendente)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,gestor_frota,atendente')->group(function () {
        Route::resource('veiculos', \App\Http\Controllers\VehicleController::class);
        Route::resource('abastecimentos', \App\Http\Controllers\AbastecimentoController::class)
            ->parameters(['abastecimentos' => 'abastecimento'])
            ->only(['update', 'destroy']);
        Route::post('/manutencoes/troca-oleo', [\App\Http\Controllers\MaintenanceController::class, 'trocaOleo'])->name('manutencoes.troca-oleo');
        Route::resource('manutencoes', \App\Http\Controllers\MaintenanceController::class)
            ->parameters(['manutencoes' => 'manutencao'])
            ->only(['store', 'destroy']);

        Route::get('/relatorios', [\App\Http\Controllers\ReportController::class, 'index'])->name('relatorios.index');
        Route::get('/relatorios/exportar-xlsx', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('relatorios.export-xlsx');
        Route::get('/relatorios/exportar-csv', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('relatorios.export-csv');
    });

    // 6. Gestão Administrativa, Matrículas, Alunos, Escolas, Bairros, Linhas, Condutores e Escalas (Admin, Atendente)
    Route::middleware(\App\Http\Middleware\EnsureRole::class . ':admin,atendente')->group(function () {
        Route::get('alunos/{aluno}/termo-pdf', [\App\Http\Controllers\StudentController::class, 'termoPdf'])->name('alunos.termo-pdf');
        Route::get('alunos/{aluno}/termo-dados', [\App\Http\Controllers\StudentController::class, 'termoDados'])->name('alunos.termo-dados');
        Route::get('alunos/{aluno}/termo-assinado', [\App\Http\Controllers\StudentController::class, 'viewSignedTerm'])->name('alunos.termo-assinado.show');
        Route::post('alunos/{aluno}/termo-assinado', [\App\Http\Controllers\StudentController::class, 'uploadSignedTerm'])->name('alunos.termo-assinado.store');
        Route::resource('alunos', \App\Http\Controllers\StudentController::class)->only(['show', 'store', 'update', 'destroy']);

        Route::resource('escolas', \App\Http\Controllers\EscolaController::class);
        Route::resource('bairros', \App\Http\Controllers\BairroController::class)->except(['create', 'edit', 'show']);
        Route::get('/zoneamento/bairros', [\App\Http\Controllers\EscolaController::class, 'listarBairros'])->name('zoneamento.bairros');

        Route::post('/linhas/clonar-ano', [\App\Http\Controllers\RouteController::class, 'clonarAno'])->name('linhas.clonar-ano');
        Route::resource('linhas', \App\Http\Controllers\RouteController::class)->only(['store', 'update', 'destroy']);

        Route::get('/anos-letivos', [\App\Http\Controllers\AnoLetivoController::class, 'index'])->name('anos-letivos.index');
        Route::post('/anos-letivos', [\App\Http\Controllers\AnoLetivoController::class, 'store'])->name('anos-letivos.store');
        Route::put('/anos-letivos/{anoLetivo}', [\App\Http\Controllers\AnoLetivoController::class, 'update'])->name('anos-letivos.update');
        Route::post('/anos-letivos/{anoLetivo}/tornar-ativo', [\App\Http\Controllers\AnoLetivoController::class, 'tornarAtivo'])->name('anos-letivos.tornar-ativo');
        Route::post('/anos-letivos/{anoLetivo}/toggle-rematricula', [\App\Http\Controllers\AnoLetivoController::class, 'toggleRematricula'])->name('anos-letivos.toggle-rematricula');

        Route::get('/admin/rematriculas', [\App\Http\Controllers\AdminRematriculaController::class, 'index'])->name('admin.rematriculas.index');
        Route::post('/admin/rematriculas/{rematricula}/deferir', [\App\Http\Controllers\AdminRematriculaController::class, 'deferir'])->name('admin.rematriculas.deferir');
        Route::post('/admin/rematriculas/{rematricula}/indeferir', [\App\Http\Controllers\AdminRematriculaController::class, 'indeferir'])->name('admin.rematriculas.indeferir');
        Route::post('/admin/rematriculas/responsaveis/{responsavel}/regerar-codigo', [\App\Http\Controllers\AdminRematriculaController::class, 'regerarCodigo'])->name('admin.rematriculas.regerar-codigo');
        Route::post('/admin/rematriculas/itens/{item}/alterar-linha', [\App\Http\Controllers\AdminRematriculaController::class, 'alterarLinha'])->name('admin.rematriculas.itens.alterar-linha');
        Route::put('/admin/rematriculas/itens/{item}', [\App\Http\Controllers\AdminRematriculaController::class, 'atualizarItem'])->name('admin.rematriculas.itens.update');
        Route::get('/admin/rematriculas/itens/{item}/termo-pdf', [\App\Http\Controllers\AdminRematriculaController::class, 'termoPdf'])->name('admin.rematriculas.itens.termo-pdf');

        Route::resource('motoristas', \App\Http\Controllers\DriverController::class)
            ->parameters(['motoristas' => 'motorista']);
        Route::post('/monitores', [\App\Http\Controllers\DriverController::class, 'storeMonitor'])->name('monitores.store');
        Route::put('/monitores/{monitor}', [\App\Http\Controllers\DriverController::class, 'updateMonitor'])->name('monitores.update');
        Route::delete('/monitores/{monitor}', [\App\Http\Controllers\DriverController::class, 'destroyMonitor'])->name('monitores.destroy');
        Route::post('/escalas', [\App\Http\Controllers\DriverController::class, 'storeEscala'])->name('escalas.store');
        Route::delete('/escalas/{escala}', [\App\Http\Controllers\DriverController::class, 'destroyEscala'])->name('escalas.destroy');

        Route::post('/planejamento-escalas/gerar', [\App\Http\Controllers\EscalaPlanningController::class, 'gerar'])->name('planejamento-escalas.gerar');
        Route::post('/planejamento-escalas/substituir', [\App\Http\Controllers\EscalaPlanningController::class, 'substituir'])->name('planejamento-escalas.substituir');
    });

    // 7. Governança, Usuários (Inativação/Reativação sem exclusão) e Auditoria (Exclusivo Admin)
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        Route::get('/auditoria', [\App\Http\Controllers\AuditController::class, 'index'])->name('auditoria.index');
        Route::get('/auditoria/exportar-csv', [\App\Http\Controllers\AuditController::class, 'exportCsv'])->name('auditoria.export-csv');

        Route::post('/usuarios/convites', [\App\Http\Controllers\UserInvitationController::class, 'store'])->name('usuarios.convites.store');
        Route::delete('/usuarios/convites/{convite}', [\App\Http\Controllers\UserInvitationController::class, 'destroy'])->name('usuarios.convites.destroy');

        Route::resource('usuarios', \App\Http\Controllers\UserController::class)
            ->parameters(['usuarios' => 'usuario'])
            ->only(['index', 'store', 'update']);
        Route::patch('/usuarios/{usuario}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])->name('usuarios.toggle-status');
        Route::post('/usuarios/{usuario}/encerrar-sessao', [\App\Http\Controllers\UserController::class, 'terminateSession'])->name('usuarios.encerrar-sessao');
    });

    // 8. Meu Perfil (Nome, E-mail e Senha — sem exclusão de conta)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
