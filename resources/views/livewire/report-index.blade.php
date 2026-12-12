<div @if($isStaff) wire:poll.6s.visible @endif>
    @if($isStaff)
        <div class="stat-grid">
            @foreach(\App\Enums\ReportStatus::cases() as $state)
                <div class="panel stat-card">
                    <x-status-badge :status="$state" />
                    <span class="stat-number">{{ $counts->get($state->value, 0) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <section @class(['panel overflow-hidden', 'mt-6' => $isStaff]) aria-labelledby="list-heading">
        <div class="list-heading">
            <div>
                <h2 id="list-heading" class="section-title">{{ $isStaff ? 'Gelen bildirimler' : 'Gönderilen bildirimler' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $reports->total() }} bildirim</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <label>
                    <span class="sr-only">Duruma göre filtrele</span>
                    <select class="control filter" wire:model.live="status">
                        <option value="">Tüm durumlar</option>
                        @foreach(\App\Enums\ReportStatus::cases() as $state)
                            <option value="{{ $state->value }}">{{ $state->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="sr-only">Türe göre filtrele</span>
                    <select class="control filter" wire:model.live="type">
                        <option value="">Tüm türler</option>
                        @foreach(\App\Enums\ReportType::cases() as $kind)
                            <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        <div class="report-table">
            <div class="report-row table-head" aria-hidden="true">
                <span>Bildirim</span><span>Konum</span><span>Durum</span><span> </span>
            </div>
            @forelse($reports as $report)
                <article class="report-row" wire:key="report-{{ $report->id }}">
                    <div class="min-w-0">
                        <p class="row-meta">{{ $report->reference() }} <span aria-hidden="true">·</span> {{ $report->type->label() }}</p>
                        <h3 class="mt-1 text-sm font-bold leading-5 text-slate-900"><a href="{{ route('reports.show', $report) }}" class="title-link">{{ $report->title }}</a></h3>
                        @if($isStaff) <p class="mt-1 text-xs text-slate-500">{{ $report->reporter->name }}</p> @endif
                    </div>
                    <div class="row-location"><p>{{ $report->building }}</p><p class="mt-1 text-xs text-slate-500">{{ $report->room }}</p></div>
                    <div class="row-status"><x-status-badge :status="$report->status" /></div>
                    <a href="{{ route('reports.show', $report) }}" class="row-action" aria-label="{{ $report->reference() }} ayrıntıları">İncele <span aria-hidden="true">→</span></a>
                </article>
            @empty
                <p class="px-6 py-10 text-center text-sm text-slate-600">Bu seçim için bildirim bulunamadı.</p>
            @endforelse
        </div>

        @if($reports->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $reports->links() }}</div>
        @endif
    </section>
</div>
