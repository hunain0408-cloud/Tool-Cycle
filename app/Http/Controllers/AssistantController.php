<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\GeminiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// Searches ToolCycle listings first, then passes matches to Gemini with local search as the fallback.
class AssistantController extends Controller
{
    private const URDU = [
        'hathori' => 'hammer', 'hathora' => 'hammer', 'keel' => 'hammer',
        'pana' => 'wrench', 'kholne' => 'wrench',
        'aari' => 'saw', 'ari' => 'saw', 'lakri' => 'carpentry',
        'pechkas' => 'screwdriver', 'pech' => 'screwdriver',
        'barma' => 'drill', 'surakh' => 'drill',
        'chaini' => 'chisel', 'belcha' => 'spade', 'plas' => 'pliers',
        'bijli' => 'electrical', 'taar' => 'electrical',
        'bagh' => 'garden', 'pauda' => 'garden',
        'naap' => 'measuring', 'nap' => 'measuring',
    ];

    private const IGNORED = [
        'a', 'an', 'and', 'any', 'are', 'below', 'can', 'do', 'for', 'have', 'i', 'in', 'is', 'less', 'looking', 'me', 'my', 'need', 'of', 'or', 'please',
        'show', 'some', 'than', 'the', 'to', 'tool', 'tools', 'under', 'want', 'with', 'you', 'acha', 'chahiye', 'chahie', 'hai', 'hain', 'ho', 'hazar',
        'ka', 'ke', 'ki', 'kam', 'ko', 'koi', 'mein', 'mujhe', 'mujhay', 'ek', 'aur', 'rs', 'rupees', 'sasta', 'sasti', 'se', 'tak', 'wala', 'wali', 'liye', 'hazaar',
        'kaisi', 'kaise', 'kese', 'kaisy', 'kesy', 'haal', 'hal', 'kya', 'kia', 'how', 'who', 'what', 'fine', 'good', 'bro', 'bhai', 'yaar', 'yr', 'sir', 'tum', 'aap', 'ap', 'hm', 'hum', 'kaun', 'kon',
        'theek', 'thik', 'thk', 'hao', 'han', 'hn', 'haan', 'nahi', 'nhi', 'sab', 'sub', 'bhi', 'bh', 'khairiyat', 'mazay', 'maze', 'kuch', 'kch',
        'salam', 'assalam', 'assalamualaikum', 'aoa', 'hello', 'hi', 'hey', 'thanks', 'thank', 'shukriya', 'ok', 'okay', 'ji', 'ge',
        'batao', 'sunao', 'karo', 'help', 'madad', 'bye', 'test', 'checking',
    ];

    public function __invoke(Request $request)
    {
        $rawQuestion = $request->validate(['question' => ['required', 'string', 'max:200']])['question'];
        $question = Str::lower($rawQuestion);

        // "under 10k", "10 hazar" and "10000" are all understood as a maximum price.
        $max = null;
        if (preg_match('/(\d[\d,]*)\s*(k\b|hazar|hazaar)/', $question, $match)) {
            $max = (int) str_replace(',', '', $match[1]) * 1000;
        } elseif (preg_match('/\b(\d{3,}|\d[\d,]{3,})\b/', $question, $match)) {
            $max = (int) str_replace(',', '', $match[1]);
        }

        preg_match_all('/[a-z]{2,}/', preg_replace('/\d[\d,]*\s*k?\b/', ' ', $question), $found);
        $words = collect($found[0])->diff(self::IGNORED)->map(fn ($word) => Str::singular(self::URDU[$word] ?? $word))->unique();
        $isSearchQuery = $words->isNotEmpty() || $max !== null;

        $products = collect();
        if ($isSearchQuery) {
            $query = Product::listed()->where('status', 'available')->with('images', 'category')->when($max, fn ($q) => $q->where('price', '<=', $max));

            if ($words->isNotEmpty()) {
                $query->where(function ($q) use ($words) {
                    foreach ($words as $word) {
                        $q->orWhere('title', 'like', "%{$word}%")->orWhereRelation('category', 'name', 'like', "%{$word}%");
                    }
                });
            }

            // Products matching the most words come first.
            $products = $query->orderBy('price')->take(50)->get()
                ->sortByDesc(fn ($p) => $words->filter(fn ($word) => Str::contains(Str::lower($p->title.' '.$p->category->name), $word))->count())
                ->take(4)->values();
        }

        $fallbackMessage = $isSearchQuery
            ? ($products->isEmpty() ? 'This tool is not available right now. Would you like to submit a request for it?' : 'Here is what I found:')
            : $this->conversationalReply($question);

        $categories = Category::orderBy('name')->pluck('name');
        $catalogPreview = $products->isEmpty()
            ? Product::listed()->where('status', 'available')->with('category')->orderByDesc('is_featured')->latest()->take(8)->get()
            : collect();

        $aiMessage = GeminiClient::reply($rawQuestion, $products, $categories, $isSearchQuery, $catalogPreview);

        return response()->json([
            'message' => $aiMessage ?? $fallbackMessage,
            'ai_powered' => $aiMessage !== null,
            'products' => $products->map(fn ($p) => [
                'title' => $p->title,
                'price' => 'Rs. '.number_format($p->price),
                'url' => route('products.show', $p),
                'image' => $p->thumbUrl(),
            ]),
            'request_url' => ($isSearchQuery && $products->isEmpty()) ? route('contact', ['type' => 'product_request', 'subject' => Str::limit($question, 100)]) : null,
        ]);
    }

    private function conversationalReply(string $question): string
    {
        if (Str::contains($question, ['thank', 'shukriya'])) {
            return "You're welcome! Let me know anytime if you need help finding a tool.";
        }

        if (Str::contains($question, ['kaisi', 'kaise', 'kese', 'kaisy', 'kesy', 'haal', 'hal', 'how are', 'theek', 'thik', 'thk', 'khairiyat'])) {
            return "I am doing great, thank you! I am the ToolCycle Assistant. Tell me which tool you need or your budget (for example: 'drill under 10k' or 'mujhe hathori chahiye') and I will find options for you.";
        }

        if (Str::contains($question, ['salam', 'assalam', 'aoa', 'hello', 'hi', 'hey', 'who are', 'kaun', 'help', 'madad'])) {
            return "Hello! I am the ToolCycle Assistant. Please tell me which tool you are looking for (for example: 'spanner set', 'drill under 10k', or 'mujhe hathori chahiye').";
        }

        return "Please tell me the tool name or budget you are looking for (for example: 'drill under 10k' or 'mujhe hathori chahiye') and I will search ToolCycle for you.";
    }
}
