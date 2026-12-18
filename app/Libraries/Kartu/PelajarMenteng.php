<?php

namespace App\Libraries\Kartu;

class PelajarMenteng
{
  protected $pdf;

  public function __construct($pdf)
  {
    $this->pdf = $pdf;
  }

  public function render($data)
  {
    $pdf = $this->pdf;

    $ml = $data['ml'];
    $mt = $data['mt'];
    $row = $data['row'];
    $boxh = $data['boxh'];
    $boxw = $data['boxw'];
    $bgw = $data['bgw'];
    $bgh = $data['bgh'];
    $nisn = $data['nisn'];
    $nama = $data['nama'];
    $nis = $data['nis'];
    $prodi = $data['prodi'];
    $lahir = $data['lahir'];
    $ortu = $data['ortu'];
    $alamat1 = $data['alamat1'];
    $alamat2 = $data['alamat2'];
    $sekolah = $data['sekolah'];
    $ks = $data['ks'];
    $nip = $data['nip'];
    $foto = $data['foto'];
    $ttd = $data['ttd'];
    $tgl = $data['tgl'];
    $nick = $data['nick'];
    $bg2 = $data['bg2'];

    $qrsty = [
      'border' => 2,
      'padding' => '2',
      'fgcolor' => [29, 32, 136],
      'bgcolor' => [255, 255, 255],
      'module_width' => 1,
      'module_height' => 1
    ];

    $ytext = $row * $boxh + 14 + $mt;
    $xdt1 = 31;

    /*
     * Menyesuaikan ukuran nama.
     */
    $fontaw = 14;

    for ($i = 0; $i < 10; $i++) {
      $fontaw -= 0.5;
      $pdf->SetFont('Ubuntu', 'B', $fontaw);
      $lebarnm = $pdf->GetStringWidth($nama);

      if ($lebarnm < 78) {
        break;
      }
    }

    /*
     * Nama.
     */
    $pdf->SetTextColor(29, 32, 136);
    $pdf->Text(12, $ytext, $nama);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('ubuntulight', '', 7);
    $pdf->Text(12, $ytext + 5.5, 'NIS. ' . $nis . ', ' . $prodi);
    $pdf->Text($xdt1, $ytext + 9, $lahir);
    $pdf->Text($xdt1, $ytext + 12, 'Ortu ' . $ortu);
    $pdf->Text($xdt1, $ytext + 15, $alamat1);
    $pdf->Text($xdt1, $ytext + 18, $alamat2);
    $pdf->Text($xdt1, $ytext + 21.5, 'Kepala ' . $sekolah);

    /*
     * Kepala sekolah.
     */
    $pdf->SetFont('Ubuntu', 'B', 7.5);
    $pdf->Text($xdt1, $ytext + 31.5, $ks);

    if (!empty($nip)) {
      $pdf->SetFont('ubuntulight', '', 6.5);
      $pdf->Text($xdt1, $ytext + 34, 'NIP. ' . $nip);
    }

    /*
     * Foto.
     */
    if (!empty($foto) && file_exists($foto)) {
      $pdf->Image($foto, $ml + 9, $row * $boxh + 24 + $mt, 18, 24);
    }

    /*
     * Tanda tangan.
     */
    if (!empty($ttd) && file_exists($ttd)) {
      $pdf->Image($ttd, $ml + 23, $row * $boxh + 36.5 + $mt, 0, 12);
    }

    $pdf->SetFont('ubuntulight', '', 6);
    $pdf->SetXY($ml + 9, $row * $boxh + 46 + $mt);
    $pdf->SetFillColor(255, 240, 0);
    $pdf->Rect($ml + 11, $row * $boxh + 47.5 + $mt, 14, 2, 'F');
    $pdf->Cell(18, 5, $tgl, 0, 0, 'C');

    /*
     * Keterangan berlaku.
     */
    $pdf->SetFont('Ubuntu', 'I', 6);
    $pdf->Text($ml + 8, $ytext + 36.5, 'Berlaku selama menjadi siswa di ' . $sekolah);

    /*
     * QR Code.
     */
    $pdf->write2DBarcode($nisn, 'QRCODE,H', $boxw - 20, $row * $boxh + 34.5 + $mt, 15, 15, $qrsty, 'N');

    /*
     * NISN.
     */
    $pdf->SetXY(76, $row * $boxh + 49 + $mt);
    $pdf->SetFont('Ubuntu', 'B', 8);
    $pdf->Cell(15, 5, $nisn, 0, 0, 'C');

    /*
     * Sisi kanan kartu.
     */
    $pdf->SetTextColor(29, 32, 136);
    $pdf->StartTransform();
    $pdf->Rotate(-90);

    /*
     * Background sisi kanan.
     */
    if (!empty($bg2) && file_exists($bg2)) {
      $pdf->Image($bg2, $ml + 38.5, $row * $boxh - 51.25 + $mt, $bgh);
    }

    $pdf->SetLineWidth(0.8);
    $pdf->SetDrawColor(29, 32, 136);

    /*
     * Foto sisi kanan.
     */
    if (!empty($foto) && file_exists($foto)) {
      $pdf->Image($foto, 57, $row * $boxh - 26.25 + $mt, 26, 0, '', '', '', false, 300, '', false, false, 1, false, false, false);
    }

    $pdf->SetDrawColor(0);
    $pdf->SetFont('Ubuntu', 'B', 13);
    $pdf->SetXY(44.5, $row * $boxh + 14 + $mt);
    $pdf->Cell($bgh - 4, 5, strtoupper($nick), 0, 1, 'C');

    $pdf->SetFont('Ubuntu', 'B', 11);
    $pdf->SetXY(44.5, $row * $boxh + 22 + $mt);
    $pdf->Cell($bgh - 4, 5, $nisn, 0, 1, 'C');

    $pdf->StopTransform();
    $pdf->SetLineWidth(0.1);
  }
}