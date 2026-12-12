<form wire:submit="save" class="report-form">
    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div class="panel form-panel">
            <fieldset>
                <legend class="section-title">Bildirim türü</legend>
                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    @foreach(\App\Enums\ReportType::cases() as $option)
                        <label class="choice">
                            <input type="radio" name="type" wire:model="type" value="{{ $option->value }}">
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
                @error('type') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div class="mt-5 space-y-4">
                <label class="field">
                    <span>Kategori</span>
                    <select class="control" wire:model="category" required>
                        <option value="">Kategori seçin</option>
                        @foreach(\App\Models\CampusReport::CATEGORIES as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </label>

                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,0.75fr)]">
                    <label class="field">
                        <span>Bina</span>
                        <input class="control" type="text" wire:model="building" placeholder="Örn. Mühendislik Fakültesi" maxlength="80" required>
                        @error('building') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label class="field">
                        <span>Oda numarası veya alan</span>
                        <input class="control" type="text" wire:model="room" placeholder="Örn. B-204" maxlength="40" required>
                        @error('room') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>

                <label class="field">
                    <span>Başlık</span>
                    <input class="control" type="text" wire:model="title" placeholder="Örn. Sınıf projektörü görüntü vermiyor" maxlength="100" required>
                    @error('title') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </label>

                <label class="field">
                    <span>Açıklama</span>
                    <textarea class="control min-h-24 resize-y" wire:model="description" rows="3" maxlength="1500" required placeholder="Durumu kısaca anlatın."></textarea>
                    @error('description') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </label>
                @error('report') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <section class="panel form-panel">
            <h2 class="section-title">Fotoğraf <span class="optional">İsteğe bağlı</span></h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Arızanın yerini veya durumu gösteren bir fotoğraf ekleyebilirsiniz.</p>

            <div class="photo-drop mt-4" wire:key="photo-preview">
                @if($photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && !$errors->has('photo'))
                    <img class="upload-preview" src="{{ $photo->temporaryUrl() }}" alt="Seçilen fotoğrafın önizlemesi">
                    <button type="button" class="link-button mt-2" wire:click="clearPhoto">Seçimi kaldır</button>
                @elseif($report?->photo_path)
                    <img class="upload-preview" src="{{ route('reports.photo', $report) }}" alt="Bildirimin mevcut fotoğrafı">
                @else
                    <span class="photo-symbol" aria-hidden="true"></span>
                    <p class="mt-3 text-xs text-slate-500">JPEG, PNG veya WebP · En fazla 10 MB</p>
                @endif
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2">
                <label class="button button-secondary file-button">
                    <input type="file" class="sr-only" wire:model="photo" accept="image/jpeg,image/png,image/webp">
                    Dosya seç
                </label>
                <label class="button button-secondary file-button">
                    <input type="file" class="sr-only" wire:model="photo" accept="image/*" capture="environment">
                    Fotoğraf çek
                </label>
            </div>
            <p class="mt-2 text-xs text-slate-600" wire:loading wire:target="photo" role="status">Fotoğraf yükleniyor…</p>
            @error('photo') <p class="field-error mt-2" role="alert">{{ $message }}</p> @enderror
        </section>
    </div>
    <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
        <a class="button button-secondary" href="{{ $report ? route('reports.show', $report) : route('reports.index') }}">Vazgeç</a>
        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="photo,save">
            {{ $report ? 'Değişiklikleri kaydet' : 'Bildirimi gönder' }} <span aria-hidden="true">→</span>
        </button>
    </div>
</form>
