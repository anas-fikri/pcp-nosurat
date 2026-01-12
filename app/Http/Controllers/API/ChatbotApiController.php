<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChatbotQna;
use App\Models\ChatbotSetting;
use App\Models\ChatbotLog;
use Illuminate\Http\JsonResponse;

class ChatbotApiController extends Controller
{
    /**
     * Minimum similarity score to consider a match.
     */
    private int $minScore = 15;

    /**
     * Get admin contacts from DB.
     */
    private function getAdminContacts(): array
    {
        $admin1 = json_decode(ChatbotSetting::getValue('whatsapp_admin_1'), true) 
            ?? ['name' => 'Fadh', 'number' => '6281573449408'];
            
        $admin2 = json_decode(ChatbotSetting::getValue('whatsapp_admin_2'), true) 
            ?? ['name' => 'Anas', 'number' => '6281218191866'];

        return [$admin1, $admin2];
    }

    /**
     * Process chat message and return response.
     */
    public function chat(Request $request): JsonResponse
    {
        $message = $request->input('message', '');
        $message = trim($message);

        // Greeting
        if (empty($message)) {
            $greeting = ChatbotSetting::getValue('greeting_message', 'Halo! 👋 Saya ICT Assistant. Ada yang bisa saya bantu hari ini?');
            return $this->jsonResponse($greeting, 'greeting');
        }

        // 1. Check Database (Business Logic)
        $qnas = ChatbotQna::active()->get();
        
        $bestMatch = null;
        $bestScore = 0;

        if (!$qnas->isEmpty()) {
            foreach ($qnas as $qna) {
                $score = $qna->getSimilarityScore($message);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestMatch = $qna;
                }
            }
        }

        $minConfidence = (int) ChatbotSetting::getValue('min_confidence_score', $this->minScore);

        if ($bestMatch && $bestScore >= $minConfidence) {
            return $this->logAndRespond($request, $message, $bestMatch, $bestScore);
        }

        // 2. Check for Admin/Feature Requests (Menu, Update, Tambah)
        if ($this->isAdminRequest($message)) {
            return $this->adminRequestResponse($request, $message);
        }

        // 3. General Chit-Chat (Basic AI)
        $chitChatResponse = $this->handleChitChat($message);
        if ($chitChatResponse) {
             return $this->logAndRespond($request, $message, null, 100, $chitChatResponse);
        }

