<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
    :root {
        --em-red: #b71c1c;
        --em-red-dark: #8e1313;
        --em-red-soft: #fdecec;
        --em-bg: #f5f6fa;
        --em-text: #1f2430;
        --em-muted: #6b7280;
        --em-border: #e8eaf0;
        --em-radius: 16px;
        --bs-body-font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        --bs-body-color: var(--em-text);
        --bs-link-color: var(--em-red);
    }
    body { background: var(--em-bg); font-size: .94rem; -webkit-font-smoothing: antialiased; min-height: 100vh; display: flex; flex-direction: column; }
    /* Foto klinik, hanya di halaman setelah login */
    .em-app::before { content: ''; position: fixed; inset: 0; z-index: -1; background: linear-gradient(rgba(245,246,250,.8), rgba(245,246,250,.8)), url('{{ asset('images/klinik-telkomedika.webp') }}') center / cover no-repeat; }
    .em-main { flex: 1 0 auto; }
    .em-map { display: block; width: 100%; height: 320px; border: 0; }
    h1, h2, h3, h4, h5, h6 { letter-spacing: -.01em; }
    .text-muted { color: var(--em-muted) !important; }

    /* Navbar */
    .em-nav { background: #fff; border-bottom: 1px solid var(--em-border); position: sticky; top: 0; z-index: 1030; }
    .em-brand { display: flex; align-items: center; gap: .65rem; font-weight: 800; color: var(--em-text); text-decoration: none; font-size: 1.05rem; }
    .em-brand:hover { color: var(--em-text); }
    .em-brand-mark { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, var(--em-red), #e53935); color: #fff; display: grid; place-items: center; font-size: 1.15rem; box-shadow: 0 4px 12px rgba(183,28,28,.3); }
    .em-brand small { display: block; font-weight: 500; font-size: .68rem; color: var(--em-muted); margin-top: -2px; letter-spacing: .02em; }
    .em-link { color: var(--em-muted); font-weight: 500; padding: .5rem .85rem; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; transition: .15s; }
    .em-link:hover { background: var(--em-bg); color: var(--em-text); }
    .em-link.active { background: var(--em-red-soft); color: var(--em-red); font-weight: 600; }
    .em-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--em-red-soft); color: var(--em-red); font-weight: 700; display: grid; place-items: center; font-size: .85rem; flex-shrink: 0; }
    .em-avatar.lg { width: 48px; height: 48px; font-size: 1.05rem; }
    .role-chip { font-size: .65rem; font-weight: 700; letter-spacing: .06em; padding: .15rem .5rem; border-radius: 99px; background: var(--em-bg); color: var(--em-muted); }

    @media (max-width: 575.98px) { .em-brand small { display: none; } }

    /* Cards */
    .card { border: 1px solid var(--em-border); border-radius: var(--em-radius); box-shadow: 0 1px 2px rgba(16,24,40,.04); background: #fff; }
    .card-flat { border: 1px solid var(--em-border); border-radius: var(--em-radius); background: #fff; }
    .card-header-lite { padding: 1.1rem 1.35rem; border-bottom: 1px solid var(--em-border); display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .card-header-lite h6 { margin: 0; font-weight: 700; }
    .card-body-lite { padding: 1.35rem; }

    /* Page header */
    .page-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .page-head h1 { font-size: 1.55rem; font-weight: 800; margin: 0; }
    .page-head p { margin: .2rem 0 0; color: var(--em-muted); }

    /* Buttons */
    .btn { border-radius: 10px; font-weight: 600; padding: .5rem 1rem; }
    .btn-sm { padding: .35rem .75rem; border-radius: 8px; }
    .btn-lg { padding: .75rem 1.25rem; border-radius: 12px; }
    .btn-telkom { background: var(--em-red); color: #fff; border: 1px solid var(--em-red); box-shadow: 0 2px 8px rgba(183,28,28,.22); }
    .btn-telkom:hover, .btn-telkom:focus { background: var(--em-red-dark); border-color: var(--em-red-dark); color: #fff; }
    .btn-telkom:disabled { background: #d9a5a5; border-color: #d9a5a5; box-shadow: none; }
    .btn-soft { background: var(--em-red-soft); color: var(--em-red); border: 1px solid transparent; }
    .btn-soft:hover { background: #fbdcdc; color: var(--em-red-dark); }
    .btn-ghost { background: #fff; border: 1px solid var(--em-border); color: var(--em-text); }
    .btn-ghost:hover { background: var(--em-bg); }

    /* Forms */
    .form-control, .form-select { border-radius: 10px; border-color: #dfe2ea; padding: .6rem .85rem; }
    .form-control:focus, .form-select:focus { border-color: var(--em-red); box-shadow: 0 0 0 .22rem rgba(183,28,28,.12); }
    .form-label { font-weight: 600; font-size: .82rem; margin-bottom: .35rem; }
    .form-text { color: var(--em-muted); font-size: .78rem; }

    .field-error { font-size: .78rem; font-weight: 500; margin-top: .3rem; }
    /* Kolom tetap sejajar saat pesan error muncul di bawah salah satu kotak */
    @media (min-width: 768px) {
        .row.align-items-end:has(.field-error) { align-items: flex-start !important; }
        .row.align-items-end:has(.field-error):has(.form-label) > :not(:has(.form-label)):not(.col-12) { padding-top: 1.6rem; }
    }

    /* Tab halaman */
    .em-tabs { display: flex; gap: .25rem; width: fit-content; max-width: 100%; overflow-x: auto; background: #fff; border: 1px solid var(--em-border); padding: .3rem; border-radius: 12px; }
    .em-tab { border: 0; background: transparent; color: var(--em-muted); font-weight: 600; font-size: .88rem; padding: .5rem 1rem; border-radius: 9px; white-space: nowrap; }
    .em-tab:hover { background: var(--em-bg); color: var(--em-text); }
    .em-tab.active { background: var(--em-red); color: #fff; }

    /* Pilihan bahasa */
    .lang-switch { display: inline-flex; padding: 2px; border: 1px solid var(--em-border); border-radius: 99px; background: #fff; }
    .lang-switch a { padding: .2rem .5rem; border-radius: 99px; font-size: .72rem; font-weight: 700; color: var(--em-muted); text-decoration: none; line-height: 1.3; }
    .lang-switch a.active { background: var(--em-red); color: #fff; }
    .lang-guest { position: absolute; top: 1.25rem; right: 1.25rem; z-index: 2; }

    /* Status pills */
    .pill { display: inline-flex; align-items: center; gap: .35rem; font-size: .73rem; font-weight: 600; padding: .25rem .65rem; border-radius: 99px; white-space: nowrap; }
    .pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .pill-warning { background: #fff4db; color: #a15c00; }
    .pill-info { background: #e0f2fe; color: #0369a1; }
    .pill-primary { background: #ede9fe; color: #5b21b6; }
    .pill-success { background: #dcfce7; color: #166534; }
    .pill-danger { background: #fee2e2; color: #b91c1c; }
    .pill-neutral { background: #eef0f4; color: #4b5563; }
    .tag { display: inline-block; font-size: .72rem; font-weight: 600; padding: .2rem .55rem; border-radius: 8px; background: var(--em-bg); color: var(--em-muted); }
    .tag-red { background: var(--em-red-soft); color: var(--em-red); }

    /* Tables */
    .table { --bs-table-bg: transparent; margin: 0; }
    .table thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--em-muted); font-weight: 600; border-bottom: 1px solid var(--em-border); padding: .8rem 1.1rem; background: #fafbfd; white-space: nowrap; }
    .table tbody td { padding: .9rem 1.1rem; border-color: var(--em-border); vertical-align: middle; }
    .table tbody tr:last-child td { border-bottom: 0; }
    .table-hover tbody tr:hover { background: #fafbfd; }
    .queue-no { font-weight: 800; font-size: 1rem; color: var(--em-red); font-variant-numeric: tabular-nums; }

    /* Stats */
    .stat { padding: 1.1rem 1.25rem; display: flex; flex-direction: row; align-items: center; gap: .9rem; }
    .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.25rem; flex-shrink: 0; }
    .stat-value { font-size: 1.6rem; font-weight: 800; line-height: 1; }
    .stat-label { font-size: .78rem; color: var(--em-muted); margin-top: .25rem; }

    /* Ticket */
    .ticket { background: linear-gradient(145deg, var(--em-red) 0%, #d32f2f 60%, #e53935 100%); color: #fff; border-radius: var(--em-radius); padding: 1.6rem; position: relative; overflow: hidden; }
    .ticket::after { content: ''; position: absolute; right: -50px; top: -50px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.08); }
    .ticket::before { content: ''; position: absolute; right: 30px; bottom: -70px; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.06); }
    .ticket-no { font-size: 4.2rem; font-weight: 800; line-height: 1; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
    .ticket .pill { background: rgba(255,255,255,.2); color: #fff; }
    .ticket-meta { border-top: 1px dashed rgba(255,255,255,.4); margin-top: 1.2rem; padding-top: 1rem; position: relative; z-index: 1; }
    .ticket-meta .lbl { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; opacity: .75; }
    .ticket > * { position: relative; z-index: 1; }

    /* Stepper */
    .stepper { display: flex; align-items: center; margin-top: 1.2rem; }
    .step { display: flex; flex-direction: column; align-items: center; gap: .3rem; font-size: .7rem; opacity: .6; flex: 0 0 auto; }
    .step .dot { width: 26px; height: 26px; border-radius: 50%; border: 2px solid rgba(255,255,255,.7); display: grid; place-items: center; font-size: .75rem; }
    .step.done, .step.current { opacity: 1; }
    .step.done .dot { background: #fff; color: var(--em-red); border-color: #fff; }
    .step.current .dot { background: rgba(255,255,255,.25); border-color: #fff; box-shadow: 0 0 0 4px rgba(255,255,255,.2); }
    .step-line { flex: 1; height: 2px; background: rgba(255,255,255,.35); margin: 0 .4rem 1.1rem; }
    .step-line.done { background: #fff; }

    /* Progress */
    .progress { height: 6px; border-radius: 99px; background: #eef0f4; }
    .progress-bar { background: var(--em-red); border-radius: 99px; }
    .progress-bar.warn { background: #f59e0b; }

    /* Doctor cards */
    .poli-tabs { display: inline-flex; gap: .25rem; background: #fff; border: 1px solid var(--em-border); padding: .25rem; border-radius: 12px; }
    .poli-tabs a { padding: .4rem 1rem; border-radius: 9px; text-decoration: none; color: var(--em-muted); font-weight: 600; font-size: .85rem; }
    .poli-tabs a.active { background: var(--em-red); color: #fff; }
    .session { border: 1px solid var(--em-border); border-radius: 12px; padding: 1rem; background: #fcfcfd; }
    .session + .session { margin-top: .75rem; }

    /* Star rating */
    .star-rating { position: relative; display: inline-flex; flex-direction: row-reverse; gap: .1rem; }
    .star-rating input { position: absolute; opacity: 0; pointer-events: none; }
    .star-rating input:focus-visible + label { outline: 2px solid var(--em-red); outline-offset: 2px; border-radius: 4px; }
    .star-rating label { font-size: 1.5rem; color: #d1d5db; cursor: pointer; line-height: 1; transition: .1s; }
    .star-rating input:checked ~ label, .star-rating label:hover, .star-rating label:hover ~ label { color: #f59e0b; }
    .table .queue-no { color: var(--em-red); }
    .stars-static, .table .stars-static { color: #f59e0b; letter-spacing: .1em; }

    /* Misc */
    .empty { text-align: center; padding: 2.5rem 1rem; color: var(--em-muted); }
    .empty i { font-size: 2.2rem; display: block; margin-bottom: .5rem; opacity: .45; }
    .alert { border: 0; border-radius: 12px; display: flex; align-items: flex-start; gap: .65rem; font-weight: 500; }
    .alert-success { background: #dcfce7; color: #166534; }
    .alert-danger { background: #fee2e2; color: #991b1b; }
    .section-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .08em; font-weight: 700; color: var(--em-muted); margin-bottom: .75rem; }
    .info-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px dashed var(--em-border); }
    .info-row:last-child { border-bottom: 0; }
    .info-row span:first-child { color: var(--em-muted); }
    .info-row span:last-child { font-weight: 600; text-align: right; }
    .em-footer { flex-shrink: 0; color: var(--em-muted); font-size: .78rem; background: #fff; border-top: 1px solid var(--em-border); padding: 1rem 0; margin-top: 2rem; }

    @media (max-width: 767.98px) {
        .page-head h1 { font-size: 1.3rem; }
        .ticket-no { font-size: 3.4rem; }

        /* Tabel jadi kartu di HP: tiap baris satu kartu, label kolom dari data-label */
        .table-responsive { overflow: visible; }
        .table thead { display: none; }
        .table, .table tbody { display: block; }
        .table tbody tr { display: block; padding: .85rem 1.1rem; border-bottom: 1px solid var(--em-border); }
        .table tbody tr:last-child { border-bottom: 0; }
        .table tbody tr.collapse:not(.show) { display: none; }
        .table tbody td { display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); column-gap: .75rem; justify-items: start; align-items: center; padding: .28rem 0; border: 0; max-width: none !important; white-space: normal !important; overflow-wrap: anywhere; background: transparent; }
        .table tbody td::before { content: attr(data-label); grid-row: 1 / span 6; align-self: start; color: var(--em-muted); font-size: .78rem; font-weight: 500; padding-top: .1rem; }
        .table tbody td > * { grid-column: 2; }
        .table tbody td[colspan], .table tbody td.text-end { display: block; text-align: left !important; }
        .table tbody td[colspan]::before, .table tbody td.text-end::before { content: none; }
        .table tbody td.text-end:not(:has(*)) { display: none; }
        .table tbody td.text-end { padding-top: .6rem; }
        .table tbody td.text-end .justify-content-end { justify-content: flex-start !important; }
    }
</style>
