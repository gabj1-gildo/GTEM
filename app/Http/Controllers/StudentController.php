<?php

namespace App\Http\Controllers;

use App\Actions\Student\CreateStudentAction;
use App\Actions\Student\GenerateAuthorizationTermAction;
use App\Actions\Student\GetStudentDetailsAction;
use App\Actions\Student\InactivateStudentAction;
use App\Actions\Student\ListStudentsAction;
use App\Actions\Student\UpdateStudentAction;
use App\Actions\Student\UploadSignedTermAction;
use App\Actions\Student\ViewSignedTermAction;
use App\Http\Requests\Student\InactivateStudentRequest;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Requests\Student\UploadSignedTermRequest;
use App\Models\Aluno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request, ListStudentsAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Students/Index', $data);
    }

    public function store(StoreStudentRequest $request, CreateStudentAction $action): RedirectResponse
    {
        $result = $action->execute($request->validated());

        return redirect()->route('alunos.index')
            ->with($result['em_espera'] ? 'warning' : 'success', $result['mensagem'])
            ->with('termo_emitido', $result['termo_emitido'] ?? null);
    }

    public function show(Aluno $aluno, GetStudentDetailsAction $action): JsonResponse
    {
        return response()->json($action->execute($aluno));
    }

    public function update(UpdateStudentRequest $request, Aluno $aluno, UpdateStudentAction $action): RedirectResponse
    {
        $action->execute($aluno, $request->validated());

        return redirect()->route('alunos.index')
            ->with('success', 'Cadastro do estudante atualizado com sucesso!');
    }

    public function destroy(InactivateStudentRequest $request, Aluno $aluno, InactivateStudentAction $action): RedirectResponse
    {
        $result = $action->execute($aluno, $request->validated());

        return redirect()->route('alunos.index')
            ->with('success', $result['mensagem']);
    }

    public function termoPdf(Request $request, Aluno $aluno, GenerateAuthorizationTermAction $action): HttpResponse
    {
        return $action->execute($aluno, $request->boolean('inline'));
    }

    public function termoDados(Aluno $aluno): JsonResponse
    {
        return response()->json([
            'termo' => \App\Support\TermoTransporteData::fromAluno($aluno),
            'config' => config('termo_transporte'),
        ]);
    }

    public function uploadSignedTerm(UploadSignedTermRequest $request, Aluno $aluno, UploadSignedTermAction $action): RedirectResponse
    {
        $action->execute($aluno, $request->file('termo_assinado'), $request->input('matricula_id'));

        return back()->with('success', 'Termo de matrícula assinado anexado com sucesso ao prontuário do estudante!');
    }

    public function viewSignedTerm(Request $request, Aluno $aluno, ViewSignedTermAction $action): StreamedResponse
    {
        return $action->execute($aluno, $request->integer('matricula_id') ?: null);
    }
}
