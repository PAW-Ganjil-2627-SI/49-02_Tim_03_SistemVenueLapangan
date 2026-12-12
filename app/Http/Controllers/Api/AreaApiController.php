<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Area;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AreaApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('cari', ''));
        $tipe = $request->query('tipe', '');

        $areas = Area::withCount('lapangans')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_area', 'like', "%{$cari}%")
                      ->orWhere('deskripsi', 'like', "%{$cari}%");
                });
            })
            ->when($tipe !== '', fn ($query) => $query->where('tipe', $tipe))
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data area berhasil diambil.',
            'total'   => $areas->count(),
            'data'    => $areas,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(false));

        $area = Area::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Area berhasil ditambahkan.',
            'data'    => $area,
        ], 201);
    }

    public function show(Area $area): JsonResponse
    {
        $area->load('lapangans');

        return response()->json([
            'success' => true,
            'message' => 'Detail area berhasil diambil.',
            'data'    => $area,
        ], 200);
    }

    public function update(Request $request, Area $area): JsonResponse
    {
        $data = $request->validate($this->rules($request->isMethod('patch')));

        $area->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Area berhasil diperbarui.',
            'data'    => $area->fresh(),
        ], 200);
    }

    public function destroy(Area $area): JsonResponse
    {
        $area->delete();

        return response()->json([
            'success' => true,
            'message' => 'Area berhasil dihapus.',
        ], 200);
    }

    public function lapangans(Area $area): JsonResponse
    {
        $lapangans = $area->lapangans()->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar lapangan pada area berhasil diambil.',
            'total'   => $lapangans->count(),
            'data'    => $lapangans,
        ], 200);
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(bool $isPatch): array
    {
        $required = $isPatch ? 'sometimes' : 'required';

        return [
            'nama_area' => [$required, 'string', 'max:100'],
            'tipe'      => [$required, 'in:indoor,outdoor'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
