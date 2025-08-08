<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\XeroInvoice;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class RfmController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $start = $now->copy()->subMonths(12)->startOfDay();

        // Aggregate per client
        // RFM filter: choose which statuses from the local DB are considered
        $statuses = request()->input('statuses');
        if (!is_array($statuses) || empty($statuses)) {
            $statuses = ['AUTHORISED', 'PAID'];
        }

        $clients = Client::query()
            ->with(['invoices' => function ($q) use ($start, $statuses) {
                $q->where('invoice_date', '>=', $start->toDateString())
                  ->whereIn('status', $statuses);
            }])->get();

        // Compute totals for M normalization
        $clientTotals = [];
        foreach ($clients as $client) {
            $total = $client->invoices->sum('subtotal');
            $clientTotals[$client->id] = $total;
        }
        $minTotal = empty($clientTotals) ? 0 : min($clientTotals);
        $maxTotal = empty($clientTotals) ? 0 : max($clientTotals);

        $rows = [];
        foreach ($clients as $client) {
            $invoices = $client->invoices;
            if ($invoices->isEmpty()) {
                $recency = 0;
                $frequency = 0;
                $monetary = 0;
            } else {
                $lastDate = $invoices->max('invoice_date');
                // Day-based recency for smoother scale
                $daysSince = Carbon::parse($lastDate)->diffInDays($now);
                $recency = max(0, 10 - ($daysSince / 30));

                $frequency = min(10, $invoices->count());

                $total = $clientTotals[$client->id] ?? 0;
                if ($maxTotal > $minTotal) {
                    $monetary = (($total - $minTotal) / ($maxTotal - $minTotal)) * 10;
                } else {
                    $monetary = 5; // constant when totals are identical
                }
            }

            $rfm = ($recency + $frequency + $monetary) / 3;

            $rows[] = [
                'client' => $client,
                'recency' => round($recency, 2),
                'frequency' => round($frequency, 2),
                'monetary' => round($monetary, 2),
                'rfm' => round($rfm, 2),
                'last_invoice_date' => $invoices->max('invoice_date'),
                'total_12m' => $clientTotals[$client->id] ?? 0,
            ];
        }

        // Sort by RFM descending
        usort($rows, fn($a, $b) => $b['rfm'] <=> $a['rfm']);

        return view('rfm', [
            'rows' => $rows,
            'window_start' => $start->toDateString(),
            'window_end' => $now->toDateString(),
        ]);
    }
}

