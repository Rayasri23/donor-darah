<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\OsmLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationSearchController extends Controller
{
    /**
     * Mapping keyword → category untuk auto-detect tipe lokasi.
     * Jika keyword pengguna mengandung salah satu key ini,
     * hasil akan difilter ke category yang sesuai.
     */
    private const CATEGORY_KEYWORDS = [
        // Rumah sakit
        'rsud'         => 'hospital',
        'rsu'          => 'hospital',
        'rumah sakit'  => 'hospital',
        'rs '          => 'hospital',
        'rs'           => 'hospital',
        'rsia'         => 'hospital',
        'hospital'     => 'hospital',

        // Klinik
        'klinik'       => 'clinic',
        'puskesmas'    => 'clinic',

        // Apotek
        'apotek'       => 'pharmacy',
        'apotik'       => 'pharmacy',
        'apt'          => 'pharmacy',

        // Pendidikan
        'universitas'  => 'university',
        'kampus'       => 'university',
        'politeknik'   => 'college',
        'sekolah'      => 'school',
        'sma '         => 'school',
        'smk '         => 'school',
        'smp '         => 'school',
        'sdn '         => 'school',
        'sman '        => 'school',
        'smkn '        => 'school',
        'smpn '        => 'school',

        // Pemerintah
        'kantor'       => 'government',
        'dinas'        => 'government',
        'pengadilan'   => 'courthouse',
        'polres'       => 'police',
        'polda'        => 'police',
    ];

    /**
     * GET /api/search-locations?q=keyword&lat=...&lng=...
     *
     * Autocomplete pencarian lokasi berbasis nama.
     * Strategi pencarian:
     * - Jika keyword cocok dengan kategori (misal "rumah sakit" → hospital):
     *   Tampilkan SEMUA lokasi di kategori tersebut + lokasi yang namanya cocok
     * - Jika keyword biasa (misal "jalan bunga"):
     *   Tampilkan lokasi yang namanya mengandung keyword
     * - Ranking: kecocokan kategori → posisi keyword di nama → jarak
     */
    public function search(Request $request)
    {
        try {
            $keyword = trim($request->query('q', ''));
            $lat = $request->query('lat');
            $lng = $request->query('lng');

            \Log::info('========== LOCATION SEARCH REQUEST INCOMING ==========', [
                'raw_query' => $keyword,
                'user_lat' => $lat,
                'user_lng' => $lng,
            ]);

            // Validasi: minimal 2 karakter
            if (mb_strlen($keyword) < 2) {
                \Log::debug('Location search rejected: keyword too short (< 2 chars)', [
                    'query' => $keyword
                ]);
                return response()->json([
                    'status'  => false,
                    'message' => 'Keyword minimal 2 karakter',
                    'data'    => [],
                ]);
            }

            // Sanitize keyword untuk LIKE query (escape special chars)
            $safeKeyword = str_replace(['%', '_'], ['\%', '\_'], $keyword);
            $lowerKeyword = mb_strtolower($safeKeyword);
            $normalizedKeyword = mb_strtolower($keyword);

            // =============================================
            // 1. DETEKSI KATEGORI dari keyword
            // =============================================
            $detectedCategory = null;
            $matchedCategoryKeyword = null;
            foreach (self::CATEGORY_KEYWORDS as $kw => $category) {
                if (str_contains($normalizedKeyword, $kw)) {
                    $detectedCategory = $category;
                    $matchedCategoryKeyword = $kw;
                    break;
                }
            }

            \Log::info('Location search category detection completed', [
                'detected_category' => $detectedCategory,
                'matched_keyword' => $matchedCategoryKeyword,
            ]);

            // =============================================
            // 2. BUILD QUERY: nama cocok ATAU kategori cocok
            // =============================================
            $query = OsmLocation::query();
            
            // Bersihkan keyword ganda dan split menjadi kata-kata tunggal
            $words = array_filter(explode(' ', $lowerKeyword), function($w) {
                return mb_strlen($w) >= 1;
            });
            $words = array_values($words); // reset keys

            \Log::info('Split search words', [
                'words' => $words
            ]);

            // Peta sinonim/singkatan untuk pencarian pintar
            $synonyms = [
                'rs' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                'rsu' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                'rsud' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                'rsia' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                'rumah' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                'sakit' => ['rs', 'rsu', 'rsud', 'rsia', 'rumah sakit'],
                '1' => ['1', 'i', 'satu'],
                '2' => ['2', 'ii', 'dua'],
                '3' => ['3', 'iii', 'tiga'],
                '4' => ['4', 'iv', 'empat'],
                '5' => ['5', 'v', 'lima'],
                'i' => ['1', 'i', 'satu'],
                'ii' => ['2', 'ii', 'dua'],
                'iii' => ['3', 'iii', 'tiga'],
                'iv' => ['4', 'iv', 'empat'],
                'v' => ['5', 'v', 'lima'],
                'klinik' => ['klinik', 'puskesmas'],
                'puskesmas' => ['klinik', 'puskesmas'],
                'apt' => ['apt', 'apotek', 'apotik'],
                'apotek' => ['apt', 'apotek', 'apotik'],
                'apotik' => ['apt', 'apotek', 'apotik'],
            ];

            // Helper function untuk menambahkan filter kata kunci (dengan sinonim jika ada)
            $addWordFilter = function ($q, $words) use ($synonyms) {
                foreach ($words as $word) {
                    $q->where(function ($sub) use ($word, $synonyms) {
                        if (isset($synonyms[$word])) {
                            foreach ($synonyms[$word] as $syn) {
                                $sub->orWhereRaw('LOWER(name) LIKE ?', ["%{$syn}%"]);
                            }
                        } else {
                            $sub->whereRaw('LOWER(name) LIKE ?', ["%{$word}%"]);
                        }
                    });
                }
            };

            if ($detectedCategory) {
                // Tentukan kata kunci pencarian spesifik (bukan pemicu kategori)
                $categoryTriggerWords = [];
                foreach (self::CATEGORY_KEYWORDS as $kw => $cat) {
                    if ($cat === $detectedCategory) {
                        $categoryTriggerWords[] = trim($kw);
                    }
                }
                
                $specificWords = array_filter($words, function($w) use ($categoryTriggerWords, $synonyms) {
                    if (in_array($w, $categoryTriggerWords)) {
                        return false;
                    }
                    if (isset($synonyms[$w])) {
                        foreach ($synonyms[$w] as $syn) {
                            if (in_array($syn, $categoryTriggerWords)) {
                                return false;
                            }
                        }
                    }
                    return true;
                });
                $specificWords = array_values($specificWords);

                \Log::info('Specific words search mapping', [
                    'category_trigger_words' => $categoryTriggerWords,
                    'specific_words' => $specificWords
                ]);

                // Filter agar jika ada kata spesifik (misal "aliyah" di "rs aliyah"),
                // kita hanya mengembalikan hospital yang mengandung kata "aliyah".
                // Hal ini menghindari category flood yang membanjiri list.
                $query->where(function ($q) use ($words, $specificWords, $detectedCategory, $addWordFilter) {
                    if (!empty($specificWords)) {
                        $q->where('amenity', $detectedCategory)
                          ->where(function ($subQ) use ($specificWords, $addWordFilter) {
                              $addWordFilter($subQ, $specificWords);
                          });
                    } else {
                        // Hanya mengetik kategori saja (e.g. "rs" atau "rumah sakit")
                        $q->where('amenity', $detectedCategory);
                    }

                    // Atau jika namanya cocok secara menyeluruh (untuk fallback)
                    $q->orWhere(function ($subQ) use ($words, $addWordFilter) {
                        $addWordFilter($subQ, $words);
                    });
                });
            } else {
                // Keyword biasa → filter berdasarkan semua kata kunci nama (AND logic)
                if (!empty($words)) {
                    $query->where(function ($q) use ($words, $addWordFilter) {
                        $addWordFilter($q, $words);
                    });
                } else {
                    $query->whereRaw('LOWER(name) LIKE ?', ["%{$lowerKeyword}%"]);
                }
            }

            // =============================================
            // 3. BOUNDING BOX (opsional, ~20km radius)
            // =============================================
            $hasUserLocation = false;
            if ($lat && $lng) {
                $lat = (float) $lat;
                $lng = (float) $lng;
                $hasUserLocation = true;

                // ~20km bounding box (0.18 derajat ≈ 20km di sekitar khatulistiwa)
                $delta = 0.18;
                $query->whereBetween('latitude', [$lat - $delta, $lat + $delta])
                      ->whereBetween('longitude', [$lng - $delta, $lng + $delta]);
            }

            // =============================================
            // 4. RANKING: kategori → kecocokan kata → kecocokan nama → jarak
            // =============================================
            $selectFields = ['id', 'name', 'category', 'amenity', 'latitude', 'longitude', 'address'];

            // Escape untuk SQL expression
            $escapedKeyword = addslashes($lowerKeyword);

            // Category bonus: 0 jika cocok dengan detected category, 1 jika tidak
            $categoryExpr = $detectedCategory
                ? "IF(amenity = '" . addslashes($detectedCategory) . "', 0, 1)"
                : "(0+0)";

            // Word match score: hitung berapa kata kunci query yang cocok dengan nama lokasi (higher is better)
            $scoreComponents = [];
            foreach ($words as $word) {
                $conditions = [];
                if (isset($synonyms[$word])) {
                    foreach ($synonyms[$word] as $syn) {
                        $escapedSyn = addslashes($syn);
                        $conditions[] = "LOWER(name) LIKE '%{$escapedSyn}%'";
                    }
                } else {
                    $escapedWord = addslashes($word);
                    $conditions[] = "LOWER(name) LIKE '%{$escapedWord}%'";
                }
                if (!empty($conditions)) {
                    $scoreComponents[] = "IF(" . implode(" OR ", $conditions) . ", 1, 0)";
                }
            }
            $wordMatchScoreExpr = !empty($scoreComponents) ? "(" . implode(" + ", $scoreComponents) . ")" : "(0+0)";

            // Exact full-string match position: LOCATE posisi dari keyword lengkap (smaller is better, 0 berarti tidak cocok)
            $locateExpr = "LOCATE('{$escapedKeyword}', LOWER(name))";

            // Distance (jika ada lokasi pengguna)
            if ($hasUserLocation) {
                $distExpr = "(6371000 * acos(
                    LEAST(1, GREATEST(-1,
                        cos(radians({$lat})) *
                        cos(radians(latitude)) *
                        cos(radians(longitude) - radians({$lng})) +
                        sin(radians({$lat})) *
                        sin(radians(latitude))
                    ))
                ))";

                $query->select(array_merge($selectFields, [
                    DB::raw("{$categoryExpr} AS category_rank"),
                    DB::raw("{$wordMatchScoreExpr} AS word_match_score"),
                    DB::raw("{$locateExpr} AS name_position"),
                    DB::raw("{$distExpr} AS distance_m"),
                ]));

                // Sort: kategori cocok → jumlah kata cocok terbanyak → posisi exact keyword terawal → jarak dekat
                $query->orderByRaw("{$categoryExpr} ASC")
                      ->orderByRaw("{$wordMatchScoreExpr} DESC")
                      ->orderByRaw("IF({$locateExpr} > 0, 0, 1) ASC")
                      ->orderByRaw("IF({$locateExpr} > 0, {$locateExpr}, 9999) ASC")
                      ->orderByRaw("{$distExpr} ASC");
            } else {
                $query->select(array_merge($selectFields, [
                    DB::raw("{$categoryExpr} AS category_rank"),
                    DB::raw("{$wordMatchScoreExpr} AS word_match_score"),
                    DB::raw("{$locateExpr} AS name_position"),
                ]));

                // Sort: kategori cocok → jumlah kata cocok terbanyak → posisi exact keyword terawal → alfabet
                $query->orderByRaw("{$categoryExpr} ASC")
                      ->orderByRaw("{$wordMatchScoreExpr} DESC")
                      ->orderByRaw("IF({$locateExpr} > 0, 0, 1) ASC")
                      ->orderByRaw("IF({$locateExpr} > 0, {$locateExpr}, 9999) ASC")
                      ->orderBy('name');
            }

            // =============================================
            // 5. LOG COMPILED SQL QUERY BEFORE EXECUTION
            // =============================================
            \Log::info('Compiled Location SQL Query', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);

            // =============================================
            // 6. LIMIT & EXECUTE
            // =============================================
            $results = $query->limit(10)->get();

            \Log::info('Database query completed', [
                'results_count' => $results->count(),
            ]);

            // =============================================
            // 7. FORMAT response
            // =============================================
            $data = $results->map(function ($r) {
                return [
                    'id'        => $r->id,
                    'name'      => $r->name,
                    'address'   => $r->address ?? 'Kota Kendari',
                    'latitude'  => (float) $r->latitude,
                    'longitude' => (float) $r->longitude,
                    'type'      => $r->category,
                ];
            });

            \Log::info('Final formatted response data sent', [
                'first_result' => $data->first()
            ]);

            return response()->json([
                'status'  => true,
                'message' => $data->isEmpty() ? 'Tidak ada lokasi ditemukan' : 'OK',
                'data'    => $data,
            ]);

        } catch (\Throwable $e) {
            \Log::error('Location search error occurred', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'keyword' => $keyword ?? '',
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Error: ' . $e->getMessage(),
                'data'    => [],
            ], 500);
        }
    }
}
