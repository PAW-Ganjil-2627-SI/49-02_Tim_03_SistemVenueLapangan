<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PelangganApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cari   = trim((string) $request->query('cari', ''));
        $level  = $request->query('level', $request->query('level_member', ''));
        $status = $request->query('status', '');

        $pelanggans = Pelanggan::query()
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', "%{$cari}%")
                      ->orWhere('email', 'like', "%{$cari}%")
                      ->orWhere('no_hp', 'like', "%{$cari}%");
                });
            })
            ->when($level !== '', fn ($query) => $query->where('level_member', $level))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data pelanggan berhasil diambil.',
            'total'   => $pelanggans->count(),
            'data'    => $pelanggans,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(false));
        $data['tanggal_bergabung'] = $data['tanggal_bergabung'] ?? now()->toDateString();

        $pelanggan = Pelanggan::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Data pelanggan berhasil ditambahkan.',
            'data'    => $pelanggan,
        ], 201);
    }

    public function show(Pelanggan $pelanggan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail pelanggan berhasil diambil.',
            'data'    => $pelanggan,
        ], 200);
    }

    public function update(Request $request, Pelanggan $pelanggan): JsonResponse
    {
        $data = $request->validate($this->rules($request->isMethod('patch')));

        $pelanggan->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data pelanggan berhasil diperbarui.',
            'data'    => $pelanggan->fresh(),
        ], 200);
    }

    public function destroy(Pelanggan $pelanggan): JsonResponse
    {
        $pelanggan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data pelanggan berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(bool $isPatch): array
    {
        $required = $isPatch ? 'sometimes' : 'required';

        return [
            'nama'              => [$required, 'string', 'max:100'],
            'email'             => ['nullable', 'email', 'max:100'],
            'no_hp'             => ['nullable', 'string', 'max:20'],
            'alamat'            => ['nullable', 'string'],
            'tanggal_lahir'     => ['nullable', 'date'],
            'jenis_kelamin'     => ['nullable', 'in:laki-laki,perempuan'],
            'level_member'      => [$required, 'in:basic,gold,vip'],
            'status'            => [$required, 'in:aktif,nonaktif'],
            'tanggal_bergabung' => ['nullable', 'date'],
        ];
    }
}
