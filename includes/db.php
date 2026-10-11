<?php
/**
 * Odev Sistemi - JSON Veri Yoneticisi (DB Katmani)
 * Paylasimli hostinglerde veritabani kurulumu gerektirmeden dosya kilitlemeli guvenli JSON depolama.
 */

require_once __DIR__ . '/config.php';

class JsonDB
{
    private static function readJsonFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        $fp = fopen($filePath, 'r');
        if (!$fp) {
            return [];
        }

        flock($fp, LOCK_SH);
        $content = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        if (empty($content)) {
            return [];
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function writeJsonFile(string $filePath, array $data): bool
    {
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fp = fopen($filePath, 'c+');
        if (!$fp) {
            return false;
        }

        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            fwrite($fp, $json);
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }

        fclose($fp);
        return false;
    }

    // --- YAPILANDIRMA (CONFIG) ---

    public static function getConfig(): array
    {
        $file = DATA_DIR . '/config.json';
        $config = self::readJsonFile($file);
        
        // Varsayilanlar
        $defaults = [
            'app_name' => 'Ödev Yükleme Portalı',
            'okul_adi' => 'Ödev Teslim Portalı',
            'admin_username' => 'admin',
            'admin_password_hash' => '',
            'max_file_size_mb' => 50,
            'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', '7z', 'jpg', 'jpeg', 'png', 'txt'],
            'active_grades' => ['10', '11'],
            'allow_text_submission' => true
        ];

