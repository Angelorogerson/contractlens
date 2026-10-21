<?php

namespace App\Policies;

use App\Models\Api;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Nur der Besitzer darf eine API sehen oder ändern. Fremde erhalten 404 (E-08),
 * damit nicht erkennbar ist, dass die API existiert.
 */
class ApiPolicy
{
    public function view(User $user, Api $api): Response
    {
        return $user->id === $api->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Api $api): Response
    {
        return $user->id === $api->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
