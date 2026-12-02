<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\Order;
use App\Services\ReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reports)
    {
        $filters = $request->validated();
        $query = $reports->reportQuery($filters['from'] ?? null, $filters['to'] ?? null, $filters['status'] ?? null);

        return view('admin.reports.index', [
            'orders' => (clone $query)->paginate(15)->withQueryString(),
            'totals' => $reports->totals($query),
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function print(ReportFilterRequest $request, ReportService $reports)
    {
        $filters = $request->validated();
        $query = $reports->reportQuery($filters['from'] ?? null, $filters['to'] ?? null, $filters['status'] ?? null);

        return view('admin.reports.print', [
            'orders' => $query->get(),
            'totals' => $reports->totals($query),
            'filters' => $filters,
        ]);
    }

    public function export(ReportFilterRequest $request, ReportService $reports): StreamedResponse
    {
        $filters = $request->validated();
        $query = $reports->reportQuery($filters['from'] ?? null, $filters['to'] ?? null, $filters['status'] ?? null);

        $filename = 'laporan-washgo-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Tanggal', 'Pelanggan', 'Layanan', 'Status', 'Pembayaran', 'Metode', 'Ongkir', 'Total']);

            $query->reorder()->chunkById(200, function ($orders) use ($out) {
                /** @var Order $o */
                foreach ($orders as $o) {
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $o->order_code,
                        $o->created_at->format('Y-m-d H:i'),
                        $o->customer->name,
                        $o->items->map(fn ($i) => $i->service->name)->implode('; '),
                        $o->status->label(),
                        $o->payment_status->label(),
                        $o->payment_method->label(),
                        $o->delivery_fee,
                        $o->total_price,
                    ]));
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** MODUL VI — cegah CSV/Formula injection di Excel (=, +, -, @ di awal sel). */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
