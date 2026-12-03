<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use App\Services\DocumentText;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class KnowledgeController
{
    public function index(Request $request)
    {
        $manage = $request->user()->allows('knowledge.manage');
        $search = $request->validate([
            'q' => 'nullable|string|max:150',
            'kind' => ['nullable', Rule::in(array_keys(KnowledgeArticle::KINDS))],
        ]);
        $term = $search['q'] ?? '';
        $kind = $search['kind'] ?? null;
        $articles = KnowledgeArticle::query()->when(!$manage, fn ($query) => $query->where('published', true))
            ->when($kind !== null, fn ($query) => $query->where('kind', $kind))
            ->when($term !== '', fn ($query) => $query->where(fn ($q) =>
                $q->where('title', 'like', '%'.$term.'%')->orWhere('body', 'like', '%'.$term.'%')))
            ->latest()->paginate(12)->withQueryString();
        return view('knowledge', compact('articles', 'manage', 'term', 'kind'));
    }

    public function save(Request $request, DocumentText $extractor, ?KnowledgeArticle $article = null)
    {
        abort_unless($request->user()->allows('knowledge.manage'), 403);
        $data = $request->validate([
            'title' => 'required|string|max:150', 'kind' => ['required', Rule::in(array_keys(KnowledgeArticle::KINDS))],
            'body' => 'nullable|string|max:80000', 'published' => 'required|boolean',
            'document' => 'nullable|file|max:5120|extensions:pdf,docx,xlsx,txt,csv|mimes:pdf,docx,xlsx,txt,csv',
        ]);
        $body = $data['body'] ?? '';
        $stored = null;
        $file = $request->file('document');
        if ($file) {
            try {
                $extracted = $extractor->extract($file);
            } catch (\Throwable) {
                $extracted = '';
            }
            $body = trim($body."\n\n".$extracted);
        }
        if ($body === '') {
            return back()->withErrors(['body' => 'Informe o texto ou envie um documento com texto legível.'])->withInput();
        }
        $article ??= new KnowledgeArticle();
        $previous = $article->file_path;
        try {
            if ($file) {
                $stored = $file->store('conhecimento', 'local');
                abort_unless($stored, 500);
            }
            DB::transaction(function () use ($article, $data, $body, $stored, $file, $request) {
                $article->fill(['title' => $data['title'], 'kind' => $data['kind'], 'body' => mb_substr($body, 0, 80000), 'published' => $data['published']]);
                if ($stored) {
                    $article->file_path = $stored;
                    $article->file_name = mb_substr($file->getClientOriginalName(), 0, 150);
                }
                $article->save();
                Operations::audit($request->user(), 'knowledge.save', $article->id, ['published' => $article->published]);
            });
        } catch (\Throwable $error) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $error;
        }
        if ($stored && $previous) {
            Storage::disk('local')->delete($previous);
        }
        return back()->with('success', 'Procedimento salvo.');
    }

    public function download(Request $request, KnowledgeArticle $article)
    {
        abort_unless(($article->published || $request->user()->allows('knowledge.manage')) && $article->file_path, 404);
        return Storage::disk('local')->download($article->file_path, $article->file_name);
    }
}
