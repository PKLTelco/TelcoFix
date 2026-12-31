<?php

namespace App\Http\Controllers;

use App\Models\KbArticle;
use App\Models\KbAttachment;
use App\Models\KbCategory;
use Illuminate\Http\Request;
use App\Services\TicketService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// The knowledgebase. Everyone signed in can read published articles; staff (admins and agents) can create, edit and delete.
class KbController extends Controller
{
    /* ---------------- reading ---------------- */

    public function index(Request $request)
    {
        $staff = $request->user()?->isStaff() ?? false;
        $term = trim((string) $request->query('q', ''));
        // 0 = all categories, -1 = articles without a category, otherwise a category id.
        $categoryId = (int) $request->query('category', 0);

        $articles = KbArticle::with('category')
            ->when(! $staff, fn ($q) => $q->published())
            ->when($term !== '', fn ($q) => $q->search($term))
            ->when($categoryId > 0, fn ($q) => $q->where('kb_category_id', $categoryId))
            ->when($categoryId === -1, fn ($q) => $q->whereNull('kb_category_id'))
            ->orderBy('title')->get();

        return view('kb.index', [
            'term' => $term,
            'categoryId' => $categoryId,
            'articles' => $articles,
            'categories' => KbCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, KbArticle $article)
    {
        abort_unless($article->is_published || $request->user()?->isStaff(), 404);
        // The view count is the number of different readers, not the number of page loads.
        // A signed-in person counts once. A guest counts once per browser session.
        if ($request->user()) {
            $added = DB::table('kb_article_viewers')->insertOrIgnore([
                'kb_article_id' => $article->id, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($added) {
                KbArticle::whereKey($article->id)->toBase()->increment('views');
            }
        } elseif (! $request->session()->has('kb_viewed.'.$article->id)) {
            $request->session()->put('kb_viewed.'.$article->id, true);
            KbArticle::whereKey($article->id)->toBase()->increment('views');
        }
        $article->load(['category', 'author', 'attachments']);

        $related = KbArticle::published()->where('id', '!=', $article->id)
            ->where('kb_category_id', $article->kb_category_id)->orderBy('title')->limit(5)->get();

        return view('kb.show', ['article' => $article, 'related' => $related]);
    }

    /* ---------------- articles (staff) ---------------- */

    public function create()
    {
        return view('kb.form', ['article' => new KbArticle(['is_published' => true]), 'categories' => $this->categories()]);
    }

    public function categoriesCreate()
    {
        return view('kb.categories-create');
    }

    public function store(Request $request)
    {
        $article = new KbArticle($this->validated($request));
        $article->author_id = $request->user()->id;
        $article->save();
        $this->saveFiles($request, $article);

        return redirect()->route('kb.show', $article)->with('success', 'Article created.');
    }

    public function edit(KbArticle $article)
    {
        return view('kb.form', ['article' => $article, 'categories' => $this->categories()]);
    }

    public function update(Request $request, KbArticle $article)
    {
        $article->update($this->validated($request));
        $this->removeFiles($request, $article);
        $this->saveFiles($request, $article);

        return redirect()->route('kb.show', $article)->with('success', 'Article saved.');
    }

    public function destroy(KbArticle $article)
    {
        $article->delete();

        return redirect()->route('kb.index')->with('success', 'Article deleted.');
    }

    // Download a file attached to an article. Files of draft articles are only for staff.
    public function download(Request $request, KbAttachment $attachment)
    {
        abort_unless($attachment->article->is_published || $request->user()?->isStaff(), 404);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    /* ---------------- categories (staff) ---------------- */

    public function categoriesIndex()
    {
        return view('kb.categories', ['categories' => KbCategory::withCount('articles')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function storeCategory(Request $request)
    {
        KbCategory::create($request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:kb_categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]) + ['sort_order' => 0]);

        return redirect()->route('kb.categories.index')->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, KbCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:kb_categories,name,'.$category->id],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $category->update($data);

        return back()->with('success', 'Category saved.');
    }

    // Articles in a deleted category are kept and become "Uncategorized".
    public function destroyCategory(KbCategory $category)
    {
        DB::transaction(fn () => $category->delete());

        return back()->with('success', 'Category deleted. Its articles are now uncategorized.');
    }

    // Stores newly uploaded files privately (outside the public folder) under storage/app.
    private function saveFiles(Request $request, KbArticle $article): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $name = Str::limit($file->getClientOriginalName(), 200, '');
            $size = $file->getSize();
            $mime = $file->getClientMimeType();
            $path = $file->store('kb/'.$article->id, 'local');
            $article->attachments()->create(['original_name' => $name, 'path' => $path, 'mime' => $mime, 'size' => $size]);
        }
    }

    // Files whose "remove" box was ticked on the edit form.
    private function removeFiles(Request $request, KbArticle $article): void
    {
        $ids = array_map('intval', (array) $request->input('remove_attachments', []));
        if ($ids === []) {
            return;
        }
        $article->attachments()->whereIn('id', $ids)->get()->each(function (KbAttachment $file) {
            Storage::disk('local')->delete($file->path);
            $file->delete();
        });
    }

    private function categories()
    {
        return KbCategory::orderBy('sort_order')->orderBy('name')->get();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'kb_category_id' => ['nullable', 'exists:kb_categories,id'],
            'body' => ['required', 'string', 'max:50000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => array_merge(['nullable'], TicketService::fileRules()),
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ]);
        $data['is_published'] = $request->boolean('is_published');
        unset($data['attachments'], $data['remove_attachments']); // handled separately

        return $data;
    }
}
