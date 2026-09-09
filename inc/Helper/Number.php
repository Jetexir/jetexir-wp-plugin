<?php

namespace Jetexir\Helper;

defined( 'ABSPATH' ) || exit;

class Number {

  /**
   * Convert non-English numerals to Western Arabic (English) digits.
   *
   * Supported numeral systems (all map 0-9):
   *   - Arabic-Indic:       U+0660–U+0669
   *   - Persian / Farsi:    U+06F0–U+06F9
   *   - Devanagari:         U+0966–U+096F
   *   - Bengali:            U+09E6–U+09EF
   *   - Gujarati:           U+0AE6–U+0AEF
   *   - Gurmukhi (Punjabi): U+0A66–U+0A6F
   *   - Oriya:              U+0B66–U+0B6F
   *   - Tamil:              U+0BE6–U+0BEF
   *   - Telugu:             U+0C66–U+0C6F
   *   - Kannada:            U+0CE6–U+0CEF
   *   - Malayalam:          U+0D66–U+0D6F
   *   - Thai:               U+0E50–U+0E59
   *   - Lao:                U+0ED0–U+0ED9
   *   - Tibetan:            U+0F20–U+0F29
   *   - Myanmar (Burmese):  U+1040–U+1049
   *   - Mongolian:          U+1810–U+1819
   *   - Khmer:              U+17E0–U+17E9
   *
   * @param string $text The text to convert.
   *
   * @return string Text with non-English digits replaced by 0-9.
   */
  public static function toEnglish( $text ): string {
    $from = [];
    $to   = [];

    $ranges = [
      0x0660, // Arabic-Indic
      0x06F0, // Persian / Farsi
      0x0966, // Devanagari
      0x09E6, // Bengali
      0x0AE6, // Gujarati
      0x0A66, // Gurmukhi (Punjabi)
      0x0B66, // Oriya
      0x0BE6, // Tamil
      0x0C66, // Telugu
      0x0CE6, // Kannada
      0x0D66, // Malayalam
      0x0E50, // Thai
      0x0ED0, // Lao
      0x0F20, // Tibetan
      0x1040, // Myanmar (Burmese)
      0x1810, // Mongolian
      0x17E0, // Khmer
    ];

    foreach ( $ranges as $base ) {
      for ( $i = 0; $i <= 9; $i ++ ) {
        $from[] = mb_chr( $base + $i );
        $to[]   = (string) $i;
      }
    }

    return str_replace( $from, $to, $text );
  }
}
