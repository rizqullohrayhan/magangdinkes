<?php

namespace App\Services;

use App\Enums\FinalReportStatus;
use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\GradeComponent;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Manages draft scoring and locking for assigned supervisors, and audited unlocks for SDMK. */
class EvaluationService
{
    /**
     * Load an active assigned placement, ordered active grade components, the evaluation with details and
     * the latest final report for the form.
     *
     * @param User $supervisor Supervisor account whose profile identifies the assigned placements.
     * @param int $placementId Primary key of the target placement.
     * @return array{placement: Placement, components: \Illuminate\Database\Eloquent\Collection, evaluation: ?Evaluation, latestReport: ?\App\Models\FinalReport} Placement, active components, current evaluation and latest report.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function formData(User $supervisor, int $placementId): array
    {
        $placement = $this->activePlacement($supervisor, $placementId);
        $components = GradeComponent::query()->active()->ordered()->get();
        $evaluation = Evaluation::query()->with('details.gradeComponent')->where('placement_id', $placement->id)->first();
        $latestReport = $placement->finalReports()->orderByDesc('version')->first();

        return compact('placement', 'components', 'evaluation', 'latestReport');
    }

    /**
     * Lock the active assigned placement, active components and evaluation. Reject unknown component IDs
     * or locked evaluations. Preserve omitted scores, delete explicitly empty scores and refresh weight
     * snapshots for active details. Write a weighted final score only when the active set is complete.
     *
     * @param User $supervisor Supervisor account whose profile identifies the assigned placements.
     * @param int $placementId Primary key of the target placement.
     * @param array<int|string, int|float|string|null> $scores Score values keyed by grade_component ID; missing keys retain scores and null or empty values remove scores.
     * @return Evaluation
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function saveDraft(User $supervisor, int $placementId, array $scores): Evaluation
    {
        return DB::transaction(/** Lock placement, components and evaluation while persisting draft scores. */ function () use ($supervisor, $placementId, $scores): Evaluation {
            $placement = $this->activePlacement($supervisor, $placementId, lock: true);
            $components = GradeComponent::query()->active()->ordered()->lockForUpdate()->get();
            $this->assertWeights($components->sum('weight'));
            $componentIds = $components->modelKeys();
            abort_if(array_diff(array_map('intval', array_keys($scores)), $componentIds) !== [], 422, 'Komponen penilaian tidak valid.');

            $evaluation = Evaluation::query()->where('placement_id', $placement->id)->lockForUpdate()->first();
            if ($evaluation?->locked_at !== null) {
                throw ValidationException::withMessages(['evaluation' => 'Penilaian telah dikunci dan tidak dapat diubah.']);
            }
            $evaluation ??= Evaluation::query()->create(['placement_id' => $placement->id, 'evaluated_by' => $supervisor->id]);

            foreach ($components as $component) {
                if (! array_key_exists($component->id, $scores) && ! array_key_exists((string) $component->id, $scores)) {
                    continue;
                }
                $score = $scores[$component->id] ?? $scores[(string) $component->id] ?? null;
                if ($score === null || $score === '') {
                    $evaluation->details()->where('grade_component_id', $component->id)->delete();

                    continue;
                }
                $evaluation->details()->updateOrCreate(
                    ['grade_component_id' => $component->id],
                    ['score' => $score, 'weight_snapshot' => $component->weight],
                );
            }

            $details = $evaluation->details()->whereIn('grade_component_id', $componentIds)->get();
            foreach ($details as $detail) {
                $component = $components->firstWhere('id', $detail->grade_component_id);
                $detail->update(['weight_snapshot' => $component->weight]);
            }
            // Partial drafts retain component details without a final score.
            $complete = $details->count() === $components->count();
            $finalScore = $complete
                ? round((float) $details->sum(/** Apply the snapshotted weight to each active component's score. */ fn (EvaluationDetail $detail) => (float) $detail->score * (float) $detail->weight_snapshot / 100), 2)
                : null;
            $evaluation->update(['final_score' => $finalScore, 'evaluated_by' => $supervisor->id]);

            return $evaluation->fresh('details.gradeComponent');
        });
    }

    /**
     * Lock the placement and evaluation, then the active components and latest final report. Require a
     * complete score set, both weight totals within tolerance and the latest report approved. Persist the
     * rounded snapshot-weighted score and lock metadata.
     *
     * @param User $supervisor Supervisor account whose profile identifies the assigned placements.
     * @param int $placementId Primary key of the target placement.
     * @return Evaluation
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function lock(User $supervisor, int $placementId): Evaluation
    {
        return DB::transaction(/** Lock placement and evaluation while finalizing a complete score set. */ function () use ($supervisor, $placementId): Evaluation {
            $placement = $this->activePlacement($supervisor, $placementId, lock: true);
            $evaluation = Evaluation::query()->where('placement_id', $placement->id)->lockForUpdate()->firstOrFail();
            if ($evaluation->locked_at !== null) {
                throw ValidationException::withMessages(['evaluation' => 'Penilaian ini sudah terkunci.']);
            }
            $components = GradeComponent::query()->active()->ordered()->lockForUpdate()->get();
            $this->assertWeights($components->sum('weight'));
            $details = $evaluation->details()->whereIn('grade_component_id', $components->modelKeys())->get();
            if ($components->isEmpty() || $details->count() !== $components->count()) {
                throw ValidationException::withMessages(['evaluation' => 'Isi nilai untuk seluruh komponen sebelum mengunci penilaian.']);
            }
            $latestReport = $placement->finalReports()->orderByDesc('version')->lockForUpdate()->first();
            if ($latestReport?->status !== FinalReportStatus::APPROVED) {
                throw ValidationException::withMessages(['evaluation' => 'Laporan akhir versi terbaru harus disetujui sebelum penilaian dikunci.']);
            }
            $snapshotTotal = (float) $details->sum('weight_snapshot');
            $this->assertWeights($snapshotTotal);
            $score = round((float) $details->sum(/** Compute the weighted contribution that becomes part of the locked score. */ fn (EvaluationDetail $detail) => (float) $detail->score * (float) $detail->weight_snapshot / 100), 2);
            $evaluation->update(['final_score' => $score, 'locked_at' => now(), 'locked_by' => $supervisor->id]);

            return $evaluation->fresh();
        });
    }

    /**
     * Require an SDMK actor and use the model unlock context to clear the locked fields under a row lock.
     * Audit the supplied reason; the model also checks the authenticated user when saving.
     *
     * @param User $admin SDMK account requesting an evaluation unlock.
     * @param Evaluation $evaluation Evaluation whose lock fields are to be cleared.
     * @param string $reason Text explaining the decision, when required by the workflow.
     * @return Evaluation
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     * @see Evaluation::whileUnlocking()
     */
    public function unlock(User $admin, Evaluation $evaluation, string $reason): Evaluation
    {
        abort_unless($admin->role === UserRole::HR_ADMIN, 403);

        return DB::transaction(/** Lock and audit the evaluation unlock. */ function () use ($admin, $evaluation, $reason): Evaluation {
            $locked = Evaluation::query()->whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            if ($locked->locked_at === null) {
                throw ValidationException::withMessages(['evaluation' => 'Penilaian belum dikunci.']);
            }
            $oldValues = ['locked_at' => $locked->locked_at, 'locked_by' => $locked->locked_by];
            Evaluation::whileUnlocking(/** Clear lock fields in the model's authorized unlock context. */ fn (): bool => $locked->update(['locked_at' => null, 'locked_by' => null]));
            app(AuditLogger::class)->log(
                action: 'evaluation_unlocked', tableName: $locked->getTable(), recordId: $locked->id,
                oldValues: $oldValues, newValues: ['locked_at' => null, 'locked_by' => null, 'reason' => $reason], userId: $admin->id,
            );

            return $locked->fresh();
        });
    }

    /**
     * Find an active placement assigned to the supervisor, optionally locking it for an evaluation write.
     *
     * @param User $supervisor Supervisor account whose profile identifies the assigned placements.
     * @param int $placementId Primary key of the target placement.
     * @param bool $lock Whether the lookup must acquire a row lock inside the caller's transaction.
     * @return Placement
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    private function activePlacement(User $supervisor, int $placementId, bool $lock = false): Placement
    {
        abort_if(Placement::whereKey($placementId)->where('status', \App\Enums\PlacementStatus::CANCELLED)->exists(), 403);
        $query = Placement::query()->active()->with(['intern.user', 'subdivision'])
            ->where('supervisor_id', $supervisor->supervisor?->id ?? 0)->whereKey($placementId);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    /**
     * Require the weight total to differ from 100 by less than 0.01.
     *
     * @param float $total Sum of active component weights or stored weight snapshots.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function assertWeights(float $total): void
    {
        if (abs($total - 100) >= 0.01) {
            throw ValidationException::withMessages(['components' => 'Total bobot komponen aktif harus tepat 100% sebelum penilaian digunakan.']);
        }
    }
}
