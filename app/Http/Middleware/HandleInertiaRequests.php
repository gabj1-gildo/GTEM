<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $anosLetivos = \Illuminate\Support\Facades\Cache::remember('shared_anos_letivos_arr', 3600, function () {
            return \App\Models\AnoLetivo::orderBy('ano', 'desc')
                ->get(['id', 'ano', 'nome', 'ativo', 'status', 'permite_rematricula'])
                ->toArray();
        });
        $anoAtivo = collect($anosLetivos)->firstWhere('ativo', true) ?? ($anosLetivos[0] ?? null);
        $anoSelecionado = (int) ($request->session()->get('ano_letivo_selecionado') ?: ($anoAtivo['ano'] ?? 2026));

        $user = $request->user();
        $notifications = $user
            ? \Illuminate\Support\Facades\Cache::remember("shared_user_notifs_{$user->id}", 60, function () use ($user) {
                return (new \App\Actions\Notification\GetSystemNotificationsAction())->execute($user);
            })
            : ['unread_count' => 0, 'items' => []];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'notifications' => $notifications,
            'instituicao' => config('gtem'),
            'ano_letivo' => [
                'ativo' => is_array($anoAtivo) ? ($anoAtivo['ano'] ?? 2026) : ($anoAtivo?->ano ?? 2026),
                'selecionado' => $anoSelecionado,
                'anos' => $anosLetivos,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'termo_emitido' => fn () => $request->session()->get('termo_emitido'),
            ],
        ];
    }
}
