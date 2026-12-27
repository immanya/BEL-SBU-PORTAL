@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <x-bel-page-header
        title="Notifications Centre"
        subtitle="Task assignments, status changes, new internal mail, and automated due-within-2-days alerts."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Notifications']]"
    >
        <x-slot:actions>
            <a href="{{ route('notifications.index', ['filter' => request('filter') === 'unread' ? '' : 'unread']) }}" class="btn btn-bel-outline">
                {{ request('filter') === 'unread' ? 'Show All' : 'Unread Only (' . $unreadCount . ')' }}
            </a>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-bel-primary">Mark All Read</button>
                </form>
            @endif
        </x-slot:actions>
    </x-bel-page-header>

    <x-bel-card :flush="true">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $n)
                <div class="list-group-item p-3 d-flex justify-content-between align-items-start {{ $n->read_at === null ? 'bg-light' : '' }}">
                    <div>
                        <div class="fw-semibold small">
                            {{ $n->data['title'] ?? 'Notification' }}
                            @if ($n->read_at === null)<x-bel-status-badge status="info" label="New" />@endif
                        </div>
                        <div class="small text-secondary mt-1">{{ $n->data['message'] ?? '' }}</div>
                        @if (!empty($n->data['url']))
                            <a href="{{ $n->data['url'] }}" class="small text-decoration-none mt-1 d-inline-block">Open record &rarr;</a>
                        @endif
                    </div>
                    <div class="text-end flex-shrink-0 ms-3">
                        <div class="small bel-text-muted mb-1">{{ $n->created_at?->diffForHumans() }}</div>
                        @if ($n->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-bel-outline btn-sm py-0 px-2">Mark Read</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <x-bel-empty-state icon="bi-bell-slash" title="No notifications" description="You are all caught up." />
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="p-3 border-top">{{ $notifications->links() }}</div>
        @endif
    </x-bel-card>
@endsection
