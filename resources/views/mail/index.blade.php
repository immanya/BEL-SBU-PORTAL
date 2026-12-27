@extends('layouts.app')

@section('title', 'Internal Intranet Mail')

@section('content')
    <x-bel-page-header
        title="Internal Intranet Mail"
        subtitle="Zero external SMTP or cloud email. Encrypted local delivery with threading and read receipts."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Internal Mail']]"
    >
        <x-slot:actions>
            <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#composeMailModal">
                <i class="bi bi-pencil-square me-1"></i> Compose
            </button>
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-4">
        <div class="col-md-3">
            <x-bel-card class="p-2">
                @foreach (['inbox' => ['bi-inbox','Inbox'], 'sent' => ['bi-send','Sent'], 'drafts' => ['bi-file-earmark-text','Drafts'], 'starred' => ['bi-star','Starred'], 'trash' => ['bi-trash','Trash']] as $key => [$icon, $label])
                    <a href="{{ route('mail.index', ['folder' => $key]) }}"
                       class="btn w-100 text-start d-flex justify-content-between align-items-center mb-1 {{ $folder === $key ? 'btn-bel-primary' : 'btn-bel-ghost' }}">
                        <span><i class="bi {{ $icon }} me-2"></i>{{ $label }}</span>
                        @if ($key === 'inbox' && $unreadCount > 0)
                            <span class="badge bg-danger rounded-pill" id="mailInboxBadge">{{ $unreadCount }}</span>
                        @endif
                    </a>
                @endforeach
            </x-bel-card>
        </div>

        <div class="col-md-9">
            <x-bel-card :title="ucfirst($folder)" icon="bi-envelope-paper" :flush="true">
                <x-slot:actions>
                    <form method="GET" action="{{ route('mail.index') }}" class="d-flex gap-1">
                        <input type="hidden" name="folder" value="{{ $folder }}">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm bel-input" placeholder="Search mail...">
                        <button type="submit" class="btn btn-bel-outline btn-sm">Go</button>
                    </form>
                </x-slot:actions>

                <div class="list-group list-group-flush">
                    @if (in_array($folder, ['sent', 'drafts'], true))
                        @forelse ($messages as $m)
                            <a href="{{ route('mail.show', $m) }}" class="list-group-item list-group-item-action p-3 d-flex justify-content-between align-items-start">
                                <div>
                                    <strong class="text-dark">{{ $m->subject }}</strong>
                                    <div class="small bel-text-muted">To: {{ $m->recipients->pluck('recipient.name')->join(', ') ?: 'Draft' }}</div>
                                </div>
                                <span class="small bel-text-muted">{{ ($m->sent_at ?? $m->updated_at)?->diffForHumans() }}</span>
                            </a>
                        @empty
                            <x-bel-empty-state icon="bi-envelope-open" :title="'No ' . $folder . ' messages'" description="Messages will appear here automatically." />
                        @endforelse
                    @else
                        @forelse ($recipientRows as $row)
                            @php $m = $row->message; @endphp
                            <div class="list-group-item p-3 d-flex justify-content-between align-items-start {{ !$row->is_read ? 'bg-light' : '' }}">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <form method="POST" action="{{ route('mail.star', $row) }}">@csrf @method('PATCH')
                                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"><i class="bi {{ $row->is_starred ? 'bi-star-fill text-warning' : 'bi-star text-muted' }}"></i></button>
                                        </form>
                                        <a href="{{ route('mail.show', $m) }}" class="text-decoration-none {{ !$row->is_read ? 'fw-bold text-dark' : 'text-secondary' }}">{{ $m->subject }}</a>
                                        @if (!$row->is_read)<x-bel-status-badge status="info" label="Unread" />@endif
                                    </div>
                                    <div class="small bel-text-muted mt-1">From: {{ $m->sender?->name }} ({{ $m->sender?->employee_id }})</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="small bel-text-muted">{{ $m->sent_at?->diffForHumans() }}</span>
                                    <form method="POST" action="{{ route('mail.folder', $row) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="folder" value="{{ $folder === 'trash' ? 'inbox' : 'trash' }}">
                                        <button type="submit" class="btn btn-sm border-0 bg-transparent {{ $folder === 'trash' ? 'text-success' : 'text-danger' }}" aria-label="Move folder">
                                            <i class="bi {{ $folder === 'trash' ? 'bi-arrow-counterclockwise' : 'bi-trash' }}"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <x-bel-empty-state icon="bi-envelope-open" :title="'No messages in ' . ucfirst($folder)" description="Your internal intranet folder is empty." />
                        @endforelse
                    @endif
                </div>
            </x-bel-card>
        </div>
    </div>

    <x-bel-modal id="composeMailModal" title="Compose Internal Mail" size="modal-lg">
        <form method="POST" action="{{ route('mail.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-2 mb-2">
                <div class="col-md-6"><label class="bel-form-label">To</label>
                    <select name="to_ids[]" multiple class="form-select bel-input" size="3" required>
                        @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->employee_id }})</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="bel-form-label">CC (Optional)</label>
                    <select name="cc_ids[]" multiple class="form-select bel-input" size="3">
                        @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->employee_id }})</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="mb-2"><label class="bel-form-label">Subject</label><input name="subject" class="form-control bel-input" required></div>
            <div class="mb-2"><label class="bel-form-label">Message</label><textarea name="body" rows="5" class="form-control bel-input" required></textarea></div>
            <div class="mb-3"><label class="bel-form-label">Attachment (Optional, Private Vault)</label><input type="file" name="attachment" class="form-control form-control-sm bel-input"></div>
            <div class="d-flex justify-content-end gap-2">
                <button type="submit" name="action" value="draft" class="btn btn-bel-outline">Save Draft</button>
                <button type="submit" name="action" value="send" class="btn btn-bel-primary"><i class="bi bi-send me-1"></i> Send</button>
            </div>
        </form>
    </x-bel-modal>
@endsection
