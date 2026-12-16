@php
    $placementFields = [
        'subdivision_id' => 'Sub-bidang',
        'supervisor_id' => __('terms.supervisor'),
        'attendance_location_id' => 'Lokasi presensi',
        'start_date' => 'Tanggal mulai',
        'end_date' => 'Tanggal selesai',
    ];
    $oldValue = fn (string $key, mixed $default = '') => is_scalar(old($key, $default)) ? old($key, $default) : $default;
    $dateDefaults = [
        'start_date' => $application->requested_start_date->toDateString(),
        'end_date' => $application->requested_end_date->toDateString(),
    ];
@endphp
<form class="card p-3" method="POST" action="{{ route('hr.applications.accept', $application) }}"
    data-group-placement data-options-url="{{ route('hr.placement-options') }}"
    data-supervisor-placeholder="{{ 'Pilih '.__('terms.supervisor_lower') }}">
    @csrf
    <h2 class="h5">Terima &amp; tempatkan per anggota</h2>
    <p>Centang anggota yang diterima. Isi alasan untuk setiap anggota yang ditolak.</p>
    @error('members') <div class="alert alert-danger">{{ $message }}</div> @enderror
    <fieldset class="border rounded p-2 mb-3">
        <legend class="h6">Isi penempatan sekaligus</legend>
        <div class="d-grid gap-2" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr))" data-group-defaults>
            @foreach ($placementFields as $field => $label)
                <label @if ($field === 'subdivision_id') style="grid-column: 1 / -1; min-width: 0" @endif>
                    {{ $label }}
                    @if (isset($dateDefaults[$field]))
                        <input type="date" class="form-control" data-field="{{ $field }}">
                    @else
                        <select data-select2 class="form-select" data-field="{{ $field }}" aria-label="{{ $label }}"
                            @if ($field === 'subdivision_id') data-always-search @endif
                            @if ($field === 'supervisor_id') data-ajax-url="{{ route('hr.lookups.subdivision-supervisors') }}" @endif></select>
                    @endif
                </label>
            @endforeach
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <button class="btn btn-outline-primary btn-sm" type="button" data-apply-group="all">Terapkan ke semua</button>
            <button class="btn btn-outline-primary btn-sm" type="button" data-apply-group="accepted">Terapkan ke yang dicentang</button>
        </div>
    </fieldset>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr>
                <th>Diterima</th><th>Pemohon</th><th>Akun terdaftar</th>
                @foreach ($placementFields as $label)<th>{{ $label }}</th>@endforeach
                <th>Alasan penolakan</th>
            </tr></thead>
            <tbody>
                @foreach ($application->members as $member)
                    @php($key = "members.{$member->id}")
                    <tr data-placement-member>
                        <td>
                            <input type="hidden" name="members[{{ $member->id }}][accepted]" value="0">
                            <input class="form-check-input" type="checkbox" name="members[{{ $member->id }}][accepted]"
                                value="1" @checked($oldValue("$key.accepted", 1)) data-accepted aria-label="Terima {{ $member->full_name }}">
                        </td>
                        <td>
                            <strong>{{ $member->full_name }}</strong> @if ($member->is_leader)<span class="badge text-bg-secondary">Ketua</span>@endif
                            <br>{{ $member->student_number }}<br>{{ $member->email }}<br>{{ $member->phone }}
                            <br>{{ $member->education_level->label() }} / {{ $member->major }}
                            <br>{{ $application->institution_name }}
                        </td>
                        <td>
                            @php($candidates = $existingAccounts->get($member->id, collect()))
                            @forelse ($candidates as $existing)
                                @if ($existing->trashed())
                                    <p class="text-danger">Akun {{ $existing->email }} diarsipkan.</p>
                                    @can('restore', \App\Models\User::class)
                                        <a href="{{ route('hr.accounts.archived', ['account' => $existing->id]) }}">Pulihkan akun</a>
                                    @endcan
                                @elseif ($existing->intern && $existing->role === \App\Enums\UserRole::INTERN && $existing->is_active)
                                    <p class="mb-1">{{ strcasecmp($member->email, $existing->email) === 0 ? 'Email ini sudah terdaftar atas nama' : 'Kemungkinan akun lama milik' }} {{ $existing->name }} (NIM {{ $existing->intern->student_number ?: '-' }})</p>
                                    <div class="small">{{ $existing->email }} / {{ $existing->intern->institution_name }} / {{ $existing->intern->major }} / {{ $existing->intern->education_level->label() }}</div>
                                    @if($existing->has_current_assignment)
                                        <p class="text-danger">Masih ada penempatan aktif atau terjadwal.</p>
                                    @endif
                                    <label class="d-block mb-2"><input type="radio" name="members[{{ $member->id }}][confirmed_user_id]"
                                        value="{{ $existing->id }}" @checked((int) old("$key.confirmed_user_id") === $existing->id)> Tautkan ke akun ini</label>
                                @else
                                    <p class="text-danger">Akun {{ $existing->email }} tidak dapat digunakan sebagai peserta.</p>
                                @endif
                            @empty
                                Akun baru
                            @endforelse
                            @if ($candidates->isNotEmpty())
                                <label class="d-block"><input type="radio" name="members[{{ $member->id }}][confirmed_user_id]" value="new"
                                    @checked(old("$key.confirmed_user_id") === 'new')> Bukan orang yang sama (buat akun baru)</label>
                                <label class="d-block"><input type="checkbox" name="members[{{ $member->id }}][update_profile]"
                                    value="1" @checked(old("$key.update_profile"))> Perbarui institusi, jurusan, dan jenjang profil yang ditautkan</label>
                                <small>Untuk menolak pengajuan, hapus centang Diterima dan isi alasan.</small>
                            @endif
                            @error("$key.confirmed_user_id") <div class="text-danger">{{ $message }}</div> @enderror
                            @error("$key.email") <div class="text-danger">{{ $message }}</div> @enderror
                        </td>
                        @foreach ($placementFields as $field => $label)
                            <td @if (isset($dateDefaults[$field])) style="min-width: 13rem" @endif>
                                @php($name = "members[{$member->id}][$field]")
                                @if (isset($dateDefaults[$field]))
                                    <input type="date" class="form-control" name="{{ $name }}" data-field="{{ $field }}"
                                        value="{{ $oldValue("$key.$field", $dateDefaults[$field]) }}" aria-label="{{ $label }} {{ $member->full_name }}">
                                @else
                                    <select data-select2 @class(['form-select', 'is-invalid' => $errors->has("$key.$field")]) name="{{ $name }}" data-field="{{ $field }}"
                                        @if ($field === 'subdivision_id') data-always-search @endif
                                        @error("$key.$field") aria-invalid="true" aria-describedby="placement-error-{{ $member->id }}-{{ $field }}" @enderror
                                        @if ($field === 'supervisor_id') data-ajax-url="{{ route('hr.lookups.subdivision-supervisors') }}" @endif
                                        data-selected="{{ $oldValue("$key.$field", $field === 'subdivision_id' ? $application->preferred_subdivision_id : '') }}"
                                        aria-label="{{ $label }} {{ $member->full_name }}"></select>
                                @endif
                                @error("$key.$field") <div class="small text-danger" id="placement-error-{{ $member->id }}-{{ $field }}">{{ $message }}</div> @enderror
                            </td>
                        @endforeach
                        <td>
                            <textarea name="members[{{ $member->id }}][rejection_reason]" class="form-control" rows="2" maxlength="2000"
                                data-rejection-reason aria-label="Alasan penolakan {{ $member->full_name }}">{{ $oldValue("$key.rejection_reason") }}</textarea>
                            @error("$key.rejection_reason") <div class="small text-danger">{{ $message }}</div> @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-danger" data-options-error role="alert" hidden>Pilihan penempatan gagal dimuat. Ubah tanggal atau muat ulang halaman untuk mencoba lagi.</p>
    <div><button class="btn btn-primary" type="submit">Simpan keputusan anggota</button></div>
</form>
