<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;

class AttachmentPolicy
{
    public function download(User $user, Attachment $attachment): bool
    {
        $target = $attachment->attachable;
        if ($target instanceof Task) {
            return $user->can('view', $target);
        }
        if ($target instanceof Message) {
            if ($target->sender_id === $user->id) {
                return true;
            }

            return $target->recipients()->where('recipient_id', $user->id)->exists();
        }

        return false;
    }
}
