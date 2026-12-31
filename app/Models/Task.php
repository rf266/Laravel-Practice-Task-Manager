<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
class Task extends Model
{
    protected $fillable = ['title', 'description', 'is_completed'];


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
        $task->update([
    'is_completed' => true,
    'completed_at' => now(),
        ]);

        $this->save();
    }

    public function reopen() : void  {
         $task->update([
    'is_completed' => false,
    'completed_at' => null,
]);

        $this->save();
    }
 
    }

   



