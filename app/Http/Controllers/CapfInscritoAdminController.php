<?php

namespace App\Http\Controllers;

use App\Exports\CapfParticipantesExport;
use App\Models\CapfParticipante;
use App\Models\Estado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CapfInscritoAdminController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->extrairFiltros($request);
        $baseQuery = $this->buildFilteredQuery($filtros);

        $totalFiltrado = (clone $baseQuery)->count();
        $totalInterativa = (clone $baseQuery)
            ->where('modalidade', CapfParticipante::MODALIDADE_INTERATIVA)
            ->count();
        $totalAutoformacao = (clone $baseQuery)
            ->where('modalidade', CapfParticipante::MODALIDADE_AUTOFORMACAO)
            ->count();

        $inscritos = $baseQuery
            ->with(['estado:id,nome,sigla', 'municipio:id,nome'])
            ->latest('created_at')
            ->paginate(25)
            ->appends($request->query());

        $estados = Estado::query()
            ->orderBy('nome')
            ->get(['id', 'nome', 'sigla']);

        return view('capf.inscritos.index', [
            'inscritos' => $inscritos,
            'filtros' => $filtros,
            'estados' => $estados,
            'tiposOrganizacao' => config('engaja.organizacoes'),
            'modalidades' => config('capf.modalidades'),
            'totalFiltrado' => $totalFiltrado,
            'totalInterativa' => $totalInterativa,
            'totalAutoformacao' => $totalAutoformacao,
            'iframeUrl' => route('capf.inscricao.create'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filtros = $this->extrairFiltros($request);
        $formato = strtolower((string) $request->query('formato', 'xlsx'));
        $isCsv = $formato === 'csv';

        $extensao = $isCsv ? 'csv' : 'xlsx';
        $writerType = $isCsv ? ExcelWriter::CSV : ExcelWriter::XLSX;
        $arquivo = 'capf_inscritos_'.now()->format('Ymd_His').'.'.$extensao;

        return Excel::download(
            new CapfParticipantesExport($this->buildFilteredQuery($filtros)),
            $arquivo,
            $writerType
        );
    }

    /**
     * @return array{
     *     search: string,
     *     modalidade: string,
     *     estado_id: string,
     *     tipo_organizacao: string,
     *     de: string,
     *     ate: string
     * }
     */
    private function extrairFiltros(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'modalidade' => trim((string) $request->query('modalidade', '')),
            'estado_id' => trim((string) $request->query('estado_id', '')),
            'tipo_organizacao' => trim((string) $request->query('tipo_organizacao', '')),
            'de' => trim((string) $request->query('de', '')),
            'ate' => trim((string) $request->query('ate', '')),
        ];
    }

    /**
     * @param  array{
     *     search: string,
     *     modalidade: string,
     *     estado_id: string,
     *     tipo_organizacao: string,
     *     de: string,
     *     ate: string
     * }  $filtros
     * @return Builder<CapfParticipante>
     */
    private function buildFilteredQuery(array $filtros): Builder
    {
        return CapfParticipante::query()
            ->when($filtros['search'] !== '', function (Builder $query) use ($filtros): void {
                $termo = mb_strtolower($filtros['search'], 'UTF-8');
                $digitos = preg_replace('/\D+/', '', $filtros['search']) ?? '';

                $query->where(function (Builder $sub) use ($termo, $digitos): void {
                    $sub->whereRaw('LOWER(nome_completo) LIKE ?', ["%{$termo}%"])
                        ->orWhereRaw('LOWER(email) LIKE ?', ["%{$termo}%"])
                        ->orWhereRaw('LOWER(organizacao) LIKE ?', ["%{$termo}%"]);

                    if ($digitos !== '') {
                        $sub->orWhere('cpf', 'like', "%{$digitos}%")
                            ->orWhere('whatsapp', 'like', "%{$digitos}%");
                    }
                });
            })
            ->when(
                $filtros['modalidade'] !== '',
                fn (Builder $query) => $query->where('modalidade', $filtros['modalidade'])
            )
            ->when(
                $filtros['estado_id'] !== '' && ctype_digit($filtros['estado_id']),
                fn (Builder $query) => $query->where('estado_id', (int) $filtros['estado_id'])
            )
            ->when(
                $filtros['tipo_organizacao'] !== '',
                fn (Builder $query) => $query->where('tipo_organizacao', $filtros['tipo_organizacao'])
            )
            ->when(
                $filtros['de'] !== '',
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filtros['de'])
            )
            ->when(
                $filtros['ate'] !== '',
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filtros['ate'])
            );
    }
}
