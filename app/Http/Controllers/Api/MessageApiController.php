<?php

namespace App\Http\Controllers\Api;

use App\Models\Message;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MessageApiController extends BaseApiController
{
    /**
     * List the caller's own messages. Only an Admin may filter by another user.
     */
    public function index(Request $request): JsonResponse
    {
        $me = $request->user();
        $userId = $me->isAdmin() && $request->filled('user_id')
            ? $request->integer('user_id')
            : $me->id;

        $query = Message::with(['sender', 'receiver'])
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                    ->orWhere('receiver_id', $userId);
            });

        if ($request->boolean('unread_only')) {
            $query->where('is_read', false);
        }

        $messages = $query->latest()->paginate(min(100, max(1, $request->integer('per_page', 20))));

        return $this->sendResponse($messages, 'Messages retrieved successfully');
    }

    /**
     * Send a new message. The sender is always the authenticated account.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|exists:user_accounts,id',
            'message' => 'required|string|max:2000',
            'related_type' => 'nullable|string|max:100',
            'related_id' => 'nullable|integer',
            'attachment_path' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! SafeUrl::isSafe((string) $value)) {
                    $fail('The attachment link must be an http(s) URL or a relative path.');
                }
            }],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', $validator->errors()->toArray(), 422);
        }

        $message = Message::create($validator->validated() + ['sender_id' => $request->user()->id]);

        return $this->sendResponse($message->load(['sender', 'receiver']), 'Message sent successfully', 201);
    }

    /**
     * Mark a message as read — only its receiver may do so.
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $message = Message::where('receiver_id', $request->user()->id)->find($id);

        if (! $message) {
            return $this->sendError('Message not found', [], 404);
        }

        $message->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return $this->sendResponse($message, 'Message marked as read');
    }
}
