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
    $nt = $this->nota->getNota1($nota);
    if (empty($nt)) {
      return redirect()->to(base_url('/'));
    }

    $data = $this->kartuData->getKelas($nota, $jurs, $kls);
    if (empty($data)) {
      return redirect()->to(base_url('/'));
    }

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

    $pdf->Output(
      'CetaKartu_' . $nota . '_' . $nt->sch_nama . '_' . $jurs . $kls . '.pdf',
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

    $pdf = $this->preparePdf();
    $boxw = 96;
    $boxh = 56;
    $bgw = 87;
    $bgh = 55;
    $ml = 4;
    $mt = $ctk == 1 ? 4 : 10;
    $row = 0;

    $dt['row'] = $row;
    $dt['ml'] = $ml;
    $dt['mt'] = $mt;
    $dt['boxw'] = $boxw;
    $dt['boxh'] = $boxh;
    $dt['bgw'] = $bgw;
    $dt['bgh'] = $bgh;

    
    

    if ($ctk == 1) {
      $this->drawLeftCard($pdf, $dt);
      $this->kartuRenderer->render($dt['template'], $dt);
      $this->drawRightCard($pdf, $ml, $mt, $boxw, $boxh, $row);
    } else {
      $this->drawLeftBackground($pdf, $dt);
      $this->kartuRenderer->render($dt['template'], $dt);
      $this->drawPlong($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh);
      $this->drawCutMarks($pdf, $ml, $mt, $boxw, $boxh);
    }

    $tipe = $ctk == 1 ? 'Cetak_' : '';

    $this->response->setContentType('application/pdf');

    $pdf->Output(
      $tipe . $dt['nama'] . '_' . $dt['sekolah'] . '.pdf',
      'I'
    );
  }

  // public function cetakSemuaZip($nota = null)
  // {
  //   set_time_limit(600);

  //   if (empty(session()->get('name'))) {
  //     return redirect()->to(base_url('/'));
  //   }

  //   $nt = $this->nota->getNota1($nota);
  //   if (empty($nt)) {
  //     return redirect()->to(base_url('/'));
  //   }

  //   $data = $this->kartuData->getSemua($nota);
  //   if (empty($data)) {
  //     return redirect()->to(base_url('/'));
  //   }

  //   $zip = new \ZipArchive();

  //   $namaZip = 'Kartu_' . $nota . '.zip';
  //   $fileZip = WRITEPATH . 'temp/' . $namaZip;

  //   if (!is_dir(WRITEPATH . 'temp')) {
  //     mkdir(WRITEPATH . 'temp', 0755, true);
  //   }

  //   if (file_exists($fileZip)) {
  //     unlink($fileZip);
  //   }

  //   if ($zip->open($fileZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
  //     throw new \RuntimeException('ZIP tidak dapat dibuat.');
  //   }

  //   $boxw = 96;
  //   $boxh = 56;
  //   $bgw = 87;
  //   $bgh = 55;
  //   $ml = 4;
  //   $mt = 10;

  //   foreach ($data as $dt) {
  //     $pdf = $this->createIndividualPdf($dt, $boxw, $boxh, $bgw, $bgh, $ml, $mt);

  //     $namaFile = $this->safeFileName($dt['nama'] . '_' . $dt['nisn']) . '.pdf';

  //     $zip->addFromString($namaFile, $pdf);

  //     unset($pdf);
  //   }

  //   $zip->close();

  //   if (!file_exists($fileZip)) {
  //     throw new \RuntimeException('File ZIP gagal dibuat.');
  //   }

  //   $this->response->setContentType('application/zip');
  //   $this->response->setHeader(
  //     'Content-Disposition',
  //     'attachment; filename="' . $namaZip . '"'
  //   );
  //   $this->response->setHeader(
  //     'Content-Length',
  //     filesize($fileZip)
  //   );

  //   $this->response->setBody(file_get_contents($fileZip));

  //   unlink($fileZip);

  //   return $this->response;
  // }
  public function cetakKelasZip($nota = null, $jurs = null, $kls = null)
  {
    set_time_limit(600);

    if (empty(session()->get('name'))) {
      return redirect()->to(base_url('/'));
    }

    $nt = $this->nota->getNota1($nota);
    if (empty($nt)) {
      return redirect()->to(base_url('/'));
    }

    $data = $this->kartuData->getKelas($nota, $jurs, $kls);
    if (empty($data)) {
      return redirect()->to(base_url('/'));
    }

    $tempDir = WRITEPATH . 'temp/';
    if (!is_dir($tempDir)) {
      mkdir($tempDir, 0755, true);
    }

    $namaZip = 'Kartu_' . $nota . '_' . $jurs . '_' . $kls . '.zip';
    $namaZip = $this->safeFileName($namaZip);
    $fileZip = $tempDir . $namaZip;

    if (file_exists($fileZip)) {
      unlink($fileZip);
    }

    $zip = new \ZipArchive();

    if ($zip->open($fileZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
      throw new \RuntimeException('ZIP tidak dapat dibuat.');
    }

    $boxw = 96;
    $boxh = 56;
    $bgw = 87;
    $bgh = 55;
    $ml = 4;
    $mt = 10;

    foreach ($data as $dt) {
      $pdf = $this->createIndividualPdf(
        $dt,
        $boxw,
        $boxh,
        $bgw,
        $bgh,
        $ml,
        $mt
      );

      $namaFile = $this->safeFileName(
        $dt['nama'] . '_' . $dt['nisn']
      ) . '.pdf';

      $zip->addFromString($namaFile, $pdf);

      unset($pdf);
    }

    $zip->close();

    if (!file_exists($fileZip)) {
      throw new \RuntimeException('File ZIP gagal dibuat.');
    }

    $response = $this->response;

    $response->setContentType('application/zip');
    $response->setHeader(
      'Content-Disposition',
      'attachment; filename="' . $namaZip . '"'
    );
    $response->setHeader(
      'Content-Length',
      filesize($fileZip)
    );

    $response->setBody(
      file_get_contents($fileZip)
    );

    unlink($fileZip);

    return $response;
  }

  // protected function createIndividualPdf($dt, $boxw, $boxh, $bgw, $bgh, $ml, $mt)
  // {
  //   $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, [200, 300]);

  //   $pdf->SetCreator(PDF_CREATOR);
  //   $pdf->SetAuthor('kang_didikw|k-dir');
  //   $pdf->SetTitle('cetaKartu');
  //   $pdf->SetSubject('cetaKartu');
  //   $pdf->SetKeywords('SMKNNgadirojo');
  //   $pdf->setPrintHeader(false);
  //   $pdf->setPrintFooter(false);
  //   $pdf->SetMargins(4, 4, 4);
  //   $pdf->SetAutoPageBreak(false, 0);
  //   $pdf->SetLineWidth(0.1);
  //   $pdf->AddPage();

  //   $row = 0;

  //   $dt['row'] = $row;
  //   $dt['ml'] = $ml;
  //   $dt['mt'] = $mt;
  //   $dt['boxw'] = $boxw;
  //   $dt['boxh'] = $boxh;
  //   $dt['bgw'] = $bgw;
  //   $dt['bgh'] = $bgh;

  //   $this->drawPlongBackground($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh);

  //   $renderer = new KartuRenderer($pdf);
  //   $renderer->render($dt['template'], $dt);

  //   $this->drawPlong($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh);

  //   return $pdf->Output('', 'S');
  // }
  protected function createIndividualPdf($dt, $boxw, $boxh, $bgw, $bgh, $ml, $mt)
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

    $row = 0;

    $dt['row'] = $row;
    $dt['ml'] = $ml;
    $dt['mt'] = $mt;
    $dt['boxw'] = $boxw;
    $dt['boxh'] = $boxh;
    $dt['bgw'] = $bgw;
    $dt['bgh'] = $bgh;

    $this->drawPlongBackground(
      $pdf,
      $dt,
      $ml,
      $mt,
      $boxw,
      $bgw,
      $bgh
    );

    $renderer = new KartuRenderer($pdf);
    $renderer->render($dt['template'], $dt);

    $this->drawPlong(
      $pdf,
      $dt,
      $ml,
      $mt,
      $boxw,
      $bgw,
      $bgh
    );

    return $pdf->Output('', 'S');
  }

  protected function drawPlongBackground($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh)
  {
    if (empty($dt['bg1']) || !file_exists($dt['bg1'])) {
      return;
    }

    $pdf->Image(
      $dt['bg1'],
      $ml + 4.5,
      $mt + 0.5,
      $bgw,
      $bgh
    );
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

    if (!empty($dt['bg1']) && file_exists($dt['bg1'])) {
      $pdf->Image($dt['bg1'], $x + 4.5, $y + 0.5, $dt['bgw'], $dt['bgh']);
    }
  }

  protected function drawRightCard($pdf, $ml, $mt, $boxw, $boxh, $row)
  {
    $pdf->Rect($ml + $boxw, $row * $boxh + $mt, $boxw, $boxh, 'D');
  }

  protected function drawLeftBackground($pdf, $dt)
  {
    $x = $dt['ml'];
    $y = $dt['row'] * $dt['boxh'] + $dt['mt'];

    if (!empty($dt['bg1']) && file_exists($dt['bg1'])) {
      $pdf->Image($dt['bg1'], $x + 4.5, $y + 0.5, $dt['bgw'], $dt['bgh']);
    }
  }

  protected function drawPlong($pdf, $dt, $ml, $mt, $boxw, $bgw, $bgh)
  {
    if (empty($dt['plong']) || !file_exists($dt['plong'])) {
      return;
    }

    $pdf->Image($dt['plong'], $ml + 4.3, $mt + 0.5, $bgw + 0.2, $bgh, 'PNG');
    $pdf->Image($dt['plong'], $ml + $boxw + 4.3, $mt + 0.5, $bgw + 0.2, $bgh, 'PNG');
  }

  protected function drawCutMarks($pdf, $ml, $mt, $boxw, $boxh)
  {
    $x = $ml + $boxw;
    $mark = 2.5;

    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor(0, 0, 0);

    $pdf->Line($x, $mt - $mark, $x, $mt);
    $pdf->Line($x, $mt + $boxh, $x, $mt + $boxh + $mark);

    $pdf->SetLineWidth(0.1);
  }
  protected function safeFileName($name)
  {
    $name = preg_replace('/[\/\\\\:*?"<>|]/', '_', $name);
    $name = preg_replace('/\s+/', ' ', $name);
    return trim($name);
  }
}