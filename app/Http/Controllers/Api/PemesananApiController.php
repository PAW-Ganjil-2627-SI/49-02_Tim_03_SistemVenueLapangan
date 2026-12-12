<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PemesananApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cari    = trim((string) $request->query('cari', ''));
        $tanggal = $request->query('tanggal', '');

        $pemesanans = Pemesanan::query()
            ->when($cari !== '', fn ($query) => $query->where('nama', 'like', "%{$cari}%"))
            ->when($tanggal !== '', fn ($query) => $query->whereDate('tanggal', $tanggal))
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pemesanan $pemesanan) => $this->formatPemesanan($pemesanan));

        return response()->json([
            'success' => true,
            'message' => 'Data pemesanan rental alat berhasil diambil.',
            'total'   => $pemesanans->count(),
            'data'    => $pemesanans,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request, false);

        $pemesanan = Pemesanan::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil ditambahkan.',
            'data'    => $this->formatPemesanan($pemesanan),
        ], 201);
    }

    public function show(Pemesanan $pemesanan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail pemesanan berhasil diambil.',
            'data'    => $this->formatPemesanan($pemesanan),
        ], 200);
    }

    public function update(Request $request, Pemesanan $pemesanan): JsonResponse
    {
        $isPatch = $request->isMethod('patch');
        $data    = $this->validatePayload($request, $isPatch);

        $pemesanan->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil diperbarui.',
            'data'    => $this->formatPemesanan($pemesanan->fresh()),
        ], 200);
    }

    public function destroy(Pemesanan $pemesanan): JsonResponse
    {
        $pemesanan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isPatch): array
    {
        $required = $isPatch ? 'sometimes' : 'required';

        $rules = [
            'nama'    => [$required, 'string', 'max:255'],
            'tanggal' => [$required, 'date'],
            'jam'     => [$required, 'date_format:H:i'],
        ];

        foreach (array_keys(Pemesanan::ALAT) as $alat) {
            if ($isPatch) {
                $rules[$alat] = ['sometimes', 'integer', 'min:0', 'max:99'];
            } else {
                $rules[$alat] = ['nullable', 'integer', 'min:0', 'max:99'];
            }
        }

        $validated = $request->validate($rules);

        if (! $isPatch) {
            foreach (array_keys(Pemesanan::ALAT) as $alat) {
                $validated[$alat] = (int) ($validated[$alat] ?? 0);
            }
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPemesanan(Pemesanan $pemesanan): array
    {
        return [
            'id'                 => $pemesanan->id,
            'nama'               => $pemesanan->nama,
            'tanggal'            => $pemesanan->tanggal?->format('Y-m-d'),
            'jam'                => $pemesanan->jam,
            'jam_singkat'        => $pemesanan->jam_singkat,
            'raket'              => $pemesanan->raket,
            'sepatu'             => $pemesanan->sepatu,
            'bola'               => $pemesanan->bola,
            'total_bayar'        => $pemesanan->total_bayar,
            'total_bayar_rupiah' => $pemesanan->total_bayar_rupiah,
            'created_at'         => $pemesanan->created_at,
            'updated_at'         => $pemesanan->updated_at,
        ];
    }
}
