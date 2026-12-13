<?php

namespace Database\Seeders;

use App\Models\ReadinessTemplate;
use App\Models\ReadinessTemplateItem;
use Illuminate\Database\Seeder;

class ReadinessTemplateSeeder extends Seeder
{
    /**
     * Default readiness checklist items aligned with Pedoman Penyetaraan Akademik UNIMMA 2025
     * (Form/Unimma/STD/04.01-03.01, Bab 4 & Bab 7).
     *
     * @var list<array{code: string, label: string, description: string, is_required: bool, sort_order: int}>
     */
    private const DEFAULT_ITEMS = [
        [
            'code' => 'CHK-01',
            'label' => 'Kategori Publikasi Sesuai Pedoman Universitas (Sinta 1–2 / Jurnal Internasional)',
            'description' => 'Artikel diterbitkan/diterima pada jurnal nasional terakreditasi peringkat 1 atau 2, atau kategori jurnal internasional sesuai ketentuan Bab 4.2 Pedoman Penyetaraan Akademik UNIMMA.',
            'is_required' => true,
            'sort_order' => 1,
        ],
        [
            'code' => 'CHK-02',
            'label' => 'Mahasiswa Tercatat sebagai Penulis Pertama',
            'description' => 'Pada kategori publikasi jurnal ilmiah, mahasiswa dipersyaratkan menjadi penulis pertama pada artikel/karya ilmiah.',
            'is_required' => true,
            'sort_order' => 2,
        ],
        [
            'code' => 'CHK-03',
            'label' => 'Karya Melalui Proses Pembimbingan Dosen',
            'description' => 'Proses penyusunan artikel didampingi dosen pembimbing internal Prodi dengan rekam jejak logbook bimbingan yang terdokumentasi.',
            'is_required' => true,
            'sort_order' => 3,
        ],
        [
            'code' => 'CHK-04',
            'label' => 'Orisinalitas Karya & Uji Kemiripan Maksimal 25%',
            'description' => 'Karya merupakan hasil asli mahasiswa dan dilengkapi bukti pemeriksaan kemiripan (Turnitin/sejenis) maksimal 25%.',
            'is_required' => true,
            'sort_order' => 4,
        ],
        [
            'code' => 'CHK-05',
            'label' => 'Pengambilan SKS Tugas Akhir/Skripsi & Administrasi Biaya',
            'description' => 'Mahasiswa tetap mengambil SKS Tugas Akhir/Skripsi pada KRS dan menyelesaikan kewajiban administrasi biayanya sesuai ketentuan Universitas.',
            'is_required' => true,
            'sort_order' => 5,
        ],
        [
            'code' => 'CHK-06',
            'label' => 'Kelengkapan Bukti Kinerja Publikasi (LoA / Published & Naskah Lengkap)',
            'description' => 'Tersedia Letter of Acceptance (LoA) atau bukti terbit (DOI/tautan artikel) serta naskah artikel lengkap untuk persiapan unggah pada sistem MBKM UNIMMA.',
            'is_required' => true,
            'sort_order' => 6,
        ],
    ];

    public function run(): void
    {
        $template = ReadinessTemplate::query()->firstOrCreate(
            ['code' => 'UNIMMA-PUB-2025-V1'],
            [
                'name' => 'Checklist Kesiapan Penyetaraan Publikasi Ilmiah Sarjana (S1)',
                'policy_reference' => 'Form/Unimma/STD/04.01-03.01',
                'version' => '2025.1',
                'category' => 'publikasi_ilmiah',
                'description' => 'Alat bantu pemeriksaan kesiapan internal Prodi Teknik Informatika S1 mengacu Pedoman Penyetaraan Akademik UNIMMA 2025. Bukan merupakan formulir pengajuan formal Universitas.',
                'is_active' => true,
            ],
        );

        foreach (self::DEFAULT_ITEMS as $item) {
            ReadinessTemplateItem::query()->firstOrCreate(
                [
                    'template_id' => $template->id,
                    'code' => $item['code'],
                ],
                [
                    'label' => $item['label'],
                    'description' => $item['description'],
                    'is_required' => $item['is_required'],
                    'sort_order' => $item['sort_order'],
                ],
            );
        }
    }
}
