<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mail\StoreMessageRequest;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\Services\AuthSecurityService;
use App\Services\FileVaultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class MailController extends Controller
{
    public function __construct(
        private readonly FileVaultService $vault,
        private readonly AuthSecurityService $security
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $folder = in_array($request->string('folder')->toString(), ['inbox', 'sent', 'drafts', 'starred', 'trash'], true)
            ? $request->string('folder')->toString()
            : 'inbox';
        $search = $request->string('q')->trim()->toString();

        if (in_array($folder, ['sent', 'drafts'], true)) {
            $messages = Message::with(['sender:id,employee_id,name', 'recipients.recipient:id,employee_id,name'])
                ->withCount('attachments')
                ->where('sender_id', $user->id)
                ->where('is_draft', $folder === 'drafts')
                ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('subject', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%")))
                ->latest($folder === 'sent' ? 'sent_at' : 'updated_at')
                ->paginate(20)->withQueryString();
            $recipientRows = collect();
        } else {
            $recQuery = MessageRecipient::with(['message.sender:id,employee_id,name', 'message.recipients'])
                ->where('recipient_id', $user->id)
                ->whereHas('message', function ($q) use ($search) {
                    $q->where('is_draft', false);
                    if ($search !== '') {
                        $q->where(fn ($s) => $s->where('subject', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"));
                    }
                });

            if ($folder === 'starred') {
                $recQuery->where('is_starred', true)->where('folder', '!=', 'trash');
            } else {
                $recQuery->where('folder', $folder);
            }

            $recipientRows = $recQuery->latest()->paginate(20)->withQueryString();
            $messages = collect();
        }

        $unreadCount = MessageRecipient::where('recipient_id', $user->id)
            ->where('folder', 'inbox')
            ->where('is_read', false)
            ->count();

        return view('mail.index', [
            'folder' => $folder,
            'messages' => $messages,
            'recipientRows' => $recipientRows,
            'unreadCount' => $unreadCount,
            'users' => $this->allowedRecipientsQuery($user)->get(['id', 'employee_id', 'name']),
        ]);
    }

    /**
     * Background polling endpoint (MUST NOT refresh bel_last_activity — matches config/bel.php).
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = MessageRecipient::where('recipient_id', $request->user()->id)
            ->where('folder', 'inbox')
            ->where('is_read', false)
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    public function store(StoreMessageRequest $request): RedirectResponse
    {
        $sender = $request->user();
        $data = $request->validated();
        $isDraft = $data['action'] === 'draft';

        $parent = null;
        if (! empty($data['parent_message_id'])) {
            $parent = Message::findOrFail($data['parent_message_id']);
            Gate::authorize('view', $parent);
        }

        $toIds = array_unique(array_map('intval', $data['to_ids'] ?? []));
        $ccIds = array_diff(array_unique(array_map('intval', $data['cc_ids'] ?? [])), $toIds);
        $allIds = array_merge($toIds, $ccIds);
        if (! empty($allIds)) {
            $allowedIds = $this->allowedRecipientsQuery($sender)->pluck('id')->all();
            foreach ($allIds as $rid) {
                abort_unless(in_array($rid, $allowedIds, true), 403, 'You may only send mail to authorised recipients within your SBU chain.');
            }
        }

        try {
            $message = DB::transaction(function () use ($sender, $data, $isDraft, $parent, $request, $toIds, $ccIds) {
                $message = Message::create([
                    'sender_id' => $sender->id,
                    'parent_message_id' => $parent?->id,
                    'thread_key' => $parent?->thread_key ?? Str::uuid()->toString(),
                    'subject' => trim($data['subject']),
                    'body' => $data['body'],
                    'is_draft' => $isDraft,
                    'is_forwarded' => (bool) ($data['is_forwarded'] ?? false),
                    'sent_at' => $isDraft ? null : now(),
                ]);

                foreach ($toIds as $uid) {
                    MessageRecipient::create([
                        'message_id' => $message->id,
                        'recipient_id' => $uid,
                        'recipient_type' => 'to',
                        'folder' => 'inbox',
                    ]);
                }
                foreach ($ccIds as $uid) {
                    MessageRecipient::create([
                        'message_id' => $message->id,
                        'recipient_id' => $uid,
                        'recipient_type' => 'cc',
                        'folder' => 'inbox',
                    ]);
                }

                if ($request->hasFile('attachment')) {
                    $this->vault->store($request->file('attachment'), $message, $sender);
                }

                return $message;
            });
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['attachment' => $e->getMessage()]);
        }

        if (! $isDraft) {
            // Privacy: log metadata only (never message body)
            $this->security->log(
                $sender->id, $sender->sbu_id, 'mail_sent', Message::class, $message->id,
                "Sent internal mail #{$message->id} to " . $message->recipients()->count() . ' recipient(s).',
                [], ['thread_key' => $message->thread_key], $request
            );
        }

        return redirect()->route('mail.index', ['folder' => $isDraft ? 'drafts' : 'sent'])
            ->with('success', $isDraft ? 'Draft saved.' : 'Internal mail delivered (offline intranet).');
    }

    public function show(Request $request, Message $message): View
    {
        Gate::authorize('view', $message);

        $user = $request->user();
        $recipientRow = $message->recipients()->where('recipient_id', $user->id)->first();
        if ($recipientRow && ! $recipientRow->is_read) {
            $recipientRow->forceFill(['is_read' => true, 'read_at' => now()])->save();
        }

        $thread = Message::with(['sender:id,employee_id,name', 'recipients.recipient:id,employee_id,name', 'attachments'])
            ->where('thread_key', $message->thread_key)
            ->where(fn ($q) => $q->where('is_draft', false)->orWhere('sender_id', $user->id))
            ->orderBy('created_at')
            ->get();

        return view('mail.show', [
            'message' => $message->load(['sender:id,employee_id,name', 'recipients.recipient:id,employee_id,name', 'attachments']),
            'thread' => $thread,
            'recipientRow' => $recipientRow,
            'users' => $this->allowedRecipientsQuery($user)->get(['id', 'employee_id', 'name']),
        ]);
    }

    /**
     * Scopes internal mail recipients strictly:
     * - Super Admin: all active users.
     * - SBU Admin / HOD / PM: own SBU + Super Admin.
     * - Employee: own SBU managers/admins (PM, HOD, SBU Admin) + Super Admin only.
     */
    private function allowedRecipientsQuery(User $user)
    {
        $query = User::where('is_active', true)->where('id', '!=', $user->id)->orderBy('name');

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        if ($user->hasRole('employee')) {
            return $query->where(function ($q) use ($user) {
                $q->whereHas('role', fn ($r) => $r->where('slug', 'super_admin'))
                    ->orWhere(fn ($sub) => $sub
                        ->where('sbu_id', $user->sbu_id)
                        ->whereHas('role', fn ($r) => $r->whereIn('slug', ['sbu_admin', 'hod', 'project_manager'])));
            });
        }

        return $query->where(function ($q) use ($user) {
            $q->where('sbu_id', $user->sbu_id)
                ->orWhereHas('role', fn ($r) => $r->where('slug', 'super_admin'));
        });
    }

    public function toggleStar(Request $request, MessageRecipient $recipient): RedirectResponse
    {
        abort_if($recipient->recipient_id !== $request->user()->id, 403);
        $recipient->update(['is_starred' => ! $recipient->is_starred]);

        return back();
    }

    public function moveFolder(Request $request, MessageRecipient $recipient): RedirectResponse
    {
        abort_if($recipient->recipient_id !== $request->user()->id, 403);
        $validated = $request->validate(['folder' => ['required', 'in:inbox,trash']]);
        $recipient->update(['folder' => $validated['folder']]);

        return back()->with('success', $validated['folder'] === 'trash' ? 'Moved to Trash.' : 'Restored to Inbox.');
    }
}
