<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChatbotQna;

class ChatbotController extends Controller
{
    /**
     * Display Q&A management page.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        $query = ChatbotQna::query();
        
        // Filter by organization for non-super admins
        if (!$user->is_super_admin) {
            $query->where('organization_id', $user->organization_id);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $qnas = $query->orderBy('category')->orderByDesc('priority')->paginate(20);
        
        // Get categories for filter
        $categories = ChatbotQna::select('category')
            ->when(!$user->is_super_admin, fn($q) => $q->where('organization_id', $user->organization_id))
            ->distinct()
            ->pluck('category');

        // Stats
        $stats = [
            'total' => ChatbotQna::when(!$user->is_super_admin, fn($q) => $q->where('organization_id', $user->organization_id))->count(),
            'active' => ChatbotQna::when(!$user->is_super_admin, fn($q) => $q->where('organization_id', $user->organization_id))->where('is_active', true)->count(),
        ];

        return view('admin.chatbot.index', compact('qnas', 'categories', 'stats'));
    }

    /**
     * Store a new Q&A.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'question' => 'required|string|max:500',
            'keywords' => 'nullable|string',
            'answer' => 'required|string',
            'priority' => 'integer|min:1|max:100',
        ]);

        $user = auth()->user();

        // Parse keywords from comma-separated string
        $keywords = [];
        if (!empty($validated['keywords'])) {
            $keywords = array_map('trim', explode(',', $validated['keywords']));
        }

        ChatbotQna::create([
            'organization_id' => $user->organization_id,
            'category' => $validated['category'],
            'question' => $validated['question'],
            'keywords' => $keywords,
            'answer' => $validated['answer'],
            'priority' => $validated['priority'] ?? 50,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        return redirect()->route('admin.chatbot.index')
            ->with('success', 'Q&A berhasil ditambahkan.');
    }

    /**
     * Get Q&A data for editing (AJAX).
     */
    public function edit(ChatbotQna $chatbot)
    {
        $this->authorizeQna($chatbot);

        return response()->json([
            'id' => $chatbot->id,
            'category' => $chatbot->category,
            'question' => $chatbot->question,
            'keywords' => is_array($chatbot->keywords) ? implode(', ', $chatbot->keywords) : '',
            'answer' => $chatbot->answer,
            'priority' => $chatbot->priority,
            'is_active' => $chatbot->is_active,
        ]);
    }

    /**
     * Update Q&A.
     */
    public function update(Request $request, ChatbotQna $chatbot)
    {
        $this->authorizeQna($chatbot);

        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'question' => 'required|string|max:500',
            'keywords' => 'nullable|string',
            'answer' => 'required|string',
            'priority' => 'integer|min:1|max:100',
            'is_active' => 'boolean',
        ]);

        // Parse keywords
        $keywords = [];
        if (!empty($validated['keywords'])) {
            $keywords = array_map('trim', explode(',', $validated['keywords']));
        }

        $chatbot->update([
            'category' => $validated['category'],
            'question' => $validated['question'],
            'keywords' => $keywords,
            'answer' => $validated['answer'],
            'priority' => $validated['priority'] ?? 50,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('admin.chatbot.index')
            ->with('success', 'Q&A berhasil diperbarui.');
    }

    /**
     * Delete Q&A.
     */
    public function destroy(ChatbotQna $chatbot)
    {
        $this->authorizeQna($chatbot);

        $chatbot->delete();

        return redirect()->route('admin.chatbot.index')
            ->with('success', 'Q&A berhasil dihapus.');
    }

    /**
     * Settings page for chatbot.
     */
    public function settings()
    {
        $settings = \App\Models\ChatbotSetting::all()->keyBy('key');
        return view('admin.chatbot.settings', compact('settings'));
    }

    /**
     * Update settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'greeting_message' => 'required|string',
            'fallback_message' => 'required|string',
            'whatsapp_admin_1_name' => 'required|string',
            'whatsapp_admin_1_number' => 'required|string',
            'whatsapp_admin_2_name' => 'required|string',
            'whatsapp_admin_2_number' => 'required|string',
        ]);

        \App\Models\ChatbotSetting::setValue('greeting_message', $validated['greeting_message']);
        \App\Models\ChatbotSetting::setValue('fallback_message', $validated['fallback_message']);
        
        \App\Models\ChatbotSetting::setValue('whatsapp_admin_1', json_encode([
            'name' => $validated['whatsapp_admin_1_name'],
            'number' => $validated['whatsapp_admin_1_number']
        ]));
        
        \App\Models\ChatbotSetting::setValue('whatsapp_admin_2', json_encode([
            'name' => $validated['whatsapp_admin_2_name'],
            'number' => $validated['whatsapp_admin_2_number']
        ]));

        return redirect()->route('admin.chatbot.settings')->with('success', 'Pengaturan berhasil disimpan.');
    }

    /**
     * Logs page.
     */
    public function logs()
    {
        $logs = \App\Models\ChatbotLog::with('user')
            ->orderByDesc('created_at')
            ->paginate(20);
            
        return view('admin.chatbot.logs', compact('logs'));
    }

    /**
     * Authorize access to Q&A.
     */
    private function authorizeQna(ChatbotQna $qna): void
    {
        $user = auth()->user();
        
        if (!$user->is_super_admin && $user->organization_id !== $qna->organization_id) {
            abort(403, 'Access denied.');
        }
    }
}
