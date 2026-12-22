<?php

/**
 * Menyediakan nama kecamatan, jumlah LKD, dan rentang warna untuk peta.
 * Dipakai oleh pages/beranda.php dan pages/pemetaan.php; nama SVG dicocokkan dengan data desa.
 */
return static function (mysqli $connection): array {
  $result = $connection->query(
    'SELECT desa.kecamatan, COUNT(lkd.id) AS total
     FROM desa
     LEFT JOIN lkd ON lkd.desa_id = desa.id
     GROUP BY desa.kecamatan'
  );

  // Normalisasi nama menyatukan variasi penulisan kecamatan dan path peta duplikat bernomor.
  $totalsByName = [];
  foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
    $districtName = preg_replace('/^kec[.,\s]*/i', '', $row['kecamatan']);
    $key = strtolower(preg_replace('/\d+$/', '', preg_replace('/[^a-z0-9]/i', '', $districtName)));
    if ($key === 'chibingbin') {
      $key = 'cibingbin';
    }
    $totalsByName[$key] = ($totalsByName[$key] ?? 0) + (int) $row['total'];
  }

  // SVG menjadi sumber daftar kecamatan agar pemetaan mengikuti path yang benar-benar digambar.
  $mapDocument = new DOMDocument();
  $mapDocument->load(__DIR__ . '/../map_kuningan/kuningan.svg', LIBXML_NONET | LIBXML_NOBLANKS);
  $mapXPath = new DOMXPath($mapDocument);
  $districtNames = [];
  $seenDistricts = [];

  foreach ($mapXPath->query('//*[local-name()="path"][@id]') as $districtPath) {
    $name = preg_replace('/\d+$/', '', $districtPath->getAttribute('id'));
    $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
    if ($key === 'chibingbin') {
      $name = 'Cibingbin';
      $key = 'cibingbin';
    }
    if (!isset($seenDistricts[$key])) {
      $districtNames[] = $name;
      $seenDistricts[$key] = true;
    }
  }

  $districtTotals = array_map(static function (string $name) use ($totalsByName): int {
    $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
    return $totalsByName[$key] ?? 0;
  }, $districtNames);

  // Bagi jumlah aktual ke dalam kelas warna, sehingga sebaran tetap terbaca pada data kecil/besar.
  $palette = ['#dcefe6', '#a7d6c1', '#63b18e', '#2f8a63', '#0f5132'];
  $districtRanges = [];
  if ($districtTotals) {
    $minimum = min($districtTotals);
    $maximum = max($districtTotals);
    $valueRange = $maximum - $minimum + 1;
    $rangeCount = min(count($palette), $valueRange);

    for ($index = 0; $index < $rangeCount; $index++) {
      $rangeMinimum = $minimum + (int) floor($index * $valueRange / $rangeCount);
      $rangeMaximum = $minimum + (int) floor(($index + 1) * $valueRange / $rangeCount) - 1;
      $paletteIndex = $rangeCount === 1
        ? 2
        : (int) round($index * (count($palette) - 1) / ($rangeCount - 1));
      $districtRanges[] = [
        'min' => $rangeMinimum,
        'max' => $rangeMaximum,
        'color' => $palette[$paletteIndex]
      ];
    }
  }

  return [$districtNames, $districtTotals, $districtRanges];
};