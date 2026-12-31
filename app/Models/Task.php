<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Task extends Model
{
    protected $fillable = ['title', 'description', 'is_completed'];


    protected function casts() : array {
        return [
            'title'=>'encrypted',
            'description' => 'encrypted',
        ];
    }


    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }


    protected static function  booted() : void {
        static::saved(function (Task $task) {
            Cache::forget('user:' . $task->user_id . ':task-stats');

        });

         static::deleted(function (Task $task) {
            Cache::forget('user:' . $task->user_id . ':task-stats');

        });

    } 



}


