@php
    $pasien = $sickNote->medicalRecord->queue->mahasiswa;
    $dokter = $sickNote->medicalRecord->queue->schedule->doctor;
    $fmt = fn($d) => \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Keterangan Sakit {{ $sickNote->nomor_surat }}</title>
<style>
    @page { margin: 40px 50px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1f2430; line-height: 1.6; }
    .kop { width: 100%; border-bottom: 3px solid #b71c1c; padding-bottom: 10px; }
    .kop td { vertical-align: middle; }
    .brand { font-size: 20px; font-weight: bold; color: #b71c1c; letter-spacing: .5px; }
    .sub { font-size: 11px; color: #6b7280; }
    .rule { border-bottom: 1px solid #b71c1c; margin-top: 2px; }
    .title { text-align: center; margin: 28px 0 4px; font-size: 16px; font-weight: bold; text-decoration: underline; letter-spacing: 1px; }
    .nomor { text-align: center; margin-bottom: 24px; color: #4b5563; }
    .data { margin: 8px 0 16px 20px; }
    .data td { padding: 3px 0; vertical-align: top; }
    .box { border: 1px solid #e5e7eb; background: #f9fafb; padding: 10px 14px; margin: 14px 0; }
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

    <div class="title">SURAT KETERANGAN SAKIT</div>
    <div class="nomor">Nomor: <strong>{{ $sickNote->nomor_surat }}</strong></div>

    <p>Yang bertanda tangan di bawah ini, dokter pemeriksa pada Klinik Pratama TelkoMedika, menerangkan bahwa:</p>
    <table class="data">
        <tr><td width="130">Nama</td><td width="12">:</td><td><strong>{{ $pasien->nama }}</strong></td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pasien->nim }}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $pasien->prodi }}</td></tr>
    </table>

    <p>Berdasarkan hasil pemeriksaan medis, yang bersangkutan dinyatakan <strong>sakit</strong> dan memerlukan istirahat selama <strong>{{ $sickNote->jumlah_hari }} ({{ $sickNote->jumlah_hari }}) hari</strong>:</p>
    <div class="box">
        <table width="100%">
            <tr>
                <td width="50%"><span class="sub">Mulai tanggal</span><br><strong>{{ $fmt($sickNote->tanggal_mulai) }}</strong></td>
                <td width="50%"><span class="sub">Sampai dengan</span><br><strong>{{ $fmt($sickNote->tanggal_selesai) }}</strong></td>
            </tr>
        </table>
    </div>
    <p>Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Bandung, {{ $fmt($sickNote->tanggal_terbit) }}<br>
                Dokter Pemeriksa,
                <br><br><br><br>
                <strong><u>{{ $dokter->nama }}</u></strong>
            </td>
        </tr>
    </table>

    <div class="note">Dokumen ini diterbitkan secara elektronik melalui sistem elMedic dan sah tanpa tanda tangan basah.</div>
</body>
</html>
