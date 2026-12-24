@php
    $map = [
        'MENUNGGU'    => ['warning', 'Menunggu'],
        'DIPANGGIL'   => ['info', 'Dipanggil'],
        'DIPERIKSA'   => ['primary', 'Diperiksa'],
        'SELESAI'     => ['success', 'Selesai'],
        'TIDAK_HADIR' => ['danger', 'Tidak Hadir'],
        'DIBATALKAN'  => ['neutral', 'Dibatalkan'],
        'DRAF'        => ['warning', 'Draf'],
        'REVISI'      => ['danger', 'Revisi'],
        'DIKONFIRMASI'=> ['success', 'Dikonfirmasi'],
        'DIAJUKAN'    => ['warning', 'Diajukan'],
        'DISETUJUI'   => ['info', 'Disetujui'],
        'DITERBITKAN' => ['success', 'Diterbitkan'],
        'TERJADWAL'   => ['info', 'Terjadwal'],
        'DIBUKA'      => ['success', 'Dibuka'],
        'DITUTUP'     => ['neutral', 'Ditutup'],
    ];
    [$tone, $label] = $map[$status] ?? ['neutral', $status];
@endphp
<span class="pill pill-{{ $tone }}">{{ __($label) }}</span>
