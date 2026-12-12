<x-layout :title="$report->title">
    <a class="back-link" href="{{ route('reports.index') }}">
        <span aria-hidden="true">←</span> {{ auth()->user()->isStaff() ? 'Görevli paneli' : 'Bildirimlerim' }}
    </a>

    <div class="page-heading form-heading">
        <div class="min-w-0">
            <p class="reference">{{ $report->reference() }} <span aria-hidden="true">·</span> {{ $report->type->label() }}</p>
            <h1 class="wrap-break-word">{{ $report->title }}</h1>
        </div>
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_345px]">
        <section class="panel detail-panel" aria-labelledby="report-details">
            <h2 id="report-details" class="section-title">Bildirim ayrıntıları</h2>

            <dl class="detail-grid">
                <div><dt>Kategori</dt><dd>{{ $report->category }}</dd></div>
                <div><dt>Gönderilme</dt><dd><time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->timezone('Europe/Istanbul')->translatedFormat('j F Y · H:i') }}</time></dd></div>
                <div><dt>Bina</dt><dd>{{ $report->building }}</dd></div>
                <div><dt>Oda / alan</dt><dd>{{ $report->room }}</dd></div>
                @if(auth()->user()->isStaff())
                    <div><dt>Gönderen</dt><dd>{{ $report->reporter->name }}</dd></div>
                @endif
            </dl>

            <div class="detail-content">
                <h3 class="text-sm font-bold">Açıklama</h3>
                <p class="mt-2 whitespace-pre-line wrap-break-word text-sm leading-6 text-slate-700">{{ $report->description }}</p>
            </div>

            @if($report->photo_path)
                <div class="detail-content">
                    <h3 class="mb-3 text-sm font-bold">Eklenen fotoğraf</h3>
                    <a class="attached-photo" href="{{ route('reports.photo', $report) }}" aria-label="Bildirimin fotoğrafını aç">
                        <img src="{{ route('reports.photo', $report) }}" alt="Bildirimle gönderilen fotoğraf">
                    </a>
                </div>
            @endif
        </section>

        <livewire:report-progress :report="$report" />
    </div>
</x-layout>
