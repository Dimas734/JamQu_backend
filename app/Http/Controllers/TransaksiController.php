<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    /**
     * Menampilkan daftar transaksi
     */
    public function index()
    {
        $transaksis = Transaksi::with(['user', 'detailTransaksis.produk'])->latest()->get();
        return view('transaksi.index', compact('transaksis'));
    }

    /**
     * Menampilkan form tambah transaksi
     */
    public function create()
    {
        $users = User::all();
        $produk = Produk::all();
        return view('transaksi.create', compact('users', 'produk'));
    }

    /**
     * Menyimpan transaksi baru ke database
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,user_id',
            'alamat_pengiriman' => 'required|string',
            'jasa_pengiriman' => 'required|string',
            'metode_pembayaran' => 'required|string',
            'produk_id' => 'required|array|min:1',
            'produk_id.*' => 'exists:produk,produk_id',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'integer|min:1'
        ]);

        DB::beginTransaction();
        try {
            // Buat transaksi
            $transaksi = Transaksi::create([
                'user_id' => $request->user_id,
                'alamat_pengiriman' => $request->alamat_pengiriman,
                'jasa_pengiriman' => $request->jasa_pengiriman,
                'metode_pembayaran' => $request->metode_pembayaran,
                'rincian_pembayaran' => json_encode([
                    'status' => 'pending',
                    'waktu' => now()
                ])
            ]);

            // Buat detail transaksi untuk setiap produk
            foreach ($request->produk_id as $key => $produk_id) {
                $produk = Produk::findOrFail($produk_id);
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->transaksi_id,
                    'produk_id' => $produk_id,
                    'harga' => $produk->harga,
                    'jumlah' => $request->jumlah[$key]
                ]);
            }

            DB::commit();
            return redirect()->route('transaksi.show', $transaksi->transaksi_id)
                ->with('success', 'Transaksi berhasil dibuat');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal membuat transaksi: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menampilkan detail satu transaksi
     */
    public function show($id)
    {
        $transaksi = Transaksi::with(['user', 'detailTransaksis.produk'])->findOrFail($id);
        $total = $transaksi->detailTransaksis->sum(function($item) {
            return $item->harga * $item->jumlah;
        });
        
        return view('transaksi.show', compact('transaksi', 'total'));
    }

    /**
     * Menampilkan form edit transaksi
     */
    public function edit($id)
    {
        $transaksi = Transaksi::with(['detailTransaksis'])->findOrFail($id);
        $users = User::all();
        $produk = Produk::all();
        
        return view('transaksi.edit', compact('transaksi', 'users', 'produk'));
    }

    /**
     * Mengupdate transaksi di database
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'user_id' => 'required|exists:users,user_id',
            'alamat_pengiriman' => 'required|string',
            'jasa_pengiriman' => 'required|string',
            'metode_pembayaran' => 'required|string',
            'produk_id' => 'required|array|min:1',
            'produk_id.*' => 'exists:produk,produk_id',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'integer|min:1'
        ]);

        DB::beginTransaction();
        try {
            $transaksi = Transaksi::findOrFail($id);
            
            // Update transaksi
            $transaksi->update([
                'user_id' => $request->user_id,
                'alamat_pengiriman' => $request->alamat_pengiriman,
                'jasa_pengiriman' => $request->jasa_pengiriman,
                'metode_pembayaran' => $request->metode_pembayaran
            ]);

            // Hapus detail lama
            DetailTransaksi::where('transaksi_id', $id)->delete();

            // Buat detail baru
            foreach ($request->produk_id as $key => $produk_id) {
                $produk = Produk::findOrFail($produk_id);
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->transaksi_id,
                    'produk_id' => $produk_id,
                    'harga' => $produk->harga,
                    'jumlah' => $request->jumlah[$key]
                ]);
            }

            DB::commit();
            return redirect()->route('transaksi.show', $transaksi->transaksi_id)
                ->with('success', 'Transaksi berhasil diupdate');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal mengupdate transaksi: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menghapus transaksi dari database
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $transaksi = Transaksi::findOrFail($id);
            
            // Hapus detail transaksi terlebih dahulu
            DetailTransaksi::where('transaksi_id', $id)->delete();
            
            // Hapus transaksi
            $transaksi->delete();

            DB::commit();
            return redirect()->route('transaksi.index')
                ->with('success', 'Transaksi berhasil dihapus');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Mencetak invoice transaksi
     */
    public function invoice($id)
    {
        $transaksi = Transaksi::with(['user', 'detailTransaksis.produk'])->findOrFail($id);
        $total = $transaksi->detailTransaksis->sum(function($item) {
            return $item->harga * $item->jumlah;
        });
        
        return view('transaksi.invoice', compact('transaksi', 'total'));
    }
}