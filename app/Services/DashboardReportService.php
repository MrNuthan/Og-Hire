<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Interview;
use App\Models\InterviewFeedback;
use App\Models\Offer;
use App\Models\Resume;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardReportService
{
    public function worklist(User $actor): array
    {
        $canViewAll = $actor->hasCapability('can_view_all_candidates');
        $today = now()->toDateString();

        $activeBase = Candidate::query()->where('is_active', true);
        if (!$canViewAll) {
            $activeBase->where('assigned_to_user_id', $actor->id);
        }

        $callsWaiting = (clone $activeBase)
            ->where('has_missing_mobile', false)
            ->whereNotNull('mobile_normalized')
            ->whereNotIn('stage', ['JOINED', 'REJECTED', 'UNREACHABLE'])
            ->count();

        $followupsDue = (clone $activeBase)
            ->where('has_missing_mobile', false)
            ->whereNotNull('next_followup_date')
            ->whereDate('next_followup_date', '<=', $today)
            ->whereNotIn('stage', ['JOINED', 'REJECTED', 'UNREACHABLE'])
            ->count();

        $mine = Candidate::query()
            ->where('is_active', true)
            ->where('assigned_to_user_id', $actor->id)
            ->count();

        $unassigned = ($canViewAll || $actor->hasCapability('can_assign_candidates'))
            ? Candidate::query()->where('is_active', true)->whereNull('assigned_to_user_id')->count()
            : 0;

        $noPhone = (clone $activeBase)->where('has_missing_mobile', true)->count();

        $itvQuery = Interview::query()->where('status', 'Scheduled');
        if (!$canViewAll && !$actor->hasCapability('can_schedule_interviews')) {
            $itvQuery->whereHas('panelMembers', fn ($q) => $q->where('users.id', $actor->id));
        }

        return [
            'calls_waiting' => $callsWaiting,
            'followups_due' => $followupsDue,
            'mine' => $mine,
            'unassigned' => $unassigned,
            'no_phone' => $noPhone,
            'invites_unsent' => $itvQuery->count(),
        ];
    }

    public function dashboard(array $filters): array
    {
        $to = !empty($filters['to']) ? Carbon::parse((string) $filters['to'])->endOfDay() : now()->endOfDay();
        $from = !empty($filters['from']) ? Carbon::parse((string) $filters['from'])->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = (int) $from->diffInDays($to) + 1;
        $today = now()->toDateString();

        $designationId = null;
        if (!empty($filters['designation'])) {
            $des = Designation::query()
                ->where('public_id', $filters['designation'])
                ->orWhere('slug', $filters['designation'])
                ->when(is_numeric($filters['designation']), fn ($q) => $q->orWhere('id', (int) $filters['designation']))
                ->first();
            $designationId = $des?->id ?? -1;
        }

        $filterUserId = null;
        if (!empty($filters['user_id'])) {
            $u = User::query()
                ->where('public_id', $filters['user_id'])
                ->when(is_numeric($filters['user_id']), fn ($q) => $q->orWhere('id', (int) $filters['user_id']))
                ->first();
            $filterUserId = $u?->id ?? -1;
        }

        $candBase = Candidate::query()
            ->when($designationId !== null, fn ($q) => $q->where('designation_id', $designationId))
            ->when($filterUserId !== null, fn ($q) => $q->where('assigned_to_user_id', $filterUserId));

        $totalCandidates = (clone $candBase)->count();
        $activeCandidates = (clone $candBase)->where('is_active', true)->count();
        $inactiveCandidates = (clone $candBase)->where('is_active', false)->count();
        $assignedCandidates = (clone $candBase)->where('is_active', true)->whereNotNull('assigned_to_user_id')->count();
        $unassignedCandidates = (clone $candBase)->where('is_active', true)->whereNull('assigned_to_user_id')->count();

        $todaysCallbacks = (clone $candBase)
            ->where('is_active', true)
            ->whereDate('next_followup_date', '=', $today)
            ->count();

        $overdueCallbacks = (clone $candBase)
            ->where('is_active', true)
            ->whereDate('next_followup_date', '<', $today)
            ->whereNotIn('stage', ['JOINED', 'REJECTED', 'UNREACHABLE'])
            ->count();

        $callsBase = CallLog::query()
            ->whereBetween('logged_at', [$from, $to])
            ->when($filterUserId !== null, fn ($q) => $q->where('logged_by_user_id', $filterUserId))
            ->when($designationId !== null, fn ($q) => $q->whereHas('candidate', fn ($c) => $c->where('designation_id', $designationId)));

        $callsInRange = (clone $callsBase)->count();

        $itvBase = Interview::query()
            ->whereBetween('scheduled_at', [$from, $to])
            ->when($designationId !== null, fn ($q) => $q->whereHas('candidate', fn ($c) => $c->where('designation_id', $designationId)));
        $interviewsTotal = (clone $itvBase)->count();

        $verdictCounts = InterviewFeedback::query()
            ->select('verdict', DB::raw('COUNT(*) as cnt'))
            ->whereBetween('submitted_at', [$from, $to])
            ->when($filterUserId !== null, fn ($q) => $q->where('panel_user_id', $filterUserId))
            ->when($designationId !== null, fn ($q) => $q->whereHas('interview.candidate', fn ($c) => $c->where('designation_id', $designationId)))
            ->groupBy('verdict')
            ->pluck('cnt', 'verdict');

        $offerBase = Offer::query()
            ->when($designationId !== null, fn ($q) => $q->whereHas('candidate', fn ($c) => $c->where('designation_id', $designationId)));

        $offersPending = (clone $offerBase)->where('status', 'Pending MD Approval')->count();
        $offersApproved = (clone $offerBase)->where('status', 'Approved')->count();
        $offersRejected = (clone $offerBase)->where('status', 'Rejected')->count();

        $resumesUploaded = Resume::query()
            ->whereBetween('uploaded_at', [$from, $to])
            ->when($filterUserId !== null, fn ($q) => $q->where('uploaded_by_user_id', $filterUserId))
            ->when($designationId !== null, fn ($q) => $q->whereHas('candidate', fn ($c) => $c->where('designation_id', $designationId)))
            ->count();

        // Daily call activity chart across [from..to]
        $rawDaily = (clone $callsBase)
            ->select(DB::raw('DATE(logged_at) as d'), DB::raw('COUNT(*) as cnt'))
            ->groupBy(DB::raw('DATE(logged_at)'))
            ->pluck('cnt', 'd');

        $daily = [];
        $cursor = $from->copy()->startOfDay();
        $endDay = $to->copy()->startOfDay();
        while ($cursor->lessThanOrEqualTo($endDay)) {
            $key = $cursor->toDateString();
            $daily[] = [
                'date' => $key,
                'label' => $cursor->format('d/m'),
                'v' => (int) ($rawDaily[$key] ?? 0),
            ];
            $cursor->addDay();
        }

        // Stage funnel (active candidates)
        $stageCounts = (clone $candBase)
            ->where('is_active', true)
            ->select('stage', DB::raw('COUNT(*) as cnt'))
            ->groupBy('stage')
            ->pluck('cnt', 'stage');

        $funnel = [];
        foreach (CandidateService::STAGES as $code => $label) {
            $funnel[] = [
                'code' => $code,
                'stage' => $label,
                'n' => (int) ($stageCounts[$code] ?? 0),
            ];
        }

        // Designation breakdown (independent aggregation, zero join duplication)
        $desStats = Candidate::query()
            ->select('designation_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN stage = 'SCREENED' THEN 1 ELSE 0 END) as screened")
            ->selectRaw('SUM(CASE WHEN call_attempts > 0 THEN 1 ELSE 0 END) as called')
            ->selectRaw("SUM(CASE WHEN stage = 'UNREACHABLE' THEN 1 ELSE 0 END) as unreachable")
            ->where('is_active', true)
            ->when($filterUserId !== null, fn ($q) => $q->where('assigned_to_user_id', $filterUserId))
            ->groupBy('designation_id')
            ->get()
            ->keyBy('designation_id');

        $byDesignation = Designation::query()
            ->when($designationId !== null, fn ($q) => $q->where('id', $designationId))
            ->orderBy('name')
            ->get()
            ->map(function (Designation $d) use ($desStats): array {
                $row = $desStats->get($d->id);

                return [
                    'id' => $d->public_id,
                    'designation' => $d->name,
                    'total' => (int) ($row?->total ?? 0),
                    'screened' => (int) ($row?->screened ?? 0),
                    'called' => (int) ($row?->called ?? 0),
                    'unreachable' => (int) ($row?->unreachable ?? 0),
                    'requires_ceo_final' => (bool) $d->requires_ceo_final,
                ];
            })
            ->values()
            ->all();

        // User-wise recruitment activity (independent aggregations per user)
        $assignedByUser = Candidate::query()
            ->select('assigned_to_user_id', DB::raw('COUNT(*) as cnt'))
            ->where('is_active', true)
            ->whereNotNull('assigned_to_user_id')
            ->groupBy('assigned_to_user_id')
            ->pluck('cnt', 'assigned_to_user_id');

        $callsByUser = CallLog::query()
            ->select('logged_by_user_id', DB::raw('COUNT(*) as cnt'))
            ->whereBetween('logged_at', [$from, $to])
            ->groupBy('logged_by_user_id')
            ->pluck('cnt', 'logged_by_user_id');

        $offersByUser = Offer::query()
            ->select('proposed_by_user_id', DB::raw('COUNT(*) as cnt'))
            ->whereBetween('proposed_at', [$from, $to])
            ->groupBy('proposed_by_user_id')
            ->pluck('cnt', 'proposed_by_user_id');

        $byUser = User::query()
            ->with('role')
            ->when($filterUserId !== null, fn ($q) => $q->where('id', $filterUserId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->public_id,
                'name' => $u->name,
                'role' => $u->role?->name,
                'assigned_candidates' => (int) ($assignedByUser[$u->id] ?? 0),
                'calls_logged' => (int) ($callsByUser[$u->id] ?? 0),
                'offers_proposed' => (int) ($offersByUser[$u->id] ?? 0),
            ])
            ->values()
            ->all();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => $days,
            'cards' => [
                ['label' => 'Active Candidates', 'value' => $activeCandidates, 'delta' => 0, 'hint' => "{$unassignedCandidates} unassigned · {$inactiveCandidates} inactive"],
                ['label' => 'Calls Logged', 'value' => $callsInRange, 'delta' => 0, 'hint' => "{$todaysCallbacks} today · {$overdueCallbacks} overdue callbacks"],
                ['label' => 'Interviews Scheduled', 'value' => $interviewsTotal, 'delta' => 0, 'hint' => 'PASS ' . (int) ($verdictCounts['PASS'] ?? 0) . ' · HOLD ' . (int) ($verdictCounts['HOLD'] ?? 0) . ' · REJECT ' . (int) ($verdictCounts['REJECT'] ?? 0)],
                ['label' => 'Pending Offer Approvals', 'value' => $offersPending, 'delta' => 0, 'hint' => "{$offersApproved} approved · {$offersRejected} rejected"],
            ],
            'summary' => [
                'total_candidates' => $totalCandidates,
                'active_candidates' => $activeCandidates,
                'inactive_candidates' => $inactiveCandidates,
                'assigned_candidates' => $assignedCandidates,
                'unassigned_candidates' => $unassignedCandidates,
                'calls_in_range' => $callsInRange,
                'todays_callbacks' => $todaysCallbacks,
                'overdue_callbacks' => $overdueCallbacks,
                'interviews_total' => $interviewsTotal,
                'interview_results' => [
                    'PASS' => (int) ($verdictCounts['PASS'] ?? 0),
                    'HOLD' => (int) ($verdictCounts['HOLD'] ?? 0),
                    'REJECT' => (int) ($verdictCounts['REJECT'] ?? 0),
                ],
                'offers_pending' => $offersPending,
                'offers_approved' => $offersApproved,
                'offers_rejected' => $offersRejected,
                'resumes_uploaded' => $resumesUploaded,
            ],
            'daily' => $daily,
            'funnel' => $funnel,
            'by_designation' => $byDesignation,
            'by_user' => $byUser,
        ];
    }
}
