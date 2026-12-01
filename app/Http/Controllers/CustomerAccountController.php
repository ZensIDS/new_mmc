<?php

namespace App\Http\Controllers;

use App\Services\CustomerWalletService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Halaman akun untuk customer yang login. Data HANYA milik auth()->user(),
 * tanpa parameter id di URL (customer tidak bisa melihat customer lain).
 *
 * Memakai CustomerWalletService apa adanya (service dan alur superadmin tidak diubah).
 * Nama petugas tidak pernah dikirim ke customer (K7).
 */
class CustomerAccountController extends Controller
{
    public const PER_PAGE = 20;

    public const PERIODES = ['30hari', 'bulan_ini', 'bulan_lalu', 'semua'];

    public function saldo(Request $request, CustomerWalletService $wallets)
    {
        $user = $this->customer($request);
        $data = $this->payload($request, $wallets);

        return view('customer.saldo', [
            'customer' => $user,
            'saldo' => $data['saldo'],
            'mutasi' => $data,
            'periodes' => self::PERIODES,
        ]);
    }

    /**
     * Form ganti password (tampilan mobile). Penyimpanan memakai PUT /password
     * (password.update) yang sudah ada; error ada di bag `updatePassword`.
     */
    public function password(Request $request)
    {
        return view('customer.password', ['customer' => $request->user()]);
    }

    /** Endpoint JSON untuk chip periode dan tombol "Muat lebih banyak". */
    public function mutasi(Request $request, CustomerWalletService $wallets): JsonResponse
    {
        $this->customer($request);

        return response()->json($this->payload($request, $wallets));
    }

    /** Hanya customer sungguhan (bukan Customer Umum) yang punya saldo. */
    protected function customer(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canHaveWallet(), 403, 'Akun ini tidak memiliki saldo.');

        return $user;
    }

    protected function payload(Request $request, CustomerWalletService $wallets): array
    {
        $user = $request->user();

        $periode = (string) $request->input('periode', '30hari');
        if (! in_array($periode, self::PERIODES, true)) {
            $periode = '30hari';
        }

        $today = now()->startOfDay();
        switch ($periode) {
            case 'bulan_ini':
                $mulai = $today->copy()->startOfMonth()->toDateString();
                $selesai = $today->toDateString();
                break;
            case 'bulan_lalu':
                $first = $today->copy()->subMonthNoOverflow()->startOfMonth();
                $mulai = $first->toDateString();
                $selesai = $first->copy()->endOfMonth()->toDateString();
                break;
            case 'semua':
                $mulai = null;
                $selesai = null;
                break;
            default: // 30hari
                $mulai = $today->copy()->subDays(29)->toDateString();
                $selesai = $today->toDateString();
        }

        $stmt = $wallets->statement($user, $mulai, $selesai);

        // Terbaru di atas, lalu potong per halaman.
        $rows = array_reverse($stmt['rows']);
        $hal = max(1, (int) $request->input('hal', 1));
        $total = count($rows);
        $slice = array_slice($rows, ($hal - 1) * self::PER_PAGE, self::PER_PAGE);

        $items = array_map(function (array $r) {
            $topup = $r['topup'] !== null;

            return [
                'tanggal' => Carbon::parse($r['tanggal'])->format('d/m/Y'),
                'catatan' => (string) $r['note'],
                'jenis' => $topup ? 'masuk' : 'keluar',
                'nominal' => $topup ? (float) $r['topup'] : (float) $r['pengurangan'],
                'saldo_setelah' => (float) $r['saldo'],
            ];
        }, $slice);

        return [
            'periode' => $periode,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'saldo' => $wallets->balanceOf($user),
            'saldo_awal' => $stmt['saldo_awal'],
            'total_masuk' => $stmt['total_topup'],
            'total_keluar' => $stmt['total_pengurangan'],
            'halaman' => $hal,
            'per_halaman' => self::PER_PAGE,
            'total_baris' => $total,
            'ada_lagi' => $hal * self::PER_PAGE < $total,
            'items' => array_values($items),
        ];
    }
}