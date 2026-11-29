<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function sendMessage(Request $request)
    {
        $request->validate([
            'pesan' => 'required|string',
        ], [
            'pesan.required' => 'Pesan tidak boleh kosong.',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan chatbot berhasil diproses',
            'data'    => [
                'user_message' => $request->pesan,
                'bot_response' => 'Halo, ini balasan dummy chatbot.',
            ]
        ]);
    }

    public function getHistory()
    {
        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil riwayat chatbot',
            'data'    => []
        ]);
    }
}