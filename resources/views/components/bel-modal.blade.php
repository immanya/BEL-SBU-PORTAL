@props([
    'id',
    'title',
    'size' => '', // '', 'modal-lg', 'modal-sm', 'modal-xl'
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $size }}">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--bel-radius-md);">
            <div class="modal-header border-bottom" style="border-color: var(--bel-border-soft) !important;">
                <h5 class="modal-title fw-bold fs-6" id="{{ $id }}Label">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer bg-light border-top" style="border-radius: 0 0 var(--bel-radius-md) var(--bel-radius-md);">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
