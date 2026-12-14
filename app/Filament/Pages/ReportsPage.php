<?php

namespace App\Filament\Pages;

use App\Enums\RequestStatus;
use App\Models\AppointmentRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReportsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Reports & Logs';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports-page';

    public string $fromDate = '';

    public string $toDate = '';

    public function mount(): void
    {
        $this->fromDate = now('Asia/Kolkata')->subDays(30)->format('Y-m-d');
        $this->toDate = now('Asia/Kolkata')->format('Y-m-d');
    }

    /**
     * @return array<string, int>
     */
    public function getStatusCountsProperty(): array
    {
        $rows = AppointmentRequest::query()
            ->whereDate('created_at', '>=', $this->fromDate)
            ->whereDate('created_at', '<=', $this->toDate)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $result = [];
        foreach (RequestStatus::cases() as $status) {
            $result[$status->label('en')] = (int) ($rows[$status->value] ?? 0);
        }

        return $result;
    }

    /**
     * @return array<int, array{purpose: string, total: int}>
     */
    public function getPurposeCountsProperty(): array
    {
        return DB::table('appointment_requests')
            ->join('purposes', 'purposes.id', '=', 'appointment_requests.purpose_id')
            ->whereDate('appointment_requests.created_at', '>=', $this->fromDate)
            ->whereDate('appointment_requests.created_at', '<=', $this->toDate)
            ->select('purposes.name_en as purpose', DB::raw('COUNT(*) as total'))
            ->groupBy('purposes.name_en')
            ->orderByDesc('total')
            ->get()
            ->map(fn (\stdClass $row): array => ['purpose' => (string) $row->purpose, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * @return array<int, array{day: string, total: int}>
     */
    public function getDailyCountsProperty(): array
    {
        return DB::table('appointment_requests')
            ->whereDate('created_at', '>=', $this->fromDate)
            ->whereDate('created_at', '<=', $this->toDate)
            ->select(DB::raw('CAST(created_at AS DATE) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->orderByDesc('day')
            ->get()
            ->map(fn (\stdClass $row): array => ['day' => (string) $row->day, 'total' => (int) $row->total])
            ->all();
    }

    public function exportCsv(): StreamedResponse
    {
        $from = $this->fromDate;
        $to = $this->toDate;

        return response()->streamDownload(function () use ($from, $to): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Ref No', 'Citizen Name', 'Type', 'Purpose', 'Status', 'Priority', 'Created At']);

            AppointmentRequest::query()
                ->with('purpose')
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->orderBy('created_at')
                ->chunk(200, function ($chunk) use ($out): void {
                    foreach ($chunk as $req) {
                        fputcsv($out, [
                            $req->ref_no,
                            $req->name,
                            $req->meeting_type->value,
                            $req->purpose->name_en ?? '',
                            $req->status->value,
                            $req->is_priority ? 'Yes' : 'No',
                            $req->created_at?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($out);
        }, "appointments-report-{$from}-to-{$to}.csv");
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('exportCsv'),
        ];
    }
}
