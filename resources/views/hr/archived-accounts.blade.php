@extends('layouts.app')
@section('title', 'Akun diarsipkan')
@section('content')
    <x-page-title title="Akun diarsipkan" />
    @forelse($accounts as $account)
        <form class="card mb-3" method="POST" action="{{ route('hr.accounts.restore', $account->id) }}"
            onsubmit="return confirm('Pulihkan akun dan kirim tautan pengaturan kata sandi?')">
            @csrf
            <h2 class="h6">{{ $account->name }} <small>{{ $account->email }}</small></h2>
            <label class="form-label" for="role-{{ $account->id }}">Peran</label>
            <select data-select2 class="form-select mb-2" name="role" id="role-{{ $account->id }}" required>
                <option value="">Pilih peran</option>
                @foreach($roles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
            <label class="form-label" for="active-{{ $account->id }}">Status</label>
            <select data-select2 class="form-select mb-2" name="is_active" id="active-{{ $account->id }}" required>
                <option value="">Pilih status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
            <div><button class="btn btn-outline-primary">Pulihkan akun</button></div>
        </form>
    @empty
        <p>Tidak ada akun diarsipkan.</p>
    @endforelse
    {{ $accounts->links() }}
@endsection
