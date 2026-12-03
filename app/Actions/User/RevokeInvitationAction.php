<?php

namespace App\Actions\User;

use App\Models\UserInvitation;
use Illuminate\Validation\ValidationException;

class RevokeInvitationAction
{
    public function execute(UserInvitation $invitation): void
    {
        if ($invitation->isAccepted()) {
            throw ValidationException::withMessages([
                'invitation' => 'Este convite já foi aceito e não pode ser revogado.',
            ]);
        }

        $invitation->delete();
    }
}
