<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ChatbotService;
use App\Models\ChatbotMessage;

class ChatbotController extends Controller
{
    protected $chatbotService;

    public function __construct(ChatbotService $chatbotService)
    {
        $this->chatbotService = $chatbotService;
    }

    // GET /api/chatbot/history (Method yang tadi hilang/error)
    public function history()
    {
        $userId = auth()->id() ?? 1;
        $history = ChatbotMessage::where('user_id', $userId)->orderBy('created_at', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil riwayat chatbot',
            'data' => $history
        ], 200);
    }

    // POST /api/chatbot/messages
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $userId = auth()->id() ?? 1;
        $userMessageText = $request->message;

        $userMessage = ChatbotMessage::create([
            'user_id' => $userId,
            'sender' => 'user',
            'message' => $userMessageText,
        ]);

        $botReplyText = $this->chatbotService->generateResponse($userMessageText);

        $botMessage = ChatbotMessage::create([
            'user_id' => $userId,
            'sender' => 'bot',
            'message' => $botReplyText,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil diproses',
            'data' => [
                'user_message' => $userMessage,
                'bot_message' => $botMessage
            ]
        ], 200);
    }
}