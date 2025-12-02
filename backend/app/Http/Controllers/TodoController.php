<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class TodoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 10);
            $perPage = min(max((int) $perPage, 1), 100); // Limit between 1 and 100

            $query = Todo::where('user_id', $request->user()->id);

            // Filter by priority if provided
            if ($request->has('priority') && in_array($request->priority, ['low', 'medium', 'high'])) {
                $query->where('priority', $request->priority);
            }

            // Sort by priority (high > medium > low) then by created_at
            $todos = $query->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")
                           ->orderByDesc('created_at')
                           ->paginate($perPage);

            return response()->json($todos);
        } catch (\Exception $e) {
            Log::error('Failed to fetch todos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Failed to fetch todos'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
                'priority' => ['nullable', 'in:low,medium,high'],
                'pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ]);

            $pdfPath = null;
            $originalFilename = null;

            if ($request->hasFile('pdf')) {
                $pdfPath = $request->file('pdf')->store('todos', 'public');
                $originalFilename = $request->file('pdf')->getClientOriginalName();
            }

            $todo = Todo::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'] ?? 'medium',
                'pdf_path' => $pdfPath,
                'original_filename' => $originalFilename,
                'is_completed' => false,
            ]);

            Log::info('Todo created', ['id' => $todo->id, 'title' => $todo->title]);

            return response()->json($todo, Response::HTTP_CREATED);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to create todo', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Failed to create todo'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $todo = Todo::where('user_id', $request->user()->id)->findOrFail($id);

        return response()->json($todo);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $todo = Todo::where('user_id', $request->user()->id)->findOrFail($id);

            $validated = $request->validate([
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_completed' => ['nullable', 'boolean'],
                'priority' => ['nullable', 'in:low,medium,high'],
                'pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ]);

            if ($request->hasFile('pdf')) {
                if ($todo->pdf_path && Storage::disk('public')->exists($todo->pdf_path)) {
                    Storage::disk('public')->delete($todo->pdf_path);
                }

                $todo->pdf_path = $request->file('pdf')->store('todos', 'public');
                $todo->original_filename = $request->file('pdf')->getClientOriginalName();
            }

            if (array_key_exists('title', $validated)) {
                $todo->title = $validated['title'];
            }

            if (array_key_exists('description', $validated)) {
                $todo->description = $validated['description'];
            }

            if (array_key_exists('is_completed', $validated)) {
                $todo->is_completed = (bool) $validated['is_completed'];
            }

            if (array_key_exists('priority', $validated)) {
                $todo->priority = $validated['priority'];
            }

            $todo->save();

            Log::info('Todo updated', ['id' => $todo->id]);

            return response()->json($todo);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Todo not found'], Response::HTTP_NOT_FOUND);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to update todo', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Failed to update todo'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $todo = Todo::where('user_id', $request->user()->id)->findOrFail($id);

            if ($todo->pdf_path && Storage::disk('public')->exists($todo->pdf_path)) {
                Storage::disk('public')->delete($todo->pdf_path);
            }

            $todo->delete();

            Log::info('Todo deleted', ['id' => $id]);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Todo not found'], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            Log::error('Failed to delete todo', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Failed to delete todo'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
