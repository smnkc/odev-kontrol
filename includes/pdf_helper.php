<?php
/**
 * Odev Sistemi - PDF Donusturucu Yardimcisi
 * Metin olarak girilen odevleri Turkce karakter destekli resmi PDF formatina donusturur.
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once __DIR__ . '/tfpdf/tfpdf.php';

class HomeworkPDF extends tFPDF
{
    private $studentInfo = [];
    private $schoolName = 'Ödev Teslim Portalı';

    public function setStudentInfo($info, $school = '')
    {
        $this->studentInfo = $info;
        if (!empty($school)) {
            $this->schoolName = $school;
        }
    }

    // Sayfa Ust Bilgisi (Header)
    public function Header()
    {
        // Yazi tipi: DejaVuSans Bold
        $this->SetFont('DejaVu', 'B', 12);
        $this->SetTextColor(30, 41, 59); // Slate-800

        // Okul Basligi
        $this->Cell(0, 7, $this->schoolName, 0, 1, 'C');
        
        $this->SetFont('DejaVu', '', 10);
        $this->SetTextColor(100, 116, 139); // Slate-500
        $this->Cell(0, 5, 'DİJİTAL ÖDEV TESLİM RAPORU', 0, 1, 'C');
        $this->Ln(3);

        // Ayirici cizgi
        $this->SetDrawColor(203, 213, 225); // Slate-300
        $this->SetLineWidth(0.4);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(4);

        // Ilk sayfada ogrenci bilgi karti ciz
        if ($this->PageNo() == 1 && !empty($this->studentInfo)) {
            $this->SetFillColor(248, 250, 252); // Slate-50
            $this->SetDrawColor(226, 232, 240); // Slate-200
            $this->RoundedRect(15, $this->GetY(), 180, 22, 2, 'DF');

            $boxY = $this->GetY() + 2;

            // Sol sutun: Ogrenci Bilgileri
            $this->SetXY(20, $boxY);
            $this->SetFont('DejaVu', 'B', 9);
            $this->SetTextColor(71, 85, 105);
            $this->Cell(25, 5, 'Öğrenci No:', 0, 0);
            $this->SetFont('DejaVu', '', 9);
            $this->SetTextColor(15, 23, 42);
            $this->Cell(45, 5, $this->studentInfo['no'] ?? '-', 0, 0);

            // Sag sutun: Sinif & Tarih
            $this->SetFont('DejaVu', 'B', 9);
            $this->SetTextColor(71, 85, 105);
            $this->Cell(25, 5, 'Sınıf:', 0, 0);
            $this->SetFont('DejaVu', '', 9);
            $this->SetTextColor(15, 23, 42);
            $this->Cell(0, 5, $this->studentInfo['sinif'] ?? '-', 0, 1);

            $this->SetXY(20, $boxY + 7);
            $this->SetFont('DejaVu', 'B', 9);
            $this->SetTextColor(71, 85, 105);
            $this->Cell(25, 5, 'Adı Soyadı:', 0, 0);
            $this->SetFont('DejaVu', '', 9);
            $this->SetTextColor(15, 23, 42);
            $this->Cell(45, 5, $this->studentInfo['ad_soyad'] ?? '-', 0, 0);

            $this->SetFont('DejaVu', 'B', 9);
            $this->SetTextColor(71, 85, 105);
            $this->Cell(25, 5, 'Teslim Tarihi:', 0, 0);
            $this->SetFont('DejaVu', '', 9);
            $this->SetTextColor(15, 23, 42);
            $tarih = date('d.m.Y H:i');
            $this->Cell(0, 5, $tarih, 0, 1);

            $this->SetY($boxY + 20);
        }
    }

    // Sayfa Alt Bilgisi (Footer)
    public function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('DejaVu', '', 8);
        $this->SetTextColor(148, 163, 184); // Slate-400
        
        // Sol alt
        $this->Cell(100, 10, 'Bu ödev sisteme metin olarak girilmiş ve PDF formatına dönüştürülmüştür.', 0, 0, 'L');
        
        // Sag alt sayfa no
        $this->Cell(0, 10, 'Sayfa ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
    }

    // Koseleri yuvarlatilmis dikdortgen cizme fonksiyonu
    public function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        if($style=='F')
            $op='f';
        elseif($style=='FD' || $style=='DF')
            $op='B';
        else
            $op='S';
        $MyArc = 4/3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m',($x+$r)*$k,($hp-$y)*$k ));
        $xc = $x+$w-$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l', $xc*$k,($hp-$y)*$k ));

        $this->_Arc($xc + $r*$MyArc, $yc - $r, $xc + $r, $yc - $r*$MyArc, $xc + $r, $yc);
        $xc = $x+$w-$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',($x+$w)*$k,($hp-$yc)*$k));
        $this->_Arc($xc + $r, $yc + $r*$MyArc, $xc + $r*$MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x+$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',$xc*$k,($hp-($y+$h))*$k));
        $this->_Arc($xc - $r*$MyArc, $yc + $r, $xc - $r, $yc + $r*$MyArc, $xc - $r, $yc);
        $xc = $x+$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-$yc)*$k ));
        $this->_Arc($xc - $r, $yc - $r*$MyArc, $xc - $r*$MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    private function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1*$this->k, ($h-$y1)*$this->k,
            $x2*$this->k, ($h-$y2)*$this->k, $x3*$this->k, ($h-$y3)*$this->k));
    }
}

/**
 * Verilen metni PDF formatina donusturup belirtilen dosya yoluna kaydeder.
 *
 * @param array $student ['no' => '...', 'ad_soyad' => '...', 'sinif' => '...']
 * @param string $text Metin icerigi
 * @param string $outputPath Hedef dosya yolu (.pdf)
 * @param string $schoolName Okul basligi
 * @return bool Basarili ise true
 */
function create_homework_pdf(array $student, string $text, string $outputPath, string $schoolName = 'Ödev Teslim Portalı'): bool
{
    try {
        $pdf = new HomeworkPDF();
        $pdf->AliasNbPages();
        $pdf->setStudentInfo($student, $schoolName);

        // UTF-8 Font Ekle
        $fontDir = __DIR__ . '/tfpdf/font/unifont/';
        $pdf->AddFont('DejaVu', '', 'DejaVuSans.ttf', true);
        $pdf->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.ttf', true);

        // Sayfa Kenar Bosluklari: Sol 15, Ust 15, Sag 15
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 20);

        $pdf->AddPage();

        // Odev Basligi / Icerik Alani
        $pdf->SetFont('DejaVu', 'B', 11);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(0, 8, 'ÖĞRENCİ ÖDEV METNİ', 0, 1, 'L');
        $pdf->Ln(2);

        // Ana Metin
        $pdf->SetFont('DejaVu', '', 10.5);
        $pdf->SetTextColor(15, 23, 42);

        // Satir sonlarini duzenle
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $paragraphs = explode("\n", $text);

        foreach ($paragraphs as $para) {
            $trimmed = trim($para);
            if ($trimmed === '') {
                $pdf->Ln(4);
            } else {
                // Turkce karakterleri koruyarak MultiCell ile ciz
                $pdf->MultiCell(180, 6.5, $para, 0, 'L');
            }
        }

        // Hedef klasorun varligini kontrol et
        $targetDir = dirname($outputPath);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $pdf->Output($outputPath, 'F');
        return file_exists($outputPath);
    } catch (\Throwable $e) {
        error_log('PDF Olusturma Hatasi: ' . $e->getMessage());
        return false;
    }
}
