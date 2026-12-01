{{-- Dashboard Penjualan (Tahap 3). Data dimuat via AJAX dari route('dashboard.sales-data'). --}}
@php
    // Kasir: periode terkunci hari ini, tanpa pembanding kemarin / tren (server juga memaksa).
    $dateLocked = (bool) ($dateLocked ?? false);
    $cardCol = $dateLocked ? 'col-lg-3 col-sm-6' : 'col-lg-4 col-sm-6';
@endphp
<style>
    /* ---------- Toolbar ---------- */
    .dash-modern .ds-toolbar {
        display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 20px; padding: 14px 18px;
        background: #fff; border: 1px solid var(--dm-line); border-radius: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }
    .dash-modern .ds-toolbar .ds-title {
        display: flex; align-items: center; gap: 12px; margin-right: auto; font-weight: 700; font-size: 16px; line-height: 1.25;
    }
    .dash-modern .ds-toolbar .ds-title .ds-title-ico {
        flex: none; width: 40px; height: 40px; border-radius: 12px; font-size: 18px;
        display: flex; align-items: center; justify-content: center; background: #eef2ff; color: #4f46e5;
    }
    .dash-modern .ds-toolbar .ds-title small { display: block; font-weight: 500; color: var(--dm-muted); font-size: 12.5px; }
    .dash-modern .ds-toolbar .form-control {
        height: 38px; border-radius: 10px; border: 1px solid #e5e7eb; box-shadow: none; font-size: 13.5px; color: #374151;
    }
    .dash-modern .ds-toolbar .form-control:focus { border-color: var(--dm-accent); box-shadow: 0 0 0 3px rgba(99, 102, 241, .15); }
    .dash-modern #dsRange { min-width: 210px; cursor: pointer; background: #fff; }
    .dash-modern .ds-toolbar .btn { height: 38px; }
    .dash-modern .ds-toolbar .label { padding: .55em .9em; }

    /* ---------- Kartu ringkasan ---------- */
    .dash-modern .ds-card {
        position: relative; margin-bottom: 20px; padding: 18px 20px 16px; min-height: 124px;
        background: #fff; border: 1px solid var(--dm-line); border-radius: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }
    .dash-modern .ds-card .ds-top { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
    .dash-modern .ds-card .ds-ico {
        flex: none; width: 36px; height: 36px; border-radius: 11px; font-size: 16px;
        display: flex; align-items: center; justify-content: center;
    }
    .dash-modern .ds-card .ds-lbl { color: var(--dm-muted); font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; line-height: 1.3; }
    .dash-modern .ds-card .ds-val { font-size: 25px; font-weight: 700; line-height: 1.2; letter-spacing: -.01em; word-break: break-word; }
    .dash-modern .ds-card .ds-sub { margin-top: 4px; font-size: 12.5px; color: var(--dm-muted); }
    .dash-modern .ds-ico.c-green  { background: #ecfdf5; color: #059669; }
    .dash-modern .ds-ico.c-blue   { background: #eff6ff; color: #2563eb; }
    .dash-modern .ds-ico.c-purple { background: #f5f3ff; color: #7c3aed; }
    .dash-modern .ds-ico.c-orange { background: #fff7ed; color: #ea580c; }
    .dash-modern .ds-ico.c-teal   { background: #ecfeff; color: #0891b2; }
    .dash-modern .ds-ico.c-red    { background: #fef2f2; color: #dc2626; }

    .dash-modern .ds-delta { font-size: 12.5px; font-weight: 600; }
    .dash-modern .ds-up { color: #059669; }
    .dash-modern .ds-down { color: #dc2626; }
    .dash-modern .ds-flat { color: #9ca3af; font-weight: 500; }

    .dash-modern #dsBody.is-loading { opacity: .45; pointer-events: none; transition: opacity .15s; }
    .dash-modern .ds-chart { min-height: 280px; }
    .dash-modern .ds-table td, .dash-modern .ds-table th { vertical-align: middle !important; }
    .dash-modern .ds-num { text-align: right; white-space: nowrap; }
    .dash-modern .ds-note {
        display: flex; gap: 8px; align-items: flex-start; margin: -4px 0 20px; padding: 10px 14px;
        font-size: 12.5px; color: #4b5563; background: #f3f4ff; border: 1px solid #e3e6fb; border-radius: 12px;
    }
    .dash-modern .ds-note .fa { margin-top: 2px; color: var(--dm-accent); }
    .dash-modern .ds-empty { color: #9ca3af; text-align: center; padding: 28px 10px !important; }
</style>

<div class="ds-toolbar">
    <div class="ds-title">
        <span class="ds-title-ico"><i class="fa fa-line-chart"></i></span>
        <span>
            Rekap Penjualan
            <small id="dsPeriodInfo">Memuat data…</small>
        </span>
    </div>
    @unless($outletBound ?? false)
        <select id="dsOutlet" class="form-control input-sm" style="width:auto; min-width:170px;">
            <option value="">Semua Outlet</option>
            @foreach(($outlets ?? []) as $o)
                <option value="{{ $o->id }}">{{ $o->name }}</option>
            @endforeach
        </select>
    @else
        <span class="label label-info" style="font-size:12px;"><i class="fa fa-lock"></i>
            {{ optional(($outlets ?? collect())->first())->name ?? 'Outlet Anda' }}</span>
    @endunless
    @if($dateLocked)
        <span class="label label-warning" style="font-size:12px;" title="Periode kasir terkunci pada hari ini">
            <i class="fa fa-lock"></i> Hari ini &middot; {{ now()->format('d/m/Y') }}</span>
    @else
        <input type="text" id="dsRange" class="form-control input-sm" readonly>
    @endif
    <button type="button" id="dsRefresh" class="btn btn-sm btn-default" title="Muat ulang (abaikan cache)">
        <i class="fa fa-refresh"></i>
    </button>
</div>

<div id="dsError" class="alert alert-danger" style="display:none;"></div>

<div id="dsBody">
    {{-- Baris A: kartu --}}
    <div class="row">
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-green"><i class="fa fa-money"></i></span>
                    <span class="ds-lbl">Omzet Hari Ini</span>
                </div>
                <div class="ds-val" id="cTodayOmzet">–</div>
                <div class="ds-sub" id="cTodayDelta">&nbsp;</div>
            </div>
        </div>
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-blue"><i class="fa fa-shopping-cart"></i></span>
                    <span class="ds-lbl">Transaksi Hari Ini</span>
                </div>
                <div class="ds-val" id="cTodayTrx">–</div>
                <div class="ds-sub">Nota + retur dengan barang pengganti</div>
            </div>
        </div>
        @unless($dateLocked)
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-purple"><i class="fa fa-calendar"></i></span>
                    <span class="ds-lbl">Omzet Periode</span>
                </div>
                <div class="ds-val" id="cPeriodOmzet">–</div>
                <div class="ds-sub" id="cPeriodDelta">&nbsp;</div>
            </div>
        </div>
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-orange"><i class="fa fa-file-text-o"></i></span>
                    <span class="ds-lbl">Transaksi Periode</span>
                </div>
                <div class="ds-val" id="cPeriodTrx">–</div>
                <div class="ds-sub" id="cPeriodTrxDelta">&nbsp;</div>
            </div>
        </div>
        @endunless
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-teal"><i class="fa fa-balance-scale"></i></span>
                    <span class="ds-lbl">Rata-rata / Transaksi</span>
                </div>
                <div class="ds-val" id="cAvg">–</div>
                <div class="ds-sub">Omzet periode ÷ jumlah transaksi</div>
            </div>
        </div>
        <div class="{{ $cardCol }}">
            <div class="ds-card">
                <div class="ds-top">
                    <span class="ds-ico c-red"><i class="fa fa-tags"></i></span>
                    <span class="ds-lbl">Total Diskon + Promo + Voucher</span>
                </div>
                <div class="ds-val" id="cPotongan">–</div>
                <div class="ds-sub" id="cRetur">&nbsp;</div>
            </div>
        </div>
    </div>
    <p class="ds-note">
        <i class="fa fa-info-circle"></i>
        <span>Aturan hitung sama dengan Laporan Penjualan Outlet: barang yang diretur tidak dihitung sebagai penjualan,
        barang pengganti dihitung pada tanggal retur.</span>
    </p>

    {{-- Baris B: grafik --}}
    <div class="row">
        @unless($dateLocked)
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-area-chart"></i> Tren Penjualan <small id="dsTrenInfo"></small></h3></div>
                <div class="box-body"><div id="chartTren" class="ds-chart"></div></div>
            </div>
        </div>
        @endunless
        <div class="{{ $dateLocked ? 'col-md-12' : 'col-md-4' }}">
            <div class="box box-success">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-credit-card"></i> Metode Pembayaran</h3></div>
                <div class="box-body"><div id="chartMetode" class="ds-chart"></div></div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6" id="boxOutlet">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-building-o"></i> Penjualan per Outlet</h3></div>
                <div class="box-body"><div id="chartOutlet" class="ds-chart"></div></div>
            </div>
        </div>
        <div class="col-md-6" id="boxJam">
            <div class="box box-warning">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-clock-o"></i> Jam Ramai</h3></div>
                <div class="box-body"><div id="chartJam" class="ds-chart"></div></div>
            </div>
        </div>
    </div>

    {{-- Baris C: ranking --}}
    <div class="row" style="display: none;">
        <div class="col-md-6">
            <div class="box box-default">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-trophy"></i> Top 10 Produk Terjual</h3></div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover ds-table">
                        <thead><tr><th style="width:36px">#</th><th>Produk</th><th class="ds-num">Qty</th><th class="ds-num">Omzet</th></tr></thead>
                        <tbody id="tbProduk"></tbody>
                    </table>
                </div>
                <div class="box-footer text-muted"><small>Qty sudah dikurangi retur yang tertaut ke item nota.</small></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box box-default">
                <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-user"></i> Top Kasir</h3></div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover ds-table">
                        <thead><tr><th style="width:36px">#</th><th>Kasir</th><th class="ds-num">Transaksi</th><th class="ds-num">Omzet</th></tr></thead>
                        <tbody id="tbKasir"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-list"></i> Transaksi Terbaru</h3>
                    @if(Route::has('penjualan.index'))
                        <div class="box-tools pull-right"><a href="{{ route('penjualan.index') }}" class="btn btn-xs btn-default">Lihat Semua</a></div>
                    @endif
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover ds-table">
                        <thead><tr><th>Waktu</th><th>Invoice</th><th>Outlet</th><th>Kasir</th><th>Metode</th><th class="ds-num">Total</th></tr></thead>
                        <tbody id="tbTerbaru"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>