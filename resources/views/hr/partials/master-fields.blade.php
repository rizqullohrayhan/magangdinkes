@php
    $value = fn (string $key, mixed $fallback = '') => old($key, $record?->{$key} ?? $fallback);
@endphp
@switch($resource)
    @case('divisions')
        <label class="form-label">Kode bidang</label><input class="form-control" name="code" maxlength="20" value="{{ $value('code') }}">
        <label class="form-label mt-2">Nama bidang</label><input class="form-control" name="name" maxlength="255" value="{{ $value('name') }}" required>
        <label class="form-label mt-2">Alias</label><input class="form-control" name="alias" value="{{ $value('alias') }}">
        @include('hr.partials.active-field')
        @break
    @case('subdivisions')
        <label class="form-label">Bidang</label><select data-select2 class="form-select" name="division_id" required><option value="">Pilih bidang</option>@foreach($divisions as $division)<option value="{{ $division->id }}" @selected((string)$value('division_id') === (string)$division->id)>{{ $division->name }}</option>@endforeach</select>
        <label class="form-label mt-2">Kode sub-bidang</label><input class="form-control" name="code" maxlength="20" value="{{ $value('code') }}">
        <label class="form-label mt-2">Nama sub-bidang</label><input class="form-control" name="name" maxlength="255" value="{{ $value('name') }}" required>
        <label class="form-label mt-2">Alias</label><input class="form-control" name="alias" value="{{ $value('alias') }}">
        @include('hr.partials.active-field')
        @break
    @case('quotas')
        @if ($record)
            <input type="hidden" name="subdivision_id" value="{{ $record->subdivision_id }}">
            <label class="form-label">Sub-bidang</label>
            <p>{{ $record->subdivision->name }}</p>
        @else
        <label class="form-label">Sub-bidang</label><select data-select2 class="form-select" name="subdivision_id" required><option value="">Pilih sub-bidang</option>@foreach($subdivisions as $subdivision)<option value="{{ $subdivision->id }}" @selected((string)$value('subdivision_id') === (string)$subdivision->id)>{{ $subdivision->division->name }} · {{ $subdivision->name }}</option>@endforeach</select>
        @endif
        <label class="form-label mt-2">Jumlah kuota</label><input class="form-control" name="quota" type="number" min="0" max="65535" value="{{ $value('quota', 0) }}" required>
        @break
    @case('institutions')
        <label class="form-label">Nama institusi</label><input class="form-control" name="name" value="{{ $value('name') }}" required>
        <label class="form-label mt-2">Jenis institusi</label><select data-select2 class="form-select" name="type" required>@foreach($institutionsTypes as $type)<option value="{{ $type->value }}" @selected($value('type', \App\Enums\InstitutionType::UNIVERSITY->value) === $type->value)>{{ $type->label() }}</option>@endforeach</select>
        <label class="form-label mt-2">Alamat</label><textarea class="form-control" name="address">{{ $value('address') }}</textarea>
        <label class="form-label mt-2">Kontak</label><input class="form-control" name="contact" value="{{ $value('contact') }}">
        @break
    @case('supervisors')
        <label class="form-label">Nama {{ __('terms.supervisor_lower') }}</label><input class="form-control" name="name" value="{{ $value('name', $record?->user?->name) }}" required>
        <label class="form-label mt-2">Email akun</label><input class="form-control" name="email" type="email" value="{{ $record?->user?->email ?? old('email') }}" @readonly($record) required>
        @if($record)<a href="{{ route('hr.email.history', ['account'=>$record->user_id]) }}">Ubah email</a>@endif
        <label class="form-label mt-2">Sub-bidang</label><select data-select2 class="form-select" name="subdivision_id"><option value="">Belum ditetapkan</option>@foreach($subdivisions as $subdivision)<option value="{{ $subdivision->id }}" @selected((string)$value('subdivision_id') === (string)$subdivision->id)>{{ $subdivision->division->name }} · {{ $subdivision->name }}</option>@endforeach</select>
        <label class="form-label mt-2">NIP</label><input class="form-control" name="employee_number" value="{{ $value('employee_number') }}">
        <label class="form-label mt-2">Jabatan</label><input class="form-control" name="position" value="{{ $value('position') }}">
        <label class="form-label mt-2">Telepon</label><input class="form-control" name="phone" value="{{ $value('phone') }}">
        @break
    @case('locations')
        @php($mapId = 'location-map-'.($record?->id ?? 'new'))
        <label class="form-label">Sub-bidang (kosong untuk lokasi umum)</label><select data-select2 class="form-select" name="subdivision_id"><option value="">Berlaku umum</option>@foreach($subdivisions as $subdivision)<option value="{{ $subdivision->id }}" @selected((string)$value('subdivision_id') === (string)$subdivision->id)>{{ $subdivision->division->name }} · {{ $subdivision->name }}</option>@endforeach</select>
        <label class="form-label mt-2">Nama lokasi</label><input class="form-control" name="name" value="{{ $value('name') }}" required>
        <label class="form-label mt-2">Alamat</label><textarea class="form-control" name="address">{{ $value('address') }}</textarea>
        <label class="form-label mt-3" for="{{ $mapId }}">Peta lokasi presensi</label>
        <div id="{{ $mapId }}" class="attendance-location-map mb-2" role="application" aria-label="Peta lokasi presensi"
            data-location-map data-latitude-input="{{ $mapId }}-latitude" data-longitude-input="{{ $mapId }}-longitude" data-radius-input="{{ $mapId }}-radius"
            data-tile-url="{{ config('services.maps.tile_url') }}" data-attribution="{{ config('services.maps.attribution') }}" data-geocode-url="{{ route('hr.geocode') }}"
            data-default-latitude="-7.2575" data-default-longitude="112.7521" style="height:320px;border-radius:var(--r-sm, 12px);z-index:0"></div>
        <div class="input-group mb-2">
            <label class="visually-hidden" for="{{ $mapId }}-address-search">Cari alamat</label>
            <input id="{{ $mapId }}-address-search" class="form-control" type="search" maxlength="200" placeholder="Cari alamat di Indonesia" data-address-search>
            <button class="btn btn-outline-secondary" type="button" data-address-search-button>Cari alamat</button>
        </div>
        <div id="{{ $mapId }}-address-results" class="list-group mb-2" data-address-results aria-live="polite"></div>
        <div class="visually-hidden" role="status" data-address-search-status></div>
        <button class="btn btn-outline-secondary btn-sm mb-2" type="button" data-use-location>Gunakan lokasi saya</button>
        <div class="row g-2"><div class="col"><label class="form-label mt-2" for="{{ $mapId }}-latitude">Latitude</label><input id="{{ $mapId }}-latitude" class="form-control" name="latitude" type="number" step="0.000001" min="-11" max="6" value="{{ $value('latitude', -7.2575) }}" required data-location-latitude></div><div class="col"><label class="form-label mt-2" for="{{ $mapId }}-longitude">Longitude</label><input id="{{ $mapId }}-longitude" class="form-control" name="longitude" type="number" step="0.000001" min="95" max="141" value="{{ $value('longitude', 112.7521) }}" required data-location-longitude></div></div>
        <label class="form-label mt-2" for="{{ $mapId }}-radius">Radius (meter)</label><input id="{{ $mapId }}-radius" class="form-control" name="radius_m" type="number" min="{{ config('services.maps.radius_min') }}" max="{{ config('services.maps.radius_max') }}" value="{{ $value('radius_m', 100) }}" required data-location-radius>
        @include('hr.partials.active-field')
        @break
    @case('grade-components')
        <label class="form-label">Nama komponen nilai</label>
        <input class="form-control" name="name" value="{{ $value('name') }}" required>
        @foreach(['desc_kurang' => 'Kurang (< 55)', 'desc_cukup' => 'Cukup (55-79)', 'desc_baik' => 'Baik (>= 80)'] as $field => $range)
            <label class="form-label mt-2 d-block">Keterangan {{ $range }}
                <textarea class="form-control" rows="3" maxlength="300" name="{{ $field }}">{{ $value($field) }}</textarea>
            </label>
        @endforeach
        <div class="row g-2">
            <div class="col">
                <label class="form-label mt-2">Bobot (%)</label>
                <input class="form-control" name="weight" type="number" min="0" max="100" step="0.01" value="{{ $value('weight', 0) }}" required>
            </div>
            <div class="col">
                <label class="form-label mt-2">Urutan</label>
                <input class="form-control" name="sort_order" type="number" min="0" value="{{ $value('sort_order', 0) }}" required>
            </div>
        </div>
        @include('hr.partials.active-field')
        @break
    @case('renstra')
        <label class="form-label">Kode program/kegiatan/subkegiatan</label>
        <input class="form-control" name="code" maxlength="50" value="{{ $value('code') }}">
        <label class="form-label mt-2">Program/kegiatan/subkegiatan</label>
        <textarea class="form-control" name="program_name" rows="2" maxlength="5000" required>{{ $value('program_name') }}</textarea>
        <label class="form-label mt-2">Indikator program/kegiatan/subkegiatan</label>
        <textarea class="form-control" name="indicator" rows="2" maxlength="5000" required>{{ $value('indicator') }}</textarea>
        @include('hr.partials.active-field')
        @break
@endswitch
