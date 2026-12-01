@extends('layouts.master')

@section('title', 'Dashboard')

@section('container')
<div class="dash-modern">
    {{-- Gaya dashboard. Semua selector di-scope ke .dash-modern agar halaman lain tidak terpengaruh. --}}
    <style>
        .content-wrapper { background: #f6f7fb !important; }

        .dash-modern {
            --dm-accent: #6366f1;
            --dm-accent-dark: #4f46e5;
            --dm-ink: #111827;
            --dm-muted: #6b7280;
            --dm-line: #eceef5;
            --dm-card: #ffffff;
            color: var(--dm-ink);
        }

        /* ---------- Header sapaan ---------- */
        .dash-modern .dm-head { padding: 26px 24px 6px; }
        .dash-modern .dm-eyebrow { margin: 0 0 4px; font-size: 13px; font-weight: 600; letter-spacing: .02em; color: var(--dm-accent-dark); }
        .dash-modern .dm-head h1 { margin: 0; font-size: 26px; font-weight: 700; letter-spacing: -.01em; color: var(--dm-ink); }
        .dash-modern .dm-sub { margin: 4px 0 0; font-size: 14px; color: var(--dm-muted); }
        .dash-modern .content { padding: 18px 24px 28px; }
        @media (max-width: 767px) {
            .dash-modern .dm-head { padding: 18px 14px 4px; }
            .dash-modern .dm-head h1 { font-size: 22px; }
            .dash-modern .content { padding: 14px 14px 24px; }
        }

        /* ---------- Kartu statistik ---------- */
        .dash-modern .stat {
            display: flex; align-items: center; gap: 16px; padding: 18px 20px; margin-bottom: 20px;
            background: var(--dm-card); border: 1px solid var(--dm-line); border-radius: 16px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            color: inherit; text-decoration: none;
            transition: transform .15s, box-shadow .15s, border-color .15s;
        }
        .dash-modern a.stat:hover, .dash-modern a.stat:focus {
            transform: translateY(-2px); color: inherit; text-decoration: none;
            border-color: #dfe2f3; box-shadow: 0 14px 28px -16px rgba(49, 46, 129, .4);
        }
        .dash-modern .stat-ico {
            flex: none; width: 52px; height: 52px; border-radius: 14px; font-size: 22px;
            display: flex; align-items: center; justify-content: center;
        }
        .dash-modern .t-indigo { background: #eef2ff; color: #4f46e5; }
        .dash-modern .t-amber  { background: #fffbeb; color: #d97706; }
        .dash-modern .t-green  { background: #ecfdf5; color: #059669; }
        .dash-modern .t-red    { background: #fef2f2; color: #dc2626; }
        .dash-modern .t-blue   { background: #eff6ff; color: #2563eb; }
        .dash-modern .stat-body { min-width: 0; }
        .dash-modern .stat-val { display: block; font-size: 26px; font-weight: 700; line-height: 1.1; color: var(--dm-ink); }
        .dash-modern .stat-lbl { display: block; margin-top: 4px; font-size: 13px; color: var(--dm-muted); }
        .dash-modern .stat-go { margin-left: auto; font-size: 20px; color: #c4c8d8; }

        /* ---------- Box / kartu ---------- */
        .dash-modern .box, .dash-modern .box[class*="box-"] {
            background: var(--dm-card); border: 1px solid var(--dm-line); border-top: 1px solid var(--dm-line);
            border-radius: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); margin-bottom: 20px;
        }
        .dash-modern .box-header.with-border { padding: 16px 20px; border-bottom: 1px solid #f1f2f8; }
        .dash-modern .box-header .box-title { font-size: 15px; font-weight: 700; color: var(--dm-ink); }
        .dash-modern .box-header .box-title > .fa { margin-right: 6px; color: var(--dm-accent); }
        .dash-modern .box-header .box-title small { font-weight: 500; color: var(--dm-muted); }
        .dash-modern .box-body { padding: 18px 20px; }
        .dash-modern .box-body.no-padding { padding: 0; }
        .dash-modern .box-footer { padding: 12px 20px; background: #fafbfe; border-top: 1px solid #f1f2f8; border-radius: 0 0 16px 16px; }
        .dash-modern .btn-box-tool { color: #9ca3af; }
        .dash-modern .btn-box-tool:hover { color: var(--dm-ink); }

        /* ---------- Tabel ---------- */
        .dash-modern .table { margin-bottom: 0; }
        .dash-modern .table > thead > tr > th {
            padding: 12px 20px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;
            color: var(--dm-muted); background: #fafbfe; border-bottom: 1px solid #f1f2f8;
        }
        .dash-modern .table > tbody > tr > td { padding: 13px 20px; border-top: 1px solid #f4f5fa; vertical-align: middle; }
        .dash-modern .table > tbody > tr:first-child > td { border-top: 0; }
        .dash-modern .table-hover > tbody > tr:hover > td { background: #fafbff; }
        .dash-modern .table > tbody > tr.danger > td  { background: #fef6f6; }
        .dash-modern .table > tbody > tr.warning > td { background: #fffbeb; }
        .dash-modern .table-bordered { border: 0; }
        .dash-modern .table-bordered > thead > tr > th, .dash-modern .table-bordered > tbody > tr > td { border-left: 0; border-right: 0; }

        /* ---------- Label, badge ---------- */
        .dash-modern .label {
            display: inline-block; padding: .4em .8em; border-radius: 999px;
            font-size: 11.5px; font-weight: 600; letter-spacing: .01em;
        }
        .dash-modern .label-default { background: #f3f4f6; color: #4b5563; }
        .dash-modern .label-warning { background: #fef3c7; color: #92400e; }
        .dash-modern .label-success { background: #d1fae5; color: #065f46; }
        .dash-modern .label-info    { background: #dbeafe; color: #1e40af; }
        .dash-modern .label-danger  { background: #fee2e2; color: #991b1b; }
        .dash-modern .badge.bg-red  { background: #fee2e2 !important; color: #b91c1c; font-weight: 700; }
        .dash-modern .badge.bg-blue { background: #dbeafe !important; color: #1d4ed8; font-weight: 700; }

        /* ---------- Callout ---------- */
        .dash-modern .callout {
            margin: 0 0 12px; padding: 14px 16px; border-radius: 12px; border: 1px solid #e5e7eb; border-left-width: 4px;
            background: #fff !important; color: var(--dm-ink) !important;
        }
        .dash-modern .callout p { margin: 0 0 6px; color: inherit; }
        .dash-modern .callout h4 { margin: 0 0 6px; font-size: 15px; font-weight: 700; color: inherit; }
        .dash-modern .callout a { color: var(--dm-accent-dark); }
        .dash-modern .callout.callout-warning { background: #fffbeb !important; border-color: #fde68a !important; border-left-color: #f59e0b !important; }
        .dash-modern .callout.callout-danger  { background: #fef2f2 !important; border-color: #fecaca !important; border-left-color: #ef4444 !important; }

        /* ---------- Tombol & alert ---------- */
        .dash-modern .btn { border-radius: 10px; font-weight: 600; }
        .dash-modern .btn-default { background: #fff; border: 1px solid #e5e7eb; color: #374151; box-shadow: none; }
        .dash-modern .btn-default:hover { background: #f9fafb; border-color: #d1d5db; }
        .dash-modern .btn-primary { background: var(--dm-accent-dark); border-color: var(--dm-accent-dark); }
        .dash-modern .btn-primary:hover { background: #4338ca; border-color: #4338ca; }
        .dash-modern .alert-danger { background: #fef2f2 !important; border: 1px solid #fecaca; color: #991b1b !important; border-radius: 12px; }
        .dash-modern .alert-danger a { color: #991b1b; text-decoration: underline; }

        /* ---------- Tombol buka/tutup info gudang ---------- */
        .dash-modern .dm-toggle-note { margin-left: 10px; color: var(--dm-muted); font-size: 13px; }
    </style>

    <section class="content-header dm-head">
        <p class="dm-eyebrow">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
        <h1>Selamat datang, {{ ucfirst(auth()->user()->name) }}</h1>
        <p class="dm-sub">{{ ($showSales ?? false) ? 'Rekap penjualan' : 'Ringkasan gudang' }}</p>
    </section>

    <section class="content">
        {{-- Kartu permintaan hapus yang menunggu (khusus superadmin, 4B.6) --}}
        @if (auth()->user()->canApproveDeletion())
            @php $pendingDeletions = rescue(fn () => \App\Models\DeletionRequest::pendingCount(), 0, false); @endphp
            @if ($pendingDeletions > 0)
                <div class="callout callout-warning">
                    <h4><i class="fa fa-trash-o"></i> {{ $pendingDeletions }} permintaan hapus menunggu persetujuan</h4>
                    <p>Admin mengajukan penghapusan data. <a href="{{ route('deletion-requests.index') }}"><strong>Tinjau sekarang <i class="fa fa-arrow-circle-right"></i></strong></a></p>
                </div>
            @endif
        @endif

        {{-- 1. Penjualan: semua role kecuali admin-gudang (K8); staff-outlet/kasir hanya outlet sendiri (K23) --}}
        @if($showSales ?? false)
            @include('dashboard._sales')
        @endif

        {{-- 2. Kartu permintaan ke gudang khusus staff-outlet --}}
        @if($isStaffOutletDashboard ?? false)
        <div class="row">
            <div class="col-md-6">
                <a href="{{ route('request-orders.index') }}" class="stat">
                    <span class="stat-ico t-blue"><i class="fa fa-list-alt"></i></span>
                    <span class="stat-body">
                        <span class="stat-val">{{ number_format($outletRequestTotal ?? 0) }}</span>
                        <span class="stat-lbl" style="display:block;">Total Jumlah Data Outlet Minta Gudang</span>
                    </span>
                    <i class="fa fa-angle-right stat-go"></i>
                </a>
            </div>
            <div class="col-md-6">
                <a href="{{ route('request-orders.index') }}" class="stat">
                    <span class="stat-ico t-amber"><i class="fa fa-clock-o"></i></span>
                    <span class="stat-body">
                        <span class="stat-val">{{ number_format($outletRequestPending ?? 0) }}</span>
                        <span class="stat-lbl" style="display:block;">Total Outlet Minta Gudang Status Pending</span>
                    </span>
                    <i class="fa fa-angle-right stat-go"></i>
                </a>
            </div>
        </div>
        @endif

        {{-- 3. Gudang: dipindah ke bawah. Role penjualan membukanya manual; admin-gudang langsung tampil --}}
        @if($showGudang ?? false)
            @if($showSales ?? false)
            <div class="box box-solid" style="margin-top:5px;">
                <div class="box-body" style="padding:12px 20px;">
                    <button type="button" id="btnToggleGudang" class="btn btn-default btn-sm">
                        <i class="fa fa-cubes"></i> <span>Tampilkan Info Gudang</span>
                        <i class="fa fa-chevron-down" style="margin-left:6px;"></i>
                    </button>
                    <span class="dm-toggle-note">Stok, pending order, stok kurang, deadline PO supplier</span>
                </div>
            </div>
            @endif
            <div id="blokGudang" style="{{ ($gudangOpen ?? false) ? '' : 'display:none;' }}">
                @include('dashboard._gudang')
            </div>
        @endif
    </section>
</div>
@endsection

@section('page-script')
    @if(($showSales ?? false) || ($showGudang ?? false))
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highcharts/10.3.3/highcharts.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highcharts/10.3.3/modules/exporting.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highcharts/10.3.3/modules/accessibility.min.js"></script>
    <script>
        // Tema grafik dashboard (dipakai grafik penjualan & gudang).
        Highcharts.setOptions({
            colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899', '#f97316', '#3b82f6', '#64748b'],
            lang: { thousandsSep: '.', decimalPoint: ',' },
            chart: { style: { fontFamily: "'Source Sans Pro', 'Helvetica Neue', Arial, sans-serif" }, spacingTop: 10 },
            title: { text: null },
            credits: { enabled: false },
            xAxis: { lineColor: '#e5e7eb', tickColor: '#e5e7eb', labels: { style: { color: '#6b7280', fontSize: '12px' } } },
            yAxis: {
                gridLineColor: '#eef0f4',
                labels: { style: { color: '#6b7280', fontSize: '12px' } },
                title: { style: { color: '#9ca3af', fontWeight: '500' } }
            },
            legend: { itemStyle: { color: '#4b5563', fontWeight: '500' } },
            tooltip: {
                backgroundColor: '#ffffff', borderColor: '#e5e7eb', borderRadius: 10,
                shadow: { color: 'rgba(16,24,40,.12)', width: 8, offsetY: 2 }, style: { color: '#111827' }
            },
            plotOptions: {
                series: { borderWidth: 0 },
                column: { borderRadius: 4 },
                pie: { borderWidth: 2, borderColor: '#ffffff' }
            }
        });
    </script>
    @endif

    @if($showSales ?? false)
        @include('dashboard._sales-script')
    @endif

    @if($showGudang ?? false)
    <script>
        // Grafik gudang dibuat saat blok pertama kali tampil (Highcharts butuh container terlihat untuk ukuran yang benar).
        var gudangChartsReady = false;
        function initGudangCharts() {
            if (gudangChartsReady) { Highcharts.charts.forEach(function (c) { if (c) { c.reflow(); } }); return; }
            gudangChartsReady = true;
        // Inventory bar chart
        Highcharts.chart('chartInventory', {
            chart: { type: 'column', backgroundColor: 'transparent' },
            title: { text: null },
            credits: { enabled: false },
            xAxis: {
                categories: {!! json_encode($inventoryChart->map(fn($i) => $i->product?->name ?? '—')->toArray()) !!},
                labels: { style: { fontSize: '11px' } }
            },
            yAxis: { min: 0, title: { text: 'Qty Gudang' } },
            plotOptions: {
                column: {
                    colorByPoint: true,
                    dataLabels: { enabled: true }
                }
            },
            tooltip: {
                formatter: function() {
                    return '<b>' + this.x + '</b><br/>Qty: <b>' + Highcharts.numberFormat(this.y, 0) + '</b>';
                }
            },
            series: [{
                name: 'Stok Gudang',
                data: {!! json_encode($inventoryChart->map(fn($i) => (int)$i->total_qty)->toArray()) !!}
            }],
            legend: { enabled: false }
        });

        // Top products pie chart
        Highcharts.chart('chartTopProducts', {
            chart: { type: 'pie', backgroundColor: 'transparent' },
            title: { text: null },
            credits: { enabled: false },
            tooltip: {
                pointFormat: '{series.name}: <b>{point.y} unit</b> ({point.percentage:.1f}%)'
            },
            plotOptions: {
                pie: {
                    allowPointSelect: true,
                    cursor: 'pointer',
                    innerSize: '55%',
                    dataLabels: {
                        enabled: true,
                        format: '<b>{point.name}</b>: {point.percentage:.1f}%',
                        style: { fontSize: '11px' }
                    }
                }
            },
            series: [{
                name: 'Unit Terkirim',
                colorByPoint: true,
                data: {!! json_encode(
                    $topProducts->map(fn($i) => [
                        'name' => $i->product?->name ?? '—',
                        'y'    => (int)$i->total_qty,
                    ])->toArray()
                ) !!}
            }]
        });
        }

        function showGudang() {
            $('#blokGudang').show();
            $('#btnToggleGudang span').text('Sembunyikan Info Gudang');
            $('#btnToggleGudang .fa-chevron-down').removeClass('fa-chevron-down').addClass('fa-chevron-up');
            initGudangCharts();
        }
        function hideGudang() {
            $('#blokGudang').hide();
            $('#btnToggleGudang span').text('Tampilkan Info Gudang');
            $('#btnToggleGudang .fa-chevron-up').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        }

        $(function () {
            $('#btnToggleGudang').on('click', function () {
                $('#blokGudang').is(':visible') ? hideGudang() : showGudang();
            });

            // Kartu "Stok Kurang" mengarah ke widget di dalam blok gudang: buka dulu bila tersembunyi.
            $(document).on('click', 'a[href="#widgetLowStock"]', function (e) {
                if (!$('#blokGudang').is(':visible')) { showGudang(); }
                var t = document.getElementById('widgetLowStock');
                if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
            });

            @if($gudangOpen ?? false)
                initGudangCharts();
            @endif
        });
    </script>
    @endif
@endsection