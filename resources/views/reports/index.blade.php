<x-layout :title="$isStaff ? 'Görevli paneli' : 'Bildirimlerim'">
    <div class="page-heading">
        <div>
            <h1>{{ $isStaff ? 'Görevli paneli' : 'Bildirimlerim' }}</h1>
            <p>{{ $isStaff ? 'Kampüsten gelen arıza ve talepleri inceleyin, durumlarını güncelleyin.' : 'Gönderdiğiniz arıza ve taleplerin durumunu takip edin.' }}</p>
        </div>
        @unless($isStaff)
            <a class="button button-primary shrink-0" href="{{ route('reports.create') }}"><span aria-hidden="true">＋</span> Yeni bildirim</a>
        @endunless
    </div>

    <livewire:report-index />
</x-layout>
