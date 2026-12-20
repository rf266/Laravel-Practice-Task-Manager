<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;


    public bool $afterCommit = true;
    /**
     * Create a new event instance.
     */
    public function __construct(
    
        public int $user_id, 
        public int $task_id, 
        public string $action,
     ) {}


    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('tasks.'.$this->user_id),
        ];
    }

    public function broadcastAs(): string {
        return 'task.changed';
    }

    public function broadcastWith(): array {
        return [
            'task_id' => $this->task_id, 
            'action'=> $this->action,
        ];
    }
}
