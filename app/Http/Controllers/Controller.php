<?php

namespace App\Http\Controllers;
use App\Models\User;

abstract class Controller
{
    protected function user(): User {
        return once(fn () => User::findOrFail(session('user_id')));
    }
}
