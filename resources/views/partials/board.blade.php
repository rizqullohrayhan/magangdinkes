@php
    $columns = $columns ?? [['Todo', [['Susun kamus data indikator', '12 Nov', 'Rayhan'], ['Rancang ERD modul laporan', '14 Nov', 'Dewi']]], ['Doing', [['Validasi data kunjungan Puskesmas', '8 Nov', 'Bagus']]], ['Review', [['Perbaikan tampilan peta sebaran', '6 Nov', 'Rayhan']]], ['Done', [['Instalasi staging', '30 Okt', 'Nadia']]]];
@endphp
<div class="kb">
@foreach ($columns as $c)
    <div class="col"><h4>{{ $c[0] }} <span>{{ count($c[1]) }}</span></h4><div class="cl">
        @foreach ($c[1] as $t)
            <div class="kc" draggable="true"><b>{{ $t[0] }}</b><small>Tenggat {{ $t[1] }} · {{ $t[2] }}</small>
                <div class="mv"><button class="btn btn-outline-secondary btn-sm" type="button" data-mv="-1" aria-label="Pindah kiri">‹</button><button class="btn btn-outline-secondary btn-sm" type="button" data-mv="1" aria-label="Pindah kanan">›</button></div></div>
        @endforeach
    </div></div>
@endforeach
</div>
