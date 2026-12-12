<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Models\Sbp;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Define Cukai-related items
        $cukaiItems = ['Hasil Tembakau', 'Minuman Mengandung Etil Alkohol', 'Etil Alkohol'];

        // Widget Counts
        $sbpCount = Sbp::count();
        $petugasCount = Petugas::count();
        $cukaiCount = Sbp::whereIn('jenis_barang', $cukaiItems)->count();
        $kepabeananCount = Sbp::whereNotIn('jenis_barang', $cukaiItems)->count();

        // Pie Chart: Jenis Barang
        $jenisBarangResult = Sbp::select('jenis_barang', DB::raw('count(*) as total'))
            ->whereNotNull('jenis_barang')
            ->groupBy('jenis_barang')
            ->get();
        $jenisBarangLabels = $jenisBarangResult->pluck('jenis_barang');
        $jenisBarangCounts = $jenisBarangResult->pluck('total');

        // Bar Chart: Top 5 Kota
        $kotaResult = Sbp::select('kota_penindakan', DB::raw('count(*) as total'))
            ->whereNotNull('kota_penindakan')
            ->groupBy('kota_penindakan')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();
        $kotaLabels = $kotaResult->pluck('kota_penindakan');
        $kotaCounts = $kotaResult->pluck('total');

        // Bar Chart: Top 5 Kecamatan
        $kecamatanResult = Sbp::select('kecamatan_penindakan', DB::raw('count(*) as total'))
            ->whereNotNull('kecamatan_penindakan')
            ->groupBy('kecamatan_penindakan')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();
        $kecamatanLabels = $kecamatanResult->pluck('kecamatan_penindakan');
        $kecamatanCounts = $kecamatanResult->pluck('total');

        // Monthly Trend Chart — ekspresi tahun/bulan dipilih sesuai driver DB
        // (strftime hanya ada di SQLite) agar dashboard juga jalan di MySQL/PostgreSQL.
        [$exprTahun, $exprBulan] = $this->ekspresiTahunBulan('tanggal_sbp');

        $monthlyResult = Sbp::query()
            ->selectRaw("{$exprTahun} as year, {$exprBulan} as month, count(*) as total")
            ->whereNotNull('tanggal_sbp')
            ->groupByRaw("{$exprTahun}, {$exprBulan}")
            ->orderByRaw("{$exprTahun} asc, {$exprBulan} asc")
            ->get();

        $monthlyLabels = $monthlyResult->map(function ($item) {
            return date('F Y', mktime(0, 0, 0, (int) $item->month, 1, (int) $item->year));
        });

        $monthlyCounts = $monthlyResult->pluck('total');

        return view('dashboard', compact(
            'sbpCount',
            'petugasCount',
            'kepabeananCount',
            'cukaiCount',
            'jenisBarangLabels',
            'jenisBarangCounts',
            'kotaLabels',
            'kotaCounts',
            'kecamatanLabels',
            'kecamatanCounts',
            'monthlyLabels',
            'monthlyCounts'
        ));
    }

    /**
     * Ekspresi SQL untuk mengambil tahun & bulan dari kolom tanggal, per driver database.
     *
     * @return array{0: string, 1: string}
     */
    private function ekspresiTahunBulan(string $kolom): array
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => ["CAST(strftime('%Y', {$kolom}) AS INTEGER)", "CAST(strftime('%m', {$kolom}) AS INTEGER)"],
            'pgsql' => ["CAST(EXTRACT(YEAR FROM {$kolom}) AS INTEGER)", "CAST(EXTRACT(MONTH FROM {$kolom}) AS INTEGER)"],
            default => ["YEAR({$kolom})", "MONTH({$kolom})"], // mysql, mariadb, sqlsrv
        };
    }
}
