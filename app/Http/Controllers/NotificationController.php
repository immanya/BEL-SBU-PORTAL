<?php

namespace App\Http\Controllers;

use App\Models\MessageRecipient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter')->toString();

        $query = $user->notifications();
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        return view('notifications.index', [
            'notifications' => $query->latest()->paginate(20)->withQueryString(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Live polling endpoint — MUST NOT count as user activity!
     * Matched by CheckSessionTimeout::isBackgroundPoll() via route pattern + header.
     */
    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();

        $unreadNotifications = $user->unreadNotifications()->count();
        $unreadMail = MessageRecipient::where('recipient_id', $user->id)
            ->where('folder', 'inbox')
            ->where('is_read', false)
            ->count();

        $latest = $user->unreadNotifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['event_type'] ?? 'info',
                'title' => $n->data['title'] ?? 'Notification',
                'message' => $n->data['message'] ?? '',
                'url' => $n->data['url'] ?? null,
                'created_at' => $n->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'unread_notifications' => $unreadNotifications,
            'unread_mail' => $unreadMail,
            'latest' => $latest,
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        // Scoped strictly to authenticated user's own notifications (IDOR-safe)
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
