<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Events\TaskCreated;
use App\Events\TaskChanged;
class TaskController extends Controller
{
    // Show all tasks
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,completed',
        ]);

        $user = $this->user();
        $status = $validated['status'] ?? null;

        $query = $user->tasks();

        if ($status === 'pending') {
            $query->where('is_completed',false);
        }

        elseif ($status === 'completed') {
            $query->where('is_completed',true);
        }

        $tasks = $query->latest()->paginate(15)->withQueryString();


        //$tasks = $this->user()->tasks()->latest()->get(); //creates a query equivalent to showing the tasks for this particular user

        $stats = Cache::remember('user:' . $user->id . ':task-stats', 600, fn () => [
            'total'=> $user->tasks()->count(), 
            'completed'=>$user->tasks()->where('is_completed', true)->count()
        ] 
            
         );

       
        return view('tasks.index', compact('tasks','stats'));
    }

    public function export() {
        $user_id = session('user_id');
        $filename = 'tasks-' .now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function() use ($user_id) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['ID', 'Title', 'Description', 'Created']);

            Task::where('user_id', $user_id)->chunkById(1, function ($tasks) use ($out) 
            {
                foreach ($tasks as $task ) {
                    fputcsv($out, [
                    $task->id,
                    $this->csvSafe($task->title),
                    $this->csvSafe($task->description),
                    $task->created_at,]);
            }
        });
 
        fclose($out);
    }, $filename, ['Content-Type' => 'text/csv']);
}


public function csvSafe(?string $value): string {
    $value  = $value ?? '';

    return preg_match('/^[=+\\-@]/', $value) ? '\'' . $value : $value;
}

    // Show form to create a new task
    public function create()
    {
        return view('tasks.create');
    }

    // Save the task to the database
    public function store(Request $request)
    {

        // Validate the input
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);
        
        $validated['user_id'] = session('user_id'); //gets the userid from session info for db storage

        // Create and save the task
        $task = $this->user()->tasks()->create([
            'title'=>$validated['title'], 'description'=>$validated['description']
        ]);
        TaskCreated::dispatch( $task);
        TaskChanged::dispatch((int) $task->user_id, (int) $task->id, 'created');
        return redirect()->route('tasks.index')->with('success', 'Task created successfully!');
    }

    // Show form to edit a task
    public function edit(Task $task)
    {
        return view('tasks.edit', compact('task'));
    }

    // Update the task in the database
    public function update(Request $request, Task $task)
    {

        $task = $this->user()->tasks()->findOrFail($task->id);
        // Validate the input
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_completed' => 'boolean',
        ]);

        // Update the task
        $task->update($validated);
        TaskChanged::dispatch((int) $task->user_id, $task->id, 'updated');
        Log::info('updated task', ['user_id'=>session('user_id'), 'task_id'=>$task->id]);
        return redirect()->route('tasks.index')->with('success', 'Task updated successfully!');
    }

   
    public function complete($id) {
        $this->user()->tasks()->findOrFail($id)->complete();
        return back();
    }


    public function reopen($id) {
        $this->user()->tasks()->findOrFail($id)->reopen();
        return back();
    }

    // Delete a task
    public function destroy(Task $task)
    {

        $user_id = (int) $task->user_id;
        $task_id = $task->id;
        
        $this->user()->tasks()->findOrFail($task->id)->delete();
        TaskChanged::dispatch($user_id, $task_id, 'deleted');
        Log::info('deleted task', ['user_id'=>session('user_id'), 'task_id'=>$task_id]);


        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully!');
    }
}