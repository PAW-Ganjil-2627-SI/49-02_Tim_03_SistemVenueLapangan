<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Instruktur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstrukturApiController extends Controller
{
    private const CABANG_OPTIONS = ['Badminton', 'Futsal', 'Basket', 'Tenis', 'Voli'];

    public function index(Request $request): JsonResponse
    {
        $cari              = trim((string) $request->query('cari', $request->query('q', '')));
        $cabang            = $request->query('cabang', '');
        $status            = $request->query('status', '');
        $levelSertifikasi  = $request->query('level_sertifikasi', '');

        $instrukturs = Instruktur::query()
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', "%{$cari}%")
                      ->orWhere('nomor_lisensi', 'like', "%{$cari}%")
                      ->orWhere('telepon', 'like', "%{$cari}%");
                });
            })
            ->when($cabang !== '', fn ($query) => $query->where('cabang', 'like', "%{$cabang}%"))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($levelSertifikasi !== '', fn ($query) => $query->where('level_sertifikasi', $levelSertifikasi))
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data instruktur berhasil diambil.',
            'total'   => $instrukturs->count(),
            'data'    => $instrukturs,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeCabangInput($request);
        $data = $request->validate($this->rules(false));
        $data['cabang'] = implode(', ', $data['cabang']);

        $instruktur = Instruktur::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Data instruktur berhasil ditambahkan.',
            'data'    => $instruktur,
        ], 201);
    }

    public function show(Instruktur $instruktur): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail instruktur berhasil diambil.',
            'data'    => $instruktur,
        ], 200);
    }

    public function update(Request $request, Instruktur $instruktur): JsonResponse
    {
        $this->normalizeCabangInput($request);
        $data = $request->validate($this->rules($request->isMethod('patch'), $instruktur->id));

        if (isset($data['cabang'])) {
            $data['cabang'] = implode(', ', $data['cabang']);
        }

        $instruktur->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data instruktur berhasil diperbarui.',
            'data'    => $instruktur->fresh(),
        ], 200);
    }

    public function destroy(Instruktur $instruktur): JsonResponse
    {
        $instruktur->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data instruktur berhasil dihapus.',
        ], 200);
    }

    private function normalizeCabangInput(Request $request): void
    {
        if ($request->has('cabang') && is_string($request->input('cabang'))) {
            $parts = array_values(array_filter(
                array_map('trim', explode(',', $request->input('cabang'))),
                fn (string $item): bool => $item !== ''
            ));

            $request->merge(['cabang' => $parts]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(bool $isPatch, ?int $ignoreId = null): array
    {
        $required = $isPatch ? 'sometimes' : 'required';

        return [
            'nama'              => [$required, 'string', 'max:100'],
            'nomor_lisensi'     => [$required, 'string', 'max:50', Rule::unique('instruktur', 'nomor_lisensi')->ignore($ignoreId)],
            'level_sertifikasi' => [$required, 'in:Daerah,Nasional,Internasional'],
            'cabang'            => [$required, 'array', 'min:1'],
            'cabang.*'          => [Rule::in(self::CABANG_OPTIONS)],
            'telepon'           => [$required, 'string', 'max:20'],
            'tarif'             => [$required, 'integer', 'min:0'],
            'status'            => [$required, 'in:Aktif,Nonaktif'],
            'tanggal_gabung'    => ['nullable', 'date'],
            'catatan'           => ['nullable', 'string'],
        ];
    }
}
