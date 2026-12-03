<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY');
    }

    /**
     * Deteksi Kondisi Darurat / Krisis
     */
    public function deteksiKondisiDarurat(string $pesan): bool
    {
        $kataKrisis = [
            'bunuh diri', 'inisiatif mati', 'ingin mati', 'mengakhiri hidup', 
            'potong urat', 'gantung diri', 'keluar dari hidup', 'menyerah hidup'
        ];

        foreach ($kataKrisis as $kata) {
            if (stripos($pesan, $kata) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Integrasi Gemini API (Model Resmi: gemini-3.8-flash)
     */
    public function generateResponse(string $pesanUser): string
    {
        // 1. Cek krisis
        if ($this->deteksiKondisiDarurat($pesanUser)) {
            Log::warning("ALERT KRISIS DETECTED: " . $pesanUser);

            return "Kami sangat peduli dengan keselamatan Anda. Jika Anda merasa kewalahan atau memiliki pikiran untuk menyakiti diri sendiri, mohon segera hubungi layanan bantuan darurat Kemenkes di 119 ext. 8 atau hubungi konselor profesional di CURHATIN.";
        }

        // 2. Panggil API Gemini 3.8 Flash
        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=" . $this->apiKey;

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => "Anda adalah asisten AI empati dari aplikasi CURHATIN yang membantu memberikan dukungan awal kesehatan mental. Jawablah pesan pengguna berikut dengan bahasa Indonesia yang hangat, ramah, dan empati:\n\n" . $pesanUser
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $botReply = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                
                if ($botReply) {
                    return $botReply;
                }
            }

            Log::error("Gemini API Status: " . $response->status() . " Body: " . $response->body());
            
            $errData = $response->json();
            return "Maaf, terjadi masalah pada AI: " . ($errData['error']['message'] ?? 'HTTP Error ' . $response->status());

        } catch (\Exception $e) {
            Log::error("Gemini API Exception: " . $e->getMessage());
            return "Exception Error: " . $e->getMessage();
        }
    }
}