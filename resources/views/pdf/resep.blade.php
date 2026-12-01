@php
    $pasien = $record->queue->mahasiswa;
    $dokter = $record->queue->schedule->doctor;
    $tanggal = \Carbon\Carbon::parse($record->queue->waktu_daftar)->locale('id')->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Resep Obat - {{ $pasien->nama }}</title>
<style>
    @page { margin: 40px 50px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1f2430; line-height: 1.6; }
    .kop { width: 100%; border-bottom: 3px solid #b71c1c; padding-bottom: 10px; }
    .brand { font-size: 20px; font-weight: bold; color: #b71c1c; letter-spacing: .5px; }
    .sub { font-size: 11px; color: #6b7280; }
    .rule { border-bottom: 1px solid #b71c1c; margin-top: 2px; }
    .title { text-align: center; margin: 28px 0 20px; font-size: 16px; font-weight: bold; text-decoration: underline; letter-spacing: 1px; }
    .data td { padding: 3px 0; vertical-align: top; }
    .rx { font-size: 22px; font-weight: bold; color: #b71c1c; margin: 18px 0 6px; }
    table.obat { width: 100%; border-collapse: collapse; }
    table.obat th { background: #f3f4f6; text-align: left; padding: 7px 10px; border: 1px solid #e5e7eb; font-size: 11px; }
    table.obat td { padding: 7px 10px; border: 1px solid #e5e7eb; vertical-align: top; }
    .ttd { width: 100%; margin-top: 40px; }
    .ttd td { width: 50%; vertical-align: top; }
    .note { margin-top: 50px; font-size: 10px; color: #9ca3af; text-align: center; border-top: 1px dashed #d1d5db; padding-top: 8px; }
</style>
</head>
<body>
    <table class="kop">
        <tr>
            <td>
                <div class="brand">KLINIK PRATAMA TELKOMEDIKA</div>
                <div class="sub">Telkom University · Bandung, Jawa Barat</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <div class="title">RESEP OBAT</div>

    <table class="data">
        <tr><td width="130">Nama Pasien</td><td width="12">:</td><td><strong>{{ $pasien->nama }}</strong></td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pasien->nim ?? '-' }}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $pasien->prodi ?? '-' }}</td></tr>
        <tr><td>Tanggal Periksa</td><td>:</td><td>{{ $tanggal }}</td></tr>
        <tr><td>Poli</td><td>:</td><td>{{ $dokter->doctorProfile->jenis_poli ?? '-' }}</td></tr>
        <tr><td>Diagnosis</td><td>:</td><td>{{ $record->diagnosis }}</td></tr>
    </table>

    <div class="rx">R/</div>
    <table class="obat">
        <thead>
            <tr><th width="30">No</th><th>Nama Obat</th><th width="110">Dosis</th><th>Aturan Pakai</th></tr>
        </thead>
        <tbody>
            @foreach($resep as $i => $rx)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $rx->nama_obat }}</strong></td>
                <td>{{ $rx->dosis }}</td>
                <td>{{ $rx->aturan_pakai }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Bandung, {{ $tanggal }}<br>
                Dokter Pemeriksa,
                <br><br><br><br>
                <strong><u>{{ $dokter->nama }}</u></strong>
            </td>
        </tr>
    </table>

    <div class="note">Resep ini telah dikonfirmasi resepsionis dan diterbitkan secara elektronik melalui sistem elMedic.</div>
</body>
</html>
