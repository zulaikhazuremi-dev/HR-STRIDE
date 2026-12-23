<?php
// Peta jadual data induk yang dibenarkan secara selamat (whitelist)
return [
    'bahagian' => [
        'group' => 'Organisasi & Penempatan',
        'label' => 'Bahagian',
        'pk' => 'bahagian_id',
        'name_col' => 'nama_bahagian',
        'name_label' => 'Nama Bahagian',
        'has_status' => false,
        'extra_cols' => []
    ],
    'cawangan' => [
        'group' => 'Organisasi & Penempatan',
        'label' => 'Cawangan',
        'pk' => 'cawangan_id',
        'name_col' => 'nama_cawangan',
        'name_label' => 'Nama Cawangan',
        'has_status' => false,
        'extra_cols' => []
    ],
    'unit' => [
        'group' => 'Organisasi & Penempatan',
        'label' => 'Unit',
        'pk' => 'unit_id',
        'name_col' => 'nama_unit',
        'name_label' => 'Nama Unit',
        'has_status' => true,
        'extra_cols' => []
    ],
    'lokasi_penempatan' => [
        'group' => 'Organisasi & Penempatan',
        'label' => 'Lokasi Penempatan',
        'pk' => 'lokasi_penempatan_id',
        'name_col' => 'nama_lokasi',
        'name_label' => 'Nama Lokasi',
        'has_status' => true,
        'extra_cols' => [
            'alamat' => ['label' => 'Alamat', 'maxlength' => 255, 'required' => false]
        ]
    ],
    'jawatan_sspa' => [
        'group' => 'Jawatan & Perkhidmatan',
        'label' => 'Jawatan SSPA',
        'pk' => 'id',
        'name_col' => 'nama_jawatan',
        'name_label' => 'Nama Jawatan SSPA',
        'has_status' => true,
        'extra_cols' => []
    ],
    'gred' => [
        'group' => 'Jawatan & Perkhidmatan',
        'label' => 'Gred Jawatan',
        'pk' => 'gred_id',
        'name_col' => 'gred_code',
        'name_label' => 'Kod Gred',
        'has_status' => true,
        'extra_cols' => [
            'gred_name' => ['label' => 'Nama Gred', 'maxlength' => 100, 'required' => true],
            'gred_category' => ['label' => 'Kategori Gred', 'maxlength' => 100, 'required' => false]
        ]
    ],
    'kategori_pegawai' => [
        'group' => 'Jawatan & Perkhidmatan',
        'label' => 'Kategori Pegawai',
        'pk' => 'kategori_pegawai_id',
        'name_col' => 'nama_kategori',
        'name_label' => 'Nama Kategori Pegawai',
        'has_status' => true,
        'extra_cols' => []
    ],
    'kategori_perjawatan' => [
        'group' => 'Jawatan & Perkhidmatan',
        'label' => 'Kategori Perjawatan',
        'pk' => 'kategori_perjawatan_id',
        'name_col' => 'nama_kategori',
        'name_label' => 'Nama Kategori Perjawatan',
        'has_status' => true,
        'extra_cols' => []
    ],
    'gelaran' => [
        'group' => 'Maklumat Asas Pegawai',
        'label' => 'Gelaran',
        'pk' => 'gelaran_id',
        'name_col' => 'nama_gelaran',
        'name_label' => 'Gelaran',
        'has_status' => false,
        'extra_cols' => []
    ],
    'bangsa' => [
        'group' => 'Maklumat Asas Pegawai',
        'label' => 'Bangsa',
        'pk' => 'bangsa_id',
        'name_col' => 'nama_bangsa',
        'name_label' => 'Bangsa',
        'has_status' => false,
        'extra_cols' => []
    ],
    'agama' => [
        'group' => 'Maklumat Asas Pegawai',
        'label' => 'Agama',
        'pk' => 'id',
        'name_col' => 'nama_agama',
        'name_label' => 'Agama',
        'has_status' => false,
        'extra_cols' => []
    ],
    'jantina' => [
        'group' => 'Maklumat Asas Pegawai',
        'label' => 'Jantina',
        'pk' => 'id',
        'name_col' => 'nama_jantina',
        'name_label' => 'Jantina',
        'has_status' => false,
        'extra_cols' => []
    ],
    'status_perkahwinan' => [
        'group' => 'Maklumat Asas Pegawai',
        'label' => 'Status Perkahwinan',
        'pk' => 'status_perkahwinan_id',
        'name_col' => 'nama_status',
        'name_label' => 'Status Perkahwinan',
        'has_status' => false,
        'extra_cols' => []
    ],
    'ref_jenis_rekod_persaraan' => [
        'group' => 'Rujukan Modul',
        'label' => 'Jenis Rekod Persaraan',
        'pk' => 'jenis_rekod_id',
        'name_col' => 'nama_jenis_rekod',
        'name_label' => 'Jenis Rekod Persaraan',
        'has_status' => true,
        'extra_cols' => []
    ],
    'ref_staff_change_types' => [
        'group' => 'Rujukan Modul',
        'label' => 'Jenis Perubahan Perkhidmatan',
        'pk' => 'change_type_id',
        'name_col' => 'change_type_name',
        'name_label' => 'Nama Jenis Perubahan',
        'has_status' => true,
        'extra_cols' => [
            'change_type_code' => ['label' => 'Kod Jenis', 'maxlength' => 50, 'required' => true],
            'sort_order' => ['label' => 'Susunan', 'type' => 'number', 'required' => false]
        ]
    ]
];
