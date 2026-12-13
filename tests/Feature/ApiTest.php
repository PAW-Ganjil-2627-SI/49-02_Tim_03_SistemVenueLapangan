<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Instruktur;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pemesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ringkasan_api_mengembalikan_jumlah_seluruh_modul(): void
    {
        $area = Area::create(['nama_area' => 'Hall Utama', 'tipe' => 'indoor', 'deskripsi' => 'Indoor hall']);
        Lapangan::create([
            'area_id'         => $area->id,
            'kode'            => 'LAP-01',
            'nama_lapangan'   => 'Lapangan A',
            'cabang_olahraga' => 'Badminton',
            'jenis_permukaan' => 'karpet',
            'panjang'         => 13.4,
            'lebar'           => 6.1,
            'status_fisik'    => 'baik',
        ]);
        Pemesanan::create([
            'nama'    => 'Rafi',
            'tanggal' => '2026-12-15',
            'jam'     => '10:00',
            'raket'   => 2,
            'sepatu'  => 0,
            'bola'    => 0,
        ]);
        Pelanggan::create([
            'nama'         => 'Sinta',
            'level_member' => 'gold',
            'status'       => 'aktif',
        ]);
        Instruktur::create([
            'nama'              => 'Coach Budi',
            'nomor_lisensi'     => 'LIC-001',
            'level_sertifikasi' => 'Nasional',
            'cabang'            => 'Badminton',
            'telepon'           => '08123456789',
            'tarif'             => 100000,
            'status'            => 'Aktif',
        ]);

        $response = $this->getJson('/api/ringkasan');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'areas'       => 1,
                    'lapangans'   => 1,
                    'pemesanans'  => 1,
                    'pelanggans'  => 1,
                    'instrukturs' => 1,
                ],
            ]);
    }

    public function test_crud_area_api_dan_nested_lapangans(): void
    {
        // Validasi 422 tanpa header Accept: application/json
        $this->post('/api/areas', [])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validasi gagal.',
            ])
            ->assertJsonStructure(['errors' => ['nama_area', 'tipe']]);

        // POST 201
        $create = $this->postJson('/api/areas', [
            'nama_area' => 'Zona Indoor A',
            'tipe'      => 'indoor',
            'deskripsi' => 'Lapangan ber-AC',
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_area', 'Zona Indoor A');

        $areaId = $create->json('data.id');

        $otherArea = Area::create([
            'nama_area' => 'Zona Outdoor B',
            'tipe'      => 'outdoor',
            'deskripsi' => 'Lapangan terbuka',
        ]);

        Lapangan::create([
            'area_id'         => $areaId,
            'kode'            => 'LAP-IN-1',
            'nama_lapangan'   => 'Badminton 1',
            'cabang_olahraga' => 'Badminton',
            'jenis_permukaan' => 'karpet',
            'panjang'         => 13.4,
            'lebar'           => 6.1,
            'status_fisik'    => 'baik',
        ]);

        Lapangan::create([
            'area_id'         => $otherArea->id,
            'kode'            => 'LAP-OUT-1',
            'nama_lapangan'   => 'Tenis 1',
            'cabang_olahraga' => 'Tenis',
            'jenis_permukaan' => 'semen',
            'panjang'         => 23.77,
            'lebar'           => 10.97,
            'status_fisik'    => 'baik',
        ]);

        // GET list + filter
        $this->getJson('/api/areas?tipe=indoor&cari=Zona')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $areaId);

        // GET nested lapangans
        $this->getJson("/api/areas/{$areaId}/lapangans")
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.kode', 'LAP-IN-1');

        // GET detail & 404 tanpa Accept header
        $this->getJson("/api/areas/{$areaId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $areaId);

        $this->get('/api/areas/999999')
            ->assertStatus(404)
            ->assertExactJson([
                'success' => false,
                'message' => 'Data tidak ditemukan.',
            ]);

        // PUT update penuh
        $this->putJson("/api/areas/{$areaId}", [
            'nama_area' => 'Zona Indoor Utama',
            'tipe'      => 'outdoor',
            'deskripsi' => 'Diubah penuh',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_area', 'Zona Indoor Utama')
            ->assertJsonPath('data.tipe', 'outdoor');

        // PATCH update sebagian
        $this->patchJson("/api/areas/{$areaId}", [
            'deskripsi' => 'Deskripsi parsial',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_area', 'Zona Indoor Utama')
            ->assertJsonPath('data.deskripsi', 'Deskripsi parsial');

        // DELETE
        $this->deleteJson("/api/areas/{$areaId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->getJson("/api/areas/{$areaId}")->assertStatus(404);
    }

    public function test_crud_lapangan_api(): void
    {
        $area = Area::create(['nama_area' => 'Area Futsal', 'tipe' => 'indoor']);

        // 422 tanpa Accept header
        $this->post('/api/lapangans', ['kode' => ''])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // POST 201
        $create = $this->postJson('/api/lapangans', [
            'area_id'         => $area->id,
            'kode'            => 'FUT-01',
            'nama_lapangan'   => 'Futsal A',
            'cabang_olahraga' => 'Futsal',
            'jenis_permukaan' => 'rumput_sintetis',
            'panjang'         => 25,
            'lebar'           => 15,
            'status_fisik'    => 'baik',
            'keterangan'      => 'Standar FIFA',
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.kode', 'FUT-01')
            ->assertJsonPath('data.area.id', $area->id);

        $id = $create->json('data.id');

        // GET list + filter
        $this->getJson("/api/lapangans?cari=FUT-01&status_fisik=baik&area_id={$area->id}")
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $id);

        // GET detail & 404
        $this->getJson("/api/lapangans/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.nama_lapangan', 'Futsal A');

        $this->get('/api/lapangans/999999')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);

        // PUT
        $this->putJson("/api/lapangans/{$id}", [
            'area_id'         => $area->id,
            'kode'            => 'FUT-01',
            'nama_lapangan'   => 'Futsal A Pro',
            'cabang_olahraga' => 'Futsal',
            'jenis_permukaan' => 'vinyl',
            'panjang'         => 28,
            'lebar'           => 16,
            'status_fisik'    => 'baik',
            'keterangan'      => 'Lantai vinyl',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_lapangan', 'Futsal A Pro')
            ->assertJsonPath('data.jenis_permukaan', 'vinyl');

        // PATCH
        $this->patchJson("/api/lapangans/{$id}", [
            'status_fisik' => 'perlu_perbaikan',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_lapangan', 'Futsal A Pro')
            ->assertJsonPath('data.status_fisik', 'perlu_perbaikan');

        // DELETE
        $this->deleteJson("/api/lapangans/{$id}")->assertStatus(200);
        $this->getJson("/api/lapangans/{$id}")->assertStatus(404);
    }

    public function test_crud_pemesanan_api_dan_perhitungan_total_bayar(): void
    {
        // 422 tanpa Accept header
        $this->post('/api/pemesanans', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // POST 201 (2 raket + 1 sepatu + 1 bola = 4 * 25.000 = 100.000)
        $create = $this->postJson('/api/pemesanans', [
            'nama'    => 'Andi Pratama',
            'tanggal' => '2026-12-20',
            'jam'     => '10:00',
            'raket'   => 2,
            'sepatu'  => 1,
            'bola'    => 1,
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.total_bayar', 100000)
            ->assertJsonPath('data.total_bayar_rupiah', 'Rp 100.000');

        $id = $create->json('data.id');

        // GET list + filter
        $this->getJson('/api/pemesanans?cari=Andi&tanggal=2026-12-20')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // GET detail & 404
        $this->getJson("/api/pemesanans/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.nama', 'Andi Pratama');

        $this->get('/api/pemesanans/999999')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);

        // PUT (sepatu & bola omitted -> defaults to 0; raket=3 -> 75.000)
        $this->putJson("/api/pemesanans/{$id}", [
            'nama'    => 'Andi Update',
            'tanggal' => '2026-12-21',
            'jam'     => '15:00',
            'raket'   => 3,
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'Andi Update')
            ->assertJsonPath('data.raket', 3)
            ->assertJsonPath('data.sepatu', 0)
            ->assertJsonPath('data.bola', 0)
            ->assertJsonPath('data.total_bayar', 75000);

        // PATCH hanya ubah bola=2 -> raket tetap 3, sepatu tetap 0 -> total_bayar = 5 * 25.000 = 125.000
        $this->patchJson("/api/pemesanans/{$id}", [
            'bola' => 2,
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'Andi Update')
            ->assertJsonPath('data.raket', 3)
            ->assertJsonPath('data.sepatu', 0)
            ->assertJsonPath('data.bola', 2)
            ->assertJsonPath('data.total_bayar', 125000);

        // DELETE
        $this->deleteJson("/api/pemesanans/{$id}")->assertStatus(200);
        $this->getJson("/api/pemesanans/{$id}")->assertStatus(404);
    }

    public function test_crud_pelanggan_api(): void
    {
        // 422 tanpa Accept header
        $this->post('/api/pelanggans', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // POST 201
        $create = $this->postJson('/api/pelanggans', [
            'nama'          => 'Citra Dewi',
            'email'         => 'citra@mail.test',
            'no_hp'         => '082222222222',
            'alamat'        => 'Bandung',
            'jenis_kelamin' => 'perempuan',
            'level_member'  => 'vip',
            'status'        => 'aktif',
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.nama', 'Citra Dewi')
            ->assertJsonPath('data.level_member', 'vip');

        $id = $create->json('data.id');

        // GET list + filter
        $this->getJson('/api/pelanggans?cari=Citra&level=vip&status=aktif')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // GET detail & 404
        $this->getJson("/api/pelanggans/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'citra@mail.test');

        $this->get('/api/pelanggans/999999')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);

        // PUT
        $this->putJson("/api/pelanggans/{$id}", [
            'nama'         => 'Citra Kusuma',
            'email'        => 'citra.k@mail.test',
            'no_hp'        => '082299999999',
            'level_member' => 'gold',
            'status'       => 'aktif',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'Citra Kusuma')
            ->assertJsonPath('data.level_member', 'gold');

        // PATCH
        $this->patchJson("/api/pelanggans/{$id}", [
            'status' => 'nonaktif',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'Citra Kusuma')
            ->assertJsonPath('data.status', 'nonaktif');

        // DELETE
        $this->deleteJson("/api/pelanggans/{$id}")->assertStatus(200);
        $this->getJson("/api/pelanggans/{$id}")->assertStatus(404);
    }

    public function test_crud_instruktur_api_mendukung_cabang_array_dan_string(): void
    {
        // 422 tanpa Accept header
        $this->post('/api/instrukturs', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // POST 201 dengan cabang array
        $create = $this->postJson('/api/instrukturs', [
            'nama'              => 'Coach Hendra',
            'nomor_lisensi'     => 'LIC-2026-101',
            'level_sertifikasi' => 'Nasional',
            'cabang'            => ['Badminton', 'Tenis'],
            'telepon'           => '081234567890',
            'tarif'             => 150000,
            'status'            => 'Aktif',
            'tanggal_gabung'    => '2026-11-01',
            'catatan'           => 'Pelatih senior',
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.cabang', 'Badminton, Tenis');

        $id = $create->json('data.id');

        // GET list + filter
        $this->getJson('/api/instrukturs?cari=Hendra&cabang=Badminton&status=Aktif')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // GET detail & 404
        $this->getJson("/api/instrukturs/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.nomor_lisensi', 'LIC-2026-101');

        $this->get('/api/instrukturs/999999')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);

        // PUT dengan cabang string dipisahkan koma
        $this->putJson("/api/instrukturs/{$id}", [
            'nama'              => 'Coach Hendra Setiawan',
            'nomor_lisensi'     => 'LIC-2026-101',
            'level_sertifikasi' => 'Internasional',
            'cabang'            => 'Badminton, Futsal',
            'telepon'           => '081299998888',
            'tarif'             => 250000,
            'status'            => 'Aktif',
        ])->assertStatus(200)
            ->assertJsonPath('data.level_sertifikasi', 'Internasional')
            ->assertJsonPath('data.cabang', 'Badminton, Futsal');

        // PATCH hanya ubah tarif & status
        $this->patchJson("/api/instrukturs/{$id}", [
            'tarif'  => 300000,
            'status' => 'Nonaktif',
        ])->assertStatus(200)
            ->assertJsonPath('data.cabang', 'Badminton, Futsal')
            ->assertJsonPath('data.tarif', 300000)
            ->assertJsonPath('data.status', 'Nonaktif');

        // DELETE
        $this->deleteJson("/api/instrukturs/{$id}")->assertStatus(200);
        $this->getJson("/api/instrukturs/{$id}")->assertStatus(404);
    }
}
