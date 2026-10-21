<?php

namespace App\Policies;

use App\Models\CiToken;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CiTokenPolicy
{
    public function delete(User $user, CiToken $ciToken): Response
    {
        return $user->id === $ciToken->api->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
