<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FaqsController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $audience = $request->query('audience');
        $isActive = $request->query('is_active');

        $query = Faq::query()->orderBy('sort_order')->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('question', 'like', "%{$q}%")
                    ->orWhere('answer', 'like', "%{$q}%");
            });
        }

        if ($audience) {
            $query->where('audience', $audience);
        }

        if ($isActive !== null) {
            $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'audience' => ['required', 'string', Rule::in(['all', 'buyer', 'provider'])],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $faq = Faq::create([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'audience' => $data['audience'],
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return response()->json(['data' => $faq], 201);
    }

    public function show(Faq $faq)
    {
        return response()->json(['data' => $faq]);
    }

    public function update(Request $request, Faq $faq)
    {
        $data = $request->validate([
            'question' => ['sometimes', 'string', 'max:255'],
            'answer' => ['sometimes', 'string'],
            'audience' => ['sometimes', 'string', Rule::in(['all', 'buyer', 'provider'])],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $faq->fill($data);
        $faq->save();

        return response()->json(['data' => $faq]);
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ deleted.']);
    }
}
