<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $this->filtered($request)
            ->latest('id')
            ->paginate(50)
            ->through(fn (NewsletterSubscriber $s) => [
                'id' => $s->id,
                'email' => $s->email,
                'status' => $s->status,
                'source' => $s->source,
                'has_account' => $s->user_id !== null,
                'created_at' => $s->created_at?->toIso8601String(),
                'confirmed_at' => $s->confirmed_at?->toIso8601String(),
                'unsubscribed_at' => $s->unsubscribed_at?->toIso8601String(),
            ]);

        $counts = NewsletterSubscriber::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
            'counts' => [
                'active' => (int) ($counts['active'] ?? 0),
                'pending' => (int) ($counts['pending'] ?? 0),
                'unsubscribed' => (int) ($counts['unsubscribed'] ?? 0),
            ],
        ]);
    }

    /** CSV for a mailing service (Excel-friendly: UTF-8 BOM, semicolons). */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->oldest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'status', 'source', 'subscribed_at', 'confirmed_at'], ';');
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    fputcsv($out, [
                        $s->email, $s->status, $s->source,
                        $s->created_at?->format('Y-m-d H:i'), $s->confirmed_at?->format('Y-m-d H:i'),
                    ], ';');
                }
            });
            fclose($out);
        }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Full removal, e.g. when someone asks to delete their data. */
    public function destroy(int $subscriber): JsonResponse
    {
        NewsletterSubscriber::query()->findOrFail($subscriber)->delete();

        return response()->json(['message' => 'Подписчик удалён']);
    }

    private function filtered(Request $request): Builder
    {
        $query = NewsletterSubscriber::query();

        $status = $request->string('status')->toString();
        if (in_array($status, [NewsletterSubscriber::ACTIVE, NewsletterSubscriber::PENDING, NewsletterSubscriber::UNSUBSCRIBED], true)) {
            $query->where('status', $status);
        }

        if ($q = trim($request->string('q')->toString())) {
            $query->where('email', 'like', '%'.addcslashes($q, '%_\\').'%');
        }

        return $query;
    }
}