        return array_merge($defaults, $config);
    }

    public static function saveConfig(array $newConfig): bool
    {
        $current = self::getConfig();
        $merged = array_merge($current, $newConfig);
        return self::writeJsonFile(DATA_DIR . '/config.json', $merged);
    }

    // --- OGRENCILER ---

    public static function getStudents(bool $onlyActive = false): array
    {
        $file = DATA_DIR . '/ogrenciler.json';
        $students = self::readJsonFile($file);

        if ($onlyActive) {
            return array_values(array_filter($students, function ($s) {
                if (isset($s['aktif']) && $s['aktif'] === false) {
                    return false;
                }
                // Ogrencinin bagli oldugu sinif aktif mi?
                return self::isClassActive($s['sinif']);
            }));
        }

        return $students;
    }

    // --- SINIF YONETIMI ---

    public static function getAllClasses(bool $onlyActive = false): array
    {
        $file = DATA_DIR . '/siniflar.json';
        $classes = self::readJsonFile($file);

        if (empty($classes)) {
            // Eger siniflar.json yoksa ogrencilerden turet
            $students = self::getStudents(false);
            $found = [];
            foreach ($students as $s) {
                $c = trim($s['sinif']);
                if (!empty($c) && !isset($found[$c])) {
                    $found[$c] = [
                        'id' => 'sinif_' . turkish_slug($c),
                        'ad' => $c,
                        'program' => $s['program'] ?? '',
                        'aktif' => isset($s['aktif']) ? (bool)$s['aktif'] : true
                    ];
                }
            }
            $classes = array_values($found);
            self::writeJsonFile($file, $classes);
        }

        if ($onlyActive) {
            $classes = array_values(array_filter($classes, function ($c) {
                return !isset($c['aktif']) || $c['aktif'] === true;
            }));
        }

        usort($classes, function ($a, $b) {
            return strnatcasecmp($a['ad'], $b['ad']);
        });

        return $classes;
    }

    public static function getClasses(bool $onlyActive = true): array
    {
        $all = self::getAllClasses($onlyActive);
        $names = [];
        foreach ($all as $c) {
            $names[] = $c['ad'];
        }
        return $names;
    }

    /**
     * Sinif Ekle veya Duzenle
     * Eger sinif adi degistiyse ogrenciler, yukleme klasoru ve loglar otomatik guncellenir!
     */
    public static function saveClass(array $data, ?string $oldClassName = null): bool
    {
        $classes = self::getAllClasses(false);
        $newAd = trim($data['ad']);
        $program = trim($data['program'] ?? '');
        $aktif = isset($data['aktif']) ? (bool)$data['aktif'] : true;

        if (empty($newAd)) {
            return false;
        }

        $oldAd = !empty($oldClassName) ? trim($oldClassName) : null;
        $isRenaming = ($oldAd !== null && $oldAd !== '' && $oldAd !== $newAd);

        $exists = false;
        foreach ($classes as &$c) {
            if (($oldAd !== null && $c['ad'] === $oldAd) || $c['ad'] === $newAd) {
                $c['ad'] = $newAd;
                $c['program'] = $program;
                $c['aktif'] = $aktif;
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $classes[] = [
                'id' => 'sinif_' . turkish_slug($newAd) . '_' . substr(uniqid(), -4),
                'ad' => $newAd,
                'program' => $program,
                'aktif' => $aktif
            ];
        }

        self::writeJsonFile(DATA_DIR . '/siniflar.json', $classes);

        // Sinif klasorunu olustur veya yeniden adlandir
        $newFolderName = sanitize_folder_name($newAd);
        $newFolderPath = CLASSES_UPLOAD_DIR . '/' . $newFolderName;

        if ($isRenaming) {
            $oldFolderName = sanitize_folder_name($oldAd);
            $oldFolderPath = CLASSES_UPLOAD_DIR . '/' . $oldFolderName;

            if (is_dir($oldFolderPath)) {
                @rename($oldFolderPath, $newFolderPath);
            }

            // 1. Ogrencileri Guncelle
            $students = self::getStudents(false);
            $studentsUpdated = false;
            foreach ($students as &$s) {
                if (trim($s['sinif']) === $oldAd) {
                    $s['sinif'] = $newAd;
                    $s['id'] = $newAd . '-' . $s['no'];
                    $studentsUpdated = true;
                }
            }
            if ($studentsUpdated) {
                self::writeJsonFile(DATA_DIR . '/ogrenciler.json', $students);
            }

            // 2. Yukleme Loglarini Guncelle
            $uploads = self::readJsonFile(DATA_DIR . '/yuklemeler.json');
            $uploadsUpdated = false;
            foreach ($uploads as &$u) {
                if (trim($u['sinif']) === $oldAd) {
                    $u['sinif'] = $newAd;
                    $u['dosya_yolu'] = str_replace(
                        'uploads/siniflar/' . $oldFolderName . '/',
                        'uploads/siniflar/' . $newFolderName . '/',
                        $u['dosya_yolu']
                    );
                    $uploadsUpdated = true;
                }
            }
            if ($uploadsUpdated) {
                self::writeJsonFile(DATA_DIR . '/yuklemeler.json', $uploads);
            }
        } else {
            if (!is_dir($newFolderPath)) {
                mkdir($newFolderPath, 0755, true);
            }
        }

        return true;
    }

    public static function deleteClass(string $className): bool
    {
        $classes = self::getAllClasses(false);
        $className = trim($className);

        $filtered = array_values(array_filter($classes, function ($c) use ($className) {
            return trim($c['ad']) !== $className;
        }));

        return self::writeJsonFile(DATA_DIR . '/siniflar.json', $filtered);
    }

    public static function toggleClassActive(string $className, bool $active): bool
    {
        $classes = self::getAllClasses(false);
        $className = trim($className);

        $found = false;
        foreach ($classes as &$c) {
            if (trim($c['ad']) === $className) {
                $c['aktif'] = $active;
                $found = true;
                break;
            }
        }

        if (!$found) return false;

        self::writeJsonFile(DATA_DIR . '/siniflar.json', $classes);

        // Siniftaki ogrencilerin aktiflik durumunu da senkronize et
        $students = self::getStudents(false);
        $studentsUpdated = false;
        foreach ($students as &$s) {
            if (trim($s['sinif']) === $className) {
                $s['aktif'] = $active;
                $studentsUpdated = true;
            }
        }
        if ($studentsUpdated) {
            self::writeJsonFile(DATA_DIR . '/ogrenciler.json', $students);
        }

        return true;
    }

    public static function getStudentsByClass(string $className): array
    {
        $students = self::getStudents(false);
        $filtered = array_filter($students, function ($s) use ($className) {
            return trim($s['sinif']) === trim($className);
        });

        // Ogrenci no veya ada gore sirala
        usort($filtered, function ($a, $b) {
            $noA = (int)$a['no'];
            $noB = (int)$b['no'];
            if ($noA === $noB) {
                return strcmp($a['ad_soyad'], $b['ad_soyad']);
            }
            return $noA <=> $noB;
        });

        return array_values($filtered);
    }

    public static function isClassActive(string $className): bool
    {
        $classes = self::getAllClasses(false);
        $className = trim($className);
        foreach ($classes as $c) {
            if (trim($c['ad']) === $className) {
                return !isset($c['aktif']) || $c['aktif'] === true;
            }
        }
        return false;
    }

    public static function findActiveStudent(string $no, ?string $sinif = null): ?array
    {
        $no = trim((string)$no);
        $students = self::getStudents(false);

        foreach ($students as $s) {
            if (trim((string)$s['no']) === $no) {
                if (!empty($sinif) && trim($s['sinif']) !== trim($sinif)) {
                    continue;
                }
                // Eger ogrencinin sinifi pasif ise KESINLIKLE bulunamaz say!
                if (!self::isClassActive($s['sinif'])) {
                    continue;
                }
                return $s;
            }
        }
        return null;
    }

    public static function getStudent(string $sinif, string $no, bool $requireActive = false): ?array
    {
        if ($requireActive && !self::isClassActive($sinif)) {
            return null; // Pasif sinif ogrencisi teslim yapamaz
        }

        $students = self::getStudents(false);
        foreach ($students as $s) {
            if (trim($s['sinif']) === trim($sinif) && trim((string)$s['no']) === trim((string)$no)) {
                return $s;
            }
        }
        return null;
    }

    public static function saveStudent(array $data): bool
    {
        $students = self::getStudents(false);
        $sinif = trim($data['sinif']);
        $no = trim((string)$data['no']);
        $ad = trim($data['ad']);
        $soyad = trim($data['soyad']);
        $adSoyad = trim($ad . ' ' . $soyad);
        $id = $sinif . '-' . $no;

        $updated = false;
        foreach ($students as &$s) {
            if ($s['id'] === $id || ($s['sinif'] === $sinif && (string)$s['no'] === $no)) {
                $s['no'] = $no;
                $s['ad'] = $ad;
                $s['soyad'] = $soyad;
                $s['ad_soyad'] = $adSoyad;
                $s['sinif'] = $sinif;
                $s['program'] = $data['program'] ?? ($s['program'] ?? '');
                $s['aktif'] = isset($data['aktif']) ? (bool)$data['aktif'] : true;
                $updated = true;
                break;
            }
        }

        if (!$updated) {
            $students[] = [
                'id' => $id,
                'no' => $no,
                'ad' => $ad,
                'soyad' => $soyad,
                'ad_soyad' => $adSoyad,
                'sinif' => $sinif,
                'program' => $data['program'] ?? '',
                'aktif' => true
            ];
        }

        return self::writeJsonFile(DATA_DIR . '/ogrenciler.json', $students);
    }

    public static function deleteStudent(string $sinif, string $no): bool
    {
        $students = self::getStudents(false);
        $newStudents = array_values(array_filter($students, function ($s) use ($sinif, $no) {
            return !(trim($s['sinif']) === trim($sinif) && trim((string)$s['no']) === trim((string)$no));
        }));

        return self::writeJsonFile(DATA_DIR . '/ogrenciler.json', $newStudents);
    }

    // --- YUKLEMELER (UPLOADS & HAREKETLER) ---

    public static function getUploads(): array
    {
        $file = DATA_DIR . '/yuklemeler.json';
        $uploads = self::readJsonFile($file);

        // En son yuklenen en ustte
        usort($uploads, function ($a, $b) {
            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });

        return $uploads;
    }

    public static function logUpload(array $uploadData): bool
    {
        $uploads = self::readJsonFile(DATA_DIR . '/yuklemeler.json');

        // Ayni ogrencinin ayni sinifindaki eski kaydi varsa durumunu guncelle veya koru
        $sinif = $uploadData['sinif'];
        $no = $uploadData['no'];

        // Eski kayitlari tara: eger ayni ogrenci ayni isimli dosyayi yeniden yukluyorsa guncelle
        $newLog = [
            'id' => uniqid('up_'),
            'timestamp' => time(),
            'tarih_saat' => date('d.m.Y H:i:s'),
            'sinif' => $sinif,
            'no' => $no,
            'ad_soyad' => $uploadData['ad_soyad'],
            'dosya_adi' => $uploadData['dosya_adi'],
            'dosya_yolu' => $uploadData['dosya_yolu'],
            'dosya_boyutu' => $uploadData['dosya_boyutu'] ?? 0,
            'dosya_boyutu_fmt' => format_bytes($uploadData['dosya_boyutu'] ?? 0),
            'tur' => $uploadData['tur'] ?? 'dosya', // 'dosya' veya 'metin'
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ];

        // Listeye ekle (basa)
        array_unshift($uploads, $newLog);

        return self::writeJsonFile(DATA_DIR . '/yuklemeler.json', $uploads);
    }

    public static function deleteUpload(string $uploadId): bool
    {
        $uploads = self::readJsonFile(DATA_DIR . '/yuklemeler.json');
        $target = null;
        $filtered = [];

        foreach ($uploads as $up) {
            if ($up['id'] === $uploadId) {
                $target = $up;
            } else {
                $filtered[] = $up;
            }
        }

        if ($target && !empty($target['dosya_yolu'])) {
            $absPath = APP_ROOT . '/' . ltrim($target['dosya_yolu'], '/');
            if (file_exists($absPath)) {
                @unlink($absPath);
            }
        }

        return self::writeJsonFile(DATA_DIR . '/yuklemeler.json', $filtered);
    }

    /**
     * Sistemi Sifirla: Tum yuklenen dosyalari ve hareket loglarini siler
     */
    public static function resetAllUploads(): array
    {
        $uploadsDir = CLASSES_UPLOAD_DIR;
        $deletedCount = 0;

        if (is_dir($uploadsDir)) {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($uploadsDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($it as $file) {
                if ($file->isFile() && $file->getFilename() !== '.gitkeep') {
                    @unlink($file->getRealPath());
                    $deletedCount++;
                }
            }
        }

        // Loglari temizle
        self::writeJsonFile(DATA_DIR . '/yuklemeler.json', []);

        return ['success' => true, 'deleted_files' => $deletedCount];
    }

    /**
     * Istatistikler
     */
    public static function getStats(): array
    {
        $students = self::getStudents(true);
        $classes = self::getClasses(true);
        $uploads = self::getUploads();

        $totalSize = 0;
        foreach ($uploads as $u) {
            $totalSize += ($u['dosya_boyutu'] ?? 0);
        }

        // Bugunku yuklemeler
        $todayStart = strtotime('today midnight');
        $todayCount = 0;
        foreach ($uploads as $u) {
            if (($u['timestamp'] ?? 0) >= $todayStart) {
                $todayCount++;
            }
        }

        return [
            'total_students' => count($students),
            'total_classes' => count($classes),
            'total_uploads' => count($uploads),
            'today_uploads' => $todayCount,
            'total_storage' => format_bytes($totalSize)
        ];
    }
}
