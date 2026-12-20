<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $laporan = Laporan::orderBy('created_at', 'desc')->get();
        return view('admin.dashboard', compact('laporan'));
    }

    public function peta()
    {
        $laporan = Laporan::all();

        $markers = [];
        foreach ($laporan as $l) {
            $koor = array_map('trim', explode(',', (string) $l->koordinat));

            // Lewati data yang koordinatnya tidak valid
            if (count($koor) !== 2 || !is_numeric($koor[0]) || !is_numeric($koor[1])) {
                continue;
            }

            $markers[] = [
                'lat'  => (float) $koor[0],
                'lng'  => (float) $koor[1],
                'foto' => asset('storage/sampah/' . $l->foto),
                'nik'  => $l->nik_pelapor,
            ];
        }

        return view('admin.peta', compact('markers'));
    }

    // ---------- VIKOR ----------
    public function vikor()
    {
        $laporan = Laporan::all();

        if ($laporan->isEmpty()) {
            return redirect()->route('admin.dashboard')->with('error', 'Data laporan masih kosong.');
        }

        $hasil_vikor = $this->getVikorData($laporan);

        return view('admin.vikor', compact('hasil_vikor', 'laporan'));
    }

    // ---------- Pertemuan IV, langkah 2: detail laporan (JSON untuk modal) ----------
    public function detailLaporan($id)
    {
        $laporan = Laporan::find($id);

        if (!$laporan) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json($laporan);
    }

    // ---------- Pertemuan IV, langkah 4: ubah status ----------
    public function updateStatus(Request $request, $id)
    {
        $laporan = Laporan::findOrFail($id);

        $laporan->update([
            'status' => $request->status ?? 'selesai',
        ]);

        return redirect()->back()->with('success', 'Status laporan #' . $id . ' berhasil diperbarui menjadi SELESAI.');
    }

    // ---------- Pertemuan IV, langkah 6: WP ----------
    public function wp()
    {
        $laporan = Laporan::all();

        if ($laporan->isEmpty()) {
            return redirect()->route('admin.dashboard')->with('error', 'Data laporan masih kosong.');
        }

        $hasil_wp = $this->getWpData($laporan);

        return view('admin.wp', compact('hasil_wp', 'laporan'));
    }

    // ---------- Pertemuan IV, langkah 7: perbandingan VIKOR vs WP (Spearman) ----------
    public function perbandingan()
    {
        $laporan = Laporan::all();
        $n = $laporan->count();

        if ($n < 2) {
            return redirect()->route('admin.dashboard')->with('error', 'Minimal butuh 2 data untuk korelasi.');
        }

        $vikor = $this->getVikorData($laporan);
        $wp = $this->getWpData($laporan);

        $perbandingan = [];
        $sum_d2 = 0;

        foreach ($laporan as $l) {
            // Rank VIKOR (Q terkecil = rank 1)
            $rank_vikor = collect($vikor)->search(fn($v) => $v['id'] == $l->id) + 1;
            // Rank WP (V terbesar = rank 1)
            $rank_wp = collect($wp)->search(fn($w) => $w['id'] == $l->id) + 1;

            $d = $rank_vikor - $rank_wp;
            $d2 = pow($d, 2);
            $sum_d2 += $d2;

            $perbandingan[] = [
                'id'         => $l->id,
                'nik'        => $l->nik_pelapor,
                'rank_vikor' => $rank_vikor,
                'rank_wp'    => $rank_wp,
                'd'          => $d,
                'd_kuadrat'  => $d2,
            ];
        }

        // Rumus Spearman
        $spearman = 1 - ((6 * $sum_d2) / ($n * (pow($n, 2) - 1)));

        return view('admin.perbandingan', compact('perbandingan', 'spearman', 'n'));
    }

    // ---------- Fungsi hitung (dipakai vikor dan perbandingan) ----------
    private function getVikorData($laporan)
    {
        $w = [0.30, 0.15, 0.15, 0.20, 0.20]; // Bobot C1-C5
        $kriteria = ['c1', 'c2', 'c3', 'c4', 'c5'];

        // Cari f* (max) dan f- (min)
        $f_star = [];
        $f_min = [];
        foreach ($kriteria as $c) {
            $f_star[$c] = $laporan->max($c);
            $f_min[$c] = $laporan->min($c);
        }

        $temp = [];
        foreach ($laporan as $l) {
            $s = 0;
            $r = 0;
            foreach ($kriteria as $i => $c) {
                $rentang = ($f_star[$c] - $f_min[$c]) ?: 1;
                $val = $w[$i] * ($f_star[$c] - $l->$c) / $rentang;
                $s += $val;
                if ($val > $r) {
                    $r = $val;
                }
            }
            $temp[] = ['id' => $l->id, 'nik' => $l->nik_pelapor, 's' => $s, 'r' => $r];
        }

        $s_star = collect($temp)->min('s');
        $s_min  = collect($temp)->max('s');
        $r_star = collect($temp)->min('r');
        $r_min  = collect($temp)->max('r');

        foreach ($temp as &$t) {
            $v = 0.5; // Strategi bobot mayoritas
            $qs = ($s_min - $s_star) ?: 1;
            $qr = ($r_min - $r_star) ?: 1;
            $t['q'] = ($v * ($t['s'] - $s_star) / $qs) + ((1 - $v) * ($t['r'] - $r_star) / $qr);
        }
        unset($t);

        // Urutkan berdasarkan Q terkecil (ascending)
        return collect($temp)->sortBy('q')->values()->all();
    }

    private function getWpData($laporan)
    {
        $w = [0.30, 0.15, 0.15, 0.20, 0.20]; // Bobot C1-C5
        $total_w = array_sum($w);
        $wn = array_map(fn($v) => $v / $total_w, $w); // Normalisasi bobot agar total = 1

        $temp = [];
        foreach ($laporan as $l) {
            // Vektor S
            $s_vec = pow($l->c1, $wn[0]) * pow($l->c2, $wn[1]) * pow($l->c3, $wn[2])
                * pow($l->c4, $wn[3]) * pow($l->c5, $wn[4]);
            $temp[] = ['id' => $l->id, 'nik' => $l->nik_pelapor, 's_vec' => $s_vec];
        }

        $total_s = collect($temp)->sum('s_vec');
        foreach ($temp as &$t) {
            // Vektor V (nilai preferensi)
            $t['v_vec'] = $t['s_vec'] / ($total_s ?: 1);
        }
        unset($t);

        // Urutkan berdasarkan Vektor V terbesar (descending)
        return collect($temp)->sortByDesc('v_vec')->values()->all();
    }
}
