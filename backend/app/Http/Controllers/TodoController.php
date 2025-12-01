<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class TodoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $todos = Todo::orderByDesc('created_at')->get();

        return response()->json($todos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $pdfPath = null;

        if ($request->hasFile('pdf')) {
            $pdfPath = $request->file('pdf')->store('todos', 'public');
        }

        $todo = Todo::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'pdf_path' => $pdfPath,
            'is_completed' => false,
        ]);

        return response()->json($todo, Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $todo = Todo::findOrFail($id);

        return response()->json($todo);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $todo = Todo::findOrFail($id);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_completed' => ['nullable', 'boolean'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        if ($request->hasFile('pdf')) {
            if ($todo->pdf_path && Storage::disk('public')->exists($todo->pdf_path)) {
                Storage::disk('public')->delete($todo->pdf_path);
            }

            $todo->pdf_path = $request->file('pdf')->store('todos', 'public');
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

        $todo->save();

        return response()->json($todo);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $todo = Todo::findOrFail($id);

        if ($todo->pdf_path && Storage::disk('public')->exists($todo->pdf_path)) {
            Storage::disk('public')->delete($todo->pdf_path);
        }

        $todo->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
