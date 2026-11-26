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

class EvaluationService
{
    public function formData(User $supervisor, int $placementId): array
    {
        $placement = $this->activePlacement($supervisor, $placementId);
        $components = GradeComponent::query()->active()->ordered()->get();
        $evaluation = Evaluation::query()->with('details.gradeComponent')->where('placement_id', $placement->id)->first();
        $latestReport = $placement->finalReports()->orderByDesc('version')->first();

        return compact('placement', 'components', 'evaluation', 'latestReport');
    }

    /** @param array<int|string, int|float|string|null> $scores */
    public function saveDraft(User $supervisor, int $placementId, array $scores): Evaluation
    {
        return DB::transaction(function () use ($supervisor, $placementId, $scores): Evaluation {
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
            $complete = $details->count() === $components->count();
            $finalScore = $complete
                ? round((float) $details->sum(fn (EvaluationDetail $detail) => (float) $detail->score * (float) $detail->weight_snapshot / 100), 2)
                : null;
            $evaluation->update(['final_score' => $finalScore, 'evaluated_by' => $supervisor->id]);

            return $evaluation->fresh('details.gradeComponent');
        });
    }

    public function lock(User $supervisor, int $placementId): Evaluation
    {
        return DB::transaction(function () use ($supervisor, $placementId): Evaluation {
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
            $score = round((float) $details->sum(fn (EvaluationDetail $detail) => (float) $detail->score * (float) $detail->weight_snapshot / 100), 2);
            $evaluation->update(['final_score' => $score, 'locked_at' => now(), 'locked_by' => $supervisor->id]);

            return $evaluation->fresh();
        });
    }

    public function unlock(User $admin, Evaluation $evaluation, string $reason): Evaluation
    {
        abort_unless($admin->role === UserRole::HR_ADMIN, 403);

        return DB::transaction(function () use ($admin, $evaluation, $reason): Evaluation {
            $locked = Evaluation::query()->whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            if ($locked->locked_at === null) {
                throw ValidationException::withMessages(['evaluation' => 'Penilaian belum dikunci.']);
            }
            $oldValues = ['locked_at' => $locked->locked_at, 'locked_by' => $locked->locked_by];
            Evaluation::whileUnlocking(fn (): bool => $locked->update(['locked_at' => null, 'locked_by' => null]));
            app(AuditLogger::class)->log(
                action: 'evaluation_unlocked', tableName: $locked->getTable(), recordId: $locked->id,
                oldValues: $oldValues, newValues: ['locked_at' => null, 'locked_by' => null, 'reason' => $reason], userId: $admin->id,
            );

            return $locked->fresh();
        });
    }

    private function activePlacement(User $supervisor, int $placementId, bool $lock = false): Placement
    {
        $query = Placement::query()->active()->with(['intern.user', 'subdivision'])
            ->where('supervisor_id', $supervisor->supervisor?->id ?? 0)->whereKey($placementId);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function assertWeights(float $total): void
    {
        if (abs($total - 100) >= 0.01) {
            throw ValidationException::withMessages(['components' => 'Total bobot komponen aktif harus tepat 100% sebelum penilaian digunakan.']);
        }
    }
}
