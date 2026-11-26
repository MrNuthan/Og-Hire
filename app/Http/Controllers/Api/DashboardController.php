<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\DashboardReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardReportService $service,
        private readonly AuditService $audit
    ) {
    }

    public function worklist(Request $request): JsonResponse
    {
        return response()->json($this->service->worklist($request->user()));
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->service->dashboard($request->only(['from', 'to', 'designation', 'user_id']))
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['from', 'to', 'designation', 'user_id']);
        $data = $this->service->dashboard($filters);

        $this->audit->record(
            $request->user(),
            'REPORT_EXPORTED',
            'Report',
            'dashboard-summary',
            null,
            ['from' => $data['from'], 'to' => $data['to'], 'rows' => count($data['by_designation'])]
        );

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Designation', 'Candidates', 'Screened', 'Called', 'Unreachable', 'Requires CEO Final']);

            foreach ($data['by_designation'] as $row) {
                fputcsv($out, [
                    $row['designation'],
                    $row['total'],
                    $row['screened'],
                    $row['called'],
                    $row['unreachable'],
                    $row['requires_ceo_final'] ? 'Yes' : 'No',
                ]);
            }

            fclose($out);
        }, 'og-hire-dashboard-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
