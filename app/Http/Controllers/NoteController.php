<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $notes = Note::query()
            ->search($q)
            ->when($q === '', fn ($query) => $query->orderBy('done')->orderByDesc('id'))
            ->limit(100)
            ->get();

        return view('notes.index', ['notes' => $notes, 'q' => $q]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $notes = Note::query()
            ->search($q)
            ->when($q === '', fn ($query) => $query->orderByDesc('id'))
            ->limit(50)
            ->get(['id', 'title', 'body', 'done']);

        return response()->json(['q' => $q, 'data' => $notes]);
    }

    public function store(StoreNoteRequest $request): RedirectResponse
    {
        Note::query()->create($request->validated());

        return redirect()->route('notes.index')->with('status', 'Đã lưu ghi chú.');
    }

    public function toggle(Note $note): RedirectResponse
    {
        $note->update(['done' => ! $note->done]);

        return redirect()->route('notes.index');
    }

    public function destroy(Note $note): RedirectResponse
    {
        $note->delete();

        return redirect()->route('notes.index')->with('status', 'Đã xoá ghi chú.');
    }
}
