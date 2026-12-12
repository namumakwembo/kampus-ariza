<section class="panel detail-panel" aria-labelledby="progress-title" @unless($isStaff) wire:poll.6s.visible @endunless>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2.5">
        <h2 id="progress-title" class="section-title">Bildirim durumu</h2>
        <x-status-badge :status="$report->status" />
    </div>

    @php($states = \App\Enums\ReportStatus::cases())
    @php($current = array_search($report->status, $states, true))
    <ol class="status-steps">
        @foreach($states as $index => $state)
            <li @if($index === $current) aria-current="step" @endif @class(['step', 'step-done' => $index < $current, 'step-current' => $index === $current])>
                <span class="step-dot" aria-hidden="true">{{ $index < $current ? '✓' : '' }}</span>
                {{ $state->label() }}
            </li>
        @endforeach
    </ol>

    @if($report->staff_note)
        <div class="staff-note">
            <h3 class="text-xs font-bold">Görevli notu</h3>
            <p class="mt-1 whitespace-pre-line wrap-break-word text-sm leading-5">{{ $report->staff_note }}</p>
        </div>
    @endif

    @if(session('progressNotice'))
        <p role="status" class="notice mt-4 mb-0">{{ session('progressNotice') }}</p>
    @endif
    @error('progress') <p class="field-error mt-3" role="alert">{{ $message }}</p> @enderror

    @if($isStaff && ($next = $report->status->next()))
        <form class="detail-content" wire:submit="advance('{{ $next->value }}')">
            <label class="field">
                <span>Öğrenciye not <span class="optional">İsteğe bağlı</span></span>
                <textarea wire:model="note" class="control min-h-20 resize-y" rows="2" maxlength="500" placeholder="Varsa bir sonraki adımı belirtin."></textarea>
                @error('note') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </label>
            <button class="button button-primary mt-3 w-full" type="submit" wire:loading.attr="disabled">
                {{ $next === \App\Enums\ReportStatus::Received ? 'Teslim al' : 'Tamamlandı olarak işaretle' }} <span aria-hidden="true">→</span>
            </button>
        </form>
    @endif

    @can('update', $report)
        <div class="detail-content flex flex-wrap items-center gap-x-4 gap-y-3">
            <a class="button button-secondary" href="{{ route('reports.edit', $report) }}">Düzenle</a>
            <form method="POST" action="{{ route('reports.destroy', $report) }}" x-data x-on:submit="if (!confirm('Bu bildirimi geri çekmek istiyor musunuz?')) $event.preventDefault()">
                @csrf
                @method('DELETE')
                <button class="link-button text-red-700" type="submit">Geri çek</button>
            </form>
        </div>
    @endcan
</section>
