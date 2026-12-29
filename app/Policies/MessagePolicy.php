<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function view(User $user, Message $message): bool
    {
        if ($message->sender_id === $user->id) {
            return true;
        }

        // Drafts are strictly private to sender
        if ($message->is_draft) {
            return false;
        }

        return $message->recipients()->where('recipient_id', $user->id)->exists();
    }

    public function updateDraft(User $user, Message $message): bool
    {
        return $message->is_draft && $message->sender_id === $user->id;
    }

    public function delete(User $user, Message $message): bool
    {
        if ($message->sender_id === $user->id) {
            return true;
        }

        return ! $message->is_draft
            && $message->recipients()->where('recipient_id', $user->id)->exists();
    }
}
