<?php
/**
 * Data & logika analisis kulit — sama dengan questionData / typeDetails di script.js.
 * Urutan opsi jawaban di SEMUA 10 pertanyaan website:
 *   0 normal, 1 berminyak, 2 kering, 3 kombinasi, 4 sensitif
 */

const SKIN_TYPE_ORDER = ['normal', 'berminyak', 'kering', 'kombinasi', 'sensitif'];
const SKIN_QUESTION_COUNT = 10;

const SKIN_DISCLAIMER = 'Kuesioner ini merupakan alat edukasi sederhana, bukan diagnosis medis. Kulit sensitif bisa bersamaan dengan jenis kulit lain. Bila kamu mengalami reaksi berat, nyeri, ruam menetap, atau jerawat parah, mintalah saran dokter kulit.';

function skin_details(): array
{
    return [
        'normal' => [
            'name' => 'Kulit Normal',
            'desc' => 'Kulit normal cenderung memiliki keseimbangan air dan minyak yang baik. Wajah biasanya terasa nyaman, tidak terlalu berminyak atau kering, dan pori-pori tidak terlalu terlihat.',
            'ingredients' => ['Hyaluronic acid', 'Vitamin C', 'Ceramide'],
            'care' => [
                'Gunakan pembersih wajah yang lembut.',
                'Pakai pelembap untuk menjaga kelembapan kulit.',
                'Gunakan tabir surya SPF minimal 30 setiap pagi.',
                'Tambahkan serum sesuai kebutuhan; tidak perlu memakai banyak bahan aktif sekaligus.',
            ],
            'routine' => 'Pagi: pembersih lembut, pelembap, tabir surya. Malam: bersihkan wajah, pelembap, dan bahan tambahan bila diperlukan.',
        ],
        'berminyak' => [
            'name' => 'Kulit Berminyak',
            'desc' => 'Kulit berminyak menghasilkan sebum lebih banyak sehingga wajah mudah mengilap dan pori-pori tampak lebih jelas. Minyak berlebih juga dapat berkontribusi pada komedo atau jerawat, tetapi kulit tetap membutuhkan hidrasi.',
            'ingredients' => ['Niacinamide', 'Salicylic acid (BHA)', 'Hyaluronic acid'],
            'care' => [
                'Pilih tekstur gel atau lotion ringan yang terasa nyaman.',
                'Tetap gunakan pelembap; cari tekstur ringan dan non-comedogenic.',
                'Bila menggunakan BHA, mulai perlahan dan hentikan jika iritasi.',
                'Hindari mencuci wajah berlebihan atau menggosok terlalu keras.',
                'Gunakan tabir surya setiap pagi.',
            ],
            'routine' => 'Pagi: pembersih lembut, pelembap ringan, tabir surya. Malam: bersihkan wajah, pelembap; bahan seperti BHA hanya ditambahkan bertahap sesuai toleransi.',
        ],
        'kering' => [
            'name' => 'Kulit Kering',
            'desc' => 'Kulit kering cenderung menghasilkan lebih sedikit sebum. Kulit bisa terasa kencang, kasar, kusam, atau mengelupas karena kelembapan mudah hilang.',
            'ingredients' => ['Hyaluronic acid', 'Ceramide', 'Glycerin', 'Panthenol'],
            'care' => [
                'Gunakan pembersih lembut dan hindari air yang terlalu panas.',
                'Pilih pelembap krim yang membantu menjaga kelembapan.',
                'Aplikasikan pelembap saat kulit masih sedikit lembap.',
                'Hindari produk yang membuat kulit makin kering atau terasa perih.',
                'Gunakan tabir surya setiap pagi.',
            ],
            'routine' => 'Pagi: pembersih lembut, pelembap krim, tabir surya. Malam: pembersih lembut, bahan hidrasi, dan pelembap yang lebih kaya bila diperlukan.',
        ],
        'kombinasi' => [
            'name' => 'Kulit Kombinasi',
            'desc' => 'Kulit kombinasi memiliki zona T (dahi, hidung, dagu) yang lebih berminyak, sementara pipi cenderung normal atau kering. Karena itu, kebutuhan tiap area dapat berbeda.',
            'ingredients' => ['Niacinamide', 'Hyaluronic acid', 'Ceramide'],
            'care' => [
                'Mulai dengan pembersih dan pelembap ringan yang nyaman di seluruh wajah.',
                'Tambahkan hidrasi pada pipi jika terasa kering.',
                'Bahan pengontrol minyak bisa difokuskan pada zona T bila dibutuhkan.',
                'Jangan membuat area kering semakin kering dengan eksfoliasi berlebihan.',
                'Gunakan tabir surya setiap pagi.',
            ],
            'routine' => 'Pagi: pembersih, pelembap ringan, tabir surya. Malam: bersihkan wajah, beri hidrasi, lalu sesuaikan pelembap di zona yang terasa kering.',
        ],
        'sensitif' => [
            'name' => 'Kulit Sensitif',
            'desc' => 'Kulit sensitif mudah bereaksi terhadap bahan atau kondisi lingkungan, misalnya terasa perih, gatal, panas, atau kemerahan. Sensitivitas dapat muncul bersamaan dengan kulit kering, berminyak, atau kombinasi.',
            'ingredients' => ['Ceramide', 'Panthenol', 'Centella asiatica (cica)', 'Hyaluronic acid'],
            'care' => [
                'Utamakan rutinitas sederhana dan produk tanpa pewangi jika cocok.',
                'Perkenalkan produk baru satu per satu dan lakukan uji tempel.',
                'Hindari bahan yang pernah memicu reaksi pada kulitmu.',
                'Hentikan produk yang menyebabkan reaksi.',
                'Jika reaksi berat atau berulang, konsultasikan dengan dokter kulit.',
            ],
            'routine' => 'Pagi: pembersih lembut, pelembap sederhana, tabir surya yang cocok. Malam: pembersih lembut dan pelembap penenang. Hindari mencoba banyak bahan aktif sekaligus.',
        ],
    ];
}