        // 4. Fallback
        return $this->logAndRespond($request, $message, null, $bestScore);
    }

    /**
     * Log conversation and return response
     */
    private function logAndRespond(Request $request, string $message, ?ChatbotQna $match, int $score, ?string $manualResponse = null): JsonResponse
    {
        $responseMessage = '';
        $type = 'no_match';
        $extra = [];

        if ($match) {
            $responseMessage = $match->answer;
            $type = 'answer';
            $extra = [
                'category' => $match->category,
                'confidence' => min(100, $score),
            ];
        } elseif ($manualResponse) {
            $responseMessage = $manualResponse;
            $type = 'chat';
            $extra = ['confidence' => 100];
        } else {
            $responseMessage = $this->getDefaultFallbackMessage();
            $extra = [
                'suggestion' => 'Coba tanyakan tentang: cara membuat surat, status surat, atau pengaturan akun.',
                'show_whatsapp' => false, 
            ];
        }

        // Log to database
        $user = $request->user();
        ChatbotLog::create([
            'user_id' => $user ? $user->id : null,
            'organization_id' => $user ? $user->organization_id : null,
            'message' => $message,
            'response' => $responseMessage,
            'is_match' => $match ? true : ($manualResponse ? true : false),
            'matched_qna_id' => $match ? $match->id : null,
            'confidence_score' => $score,
        ]);

        return $this->jsonResponse($responseMessage, $type, $extra);
    }

    private function getDefaultFallbackMessage(): string
    {
        $dbMsg = ChatbotSetting::getValue('fallback_message');
        if ($dbMsg) return $dbMsg;

        $responses = [
            "Maaf, saya belum memahami pertanyaan Anda. Bisa jelaskan lebih detail?",
            "Hmm, saya tidak menemukan jawaban untuk pertanyaan tersebut. Coba dengan kata kunci lain?",
            "Pertanyaan menarik! Sayangnya saya belum punya jawabannya. Hubungi Admin untuk bantuan lebih lanjut.",
        ];
        return $responses[array_rand($responses)];
    }

    private function isAdminRequest(string $message): bool
    {
        $keywords = [
            'tambah fitur', 'penambahan fitur', 'fitur baru', 'request fitur',
            'tambah menu', 'update menu', 'ganti menu', 'menu baru',
            'bug', 'error', 'rusak', 'tidak bisa login', 'akun bermasalah',
            'admin', 'hubungi admin', 'bantuan teknis', 'kontak',
        ];

        $message = strtolower($message);
        foreach ($keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }
        return false;
    }

    private function adminRequestResponse(Request $request, string $message): JsonResponse
    {
        $responseText = "Untuk permintaan seperti penambahan menu, update fitur, atau pelaporan bug, silakan hubungi Admin kami langsung via WhatsApp:";
        
        $user = $request->user();
        ChatbotLog::create([
            'user_id' => $user ? $user->id : null,
            'organization_id' => $user ? $user->organization_id : null,
            'message' => $message,
            'response' => $responseText,
            'is_match' => true,
            'confidence_score' => 100,
        ]);

        return $this->jsonResponse($responseText, 'admin_contact', [
            'show_whatsapp' => true,
            'admins' => $this->getAdminContacts(),
            'whatsapp_message' => "Halo Admin, saya ada request: $message",
        ]);
    }

    /**
     * Handle basic chit-chat to make bot feel smarter.
     */
    private function handleChitChat(string $message): ?string
    {
        $msg = strtolower($message);

        $patterns = [
            ['halo', 'hi', 'hello', 'selamat pagi', 'selamat siang', 'selamat malam', 'sore'],
            ['apa kabar', 'gimana kabarnya', 'sehat'],
            ['siapa kamu', 'kamu siapa', 'namamu siapa', 'bot apa ini'],
            ['terima kasih', 'makasih', 'thanks', 'tq'],
            ['kamu pintar', 'keren', 'bagus', 'hebat', 'smart'],
            ['bodoh', 'goblok', 'jelek', 'payah', 'stupid'],
            ['jam berapa', 'sekarang jam berapa'],
            ['tanggal berapa', 'hari apa'],
            ['lagi ngapain', 'sedang apa', 'sibuk gak'],
            ['bye', 'dadah', 'sampai jumpa'],
            ['bisa apa aja', 'help', 'bantuan'],
        ];

        $responses = [
            0 => ["Halo! Ada yang bisa saya bantu mengenai surat-menyurat? 👋", "Hai! Saya siap membantu Anda."],
            1 => ["Saya hanyalah kode komputer, tapi saya siap membantu Anda! 😄", "Alhamdulillah sistem saya berjalan lancar!"],
            2 => ["Saya adalah ICT Assistant, asisten virtual untuk membantu Anda di aplikasi NoSurat.", "Panggil saja saya Bot Surat! 🤖"],
            3 => ["Sama-sama! Senang bisa membantu.", "Kembali kasih! Jangan ragu bertanya lagi ya."],
            4 => ["Terima kasih! Saya berusaha sebaik mungkin.", "Wah terima kasih pujiannya! 😳"],
            5 => ["Maaf jika saya mengecewakan. Saya akan terus belajar.", "Waduh, maaf ya kalau jawaban saya kurang pas."],
            6 => ["Sekarang jam " . now()->format('H:i') . " WIB.", "Lihat jam di pojok kanan bawah komputer Anda ya! Hehe."],
            7 => ["Hari ini " . now()->isoFormat('dddd, D MMMM Y') . ".", "Cek kalender feature di aplikasi ini juga ada lho."],
            8 => ["Lagi nungguin pertanyaan seru dari kamu nih!", "Sedang stand-by memonitor server surat..."],
            9 => ["Sampai jumpa! Hati-hati di jalan (kalau mau pergi).", "Bye! Balik lagi kalau butuh bantuan ya."],
            10 => ["Saya bisa bantu cari info surat, cek status, atau jawab pertanyaan umum seputar aplikasi ini. Coba tanya 'cara buat surat'."]
        ];

        foreach ($patterns as $index => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($msg, $keyword)) {
                    $possibleResponses = $responses[$index];
                    return $possibleResponses[array_rand($possibleResponses)];
                }
            }
        }

        return null; // No chit-chat match
    }

    public function suggestions(): JsonResponse
    {
        $suggestions = ChatbotQna::active()
            ->orderByDesc('priority')
            ->limit(5)
            ->pluck('question');

        return response()->json([
            'success' => true,
            'suggestions' => $suggestions,
        ]);
    }

    private function jsonResponse(string $message, string $type, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
            'type' => $type,
            'timestamp' => now()->format('H:i'),
        ], $extra));
    }
}
