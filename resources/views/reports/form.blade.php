<x-layout :title="$report ? 'Bildirimi düzenle' : 'Yeni bildirim'">
    <a class="back-link" href="{{ $report ? route('reports.show', $report) : route('reports.index') }}">
        <span aria-hidden="true">←</span> {{ $report ? $report->reference() : 'Bildirimlerim' }}
    </a>

    <div class="page-heading form-heading">
        <div>
            <h1>{{ $report ? 'Bildirimi düzenle' : 'Yeni bildirim' }}</h1>
            <p>{{ $report ? 'Görevli bildirimi teslim alana kadar bilgileri düzenleyebilirsiniz.' : 'Kampüste karşılaştığınız bir arızayı veya iletmek istediğiniz bir talebi bildirin.' }}</p>
        </div>
    </div>

    <livewire:report-form :report="$report" />
</x-layout>
