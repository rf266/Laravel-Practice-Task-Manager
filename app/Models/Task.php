<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Builder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
class Task extends Model
{
    protected $fillable = ['title', 'description', 'is_completed', 'completed_at'];


    protected function casts() : array {
        return [
            'title'=>'encrypted',
            'description' => 'encrypted',
            'completed_at' => 'datetime', 
            'is_completed'=> 'boolean',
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


    protected function title() : Attribute {
        return Attribute::make(set: fn (string $value) =>trim($value) );
    }


    public function complete() :void {
        $this->update([
    'is_completed' => true,
    'completed_at' => now(),
        ]);

    }

    public function reopen() : void  {
         $this->update([
    'is_completed' => false,
    'completed_at' => null,
]);

    }

    public function scopePending(Builder $query): void {
        $query->whereNull('completed_at');
    }

     public function scopeCompleted(Builder $query): void {
        $query->whereNotNull('completed_at');
    }
 
    }

   



