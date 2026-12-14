<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Suggest accounts from current and historical identity evidence without linking applicants. */
class ApplicantIdentityService
{
    /**
     * Normalize case and whitespace consistently for both parts of a student identity.
     *
     * @param  string|null  $value  Submitted or stored component.
     */
    private function normalize(?string $value): string
    {
        return Str::lower(preg_replace('/\s+/u', '', (string) $value));
    }

    /**
     * Batch the three lookups, including archived accounts. Keep every candidate for SDMK review.
     *
     * @param  Application  $application  Institution shared by the submission.
     * @param  Collection  $members  Applicants keyed by member ID.
     * @param  bool  $lock  Lock matching accounts in stable order during approval.
     * @return Collection<int,Collection<int,User>> Candidate users per application member.
     */
    public function suggestions(Application $application, Collection $members, bool $lock = false): Collection
    {
        $emails = $members->map(fn ($member) => Str::lower(trim($member->email)));
        $numbers = $members->map(fn ($member) => $this->normalize($member->student_number))->reject(fn ($v) => $v === '');
        $school = $this->normalize($application->institution_name);
        $past = DB::table('email_change_requests')->whereNotNull('confirmed_at')
            ->whereIn(DB::raw('lower(old_email)'), $emails->values()->all())->get(['old_email', 'user_id'])->groupBy(fn ($row) => Str::lower($row->old_email));
        $studentIds = collect();
        if ($school !== '' && $numbers->isNotEmpty()) {
            $number = fn ($column) => DB::raw("replace(replace(replace(replace(lower($column), ' ', ''), char(9), ''), char(10), ''), char(13), '')");
            $profiles = DB::table('interns')->select('user_id', 'student_number', 'institution_name')
                ->whereIn($number('student_number'), $numbers->values()->all());
            $historical = DB::table('application_members as m')->join('applications as a', 'a.id', '=', 'm.application_id')
                ->join('interns as i', 'i.id', '=', 'm.intern_id')
                ->select('i.user_id', 'm.student_number', 'a.institution_name')
                ->whereIn($number('m.student_number'), $numbers->values()->all());
            $studentIds = $profiles->unionAll($historical)->get()
                ->filter(fn ($row) => $this->normalize($row->institution_name) === $school)
                ->groupBy(fn ($row) => $this->normalize($row->student_number));
        }
        $ids = $studentIds->collapse()->merge($past->collapse())->pluck('user_id')->unique()->values();
        $query = User::withTrashed()->with('intern')->where(function ($query) use ($ids, $emails) {
            $query->whereIn(DB::raw('lower(email)'), $emails->values()->all())->orWhereIn('id', $ids);
        })->orderBy('id');
        $users = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');

        if (! $lock) {
            $users->loadExists(['intern as has_current_assignment' => fn ($q) => $q->whereHas('placements', fn ($p) => $p->active())]);
        }

        return $members->mapWithKeys(function ($member) use ($users, $studentIds, $past) {
            $email = Str::lower(trim($member->email));
            $ids = $studentIds->get($this->normalize($member->student_number), collect())
                ->merge($past->get($email, collect()))->pluck('user_id');

            return [$member->id => $users->filter(fn ($user) => Str::lower($user->email) === $email || $ids->contains($user->id))];
        });
    }
}
