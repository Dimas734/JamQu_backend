<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DetailTransaksiController extends Controller
{
    /**
     * Menampilkan daftar semua detail transaksi
     */
    public function index()
    {
        $detailTransaksis = DetailTransaksi::with(['transaksi.user', 'produk'])->latest()->get();
        return view('detail_transaksi.index', compact('detailTransaksis'));
    }

    /**
     * Menampilkan detail transaksi berdasarkan transaksi_id tertentu
     */
    public function indexByTransaksi($transaksi_id)
    {
        $transaksi = Transaksi::with('user')->findOrFail($transaksi_id);
        $detailTransaksis = DetailTransaksi::with('produk')
            ->where('transaksi_id', $transaksi_id)
            ->get();
        
        $total = $detailTransaksis->sum(function($item) {
            return $item->harga * $item->jumlah;
        });
        
        return view('detail_transaksi.by_transaksi', compact('transaksi', 'detailTransaksis', 'total'));
    }

    /**
     * Menampilkan form tambah detail transaksi
     */
    public function create($transaksi_id = null)
    {
        $transaksis = Transaksi::with('user')->get();
        $produks = Produk::all();
        $selectedTransaksi = $transaksi_id ? Transaksi::findOrFail($transaksi_id) : null;
        
        return view('detail_transaksi.create', compact('transaksis', 'produks', 'selectedTransaksi'));
    }

    /**
     * Menyimpan detail transaksi baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'transaksi_id' => 'required|exists:transaksi,transaksi_id',
            'produk_id' => 'required|exists:produk,produk_id',
            'jumlah' => 'required|integer|min:1'
        ]);

        DB::beginTransaction();
        try {
            // Cek apakah produk sudah ada di detail transaksi ini
            $existing = DetailTransaksi::where('transaksi_id', $request->transaksi_id)
                ->where('produk_id', $request->produk_id)
                ->first();

            if ($existing) {
                // Jika sudah ada, update jumlah
                $existing->update([
                    'jumlah' => $existing->jumlah + $request->jumlah
                ]);
                $message = 'Jumlah produk berhasil ditambahkan';
            } else {
                // Jika belum ada, buat baru
                $produk = Produk::findOrFail($request->produk_id);
                DetailTransaksi::create([
                    'transaksi_id' => $request->transaksi_id,
                    'produk_id' => $request->produk_id,
                    'harga' => $produk->harga,
                    'jumlah' => $request->jumlah
                ]);
                $message = 'Detail transaksi berhasil ditambahkan';
            }

            DB::commit();
            return redirect()->route('detail-transaksi.by-transaksi', $request->transaksi_id)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal menambahkan detail transaksi: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menampilkan detail satu item detail transaksi
     */
    public function show($id)
    {
        $detailTransaksi = DetailTransaksi::with(['transaksi.user', 'produk'])->findOrFail($id);
        return view('detail_transaksi.show', compact('detailTransaksi'));
    }

    /**
     * Menampilkan form edit detail transaksi
     */
    public function edit($id)
    {
        $detailTransaksi = DetailTransaksi::findOrFail($id);
        $transaksis = Transaksi::with('user')->get();
        $produks = Produk::all();
        
        return view('detail_transaksi.edit', compact('detailTransaksi', 'transaksis', 'produks'));
    }

    /**
     * Mengupdate detail transaksi
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'transaksi_id' => 'required|exists:transaksi,transaksi_id',
            'produk_id' => 'required|exists:produk,produk_id',
            'jumlah' => 'required|integer|min:1'
        ]);

        DB::beginTransaction();
        try {
            $detailTransaksi = DetailTransaksi::findOrFail($id);
            
            // Cek apakah ada duplikasi produk di transaksi yang sama (kecuali dirinya sendiri)
            $duplicate = DetailTransaksi::where('transaksi_id', $request->transaksi_id)
                ->where('produk_id', $request->produk_id)
                ->where('detail_id', '!=', $id)
                ->first();

            if ($duplicate) {
                // Jika ada duplikat, gabungkan
                $duplicate->update([
                    'jumlah' => $duplicate->jumlah + $request->jumlah
                ]);
                $detailTransaksi->delete();
                $message = 'Detail transaksi berhasil digabungkan dengan yang sudah ada';
            } else {
                // Update harga produk terbaru
                $produk = Produk::findOrFail($request->produk_id);
                $detailTransaksi->update([
                    'transaksi_id' => $request->transaksi_id,
                    'produk_id' => $request->produk_id,
                    'harga' => $produk->harga,
                    'jumlah' => $request->jumlah
                ]);
                $message = 'Detail transaksi berhasil diupdate';
            }

            DB::commit();
            return redirect()->route('detail-transaksi.by-transaksi', $request->transaksi_id)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal mengupdate detail transaksi: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menghapus detail transaksi
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $detailTransaksi = DetailTransaksi::findOrFail($id);
            $transaksi_id = $detailTransaksi->transaksi_id;
            
            $detailTransaksi->delete();

            DB::commit();
            return redirect()->route('detail-transaksi.by-transaksi', $transaksi_id)
                ->with('success', 'Detail transaksi berhasil dihapus');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal menghapus detail transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan form edit jumlah saja (quick edit)
     */
    public function editJumlah($id)
    {
        $detailTransaksi = DetailTransaksi::with('produk')->findOrFail($id);
        return view('detail_transaksi.edit_jumlah', compact('detailTransaksi'));
    }

    /**
     * Update jumlah saja (quick update)
     */
    public function updateJumlah(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1'
        ]);

        try {
            $detailTransaksi = DetailTransaksi::findOrFail($id);
            $detailTransaksi->update([
                'jumlah' => $request->jumlah
            ]);

            return redirect()->route('detail-transaksi.by-transaksi', $detailTransaksi->transaksi_id)
                ->with('success', 'Jumlah produk berhasil diupdate');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal mengupdate jumlah: ' . $e->getMessage());
        }
    }
}