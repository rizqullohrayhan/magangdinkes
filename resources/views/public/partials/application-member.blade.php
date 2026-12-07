<fieldset class="border rounded p-3 mb-2" data-member-row>
    <legend class="float-none w-auto h6 px-1 mb-1" data-member-title>{{ $index === 0 ? 'Ketua / Penanggung Jawab' : 'Anggota' }}</legend>
    @error("members.$index") <p class="text-danger">{{ $message }}</p> @enderror
    <div class="row g-2">
        @foreach ([
            'full_name' => ['Nama lengkap', 'text', 255],
            'student_number' => ['NIM/NIS', 'text', 30],
            'email' => ['Email', 'email', 255],
            'phone' => ['WhatsApp', 'tel', 20],
            'major' => ['Jurusan / program studi', 'text', 100],
            'education_level' => ['Jenjang pendidikan', null, null],
        ] as $field => [$label, $type, $max])
            @php
                $errorKey = "members.$index.$field";
                $value = $member[$field] ?? '';
                $value = is_scalar($value) ? $value : '';
            @endphp
            <div class="col-md-6">
                @if ($type)
                    <label class="form-label required" for="member-{{ $index }}-{{ $field }}">{{ $label }}</label>
                    <input id="member-{{ $index }}-{{ $field }}" class="form-control @error($errorKey) is-invalid @enderror" name="members[{{ $index }}][{{ $field }}]"
                        type="{{ $type }}" maxlength="{{ $max }}" value="{{ $value }}" required>
                    @error($errorKey) <span class="invalid-feedback">{{ $message }}</span> @enderror
                @else
                    <x-select id="member-{{ $index }}-{{ $field }}" name="members[{{ $index }}][{{ $field }}]"
                        :label="$label" :options="\App\Enums\EducationLevel::cases()"
                        :selected="$value" placeholder="Pilih jenjang" required />
                @endif
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-danger btn-sm mt-2" data-remove-member @if ($index === 0) hidden @endif>Hapus anggota</button>
</fieldset>
