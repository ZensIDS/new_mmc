@extends('layouts.customer')

@section('title', 'Ganti Password')

@push('styles')
<style>
    .card {
        padding: 24px 20px;
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: var(--shadow);
    }
    .head { display: flex; align-items: center; gap: 14px; margin-bottom: 22px; }
    .head .ico {
        flex: none; width: 48px; height: 48px; border-radius: 16px;
        display: inline-flex; align-items: center; justify-content: center;
        color: var(--brand); background: var(--brand-soft);
    }
    h1 { margin: 0; font-size: 21px; line-height: 1.2; font-weight: 800; letter-spacing: -.01em; }
    .head p { margin: 3px 0 0; font-size: 14px; color: var(--ink-soft); }

    .alert { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; margin-bottom: 18px; border-radius: 14px; font-size: 14.5px; }
    .alert svg { flex: none; margin-top: 2px; }
    .alert.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert.bad { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

    .field { margin-bottom: 18px; }
    .field label { display: block; margin-bottom: 7px; font-size: 14.5px; font-weight: 600; }
    .control { position: relative; display: block; }
    .control > svg.lead-ico {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        color: #9ca3af; pointer-events: none; transition: color .15s;
    }
    .control input {
        width: 100%; height: 52px; padding: 0 52px 0 46px;
        font: inherit; font-size: 16px; color: var(--ink);
        background: #f9fafb; border: 1.5px solid var(--line); border-radius: 14px;
        transition: border-color .15s, box-shadow .15s, background-color .15s;
    }
    .control input:hover { border-color: #d1d5db; }
    .control input:focus { outline: none; background: #fff; border-color: var(--brand); box-shadow: 0 0 0 4px rgba(79, 70, 229, .14); }
    .control:focus-within > svg.lead-ico { color: var(--brand); }
    .field.err .control input { border-color: var(--out); background: #fffafa; }
    .field.err .control input:focus { box-shadow: 0 0 0 4px rgba(220, 38, 38, .12); }
    .field .msg { margin-top: 7px; font-size: 13.5px; color: var(--out); }
    .field .hint { margin-top: 7px; font-size: 13.5px; color: var(--ink-soft); }
    .field .match { margin-top: 7px; font-size: 13.5px; min-height: 20px; }
    .field .match.good { color: var(--in); }
    .field .match.bad { color: var(--out); }

    .eye {
        position: absolute; top: 50%; right: 6px; transform: translateY(-50%);
        width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center;
        color: #6b7280; background: transparent; border: 0; border-radius: 10px; cursor: pointer;
    }
    .eye:hover { background: #f3f4f6; color: var(--ink); }
    .eye:focus-visible { outline: 3px solid var(--focus); outline-offset: 0; }
    .eye .off { display: none; }
    .eye[aria-pressed="true"] .on { display: none; }
    .eye[aria-pressed="true"] .off { display: block; }

    .meter { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin-top: 10px; }
    .meter i { height: 5px; border-radius: 99px; background: #e5e7eb; transition: background-color .2s; }
    .meter[data-score="1"] i:nth-child(-n+1) { background: #ef4444; }
    .meter[data-score="2"] i:nth-child(-n+2) { background: #f59e0b; }
    .meter[data-score="3"] i:nth-child(-n+3) { background: #84cc16; }
    .meter[data-score="4"] i:nth-child(-n+4) { background: #10b981; }
    .strength { display: flex; justify-content: space-between; gap: 10px; margin-top: 7px; font-size: 13.5px; color: var(--ink-soft); }
    .strength b { font-weight: 700; color: var(--ink); }

    .submit {
        position: relative; width: 100%; min-height: 54px; margin-top: 6px;
        font: inherit; font-size: 16px; font-weight: 700; color: #fff;
        background: linear-gradient(135deg, var(--brand), var(--brand-2));
        border: 0; border-radius: 14px; cursor: pointer;
        box-shadow: 0 12px 24px -10px rgba(79, 70, 229, .7);
        transition: transform .12s, filter .15s;
    }
    .submit:hover { filter: brightness(1.05); }
    .submit:active { transform: translateY(1px); }
    .submit:focus-visible { outline: 3px solid var(--focus); outline-offset: 3px; }
    .submit .spin {
        display: none; width: 20px; height: 20px; margin: -3px 8px -3px 0; vertical-align: middle;
        border: 2.5px solid rgba(255, 255, 255, .4); border-top-color: #fff; border-radius: 50%;
        animation: spin .7s linear infinite;
    }
    .submit.loading { pointer-events: none; opacity: .85; }
    .submit.loading .spin { display: inline-block; }
    @keyframes spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { * { animation-duration: .01ms !important; transition: none !important; } }
</style>
@endpush

@section('content')
    @php
        $bag = $errors->updatePassword;
    @endphp

    <section class="card">
        <div class="head">
            <span class="ico" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            </span>
            <div>
                <h1>Ganti password</h1>
                <p>Gunakan kombinasi yang sulit ditebak.</p>
            </div>
        </div>

        @if (session('status') === 'password-updated')
            <div class="alert ok" role="status">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>
                <span>Password berhasil diganti. Gunakan password baru saat login berikutnya.</span>
            </div>
        @elseif ($bag->any())
            <div class="alert bad" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                <span>Password belum diganti. Periksa isian yang ditandai.</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" id="pw-form" novalidate>
            @csrf
            @method('PUT')

            <div class="field {{ $bag->has('current_password') ? 'err' : '' }}">
                <label for="current_password">Password lama</label>
                <span class="control">
                    <svg class="lead-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 2-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                           @if ($bag->has('current_password')) aria-invalid="true" aria-describedby="current_password-err" @endif>
                    <button type="button" class="eye" data-target="current_password" aria-pressed="false" aria-label="Tampilkan password lama">
                        <svg class="on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="m1 1 22 22"/></svg>
                    </button>
                </span>
                @if ($bag->has('current_password'))
                    <div class="msg" id="current_password-err">Password lama salah.</div>
                @endif
            </div>

            <div class="field {{ $bag->has('password') ? 'err' : '' }}">
                <label for="password">Password baru</label>
                <span class="control">
                    <svg class="lead-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="password" name="password" autocomplete="new-password" required
                           @if ($bag->has('password')) aria-invalid="true" aria-describedby="password-err" @endif>
                    <button type="button" class="eye" data-target="password" aria-pressed="false" aria-label="Tampilkan password baru">
                        <svg class="on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="m1 1 22 22"/></svg>
                    </button>
                </span>
                <div class="meter" id="pw-meter" data-score="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                <div class="strength" aria-live="polite">
                    <span>Kekuatan: <b id="pw-strength">—</b></span>
                    <span>Minimal 8 karakter</span>
                </div>
                @if ($bag->has('password'))
                    <div class="msg" id="password-err">Password baru minimal 8 karakter dan harus sama dengan isian konfirmasi.</div>
                @endif
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi password baru</label>
                <span class="control">
                    <svg class="lead-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    <button type="button" class="eye" data-target="password_confirmation" aria-pressed="false" aria-label="Tampilkan ulangi password baru">
                        <svg class="on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="m1 1 22 22"/></svg>
                    </button>
                </span>
                <div class="match" id="pw-match" aria-live="polite"></div>
            </div>

            <button type="submit" class="submit" id="pw-submit">
                <span class="spin" aria-hidden="true"></span><span class="txt">Simpan password</span>
            </button>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var pw = document.getElementById('password');
        var conf = document.getElementById('password_confirmation');
        var meter = document.getElementById('pw-meter');
        var label = document.getElementById('pw-strength');
        var match = document.getElementById('pw-match');
        var form = document.getElementById('pw-form');
        var btn = document.getElementById('pw-submit');

        // Tombol mata: tampil/sembunyikan tiap kolom.
        Array.prototype.forEach.call(document.querySelectorAll('.eye'), function (b) {
            b.addEventListener('click', function () {
                var input = document.getElementById(b.getAttribute('data-target'));
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                b.setAttribute('aria-pressed', show ? 'true' : 'false');
                input.focus();
            });
        });

        // Indikator kekuatan (hanya panduan di layar; aturan sebenarnya tetap divalidasi server).
        var names = ['—', 'Lemah', 'Cukup', 'Baik', 'Kuat'];
        function score(v) {
            if (!v) return 0;
            var s = 0;
            if (v.length >= 8) s++;
            if (v.length >= 12) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
            if (v.length < 8) s = Math.min(s, 1);
            return Math.max(1, s);
        }
        function checkMatch() {
            if (!conf.value) { match.textContent = ''; match.className = 'match'; return; }
            var ok = conf.value === pw.value;
            match.textContent = ok ? 'Password cocok.' : 'Password belum sama.';
            match.className = 'match ' + (ok ? 'good' : 'bad');
        }
        pw.addEventListener('input', function () {
            var sc = score(pw.value);
            meter.setAttribute('data-score', sc);
            label.textContent = names[sc];
            checkMatch();
        });
        conf.addEventListener('input', checkMatch);

        // Cegah kirim ganda + tampilkan loading.
        var sending = false;
        form.addEventListener('submit', function (e) {
            if (sending) { e.preventDefault(); return; }
            sending = true;
            btn.classList.add('loading');
            btn.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', function () {
            sending = false;
            btn.classList.remove('loading');
            btn.removeAttribute('aria-busy');
        });
    })();
</script>
@endpush