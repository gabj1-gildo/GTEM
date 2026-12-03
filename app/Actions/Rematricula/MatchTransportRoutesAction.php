<?php

namespace App\Actions\Rematricula;

use App\Models\BairroComunidade;
use App\Models\Linha;
use Illuminate\Database\Eloquent\Collection;

class MatchTransportRoutesAction
{
    /**
     * Localiza as linhas de transporte que atendem o bairro/comunidade, escola e turno informados.
     *
     * @param string|int|null $bairro Nome ou ID do bairro
     * @param int|null $escolaId ID da escola
     * @param string|null $turno Turno pretendido ('MANHA', 'TARDE', 'INTEGRAL')
     * @return Collection<int, Linha>
     */
    public function execute(string|int|null $bairro, ?int $escolaId = null, ?string $turno = null): Collection
    {
        if (empty($bairro)) {
            return new Collection();
        }

        // 1. Identifica o BairroComunidade
        $bairroLimpo = strtolower(trim((string) $bairro));
        $bairroModel = is_numeric($bairro)
            ? BairroComunidade::find((int) $bairro)
            : BairroComunidade::whereRaw('LOWER(nome) = ?', [$bairroLimpo])
                ->orWhere('nome', '=', trim((string) $bairro))
                ->first();

        $query = Linha::query();

        // Se encontrou o bairro estruturado, filtra pelas linhas vinculadas ao bairro e turno
        if ($bairroModel) {
            $query->whereHas('bairros', function ($q) use ($bairroModel, $turno) {
                $q->where('bairros_comunidades.id', $bairroModel->id);
                if ($turno) {
                    $q->where(function ($sub) use ($turno) {
                        $sub->where('linha_bairros.turno', $turno)
                            ->orWhere('linha_bairros.turno', 'AMBOS')
                            ->orWhereNull('linha_bairros.turno');
                    });
                }
            });
        } else {
            // Busca textual de fallback nas observações ou nome da linha
            $nomeLimpo = trim((string) $bairro);
            $query->where(function ($q) use ($nomeLimpo) {
                $q->where('nome', 'ilike', "%{$nomeLimpo}%")
                  ->orWhere('observacoes', 'ilike', "%{$nomeLimpo}%");
            });
        }

        // 2. Filtra por escola vinculada, se informada
        if ($escolaId) {
            $query->where(function ($q) use ($escolaId) {
                // Linhas que atendem especificamente esta escola
                $q->whereHas('escolas', function ($sub) use ($escolaId) {
                    $sub->where('escolas.id', $escolaId);
                })
                // Ou linhas que não possuem nenhuma restrição de escola cadastrada (itinerário geral)
                ->orWhereDoesntHave('escolas');
            });
        }

        return $query->with(['escolas:id,nome', 'bairros:id,nome,zona'])->orderBy('nome')->get();
    }
}
