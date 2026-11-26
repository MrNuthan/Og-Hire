<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CandidateStageHistory;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OfferService
{
    public function findByIdentifier(string|int $identifier): Offer
    {
        return Offer::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function list(): array
    {
        $offers = Offer::query()
            ->with(['candidate.designation', 'proposedBy', 'decidedBy'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Offer $o) => $this->formatOffer($o))
            ->values();

        return [
            'count' => $offers->count(),
            'results' => $offers,
        ];
    }

    public function eligibility(Candidate $candidate): array
    {
        $candidate->loadMissing('designation');
        $reasons = [];

        if (!$candidate->is_active) {
            $reasons[] = 'Candidate is inactive.';
        }

        if (in_array($candidate->stage, ['REJECTED', 'UNREACHABLE'], true)) {
            $reasons[] = "Candidate is in '{$candidate->stage}' stage.";
        }

        $openOfferExists = Offer::query()
            ->where('candidate_id', $candidate->id)
            ->whereIn('status', ['Pending MD Approval', 'Approved'])
            ->exists();

        if ($openOfferExists) {
            $reasons[] = 'Candidate already has an active pending or approved offer.';
        }

        // Check deciding round PASS
        $decidingRound = DesignationRound::query()
            ->where('designation_id', $candidate->designation_id)
            ->where('is_active', true)
            ->where('is_deciding', true)
            ->first();

        if (!$decidingRound) {
            $reasons[] = 'Designation has no active deciding interview round configured.';
        } elseif (!$this->hasPassedRound($candidate, $decidingRound)) {
            $reasons[] = "Candidate has not passed the deciding round ({$decidingRound->round_name}).";
        }

        // Check CEO final round PASS if required
        if ($candidate->designation?->requires_ceo_final) {
            $ceoRound = DesignationRound::query()
                ->where('designation_id', $candidate->designation_id)
                ->where('is_active', true)
                ->where('is_ceo_final', true)
                ->first();

            if (!$ceoRound) {
                $reasons[] = 'Designation requires CEO final round, but none is configured.';
            } elseif (!$this->hasPassedRound($candidate, $ceoRound)) {
                $reasons[] = 'Mandatory CEO Final Round has not been cleared (PASS).';
            }
        }

        return [
            'eligible' => $reasons === [],
            'blocking_reasons' => $reasons,
        ];
    }

    public function propose(User $actor, Candidate $candidate, array $data): Offer
    {
        $check = $this->eligibility($candidate);
        if (!$check['eligible']) {
            throw ValidationException::withMessages([
                'candidate_id' => $check['blocking_reasons'],
            ]);
        }

        return DB::transaction(function () use ($actor, $candidate, $data): Offer {
            $locked = Candidate::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

            $latest = Offer::query()
                ->where('candidate_id', $locked->id)
                ->orderByDesc('proposal_version')
                ->first();

            if ($latest && in_array($latest->status, ['Pending MD Approval', 'Approved'], true)) {
                throw ValidationException::withMessages([
                    'candidate_id' => ['Candidate already has an active pending or approved offer.'],
                ]);
            }

            $offer = Offer::query()->create([
                'candidate_id' => $locked->id,
                'previous_offer_id' => $latest?->id,
                'proposal_version' => ($latest?->proposal_version ?? 0) + 1,
                'proposed_ctc' => $data['proposed_ctc'],
                'proposal_notes' => isset($data['notes']) ? trim((string) $data['notes']) : ($data['proposal_notes'] ?? null),
                'proposed_by_user_id' => $actor->id,
                'proposed_at' => now(),
                'status' => 'Pending MD Approval',
            ]);

            if ($locked->stage !== 'OFFER') {
                $fromStage = $locked->stage;
                $locked->stage = 'OFFER';
                $locked->save();

                CandidateStageHistory::query()->create([
                    'candidate_id' => $locked->id,
                    'from_stage' => $fromStage,
                    'to_stage' => 'OFFER',
                    'cause' => "Offer {$offer->public_id} (v{$offer->proposal_version}) proposed",
                    'actor_user_id' => $actor->id,
                ]);
            }

            return $offer->load(['candidate.designation', 'proposedBy', 'decidedBy']);
        });
    }

    public function decide(User $actor, Offer $offer, string $decision, ?string $notes = null): Offer
    {
        if ($offer->status !== 'Pending MD Approval') {
            throw new ConflictHttpException("Offer {$offer->public_id} is already {$offer->status} and is locked.");
        }

        return DB::transaction(function () use ($actor, $offer, $decision, $notes): Offer {
            $offer->status = $decision;
            $offer->decided_by_user_id = $actor->id;
            $offer->decided_at = now();
            $offer->decision_notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
            $offer->save();

            CandidateStageHistory::query()->create([
                'candidate_id' => $offer->candidate_id,
                'from_stage' => $offer->candidate->stage,
                'to_stage' => $offer->candidate->stage,
                'cause' => "Offer {$offer->public_id} {$decision} by MD",
                'actor_user_id' => $actor->id,
            ]);

            return $offer->load(['candidate.designation', 'proposedBy', 'decidedBy']);
        });
    }

    public function formatOffer(Offer $o): array
    {
        return [
            'id' => $o->public_id,
            'cid' => $o->candidate?->public_id,
            'candidate_name' => $o->candidate?->name,
            'designation' => $o->candidate?->designation?->name,
            'proposal_version' => (int) $o->proposal_version,
            'proposed_ctc' => (float) $o->proposed_ctc,
            'proposal_notes' => $o->proposal_notes,
            'status' => $o->status,
            'proposed_by' => $o->proposedBy?->name,
            'proposed_at' => $o->proposed_at?->toIso8601String(),
            'approved_by' => $o->decidedBy?->name,
            'decided_at' => $o->decided_at?->toIso8601String(),
            'decision_notes' => $o->decision_notes,
        ];
    }

    private function hasPassedRound(Candidate $candidate, DesignationRound $round): bool
    {
        return Interview::query()
            ->where('candidate_id', $candidate->id)
            ->where('designation_round_id', $round->id)
            ->where('status', 'Completed')
            ->whereHas('feedbacks', fn ($q) => $q->where('verdict', 'PASS'))
            ->whereDoesntHave('feedbacks', fn ($q) => $q->where('verdict', 'REJECT'))
            ->exists();
    }
}