/** Terima indeks opsi 0–4 atau nama jenis kulit. Mengembalikan nama jenis, atau null jika tidak valid. */
function skin_normalize_answer($a): ?string
{
    if (is_int($a)) {
        return ($a >= 0 && $a < count(SKIN_TYPE_ORDER)) ? SKIN_TYPE_ORDER[$a] : null;
    }
    if (is_string($a)) {
        $a = strtolower(trim($a));
        if (in_array($a, SKIN_TYPE_ORDER, true)) {
            return $a;
        }
        if (ctype_digit($a) && (int) $a < count(SKIN_TYPE_ORDER)) {
            return SKIN_TYPE_ORDER[(int) $a];
        }
    }
    return null; // bool, float, array, dll. ditolak
}

/** @param string[] $keys @return array{0:string,1:array<string,int>} */
function skin_score(array $keys): array
{
    $scores = array_fill_keys(SKIN_TYPE_ORDER, 0);
    foreach ($keys as $k) {
        $scores[$k]++;
    }
    // Sama dengan script.js: skor terbanyak menang; saat seri, yang lebih awal di urutan menang.
    $best = SKIN_TYPE_ORDER[0];
    foreach (SKIN_TYPE_ORDER as $k) {
        if ($scores[$k] > $scores[$best]) {
            $best = $k;
        }
    }
    return [$best, $scores];
}

function skin_build_result(string $type, array $scores): array
{
    $d = skin_details()[$type];
    return [
        'type' => $type,
        'name' => $d['name'],
        'desc' => $d['desc'],
        'ingredients' => $d['ingredients'],
        'care' => $d['care'],
        'routine' => $d['routine'],
        'scores' => $scores,
        'disclaimer' => SKIN_DISCLAIMER,
    ];
}
