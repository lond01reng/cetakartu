<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use TCPDF;
use App\Models\AnggotaModel;
use App\Models\NotaModel;
use App\Libraries\Kartu\KartuData;
use App\Libraries\Kartu\KartuRenderer;

class Cetakkelas extends BaseController
{
  private $pdf;
  private $angg;
  private $nota;
  private $kartuData;
  private $kartuRenderer;

  public function __construct()
  {
    $this->angg = new AnggotaModel();
    $this->nota = new NotaModel();
    $this->pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, [200, 300]);
    $this->kartuData = new KartuData($this->angg, $this->nota);
    $this->kartuRenderer = new KartuRenderer($this->pdf);
  }

  public function generatePdf($nota = null, $jurs = null, $kls = null)
  {
    $data = $this->kartuData->getKelas($nota, $jurs, $kls);
    $nt = $this->nota->getNota1($nota);

    if (empty($nt) || empty($data)) {
      return redirect()->to(base_url('/'));
    }

    $sekolah = $nt->sch_nama;
    $pdf = $this->preparePdf();
    $boxw = 96;
    $boxh = 56;
    $bgw = 87;
    $bgh = 55;
    $ml = 4;
    $mt = 8;

    foreach ($data as $key => $dt) {
      $row = $key % 5;

      if ($row == 0) {
        if ($key > 0) {
          $pdf->AddPage();
        }

        $this->drawTopLine($pdf, $ml, $mt, $boxw);
      }

      $dt['row'] = $row;
      $dt['ml'] = $ml;
      $dt['mt'] = $mt;
      $dt['boxw'] = $boxw;
      $dt['boxh'] = $boxh;
      $dt['bgw'] = $bgw;
      $dt['bgh'] = $bgh;

      $this->drawLeftCard($pdf, $dt);
      $this->kartuRenderer->render($dt['template'], $dt);
      $this->drawRightCard($pdf, $ml, $mt, $boxw, $boxh, $row);
    }

    $this->response->setContentType('application/pdf');

    return $pdf->Output(
      'CetaKartu_' . $nota . '_' . $sekolah . '_' . $jurs . $kls . '.pdf',
      'I'
    );
  }

  public function pribadiPdf($nota = null, $nisn = null, $ctk = null)
  {
    if (empty(session()->get('name')) && $ctk != 2) {
      return redirect()->to(base_url('/'));
    }

    $dt = $this->kartuData->getSiswa($nota, $nisn);

    if (empty($dt)) {
      return redirect()->to(base_url('/'));
    }

    $pdf = $this->createPdfSiswa($dt, $ctk);

    $tipe = $ctk == 1 ? 'Cetak_' : '';

    $this->response->setContentType('application/pdf');

    return $pdf->Output(
      $tipe . $dt['nama'] . '_' . $dt['sekolah'] . '.pdf',
      'I'
    );
  }

  public function cetakSemuaZip($nota = null)
  {
    set_time_limit(600);
    if (empty(session()->get('name'))) {
      return redirect()->to(base_url('/'));
    }

    if (empty($nota)) {
      return redirect()->to(base_url('/'));
    }

    $nt = $this->nota->getNota1($nota);

    if (empty($nt)) {
      return redirect()->to(base_url('/'));
    }

    $data = $this->kartuData->getSemuaByNota($nota);

    if (empty($data)) {
      return redirect()->to(base_url('/'));
    }

    if (!class_exists('ZipArchive')) {
      return $this->response
        ->setStatusCode(500)
        ->setBody('Ekstensi PHP ZipArchive belum tersedia.');
    }

    $zipPath = tempnam(sys_get_temp_dir(), 'kartu_');
    $zip = new \ZipArchive();

    if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
      @unlink($zipPath);

      return $this->response
        ->setStatusCode(500)
        ->setBody('Tidak dapat membuat file ZIP sementara.');
    }

    $boxw = 96;
    $boxh = 56;
    $bgw = 87;
    $bgh = 55;
    $ml = 4;
    $mt = 10;

    foreach ($data as $dt) {
      $dt['row'] = 0;
      $dt['ml'] = $ml;
      $dt['mt'] = $mt;
      $dt['boxw'] = $boxw;
      $dt['boxh'] = $boxh;
      $dt['bgw'] = $bgw;
      $dt['bgh'] = $bgh;

      $pdf = $this->createPdfSiswa($dt, 2);
      $pdfContent = $pdf->Output('', 'S');
      $namaFile = $this->namaFileSiswa($dt);

      $zip->addFromString($namaFile, $pdfContent);

      unset($pdfContent);
      unset($pdf);
    }

    $zip->close();

    $namaZip = 'CetakKartu_' . $nota . '_' . $nt->sch_nama . '.zip';
    $namaZip = $this->sanitizeFileName($namaZip);

    register_shutdown_function(function () use ($zipPath) {
      if (file_exists($zipPath)) {
        @unlink($zipPath);
      }
    });

    return $this->response
      ->download($zipPath, null)
      ->setFileName($namaZip);
  }

  protected function createPdfSiswa($dt, $ctk = 1)
  {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, [200, 300]);

    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('kang_didikw|k-dir');
    $pdf->SetTitle('cetaKartu');
    $pdf->SetSubject('cetaKartu');
    $pdf->SetKeywords('SMKNNgadirojo');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(4, 4, 4);
    $pdf->SetAutoPageBreak(false, 0);
    $pdf->SetLineWidth(0.1);
    $pdf->AddPage();

    if ($ctk == 1) {
      $this->drawLeftCard($pdf, $dt);

      $this->kartuRenderer->render(
        $dt['template'],
        $dt
      );

      $this->drawRightCard(
        $pdf,
        $dt['ml'],
        $dt['mt'],
        $dt['boxw'],
        $dt['boxh'],
        $dt['row']
      );
    } else {
      $this->drawLeftBackground($pdf, $dt);

      $this->kartuRenderer->render(
        $dt['template'],
        $dt
      );

      $this->drawPlong(
        $pdf,
        $dt,
        $dt['ml'],
        $dt['mt'],
        $dt['boxw'],
        $dt['bgw'],
        $dt['bgh']
      );

      $this->drawCutMarks(
        $pdf,
        $dt['ml'],
        $dt['mt'],
        $dt['boxw'],
        $dt['boxh']
      );
    }

    return $pdf;
  }

  protected function preparePdf()
  {
    $pdf = $this->pdf;

    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('kang_didikw|k-dir');
    $pdf->SetTitle('cetaKartu');
    $pdf->SetSubject('cetaKartu');
    $pdf->SetKeywords('SMKNNgadirojo');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(4, 4, 4);
    $pdf->SetAutoPageBreak(false, 0);
    $pdf->SetLineWidth(0.1);
    $pdf->AddPage();

    return $pdf;
  }

  protected function drawTopLine($pdf, $ml, $mt, $boxw)
  {
    $pdf->Rect($ml, $mt - 5, $boxw * 2, 5, 'D');
  }

  protected function drawLeftCard($pdf, $dt)
  {
    $x = $dt['ml'];
    $y = $dt['row'] * $dt['boxh'] + $dt['mt'];

    $pdf->Rect($x, $y, $dt['boxw'], $dt['boxh'], 'D');

    $this->drawLeftBackground($pdf, $dt);
  }

  protected function drawLeftBackground($pdf, $dt)
  {
    $x = $dt['ml'];
    $y = $dt['row'] * $dt['boxh'] + $dt['mt'];

    if (!empty($dt['bg1']) && file_exists($dt['bg1'])) {
      $pdf->Image(
        $dt['bg1'],
        $x + 4.5,
        $y + 0.5,
        $dt['bgw'],
        $dt['bgh']
      );
    }
  }

  protected function drawRightCard($pdf, $ml, $mt, $boxw, $boxh, $row)
  {
    $pdf->Rect(
      $ml + $boxw,
      $row * $boxh + $mt,
      $boxw,
      $boxh,
      'D'
    );
  }

  protected function drawPlong($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh)
  {
    if (empty($dt['plong']) || !file_exists($dt['plong'])) {
      return;
    }

    $pdf->Image(
      $dt['plong'],
      $ml + 4.3,
      $mt + 0.5,
      $bgw + 0.2,
      $bgh,
      'PNG'
    );

    $pdf->Image(
      $dt['plong'],
      $ml + $boxw + 4.3,
      $mt + 0.5,
      $bgw + 0.2,
      $bgh,
      'PNG'
    );
  }

  protected function drawCutMarks($pdf, $ml, $mt, $boxw, $boxh)
  {
    $pdf->SetLineWidth(0.2);

    $centerX = $ml + $boxw;

    $pdf->Line($centerX, $mt, $centerX, $mt + 5);
    $pdf->Line($centerX, $mt + $boxh - 5, $centerX, $mt + $boxh);

    $pdf->SetLineWidth(0.1);
  }

  protected function namaFileSiswa($dt)
  {
    $nama = trim($dt['nama'] ?? 'Siswa');
    $nisn = trim($dt['nisn'] ?? '');

    $nama = $this->sanitizeFileName($nama);
    $nisn = $this->sanitizeFileName($nisn);

    return $nama . '_' . $nisn . '.pdf';
  }

  protected function sanitizeFileName($nama)
  {
    $nama = preg_replace('/[\\\\\/:*?"<>|]+/', '_', $nama);
    $nama = preg_replace('/\s+/', '_', $nama);

    return trim($nama, '._');
  }
}