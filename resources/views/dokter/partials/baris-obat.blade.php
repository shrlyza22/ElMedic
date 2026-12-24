<div class="row g-2 align-items-end obat-row">
    <div class="col-md-4"><label class="form-label">{{ __('Nama Obat') }}</label><input type="text" name="obat[{{ $i }}][nama_obat]" value="{{ $obat['nama_obat'] ?? '' }}" class="form-control" maxlength="150" placeholder="Paracetamol"></div>
    <div class="col-md-3"><label class="form-label">{{ __('Dosis') }}</label><input type="text" name="obat[{{ $i }}][dosis]" value="{{ $obat['dosis'] ?? '' }}" class="form-control" maxlength="100" placeholder="500mg"></div>
    <div class="col-md-4"><label class="form-label">{{ __('Aturan Pakai') }}</label><input type="text" name="obat[{{ $i }}][aturan_pakai]" value="{{ $obat['aturan_pakai'] ?? '' }}" class="form-control" maxlength="200" placeholder="{{ __('3x1 sesudah makan') }}"></div>
    <div class="col-md-1"><button type="button" class="btn btn-ghost text-danger w-100 hapus-obat-btn" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button></div>
</div>
