<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('tasks.{user_id}', function ($user, int $user_id) {
    return (int) $user->id === (int) $user_id;
});
