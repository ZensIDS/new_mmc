@extends('layouts.customer')

@section('title', 'Saldo Saya')

@push('styles')
<style>
    .balance {
        background: var(--ink); color: #fff;
        border-radius: 16px; padding: 22px 20px;
    }
    .balance .label { font-size: 15px; opacity: .8; }
    .balance .amount {
        margin-top: 4px; font-size: 34px; line-height: 1.15; font-weight: 700;
        letter-spacing: -.01em; overflow-wrap: anywhere;
    }
    .sum { display: flex; gap: 12px; margin-top: 12px; }
    .sum > div {
        flex: 1; min-width: 0; padding: 12px 14px;
        background: var(--surface); border: 1px solid var(--line); border-radius: 12px;
    }
    .sum .k { font-size: 14px; color: var(--ink-soft); }
    .sum .v { margin-top: 2px; font-size: 17px; font-weight: 700; overflow-wrap: anywhere; }
    .sum .in { color: var(--in); }
    .sum .out { color: var(--out); }

    .chips { display: flex; gap: 8px; margin: 20px -16px 6px; padding: 0 16px; overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
    .chips::-webkit-scrollbar { display: none; }
    .chip {
        flex: none; min-height: 44px; padding: 0 16px;
        font: inherit; font-size: 15px; font-weight: 600;
        color: var(--ink); background: var(--surface);
        border: 1px solid var(--line); border-radius: 999px; cursor: pointer;
    }
    .chip[aria-pressed="true"] { background: var(--ink); border-color: var(--ink); color: #fff; }
    .range { margin: 0 0 10px; font-size: 14px; color: var(--ink-soft); }

    .list { list-style: none; margin: 0; padding: 0; }
    .row {
        display: flex; justify-content: space-between; gap: 12px;
        padding: 14px 14px 14px 12px; margin-bottom: 8px;
        background: var(--surface); border: 1px solid var(--line); border-left-width: 4px; border-radius: 12px;
    }
    .row.masuk { border-left-color: var(--in); }
    .row.keluar { border-left-color: var(--out); }
    .row .l { min-width: 0; }
    .row .date { font-size: 14px; color: var(--ink-soft); }
    .row .note { margin-top: 2px; font-size: 16px; overflow-wrap: anywhere; }
    .row .r { flex: none; text-align: right; max-width: 55%; }
    .row .nom { font-size: 17px; font-weight: 700; overflow-wrap: anywhere; }
    .row.masuk .nom { color: var(--in); }
    .row.keluar .nom { color: var(--out); }
    .row .after { margin-top: 2px; font-size: 13px; color: var(--ink-soft); overflow-wrap: anywhere; }

    .state { padding: 28px 8px; text-align: center; color: var(--ink-soft); }
    .state strong { display: block; margin-bottom: 4px; color: var(--ink); }
    .more { display: block; width: 100%; margin-top: 4px; }
    .more[hidden], .state[hidden] { display: none; }
</style>
@endpush

@section('content')
    <section class="balance" aria-labelledby="lbl-saldo">
        <div class="label" id="lbl-saldo">Saldo saat ini</div>
        <div class="amount" id="saldo">Rp 0</div>
    </section>

    <section class="sum" aria-label="Ringkasan periode">
        <div><div class="k">Total masuk</div><div class="v in" id="tot-masuk">Rp 0</div></div>
        <div><div class="k">Total keluar</div><div class="v out" id="tot-keluar">Rp 0</div></div>
    </section>

    <div class="chips" id="chips" role="group" aria-label="Periode mutasi">
        <button type="button" class="chip" data-p="30hari" aria-pressed="false">30 hari</button>
        <button type="button" class="chip" data-p="bulan_ini" aria-pressed="false">Bulan ini</button>
        <button type="button" class="chip" data-p="bulan_lalu" aria-pressed="false">Bulan lalu</button>
        <button type="button" class="chip" data-p="semua" aria-pressed="false">Semua</button>
    </div>
    <p class="range" id="range"></p>

    <ul class="list" id="list" aria-live="polite"></ul>

    <div class="state" id="empty" hidden>
        <strong>Belum ada mutasi</strong>
        Tidak ada transaksi saldo pada periode ini. Coba pilih periode lain.
    </div>
    <div class="state" id="error" hidden>
        <strong>Mutasi gagal dimuat</strong>
        Periksa koneksi internet Anda, lalu coba lagi.
        <div style="margin-top:12px"><button type="button" class="btn" id="retry">Coba lagi</button></div>
    </div>
    <div class="state" id="loading" hidden>Memuat…</div>

    <button type="button" class="btn more" id="more" hidden>Muat lebih banyak</button>
@endsection

@push('scripts')
<script>
(function () {
    var URL_MUTASI = @json(route('customer.saldo.mutasi'));
    var initial = @json($mutasi);

    var rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    function rp(n) { return 'Rp ' + rupiah.format(Math.abs(n)); }
    function signed(n, kind) { return (kind === 'masuk' ? '+' : '\u2212') + rp(n); }
    function dmy(iso) { if (!iso) return ''; var p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

    var el = {
        saldo: document.getElementById('saldo'),
        masuk: document.getElementById('tot-masuk'),
        keluar: document.getElementById('tot-keluar'),
        chips: document.getElementById('chips'),
        range: document.getElementById('range'),
        list: document.getElementById('list'),
        empty: document.getElementById('empty'),
        error: document.getElementById('error'),
        loading: document.getElementById('loading'),
        more: document.getElementById('more'),
        retry: document.getElementById('retry')
    };

    var state = { periode: initial.periode, page: 1, busy: false };

    function make(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text != null) n.textContent = text;
        return n;
    }

    function addRows(items) {
        items.forEach(function (it) {
            var li = make('li', 'row ' + it.jenis);
            var l = make('div', 'l');
            l.appendChild(make('div', 'date', it.tanggal));
            l.appendChild(make('div', 'note', it.catatan || (it.jenis === 'masuk' ? 'Top up saldo' : 'Pengurangan saldo')));
            var r = make('div', 'r');
            r.appendChild(make('div', 'nom', signed(it.nominal, it.jenis)));
            r.appendChild(make('div', 'after', 'Saldo ' + rp(it.saldo_setelah)));
            li.appendChild(l); li.appendChild(r);
            el.list.appendChild(li);
        });
    }

    function paintSummary(d) {
        el.saldo.textContent = rp(d.saldo);
        el.masuk.textContent = rp(d.total_masuk);
        el.keluar.textContent = rp(d.total_keluar);
        el.range.textContent = d.mulai ? (dmy(d.mulai) + ' \u2013 ' + dmy(d.selesai)) : 'Semua mutasi';
        Array.prototype.forEach.call(el.chips.children, function (c) {
            c.setAttribute('aria-pressed', c.getAttribute('data-p') === d.periode ? 'true' : 'false');
        });
    }

    function apply(d, append) {
        paintSummary(d);
        if (!append) el.list.innerHTML = '';
        addRows(d.items);
        el.empty.hidden = d.total_baris > 0;
        el.more.hidden = !d.ada_lagi;
        el.error.hidden = true;
        state.periode = d.periode;
        state.page = d.halaman;
    }

    function load(periode, page, append) {
        if (state.busy) return;
        state.busy = true;
        el.loading.hidden = false;
        el.error.hidden = true;
        el.more.hidden = true;
        if (!append) { el.empty.hidden = true; }

        fetch(URL_MUTASI + '?periode=' + encodeURIComponent(periode) + '&hal=' + page, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        }).then(function (d) {
            apply(d, append);
        }).catch(function () {
            el.error.hidden = false;
            el.more.hidden = true;
            el.retry.onclick = function () { state.busy = false; load(periode, page, append); };
        }).then(function () {
            state.busy = false;
            el.loading.hidden = true;
        });
    }

    el.chips.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('.chip') : null;
        if (!b || b.getAttribute('data-p') === state.periode) return;
        load(b.getAttribute('data-p'), 1, false);
    });
    el.more.addEventListener('click', function () { load(state.periode, state.page + 1, true); });

    apply(initial, false);
})();
</script>
@endpush