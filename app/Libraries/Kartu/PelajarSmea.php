<?php

namespace App\Libraries\Kartu;

class PelajarSmea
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
    $bg2 = $data['bg2'];

    $ytext = $row * $boxh + 14 + $mt;
    $xdt1 = 31;

    /*
     * Menyesuaikan ukuran nama.
     */
    $fontaw = 12;

    for ($i = 0; $i < 10; $i++) {
      $fontaw -= 0.5;
      $pdf->SetFont('Arial', 'B', $fontaw);
      $lebarnm = $pdf->GetStringWidth($nama);

      if ($lebarnm < 78) {
        break;
      }
    }

    /*
     * Nama.
     */
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Text(12, $ytext, $nama);

    /*
     * NIS, NISN dan program studi.
     */
    $pdf->SetFont('Helvetica', 'B', 7);
    $pdf->Text(12, $ytext + 5.5, 'NIS. ' . $nis . ' NISN ' . $nisn . ', ' . $prodi);

    $pdf->SetFont('Helvetica', '', 7);
    $pdf->Text(12, $ytext + 8.5, 'Tempat Tanggal Lahir ' . $lahir);
    $pdf->Text($xdt1, $ytext + 11.5, 'Orang Tua ' . $ortu);
    $pdf->Text($xdt1, $ytext + 14.5, 'Alamat ' . $alamat1);
    $pdf->Text($xdt1, $ytext + 17.5, $alamat2);
    $pdf->Text($xdt1, $ytext + 20.5, 'Kartu berlaku selama menjadi siswa ' . $sekolah);
    $pdf->Text($xdt1 + 5, $ytext + 24, 'Pacitan, ' . $tgl);
    $pdf->Text($xdt1 + 5, $ytext + 33.5, $ks);

    if (!empty($nip)) {
      $pdf->Text($xdt1 + 5, $ytext + 36, 'NIP. ' . $nip);
    }

    /*
     * Foto.
     */
    if (!empty($foto) && file_exists($foto)) {
      $pdf->Image($foto, $ml + 9, $row * $boxh + 28 + $mt, 18, 24);
    }

    /*
     * Tanda tangan.
     */
    if (!empty($ttd) && file_exists($ttd)) {
      $pdf->Image($ttd, $ml + 24, $row * $boxh + 37.5 + $mt, 0, 15);
    }

    $pdf->SetFont('Helvetica', '', 6);
    $pdf->SetXY($ml + 9, $row * $boxh + 46 + $mt);

    /*
     * Background sisi kanan.
     */
    if (!empty($bg2) && file_exists($bg2)) {
      $pdf->Image($bg2, $boxw + $ml + 4.5, $row * $boxh + 0.5 + $mt, 87, $bgh);
    }

    /*
     * Barcode.
     */
    $style = [
      'border' => false,
      'padding' => 0,
      'fgcolor' => [0, 0, 0],
      'bgcolor' => false,
      'stretch' => true
    ];

    $xnis = explode('/', $nis);

    /*
     * Jika NIS kosong atau tidak
     * memiliki tanda /, tetap aman.
     */
    $kodeNis = $xnis[0] ?? $nis;

    $pdf->StartTransform();
    $pdf->Rotate(-90);
    $pdf->write1DBarcode($kodeNis, 'C128C', -13, $row * $boxh - 57 + $ml, 29.5, 11.5, 0.5, $style, 'N');
    $pdf->StopTransform();

    $pdf->SetXY($ml + 28.5, $row * $boxh + $mt + 50.5);
    $pdf->Cell(0, 0, $kodeNis, 0, 1, 'C');
    $pdf->SetLineWidth(0.1);
  }
}