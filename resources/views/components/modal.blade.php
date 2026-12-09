@props([
    'id',
    'title' => 'Dialog',
    'large' => false,
    'maxWidth' => null,
])

<div class="modal-backdrop" id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}Title">
    <div class="card modal-card {{ $large ? 'modal-lg' : '' }}" @if ($maxWidth) style="max-width: {{ $maxWidth }};" @endif>
        <div class="flex items-center justify-between gap-2">
            <h2 id="{{ $id }}Title" class="text-[1.03rem] font-extrabold text-pharmacy-text">{{ $title }}</h2>
            <button type="button" class="btn btn-outline btn-xs" data-close-modal="{{ $id }}" aria-label="Tutup dialog">
                <x-icon name="x" :size="15" />
            </button>
        </div>

        <div>
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
