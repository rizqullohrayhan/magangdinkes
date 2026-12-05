<div class="card p-3">
    <h2 class="h5">Anggota dan penempatan</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr>
                <th>Nama</th><th>NIM/NIS</th><th>Kontak</th><th>Jenjang / program studi</th>
                <th>Status verifikasi</th><th>Penempatan</th>
            </tr></thead>
            <tbody>
                @foreach ($application->members as $member)
                    <tr>
                        <td>{{ $member->full_name }} @if ($member->is_leader)<span class="badge text-bg-secondary">Ketua</span>@endif</td>
                        <td>{{ $member->student_number }}</td>
                        <td>{{ $member->email }}<br>{{ $member->phone }}</td>
                        <td>{{ $member->education_level->label() }} / {{ $member->major }}</td>
                        <td><x-badge :status="$member->status" />{{ $member->rejection_reason }}</td>
                        <td>
                            @if ($member->placement)
                                @php($placement = $member->placement)
                                {{ $placement->subdivision?->name }}<br>{{ $placement->supervisor?->user?->name }}<br>
                                {{ $placement->attendanceLocation?->name }}<br>
                                {{ $placement->start_date->format('d/m/Y') }} s.d. {{ $placement->end_date->format('d/m/Y') }}
                                <x-badge :status="$placement->status" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
