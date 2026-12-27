@extends('layouts.app')

@section('title', $message->subject)

@section('content')
    <x-bel-page-header
        :title="$message->subject"
        :subtitle="'Thread messages: ' . $thread->count()"
        :breadcrumbs="[['label' => 'Internal Mail', 'url' => route('mail.index')], ['label' => 'Thread']]"
    />

    @foreach ($thread as $item)
        <x-bel-card class="mb-3" :title="$item->sender?->name . ' (' . $item->sender?->employee_id . ')'" :subtitle="($item->sent_at ?? $item->created_at)?->format('Y-m-d H:i')">
            <div class="small text-secondary mb-2">
                <strong>To:</strong> {{ $item->recipients->where('recipient_type', 'to')->pluck('recipient.name')->join(', ') ?: '—' }}
                @if ($item->recipients->where('recipient_type', 'cc')->isNotEmpty())
                    &bull; <strong>CC:</strong> {{ $item->recipients->where('recipient_type', 'cc')->pluck('recipient.name')->join(', ') }}
                @endif
            </div>
            <p class="mb-3" style="white-space: pre-line;">{{ $item->body }}</p>

            @if ($item->attachments->isNotEmpty())
                <div class="mb-2 d-flex flex-wrap gap-2">
                    @foreach ($item->attachments as $att)
                        <a href="{{ route('attachments.download', $att) }}" class="btn btn-bel-outline btn-sm">
                            <i class="bi bi-paperclip me-1"></i> {{ $att->original_name }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($item->sender_id === auth()->id() && !$item->is_draft)
                <div class="pt-2 border-top small bel-text-muted">
                    <strong>Read Receipts:</strong>
                    @foreach ($item->recipients as $r)
                        <span class="me-2">{{ $r->recipient?->name }}: {{ $r->is_read ? 'Read ' . $r->read_at?->format('H:i') : 'Unread' }}</span>
                    @endforeach
                </div>
            @endif
        </x-bel-card>
    @endforeach

    @if (!$message->is_draft)
        <x-bel-card title="Reply in Thread" icon="bi-reply">
            <form method="POST" action="{{ route('mail.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="parent_message_id" value="{{ $message->id }}">
                <input type="hidden" name="to_ids[]" value="{{ $message->sender_id === auth()->id() ? ($message->recipients->first()?->recipient_id ?? auth()->id()) : $message->sender_id }}">
                <input type="hidden" name="subject" value="{{ str_starts_with($message->subject, 'Re:') ? $message->subject : 'Re: ' . $message->subject }}">
                <textarea name="body" rows="3" class="form-control bel-input mb-2" required placeholder="Write your reply..."></textarea>
                <div class="d-flex justify-content-between align-items-center">
                    <input type="file" name="attachment" class="form-control form-control-sm bel-input" style="max-width:260px;">
                    <button type="submit" name="action" value="send" class="btn btn-bel-primary btn-sm">Send Reply</button>
                </div>
            </form>
        </x-bel-card>
    @endif
@endsection
