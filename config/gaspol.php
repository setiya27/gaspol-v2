<?php

return [
    'program_name' => 'GASPOL',
    'program_full_name' => 'Gerakan Akselerasi Studi dan Publikasi untuk Optimalisasi Kelulusan',
    'study_program' => 'Program Studi Teknik Informatika S1',
    'faculty' => 'Fakultas Teknik',
    'institution' => 'Universitas Muhammadiyah Magelang (UNIMMA)',

    // Official University MBKM portal — external link only (no duplication of formal recognition)
    'mbkm_url' => env('GASPOL_MBKM_URL', 'https://mbkm.unimma.ac.id/'),
    'policy_reference' => 'Form/Unimma/STD/04.01-03.01',
    'policy_title' => 'Pedoman Penyetaraan Akademik terhadap Prestasi dan Kegiatan Luar Biasa Mahasiswa UNIMMA (2025)',

    // Private document upload security constraints
    'storage_disk' => 'gaspol_private',
    'max_upload_kb' => (int) env('GASPOL_MAX_UPLOAD_KB', 10240),
    'allowed_document_mimes' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
];
