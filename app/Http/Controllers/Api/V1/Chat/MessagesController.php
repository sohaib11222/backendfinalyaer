<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\Request;

class MessagesController extends Controller
{
    public function index(ChatConversation $conversation, Request $request)
    {
        $user = $request->user();

        if ($conversation->buyer_user_id !== $user->id && $conversation->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $messages = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->orderBy('id', 'asc')
            ->paginate(50);

        return response()->json([
            'data' => $messages->through(function (ChatMessage $m) {
                return [
                    'id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'sender_user_id' => $m->sender_user_id,
                    'body' => $m->body,
                    'image' => $m->image_path,
                    'created_at' => $m->created_at,
                ];
            }),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function store(ChatConversation $conversation, Request $request)
    {
        $user = $request->user();

        if ($conversation->buyer_user_id !== $user->id && $conversation->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'body' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $body = isset($validated['body']) ? trim((string) $validated['body']) : '';

        if ($body === '' && !$request->hasFile('image')) {
            return response()->json(['message' => 'Message body or image is required.'], 422);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $stored = $request->file('image')->store('chat', 'public');
            $imagePath = asset('storage/' . ltrim($stored, '/'));
        }

        $message = ChatMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $user->id,
            'body' => $body !== '' ? $body : null,
            'image_path' => $imagePath,
        ]);

        $preview = $body !== '' ? $body : '(image)';
        $conversation->forceFill([
            'last_message_at' => now(),
            'last_message_preview' => mb_substr($preview, 0, 250),
        ])->save();

        return response()->json([
            'data' => [
                'id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'sender_user_id' => $message->sender_user_id,
                'body' => $message->body,
                'image' => $message->image_path,
                'created_at' => $message->created_at,
            ],
        ], 201);
    }
}
