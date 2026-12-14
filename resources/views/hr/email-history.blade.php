@extends('layouts.app')
@section('title','Riwayat perubahan email')
@section('content')
<x-page-title title="Riwayat perubahan email" />
<form class="card card-body mb-3" method="get" action="{{ route('hr.email.history') }}">
    <x-select name="account" label="Cari peserta atau Pembimbing" :ajax="route('hr.email.lookup')" placeholder="Ketik nama atau email" required />
    <button class="btn btn-primary mt-2">Buka detail akun</button>
</form>
@if($account)
    @include('profile.email',['account'=>$account])
@endif
<x-datatable id="email-history" :columns="['Waktu WIB','Pelaku','Akun','Email lama','Email baru','Aksi','Alasan','IP']">
    <tbody>
    @foreach($events as $event)
        <tr>
            <td>{{ $event->created_at->format('d/m/Y H:i:s') }}</td>
            <td>{{ $event->action==='email_console' ? 'Konsol' : '#'.$event->user_id }}</td>
            <td>#{{ $event->new_values['user_id'] }}</td>
            <td>{{ $event->new_values['old_email'] }}</td>
            <td>{{ $event->new_values['new_email'] }}</td>
            <td>{{ __('email_changes.'.$event->action) }}</td>
            <td>{{ $event->new_values['reason'] }}</td>
            <td>{{ $event->ip_address }}</td>
        </tr>
    @endforeach
    </tbody>
</x-datatable>
@endsection
