<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Task;

use App\Models\User;
class TaskOwnershipTest extends TestCase
{ use RefreshDatabase;

    public function test_owner_can_open_their_task() {
        $user = User::factory()->create();

        $task = Task::factory()->for($user)->create();


        $this->withSession(['user_id'=>$user->id])->get(route('tasks.index',$task->id))->assertOk();
    }

    public function test_another_user_gets_404_for_the_task() {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::factory()->for($owner)->create();
        $this->withSession(['user_id'=>$intruder->id])->get(route('tasks.index',$task->id))->assertOk()->assertDontSee($task->title);

    }


    public function test_another_user_cannot_delete_the_task() {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::factory()->for($owner)->create();
        $this->withSession(['user_id'=>$intruder->id])->delete(route('tasks.destroy',$task->id))->assertNotFound();
        $this->assertDatabaseHas('tasks', ['id'=>$task->id]);

    }

    public function test_new_task_belongs_to_the_logged_in_user() {
        $user = User::factory()->create();
        $other = User::factory()->create();


        $response =$this->withSession(['user_id'=>$user->id])->post(route('tasks.store'), ['title'=>'Write report', 'user_id'=>$other->id])->assertRedirect();
        $createdTask = $user->tasks()->latest('id')->firstOrFail();
        $this->assertSame('Write report', $createdTask->title);
        $this->assertSame($user->id, $createdTask->user_id);
        $this->assertSame(0, $other->tasks()->count());
        //$this->assertDatabaseHas('tasks', ['title'=>'Write report', 'user_id'=>$user->id]);
        //$this->assertDatabaseMissing('tasks', ['title'=>'Write report', 'user_id'=>$other->id]);

    }

    public function test_scopes_and_completion() {
        $user = User::factory()->create();
         $open = Task::factory()->for($user)->create(['completed_at'=>null]);
           Task::factory()->for($user)->create(['is_completed' => true,
    'completed_at' => now()]);

           $this->assertSame(1, $user->tasks()->pending()->count());
              $this->assertSame(1, $user->tasks()->completed()->count());
              $open->complete();
                 $this->assertSame(0, $user->tasks()->pending()->count());
    }
   
    
}
