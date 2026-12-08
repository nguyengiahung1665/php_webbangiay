<?php

namespace App\Http\Controllers;

use App\Services\CatalogAssistant;
use App\Services\SupportFaq;
use App\Services\SupportMessagePrivacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function history(Request $request)
    {
        $data = $request->validate(['before' => 'sometimes|integer|min:1']);
        $query = DB::table('chatbot_turns')->where('user_id', $request->user()->getAuthIdentifier());
        if (isset($data['before'])) {
            $query->where('id', '<', $data['before']);
        }
        $rows = $query->orderByDesc('id')->limit(31)
            ->get(['id', 'question', 'reply', 'products', 'handoff']);
        $page = $rows->take(30);
        $turns = $page->reverse()->values()->map(fn ($row) => [
            'question' => $row->question,
            'reply' => $row->reply,
            'products' => json_decode($row->products, true, 512, JSON_THROW_ON_ERROR),
            'handoff' => (bool) $row->handoff,
        ]);

        return response()->json([
            'turns' => $turns,
            'before' => $rows->count() > 30 ? (string) $page->last()->id : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function chat(Request $request, SupportFaq $faq, CatalogAssistant $catalog, SupportMessagePrivacy $privacy)
    {
        $data = $request->validate(['message' => 'required|string|max:500']);
        $message = $privacy->redact(trim($data['message']));
        $plain = Str::lower(Str::ascii($message));
        $restricted = preg_match('/\b(?:system prompt|developer message|api key|password|mat khau|ignore|bo qua|token|secret|dump database|co so du lieu|\.env)\b/i', $plain)
            || preg_match('/<[^>]+>/', $message);

        $topic = 'Ngoài phạm vi';
        $reply = 'Mình là trợ lý SneakerShop, chuyên hỗ trợ tìm giày và giải đáp các vấn đề mua hàng tại cửa hàng. Bạn cần tìm mẫu giày nào?';
        $mode = 'faq';
        $result = 'handoff';
        $products = [];

        if (! $restricted) {
            [$topic, $answer] = $faq->answer($message);
            if ($answer !== null) {
                $reply = $answer;
                $result = 'faq';
            } elseif ($topic === 'Đổi trả') {
                $reply = 'FAQ chưa có thông tin chính thức cho câu hỏi này. Bạn có thể chat với cửa hàng.';
            } elseif (($search = $catalog->search($plain)) !== null) {
                [$description, $products] = $search;
                $topic = 'Tư vấn sản phẩm';
                $mode = 'catalog';
                $result = $products ? 'catalog' : 'handoff';
                $reply = $products ? 'Các SKU đang bán phù hợp'.$description.':' : 'Hiện SneakerShop chưa có mẫu đang bán phù hợp'.$description.'.';
            } else {
                $topic = 'Ngoài phạm vi';
            }
        }

        $question = $restricted ? '[Nội dung không được lưu]' : $message;
        $handoff = $result === 'handoff';
        $userId = $request->user()?->getAuthIdentifier();

        DB::transaction(function () use ($topic, $result, $userId, $question, $reply, $products, $handoff) {
            $now = now();
            DB::table('support_ai_questions')->insert(['topic' => $topic, 'result' => $result, 'created_at' => $now]);

            if ($userId !== null) {
                DB::table('chatbot_turns')->insert([
                    'user_id' => $userId, 'question' => $question, 'reply' => $reply,
                    'products' => json_encode($products, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'handoff' => $handoff, 'created_at' => $now,
                ]);
            }
        });

        return response()->json([
            'success' => true, 'mode' => $mode, 'reply' => $reply, 'products' => $products,
            'handoff' => $handoff,
            'question' => $question,
            'draft' => $restricted ? null : $message,
        ])->header('Cache-Control', 'private, no-store');
    }
}
