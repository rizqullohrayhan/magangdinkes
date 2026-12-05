@extends('layouts.app')
@section('title', 'Presensi Hari Ini')
@section('content')
<x-page-title title="Presensi Hari Ini" sub="{{ $placement->subdivision->name }} Â· {{ $placement->attendanceLocation->name }}" />
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100">
        <h3>{{ now()->translatedFormat('l, j F Y') }} Â· {{ now()->format('H:i') }} WIB</h3>
        <p>Radius lokasi: <strong>{{ $placement->attendanceLocation->radius_m }} m</strong></p>
        @if($today)
            <div class="mb-2"><x-badge :label="$today->status->label()" :color="$today->status->color()" />
                @if($today->approval_status === \App\Enums\ApprovalStatus::PENDING)<x-badge :label="'Menunggu persetujuan '.__('terms.supervisor_lower')" color="warning" />@endif
            </div>
            <p>Masuk: {{ $today->check_in_at?->format('H:i') ?? 'â€”' }} ({{ $today->check_in_distance_m ?? 'â€”' }} m)</p>
            <p>Pulang: {{ $today->check_out_at?->format('H:i') ?? 'â€”' }} ({{ $today->check_out_distance_m ?? 'â€”' }} m)</p>
        @else <p>Belum ada presensi hari ini.</p>@endif
        <div class="ratio ratio-4x3 bg-dark rounded overflow-hidden"><video id="attendance-camera" autoplay playsinline muted></video></div>
        <canvas id="attendance-canvas" class="d-none"></canvas>
        <div class="d-flex gap-2 mt-2"><button type="button" class="btn btn-outline-secondary" id="camera-start">Aktifkan kamera</button><button type="button" class="btn btn-outline-secondary" id="camera-capture" disabled>Ambil foto</button></div>
        <label class="form-label mt-2" for="attendance-photo">Foto presensi (wajib, maks. 2 MB)</label>
        <input class="form-control" type="file" id="attendance-photo" accept="image/*" capture="user" required>
        <div id="geo-state" class="small mt-2 text-muted">Lokasi belum diambil.</div>
        <button type="button" class="btn btn-outline-primary mt-2" id="geo-refresh">Ambil lokasi GPS</button>
        <div id="distance-state" class="small mt-2">Jarak akan dihitung oleh server setelah presensi dikirim.</div>
        @foreach(['attendance.check-in' => 'Presensi Masuk', 'attendance.check-out' => 'Presensi Pulang'] as $route => $label)
            <form class="attendance-submit mt-3" method="POST" action="{{ route('in.'.$route) }}" enctype="multipart/form-data">
                @csrf<input type="file" name="photo" class="d-none attendance-file">
                <input type="hidden" name="latitude"><input type="hidden" name="longitude">
                <button class="btn {{ str_ends_with($route, 'check-in') ? 'btn-primary' : 'btn-success' }} w-100" {{ str_ends_with($route, 'check-in') ? ($today?->check_in_at ? 'disabled' : '') : ($today?->check_in_at && ! $today->check_out_at ? '' : 'disabled') }}>{{ $label }}</button>
            </form>
        @endforeach
        @error('attendance')<div class="text-danger mt-2">{{ $message }}</div>@enderror
        @error('photo')<div class="text-danger mt-2">{{ $message }}</div>@enderror
        @error('latitude')<div class="text-danger mt-2">{{ $message }}</div>@enderror
    </div></div>
    <div class="col-lg-7"><div class="card"><h3>Riwayat Presensi</h3>
        @php($columns=[['data'=>'date','name'=>'date','title'=>'Tanggal'],['data'=>'check_in_at','name'=>'check_in_at','title'=>'Masuk'],['data'=>'check_out_at','name'=>'check_out_at','title'=>'Pulang'],['data'=>'status_badge','name'=>'status','title'=>'Status'],['data'=>'distance','name'=>'distance','title'=>'Jarak'],['data'=>'photos','name'=>'photos','title'=>'Foto']])
        <x-datatable id="intern-attendance-table" :columns="$columns" :ajax="route('in.attendance.data')" mode="server" />    </div></div>
</div>
<script>
(() => {
 const photo=document.getElementById('attendance-photo'), video=document.getElementById('attendance-camera'), canvas=document.getElementById('attendance-canvas');
 const forms=[...document.querySelectorAll('.attendance-submit')]; let coords=null, stream=null;
 document.getElementById('camera-start').addEventListener('click',async()=>{try{stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user'},audio:false});video.srcObject=stream;document.getElementById('camera-capture').disabled=false;}catch(e){alert('Kamera tidak dapat diakses. Pilih foto melalui kontrol unggah.');}});
 document.getElementById('camera-capture').addEventListener('click',()=>{const scale=Math.min(1,1600/video.videoWidth);canvas.width=Math.round(video.videoWidth*scale);canvas.height=Math.round(video.videoHeight*scale);canvas.getContext('2d').drawImage(video,0,0,canvas.width,canvas.height);canvas.toBlob(blob=>{const file=new File([blob],'presensi.jpg',{type:'image/jpeg'});const dt=new DataTransfer();dt.items.add(file);photo.files=dt.files;},'image/jpeg',.8);});
 document.getElementById('geo-refresh').addEventListener('click',()=>{if(!navigator.geolocation){alert('Peramban tidak mendukung GPS.');return;}navigator.geolocation.getCurrentPosition(p=>{coords={latitude:p.coords.latitude,longitude:p.coords.longitude};document.getElementById('geo-state').textContent=`Koordinat GPS siap (akurasi Â±${Math.round(p.coords.accuracy)} m).`;forms.forEach(f=>{f.elements.latitude.value=coords.latitude;f.elements.longitude.value=coords.longitude;});},()=>alert('Lokasi GPS tidak berhasil diambil.'),{enableHighAccuracy:true,timeout:15000});});
 forms.forEach(form=>form.addEventListener('submit',e=>{if(!photo.files.length||!coords){e.preventDefault();alert('Ambil foto dan lokasi GPS sebelum mengirim presensi.');return;}const dt=new DataTransfer();dt.items.add(photo.files[0]);form.querySelector('.attendance-file').files=dt.files;}));
 window.addEventListener('beforeunload',()=>stream?.getTracks().forEach(t=>t.stop()));
})();
</script>
@endsection
