<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LapanganApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cari           = trim((string) $request->query('cari', ''));
        $statusFisik    = $request->query('status_fisik', $request->query('status', ''));
        $areaId         = $request->query('area_id', '');
        $jenisPermukaan = $request->query('jenis_permukaan', '');
        $cabangOlahraga = trim((string) $request->query('cabang_olahraga', ''));

        $lapangans = Lapangan::with('area')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_lapangan', 'like', "%{$cari}%")
                      ->orWhere('kode', 'like', "%{$cari}%")
                      ->orWhere('cabang_olahraga', 'like', "%{$cari}%");
                });
            })
            ->when($statusFisik !== '', fn ($query) => $query->where('status_fisik', $statusFisik))
            ->when($areaId !== '', fn ($query) => $query->where('area_id', $areaId))
            ->when($jenisPermukaan !== '', fn ($query) => $query->where('jenis_permukaan', $jenisPermukaan))
            ->when($cabangOlahraga !== '', fn ($query) => $query->where('cabang_olahraga', 'like', "%{$cabangOlahraga}%"))
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data lapangan berhasil diambil.',
            'total'   => $lapangans->count(),
            'data'    => $lapangans,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(false));

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request);
        }

        $lapangan = Lapangan::create($data);
        $lapangan->load('area');

        return response()->json([
            'success' => true,
            'message' => 'Lapangan berhasil ditambahkan.',
            'data'    => $lapangan,
        ], 201);
    }

    public function show(Lapangan $lapangan): JsonResponse
    {
        $lapangan->load('area');

        return response()->json([
            'success' => true,
            'message' => 'Detail lapangan berhasil diambil.',
            'data'    => $lapangan,
        ], 200);
    }

    public function update(Request $request, Lapangan $lapangan): JsonResponse
    {
        $data = $request->validate($this->rules($request->isMethod('patch'), $lapangan->id));

        if ($request->hasFile('foto')) {
            $this->hapusFoto($lapangan->foto);
            $data['foto'] = $this->simpanFoto($request);
        }

        $lapangan->update($data);
        $lapangan->refresh()->load('area');

        return response()->json([
            'success' => true,
            'message' => 'Lapangan berhasil diperbarui.',
            'data'    => $lapangan,
        ], 200);
    }

    public function destroy(Lapangan $lapangan): JsonResponse
    {
        $this->hapusFoto($lapangan->foto);
        $lapangan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lapangan berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(bool $isPatch, ?int $ignoreId = null): array
    {
        $required        = $isPatch ? 'sometimes' : 'required';
        $permukaanKeys   = array_keys(Lapangan::PERMUKAAN);
        $statusFisikKeys = array_keys(Lapangan::STATUS_FISIK);

        return [
            'area_id'         => [$required, 'integer', 'exists:areas,id'],
            'kode'            => [$required, 'string', 'max:20', Rule::unique('lapangans', 'kode')->ignore($ignoreId)],
            'nama_lapangan'   => [$required, 'string', 'max:100'],
            'cabang_olahraga' => [$required, 'string', 'max:50'],
            'jenis_permukaan' => [$required, Rule::in($permukaanKeys)],
            'panjang'         => [$required, 'numeric', 'gt:0'],
            'lebar'           => [$required, 'numeric', 'gt:0'],
            'status_fisik'    => [$required, Rule::in($statusFisikKeys)],
            'keterangan'      => ['nullable', 'string'],
            'foto'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    private function simpanFoto(Request $request): string
    {
        $file     = $request->file('foto');
        $namaFile = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/lapangan'), $namaFile);

        return 'uploads/lapangan/' . $namaFile;
    }

    private function hapusFoto(?string $path): void
    {
        if ($path && file_exists(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
