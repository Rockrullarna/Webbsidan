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
  $allPeople = getOrganisationPeopleWithAssignments();
  $result = [];

  foreach ($allPeople as $person) {
    if (!personApiValueMatches($personFilters, [$person['id'] ?? '', $person['name'] ?? ''])) {
      continue;
    }

    $assignments = [];
    foreach ($person['assignments'] as $assignment) {
      if (
        !personApiValueMatches($sectionFilters, [$assignment['section'] ?? '']) ||
        !personApiValueMatches($roleFilters, [$assignment['role'] ?? '', $assignment['roleKey'] ?? '', $assignment['id'] ?? ''])
      ) {
        continue;
      }

      $publicAssignment = [
        'assignmentId' => $assignment['id'],
        'section' => $assignment['section'],
        'role' => $assignment['role'],
      ];
      foreach (['roleKey', 'term'] as $field) {
        if (isset($assignment[$field])) {
          $publicAssignment[$field] = $assignment[$field];
        }
      }
      $assignments[] = $publicAssignment;
    }

    if ($assignments === []) {
      continue;
    }

    $person['assignments'] = $assignments;
    $result[] = $person;
  }

  echo json_encode(
    [
      'count' => count($result),
      'data' => $result,
      'availableAssignments' => getOrganisationPeople()['availableAssignments'] ?? [],
    ],
    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
  );
?>
