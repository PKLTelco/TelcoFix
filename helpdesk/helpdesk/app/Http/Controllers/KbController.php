<?php

namespace App\Http\Controllers;

use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// The knowledgebase. Everyone signed in can read published articles; staff (admins and agents) can create, edit and delete.
class KbController extends Controller
{
    /* ---------------- reading ---------------- */

    public function index(Request $request)
    {
        $staff = $request->user()->isStaff();
        $term = trim((string) $request->query('q', ''));

        $articles = KbArticle::with('category')
            ->when(! $staff, fn ($q) => $q->published())
            ->when($term !== '', fn ($q) => $q->search($term))
            ->orderBy('title')->get();

        return view('kb.index', [
            'term' => $term,
            'articles' => $articles,
            // Without a search, the articles are shown grouped by category.
            'categories' => KbCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, KbArticle $article)
    {
        abort_unless($article->is_published || $request->user()->isStaff(), 404);
        KbArticle::whereKey($article->id)->toBase()->increment('views'); // without changing "updated"
        $article->load(['category', 'author']);

        $related = KbArticle::published()->where('id', '!=', $article->id)
            ->where('kb_category_id', $article->kb_category_id)->orderBy('title')->limit(5)->get();

        return view('kb.show', ['article' => $article, 'related' => $related]);
    }

    /* ---------------- articles (staff) ---------------- */

    public function create()
    {
        return view('kb.form', ['article' => new KbArticle(['is_published' => true]), 'categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $article = new KbArticle($this->validated($request));
        $article->author_id = $request->user()->id;
        $article->save();

        return redirect()->route('kb.show', $article)->with('success', 'Article created.');
    }

    public function edit(KbArticle $article)
    {
        return view('kb.form', ['article' => $article, 'categories' => $this->categories()]);
    }

    public function update(Request $request, KbArticle $article)
    {
        $article->update($this->validated($request));

        return redirect()->route('kb.show', $article)->with('success', 'Article saved.');
    }

    public function destroy(KbArticle $article)
    {
        $article->delete();

        return redirect()->route('kb.index')->with('success', 'Article deleted.');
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

        return back()->with('success', 'Category added.');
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
        ]);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
