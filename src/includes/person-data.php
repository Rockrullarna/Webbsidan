<?php

function readPersonJson(string $file): array {
  $data = json_decode((string) @file_get_contents($file), true);
  return is_array($data) ? $data : [];
}

function getOrganisationPeople(): array {
  return readPersonJson(dirname(__DIR__) . '/foreningen/organisation/personer/personer.json');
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

function getOrganisationSectionMetadata(string $sectionName): array {
  static $sectionMetadata = null;

  if ($sectionMetadata === null) {
    $configFile = dirname(__DIR__) . '/foreningen/organisation/kommitteer/roller.json';
    $config = readPersonJson($configFile);
    $sections = $config['UI']['Sektioner'] ?? [];
    $sectionMetadata = is_array($sections) ? $sections : [];
  }

  foreach ($sectionMetadata as $metadataName => $metadata) {
    $normalizedName = preg_replace('/[^A-Za-z0-9]/', '', strtr($metadataName, [
      'å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e',
      'Å' => 'A', 'Ä' => 'A', 'Ö' => 'O', 'É' => 'E',
    ]));
    $normalizedSectionName = preg_replace('/[^A-Za-z0-9]/', '', strtr($sectionName, [
      'å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e',
      'Å' => 'A', 'Ä' => 'A', 'Ö' => 'O', 'É' => 'E',
    ]));

    if (strcasecmp((string) $normalizedName, (string) $normalizedSectionName) === 0) {
      return is_array($metadata) ? $metadata : [];
    }
  }

  return [];
}
