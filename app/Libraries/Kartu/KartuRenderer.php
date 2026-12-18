<?php

namespace App\Libraries\Kartu;

class KartuRenderer
{
  protected $pdf;

  public function __construct(
    $pdf
  ) {
    $this->pdf = $pdf;
  }

  public function render(
    $template,
    array $data
  ) {
    $template = trim(
      $template
    );

    if (empty($template)) {
      throw new \RuntimeException(
        'Template kartu belum ditentukan.'
      );
    }

    $className =
      $this->makeClassName(
        $template
      );

    $class =
      __NAMESPACE__ .
      '\\' .
      $className;

    if (!class_exists($class)) {
      throw new \RuntimeException(
        'Template "' .
        $template .
        '" tidak ditemukan. ' .
        'Class yang dicari: ' .
        $class
      );
    }

    $renderer = new $class(
      $this->pdf
    );

    if (
      !method_exists(
        $renderer,
        'render'
      )
    ) {
      throw new \RuntimeException(
        'Template "' .
        $template .
        '" tidak mempunyai method render().'
      );
    }

    $renderer->render(
      $data
    );
  }

  protected function makeClassName(
    $template
  ) {
    return str_replace(
      ' ',
      '',
      ucwords(
        str_replace(
          '_',
          ' ',
          $template
        )
      )
    );
  }
}