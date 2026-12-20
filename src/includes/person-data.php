<?php

function readPersonJson(string $file): array {
  $data = json_decode((string) @file_get_contents($file), true);
  return is_array($data) ? $data : [];
}

function productionPersonImageUrl(string $image): string {
  $image = trim($image);
  if ($image === '') {
    return '';
  }

  $marker = '/filer/bilder/webb/personer/';
  $markerIndex = strpos($image, $marker);
  if ($markerIndex !== false) {
    $image = substr($image, $markerIndex);
  }

  if (str_starts_with($image, 'https://rockrullarna.se')) {
    return $image;
  }

  return 'https://rockrullarna.se' . ($image !== '' && $image[0] === '/' ? $image : '/' . $image);
}

function clampPersonThumbnailOffset($value): int {
  if (!is_numeric($value)) {
    return 50;
  }

  $number = (int) round((float) $value);
  return max(0, min(100, $number));
}
