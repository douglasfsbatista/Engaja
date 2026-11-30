@extends('layouts.app')

@section('content')
<div class="mb-4">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
      <p class="text-uppercase text-muted small mb-1">Pessoas · CAPF</p>
      <h1 class="h4 fw-bold text-engaja mb-2">Inscritos — Como Alfabetizar com Paulo Freire</h1>
      <p class="text-muted mb-0">
        Cadastros recebidos diretamente pelo formulário incorporado (iframe) na Landing Page do curso.
      </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a href="{{ $iframeUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">
        <i class="bi bi-box-arrow-up-right me-1"></i> Abrir formulário
      </a>
      <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#capfIframeModal">
        <i class="bi bi-code-slash me-1"></i> Código do Iframe
      </button>
      <a href="{{ route('capf.inscritos.export', array_merge(request()->query(), ['formato' => 'xlsx'])) }}" class="btn btn-engaja">
        <i class="bi bi-file-earmark-excel me-1"></i> Exportar XLSX
      </a>
      <a href="{{ route('capf.inscritos.export', array_merge(request()->query(), ['formato' => 'csv'])) }}" class="btn btn-outline-dark">
        <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
      </a>
    </div>
  </div>

  {{-- Resumo quantitativo --}}
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Total de inscritos</div>
          <div class="h3 fw-bold text-engaja mb-0 mt-1">{{ number_format($totalFiltrado, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Modalidade Interativa</div>
          <div class="h3 fw-bold text-primary mb-0 mt-1">{{ number_format($totalInterativa, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Modalidade Autoformação</div>
          <div class="h3 fw-bold text-secondary mb-0 mt-1">{{ number_format($totalAutoformacao, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
  </div>

  {{-- Filtros --}}
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('capf.inscritos.index') }}" class="row g-3 align-items-end">
        <div class="col-lg-4 col-md-6">
          <label for="filtro_search" class="form-label small fw-semibold">Buscar</label>
          <input
            type="text"
            id="filtro_search"
            name="search"
            value="{{ $filtros['search'] }}"
            class="form-control form-control-sm"
            placeholder="Nome, CPF, e-mail, WhatsApp ou organização"
          >
        </div>

        <div class="col-lg-2 col-md-6">
          <label for="filtro_modalidade" class="form-label small fw-semibold">Modalidade</label>
          <select id="filtro_modalidade" name="modalidade" class="form-select form-select-sm">
            <option value="">Todas</option>
            @foreach ($modalidades as $codigo => $info)
              <option value="{{ $codigo }}" @selected($filtros['modalidade'] === $codigo)>
                {{ $info['label'] }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_estado" class="form-label small fw-semibold">Estado</label>
          <select id="filtro_estado" name="estado_id" class="form-select form-select-sm">
            <option value="">Todos</option>
            @foreach ($estados as $estado)
              <option value="{{ $estado->id }}" @selected((string) $filtros['estado_id'] === (string) $estado->id)>
                {{ $estado->nome }} ({{ $estado->sigla }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-4 col-md-8">
          <label for="filtro_tipo_org" class="form-label small fw-semibold">Tipo de Organização</label>
          <select id="filtro_tipo_org" name="tipo_organizacao" class="form-select form-select-sm">
            <option value="">Todos</option>
            @foreach ($tiposOrganizacao as $tipo)
              <option value="{{ $tipo }}" @selected($filtros['tipo_organizacao'] === $tipo)>
                {{ $tipo }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_de" class="form-label small fw-semibold">Inscrito de</label>
          <input type="date" id="filtro_de" name="de" value="{{ $filtros['de'] }}" class="form-control form-control-sm">
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_ate" class="form-label small fw-semibold">Até</label>
          <input type="date" id="filtro_ate" name="ate" value="{{ $filtros['ate'] }}" class="form-control form-control-sm">
        </div>

        <div class="col-lg-8 col-md-4 d-flex gap-2 justify-content-md-end">
          <button type="submit" class="btn btn-sm btn-engaja px-3">Filtrar</button>
          <a href="{{ route('capf.inscritos.index') }}" class="btn btn-sm btn-light border">Limpar</a>
        </div>
      </form>
    </div>
  </div>

  @php
      $columns = [
          ['field' => 'nome_completo', 'headerName' => 'Nome completo', 'minWidth' => 210, 'flex' => 2],
          ['field' => 'cpf', 'headerName' => 'CPF', 'minWidth' => 135, 'flex' => 1],
          ['field' => 'data_nascimento', 'headerName' => 'Nascimento', 'minWidth' => 115, 'flex' => 1],
          ['field' => 'email', 'headerName' => 'E-mail', 'minWidth' => 200, 'flex' => 2],
          ['field' => 'whatsapp', 'headerName' => 'WhatsApp', 'minWidth' => 145, 'flex' => 1],
          ['field' => 'localidade', 'headerName' => 'Cidade / UF', 'minWidth' => 165, 'flex' => 1.5],
          ['field' => 'tipo_organizacao', 'headerName' => 'Tipo de Organização', 'minWidth' => 190, 'flex' => 1.5],
          ['field' => 'organizacao', 'headerName' => 'Organização', 'minWidth' => 180, 'flex' => 1.5],
          ['field' => 'modalidade_badge', 'headerName' => 'Modalidade', 'minWidth' => 165, 'flex' => 1.2, 'html' => true],
          ['field' => 'created_at', 'headerName' => 'Inscrito em', 'minWidth' => 140, 'flex' => 1],
      ];

      $rows = $inscritos->getCollection()->map(function ($inscrito) {
          $municipio = $inscrito->municipio?->nome;
          $sigla = $inscrito->estado?->sigla;
          $localidade = $municipio && $sigla ? "{$municipio} - {$sigla}" : ($municipio ?? $sigla ?? '-');
          $isInterativa = $inscrito->modalidade === \App\Models\CapfParticipante::MODALIDADE_INTERATIVA;
          $badgeClass = $isInterativa ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle';

          return [
              'id' => $inscrito->id,
              'nome_completo' => $inscrito->nome_completo,
              'cpf' => $inscrito->cpf_formatado,
              'data_nascimento' => $inscrito->data_nascimento_formatada,
              'email' => $inscrito->email,
              'whatsapp' => $inscrito->whatsapp_formatado,
              'localidade' => $localidade,
              'tipo_organizacao' => $inscrito->tipo_organizacao,
              'organizacao' => $inscrito->organizacao,
              'modalidade_badge' => '<span class="badge '.$badgeClass.'">'.e($inscrito->modalidade_label).'</span>',
              'created_at' => $inscrito->created_at?->format('d/m/Y H:i') ?? '-',
          ];
      })->values();
  @endphp

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <x-data-table
        id="grid-capf-inscritos"
        :columns="$columns"
        :rows="$rows"
        :pagination="false"
      />
    </div>
  </div>

  @if ($inscritos->hasPages())
    <div class="mt-3">
      {{ $inscritos->links() }}
    </div>
  @endif
</div>

{{-- Modal com código pronto para Joomla / SP Page Builder --}}
<div class="modal fade" id="capfIframeModal" tabindex="-1" aria-labelledby="capfIframeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-engaja text-white">
        <h5 class="modal-title" id="capfIframeModalLabel">Código do Iframe para Joomla / SP Page Builder</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-2">
          Cole o trecho HTML abaixo em um módulo <strong>HTML Personalizado</strong> ou bloco <strong>Raw HTML</strong> do SP Page Builder no Joomla. O script ajusta a altura do iframe automaticamente e redireciona a página principal do Joomla para a URL de confirmação da modalidade escolhida ao concluir o cadastro.
        </p>
        @php
            $snippet = <<<HTML
<iframe
  id="capf-inscricao-iframe"
  src="{$iframeUrl}"
  title="Formulário de Inscrição - Como Alfabetizar com Paulo Freire"
  style="width: 100%; max-width: 540px; min-height: 1180px; border: 0; background: transparent; display: block; margin: 0 auto;"
  loading="lazy"
></iframe>
<script>
  window.addEventListener('message', function (event) {
    var iframe = document.getElementById('capf-inscricao-iframe');
    if (!iframe || !event.data) return;
    var expectedOrigin = new URL(iframe.src, window.location.href).origin;
    if (event.origin !== expectedOrigin) return;

    if (event.data.type === 'capf-iframe-resize' && Number(event.data.height) > 0) {
      iframe.style.height = Number(event.data.height) + 'px';
    }

    if (event.data.type === 'capf-iframe-scroll-top') {
      iframe.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (event.data.type === 'capf-inscricao-sucesso' && typeof event.data.redirectUrl === 'string' && /^https?:\/\//i.test(event.data.redirectUrl)) {
      window.location.href = event.data.redirectUrl;
    }
  });
</script>
HTML;
        @endphp
        <textarea id="capfIframeSnippet" class="form-control font-monospace small" rows="18" readonly>{{ $snippet }}</textarea>
        <div class="form-text mt-2">
          Em produção, configure <code>CAPF_IFRAME_ALLOWED_ORIGINS</code> no <code>.env</code> com o domínio do Joomla (ex.: <code>https://seusite.org.br</code>) e as chaves do reCAPTCHA v2 (<code>CAPF_RECAPTCHA_SITE_KEY</code> e <code>CAPF_RECAPTCHA_SECRET_KEY</code>).
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-engaja" id="copyCapfSnippetBtn">Copiar código</button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.getElementById('copyCapfSnippetBtn')?.addEventListener('click', async function () {
    const textarea = document.getElementById('capfIframeSnippet');
    if (!textarea) return;

    try {
        await navigator.clipboard.writeText(textarea.value);
        this.textContent = 'Copiado!';
        setTimeout(() => { this.textContent = 'Copiar código'; }, 2000);
    } catch {
        textarea.select();
        document.execCommand('copy');
    }
});
</script>
@endpush
@endsection
