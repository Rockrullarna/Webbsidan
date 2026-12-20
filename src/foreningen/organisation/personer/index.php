<?php
  include_once __DIR__ . '/../../../includes/person-data.php';

  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');

  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
  }

  function normalizePersonApiValue(string $value): string {
    $value = trim($value);
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
  }

  function getPersonApiFilters(array $keys): array {
    $filters = [];
    foreach ($keys as $key) {
      $values = $_GET[$key] ?? [];
      foreach (is_array($values) ? $values : [$values] as $value) {
        if (!is_string($value)) {
          continue;
        }
        foreach (explode(',', $value) as $part) {
          $part = normalizePersonApiValue($part);
          if ($part !== '') {
            $filters[] = $part;
          }
        }
      }
    }
    return array_values(array_unique($filters));
  }

  function personApiValueMatches(array $filters, array $values): bool {
    if ($filters === []) {
      return true;
    }
    foreach ($values as $value) {
      if (in_array(normalizePersonApiValue((string) $value), $filters, true)) {
        return true;
      }
    }
    return false;
  }

  $personFilters = getPersonApiFilters(['person', 'persons', 'name']);
  $sectionFilters = getPersonApiFilters(['section', 'sections']);
  $roleFilters = getPersonApiFilters(['role', 'roles']);
  $peopleData = getOrganisationPeople();
  $roleMetadata = readPersonJson(__DIR__ . '/../kommitteer/roller.json')['UI']['Roller'] ?? [];
  $sectionMetadata = readPersonJson(__DIR__ . '/../kommitteer/roller.json')['UI']['Sektioner'] ?? [];
  $peopleByName = [];

  $addPersonAssignment = static function (
    string $name,
    string $section,
    string $role,
    array $details = [],
    string $personId = ''
  ) use (&$peopleByName): void {
    $name = trim($name);
    if ($name === '') {
      return;
    }

    if (!isset($peopleByName[$name])) {
      $peopleByName[$name] = [
        'name' => $name,
        'id' => $personId,
        'image' => trim((string) ($details['image'] ?? '')),
        'thumbnailOffsetY' => clampPersonThumbnailOffset($details['thumbnailOffsetY'] ?? 50),
        'assignments' => [],
        'aliases' => [],
      ];
    } elseif ($peopleByName[$name]['image'] === '' && trim((string) ($details['image'] ?? '')) !== '') {
      $peopleByName[$name]['image'] = trim((string) $details['image']);
      $peopleByName[$name]['thumbnailOffsetY'] = clampPersonThumbnailOffset($details['thumbnailOffsetY'] ?? 50);
    }

    if ($peopleByName[$name]['id'] === '' && $personId !== '') {
      $peopleByName[$name]['id'] = $personId;
    }

    if ($personId !== '' && !in_array($personId, $peopleByName[$name]['aliases'], true)) {
      $peopleByName[$name]['aliases'][] = $personId;
    }

    $assignment = [
      'section' => $section,
      'role' => $role,
    ];
    foreach (['term', 'roleKey'] as $field) {
      if (isset($details[$field]) && $details[$field] !== '') {
        $assignment[$field] = $details[$field];
      }
    }

    foreach ($peopleByName[$name]['assignments'] as $existingAssignment) {
      if ($existingAssignment === $assignment) {
        return;
      }
    }
    $peopleByName[$name]['assignments'][] = $assignment;
  };

  foreach ($peopleData['valberedningen'] ?? [] as $person) {
    if (is_array($person)) {
      $addPersonAssignment(
        (string) ($person['name'] ?? ''),
        'Valberedningen',
        'Medlem',
        $person
      );
    }
  }

  foreach ($peopleData['styrelsen'] ?? [] as $person) {
    if (is_array($person)) {
      $addPersonAssignment(
        (string) ($person['name'] ?? ''),
        'Styrelsen',
        (string) ($person['role'] ?? ''),
        ['image' => $person['image'] ?? '', 'thumbnailOffsetY' => $person['thumbnailOffsetY'] ?? 50, 'term' => $person['term'] ?? '']
      );
    }
  }

  foreach ($peopleData['data'] ?? [] as $person) {
    if (!is_array($person)) {
      continue;
    }
    foreach ($person['assignments'] ?? [] as $assignment) {
      if (is_array($assignment)) {
        $addPersonAssignment(
          (string) ($person['name'] ?? ''),
          (string) ($assignment['section'] ?? ''),
          (string) ($assignment['role'] ?? ''),
          $person,
          (string) ($person['id'] ?? '')
        );
      }
    }
  }

  foreach ($peopleData['revisorer'] ?? [] as $role => $names) {
    foreach (is_array($names) ? $names : [] as $name) {
      $addPersonAssignment((string) $name, 'Revisorer', (string) $role);
    }
  }

  $committeeData = $peopleData['kommitteer'] ?? [];
  foreach ($committeeData['huvudansvariga'] ?? [] as $committee => $names) {
    foreach (is_array($names) ? $names : [] as $name) {
      $addPersonAssignment((string) $name, (string) $committee, 'Huvudansvarig');
    }
  }

  $addCommitteeAssignments = static function (string $section, $assignments) use (
    $addPersonAssignment,
    $roleMetadata
  ): void {
    if (!is_array($assignments)) {
      return;
    }
    foreach ($assignments as $roleKey => $names) {
      $role = (string) ($roleMetadata[$roleKey]['name'] ?? $roleKey);
      foreach (is_array($names) ? $names : [] as $name) {
        $addPersonAssignment((string) $name, $section, $role, ['roleKey' => (string) $roleKey]);
      }
    }
  };

  foreach (['Ungdomskommitte' => 'Ungdomskommitté', 'Teknikkommitte' => 'Teknikkommitté', 'Festkommitte' => 'Festkommitté'] as $key => $section) {
    $addCommitteeAssignments($section, $committeeData[$key] ?? []);
  }
  $addCommitteeAssignments('Föreningsgemensamma roller', $committeeData['Foreningsgemensammaroller'] ?? []);

  foreach ($committeeData['Sektioner'] ?? [] as $sectionKey => $assignments) {
    $section = (string) ($sectionMetadata[$sectionKey]['name'] ?? $sectionKey);
    $addCommitteeAssignments($section, $assignments);
  }

  $result = [];
  foreach ($peopleByName as $person) {
    if (!personApiValueMatches($personFilters, array_merge([$person['name'], $person['id']], $person['aliases']))) {
      continue;
    }

    $assignments = array_values(array_filter(
      $person['assignments'],
      static fn($assignment) =>
        personApiValueMatches($sectionFilters, [$assignment['section']]) &&
        personApiValueMatches($roleFilters, [$assignment['role'], $assignment['roleKey'] ?? ''])
    ));
    if ($assignments === []) {
      continue;
    }

    unset($person['aliases']);
    $person['assignments'] = $assignments;
    $result[] = $person;
  }

  echo json_encode(
    ['count' => count($result), 'data' => $result],
    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
  );
?>
