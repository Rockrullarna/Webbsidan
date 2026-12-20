<?php

function readPersonJson(string $file): array {
  $data = json_decode((string) @file_get_contents($file), true);
  return is_array($data) ? $data : [];
}

function getOrganisationPeople(): array {
  return readPersonJson(dirname(__DIR__) . '/foreningen/organisation/personer/personer.json');
}

function getOrganisationPeopleWithAssignments(?string $category = null): array {
  $data = getOrganisationPeople();
  $assignments = [];
  foreach ($data['availableAssignments'] ?? [] as $assignment) {
    if (is_array($assignment) && isset($assignment['id'])) {
      $assignments[(string) $assignment['id']] = $assignment;
    }
  }

  $people = [];
  foreach ($data['people'] ?? [] as $person) {
    if (!is_array($person)) {
      continue;
    }

    $resolvedAssignments = [];
    foreach ($person['assignments'] ?? [] as $assignmentReference) {
      if (!is_array($assignmentReference)) {
        continue;
      }
      $assignment = $assignments[(string) ($assignmentReference['assignmentId'] ?? '')] ?? null;
      if (!is_array($assignment) || ($category !== null && ($assignment['category'] ?? '') !== $category)) {
        continue;
      }

      foreach ($assignmentReference as $key => $value) {
        if ($key !== 'assignmentId') {
          $assignment[$key] = $value;
        }
      }
      $resolvedAssignments[] = $assignment;
    }

    if ($resolvedAssignments !== []) {
      $person['assignments'] = $resolvedAssignments;
      $people[] = $person;
    }
  }

  return $people;
}

function getOrganisationCommitteeGroups(): array {
  $peopleData = getOrganisationPeople();
  $roleConfig = readPersonJson(dirname(__DIR__) . '/foreningen/organisation/kommitteer/roller.json');
  $groups = ['UI' => $roleConfig['UI'] ?? []];

  foreach ($peopleData['availableAssignments'] ?? [] as $assignment) {
    if (!is_array($assignment) || ($assignment['category'] ?? '') !== 'kommitteer') {
      continue;
    }

    $group = (string) ($assignment['group'] ?? '');
    $roleKey = (string) ($assignment['groupRole'] ?? $assignment['roleKey'] ?? '');
    if ($group === '' || $roleKey === '') {
      continue;
    }

    $path = explode('.', $group);
    $target = &$groups;
    foreach ($path as $part) {
      if (!isset($target[$part]) || !is_array($target[$part])) {
        $target[$part] = [];
      }
      $target = &$target[$part];
    }
    $target[$roleKey] = $target[$roleKey] ?? [];
    unset($target);
  }

  foreach (getOrganisationPeopleWithAssignments('kommitteer') as $person) {
    foreach ($person['assignments'] as $assignment) {
      $group = (string) ($assignment['group'] ?? '');
      $roleKey = (string) ($assignment['groupRole'] ?? $assignment['roleKey'] ?? '');
      if ($group === '' || $roleKey === '') {
        continue;
      }

      $path = explode('.', $group);
      $target = &$groups;
      foreach ($path as $part) {
        if (!isset($target[$part]) || !is_array($target[$part])) {
          $target[$part] = [];
        }
        $target = &$target[$part];
      }
      if (!in_array($person['name'], $target[$roleKey], true)) {
        $target[$roleKey][] = $person['name'];
      }
      unset($target);
    }
  }

  return $groups;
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
