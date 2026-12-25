<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    public function view(User $user, Application $application): Response
    {
        return $application->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Application $application): Response
    {
        return $this->view($user, $application);
    }
}
