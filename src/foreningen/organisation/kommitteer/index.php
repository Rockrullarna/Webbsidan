<?php
  $header_title = "Kommittéer - Organisation - Föreningen";
  $header_description = "Kommittéer och ansvarsroller i Dansklubben Rockrullarna";
  $page_updated = "2026-12-20 13:37";
  $page_url = "/foreningen/organisation/kommitteer";
  $page_contact_name = "Styrelsen";
  $page_contact_email = "styrelsen@rockrullarna.se";
  include_once __DIR__ . '/../../../includes/person-data.php';

  function isCommitteeTrainerRole(string $role): bool {
    $role = mb_strtolower(trim($role), 'UTF-8');
    $excludedWords = getCommitteeJsonValue($GLOBALS['committeeUiConfig'], 'ExkluderadeRollOrd', []);
    if (!is_array($excludedWords)) {
      return false;
    }
    foreach ($excludedWords as $excludedWord) {
      if (str_contains($role, mb_strtolower(trim((string) $excludedWord), 'UTF-8'))) {
        return true;
      }
    }
    return false;
  }

  function getCommitteePersonImageCatalog(array $peopleCatalog, string $name): array {
    return $peopleCatalog[$name] ?? ['image' => '', 'thumbnailOffsetY' => 50];
  }


  function compareCommitteePeople(array $left, array $right): int {
    $leftPriority = in_array('Danskommittéansvarig', $left['roles'], true) ? 0 : 1;
    $rightPriority = in_array('Danskommittéansvarig', $right['roles'], true) ? 0 : 1;

    if ($leftPriority !== $rightPriority) {
      return $leftPriority <=> $rightPriority;
    }

    return strcasecmp((string) $left['name'], (string) $right['name']);
  }

  function compareCommitteeMemberRoles(string $left, string $right): int {
    $getPriority = static function (string $role): int {
      if (str_contains($role, 'ansvarig') || str_contains($role, 'sammankallande')) {
        return 0;
      }
      if (str_contains($role, 'grupp')) {
        return 1;
      }
      return 2;
    };

    $leftPriority = $getPriority($left);
    $rightPriority = $getPriority($right);
    if ($leftPriority !== $rightPriority) {
      return $leftPriority <=> $rightPriority;
    }
    return strcasecmp($left, $right);
  }

  function normalizeCommitteeKey(string $key): string {
    $key = strtr($key, [
      'å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e',
      'Å' => 'A', 'Ä' => 'A', 'Ö' => 'O', 'É' => 'E',
    ]);
    return preg_replace('/[^A-Za-z0-9]/', '', $key) ?? $key;
  }

  function committeeSlug(string $name): string {
    $slug = normalizeCommitteeKey($name);
    $slug = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $slug) ?? $slug);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug, '-');
    return $slug;
  }

  function getCommitteeJsonValue(array $source, string $key, $default = null) {
    $normalizedKey = normalizeCommitteeKey($key);
    foreach ($source as $sourceKey => $value) {
      if (normalizeCommitteeKey((string) $sourceKey) === $normalizedKey) {
        return $value;
      }
    }
    return $default;
  }

  function normalizeCommitteeHeadPeople($value): array {
    if (is_array($value)) {
      return array_values(array_filter(array_map('strval', $value), static fn($name) => trim($name) !== ''));
    }
    if (is_string($value) && trim($value) !== '') {
      return [trim($value)];
    }
    return [];
  }

  $committeeUiConfig = [];

  function setCommitteeUiConfig(array $config): void {
    $GLOBALS['committeeUiConfig'] = $config;
  }

  function getCommitteeRoleMetadata(string $role): array {
    $roles = getCommitteeJsonValue($GLOBALS['committeeUiConfig'], 'Roller', []);
    $metadata = getCommitteeJsonValue(is_array($roles) ? $roles : [], $role, []);
    return [
      'name' => (string) ($metadata['name'] ?? $role),
      'class' => (string) ($metadata['class'] ?? 'committee-other'),
      'description' => trim((string) ($metadata['description'] ?? '')),
    ];
  }

  function getCommitteeRoleStyleClass(string $role): string {
    return getCommitteeRoleMetadata($role)['class'];
  }

  function getCommitteeRoleLabel(string $role): string {
    return getCommitteeRoleMetadata($role)['name'];
  }

  function getCommitteeSectionMetadata(string $sectionName): array {
    $metadata = getOrganisationSectionMetadata($sectionName);
    return [
      'id' => (string) ($metadata['id'] ?? ('danskommitte-' . md5($sectionName))),
      'name' => (string) ($metadata['name'] ?? $sectionName),
      'class' => (string) ($metadata['class'] ?? 'committee'),
      'courseLink' => (string) ($metadata['courseLink'] ?? ''),
    ];
  }

  function getCommitteeMainGroupDescription(string $groupName): string {
    $groups = getCommitteeJsonValue($GLOBALS['committeeUiConfig'], 'Huvudgrupper', []);
    $metadata = getCommitteeJsonValue(is_array($groups) ? $groups : [], $groupName, []);
    return trim((string) ($metadata['description'] ?? ''));
  }

  function showDanceCommitteeGroup(string $sectionName, array $roles, array $peopleCatalog): void {
    $membersByName = [];

    foreach (getCommitteeJsonValue($roles, 'Danskommitteansvarig', []) as $name) {
      $name = trim((string) $name);
      if ($name !== '') {
        $membersByName[$name] = [
          'name' => $name,
          'roles' => ['Danskommittéansvarig'],
        ];
      }
    }

    foreach (getCommitteeJsonValue($roles, 'Socialdansansvarig', []) as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      if (!isset($membersByName[$name])) {
        $membersByName[$name] = ['name' => $name, 'roles' => []];
      }
      $membersByName[$name]['roles'][] = 'Socialdansgruppen';
      $membersByName[$name]['roles'][] = 'Socialdansansvarig';
    }

    foreach (getCommitteeJsonValue($roles, 'Socialdans', []) as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      if (!isset($membersByName[$name])) {
        $membersByName[$name] = ['name' => $name, 'roles' => []];
      }
      $membersByName[$name]['roles'][] = 'Socialdansgruppen';
    }

    foreach (getCommitteeJsonValue($roles, 'Danskommitte', []) as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      if (!isset($membersByName[$name])) {
        $membersByName[$name] = ['name' => $name, 'roles' => []];
      }
      if (!in_array('Danskommitté', $membersByName[$name]['roles'], true)) {
        $membersByName[$name]['roles'][] = 'Danskommitté';
      }
    }

    foreach ($roles as $role => $names) {
      $normalizedRole = normalizeCommitteeKey((string) $role);
      if (!is_array($names) || in_array($normalizedRole, ['Danskommitte', 'Danskommitteansvarig', 'Socialdansansvarig', 'Socialdans'], true)) {
        continue;
      }
      if (isCommitteeTrainerRole((string) $role)) {
        continue;
      }
      foreach ($names as $name) {
        $name = trim((string) $name);
        if ($name === '') {
          continue;
        }
        if (!isset($membersByName[$name])) {
          $membersByName[$name] = ['name' => $name, 'roles' => []];
        }
        $membersByName[$name]['roles'][] = getCommitteeRoleLabel((string) $role);
      }
    }

    $members = array_values($membersByName);
    foreach ($members as &$member) {
      $member['roles'] = array_values(array_unique($member['roles']));
      usort($member['roles'], static function(string $left, string $right): int {
        $priority = static function(string $role): int {
          if ($role === 'Danskommittéansvarig') {
            return 0;
          }
          if ($role === 'Danskommitté') {
            return 1;
          }
          if (str_contains($role, 'ansvarig')) {
            return 2;
          }
          if (str_contains($role, 'grupp')) {
            return 3;
          }
          return 4;
        };
        $leftPriority = $priority($left);
        $rightPriority = $priority($right);
        if ($leftPriority !== $rightPriority) {
          return $leftPriority <=> $rightPriority;
        }
        return strcasecmp($left, $right);
      });
    }
    unset($member);
    usort($members, 'compareCommitteePeople');

    $sectionMeta = getCommitteeSectionMetadata($sectionName);
    $sectionClass = $sectionMeta['class'];
    $sectionId = $sectionMeta['id'];

    echo '<div id="' . htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') . '" class="rr-association-roster-block rr-trainer-section rr-trainer-section--' . htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') . ' rr-dance-committee-section rr-dance-committee-section--' . htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') . '" aria-labelledby="' . htmlspecialchars($sectionId . '-heading', ENT_QUOTES, 'UTF-8') . '">';
    echo '<div class="rr-trainer-section-header">';
    echo '<h3 id="' . htmlspecialchars($sectionId . '-heading', ENT_QUOTES, 'UTF-8') . '" class="rr-association-roster-title">' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</h3>';
    echo '<p class="rr-association-roster-meta">' . count($members) . ' personer</p>';
    echo '</div>';
    if (trim((string) ($sectionMeta['description'] ?? '')) !== '') {
      echo '<p class="rr-association-lead rr-dance-section-description">' . htmlspecialchars((string) $sectionMeta['description'], ENT_QUOTES, 'UTF-8') . '</p>';
    }
    if (trim((string) ($sectionMeta['courseLink'] ?? '')) !== '') {
      echo '<p class="rr-trainer-section-link-wrap">';
      echo '<a class="rr-trainer-section-link" href="' . htmlspecialchars((string) $sectionMeta['courseLink'], ENT_QUOTES, 'UTF-8') . '" title="Läs mer om ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '">';
      echo 'Till kursöversikt för ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8');
      echo '</a></p>';
    }

    echo '<div class="rr-dance-role-overview" aria-label="Sektionsroller för ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '">';
    $overviewRoles = getCommitteeJsonValue($GLOBALS['committeeUiConfig'], 'DanskommitteRollOrdning', []);
    if (!is_array($overviewRoles)) {
      $overviewRoles = [];
    }
    foreach ($overviewRoles as $role) {
      if ($role === 'Socialdansgruppen') {
        $names = [];
        foreach (['Socialdansansvarig', 'Socialdans'] as $socialRole) {
          foreach (getCommitteeJsonValue($roles, $socialRole, []) as $name) {
            $name = trim((string) $name);
            if ($name !== '' && !in_array($name, $names, true)) {
              $names[] = $name;
            }
          }
        }
      } else {
        $names = array_values(array_filter(
          getCommitteeJsonValue($roles, $role, []),
          static fn($name) => is_string($name) && trim($name) !== ''
        ));
      }
      $roleClass = getCommitteeRoleStyleClass($role);
      $vacantClass = empty($names) ? ' rr-trainer-role-pill--vacant' : '';
      $vacantText = 'Vakant – saknas, rekrytering pågår';

      echo '<div class="rr-dance-role-item">';
      echo '<span class="rr-dance-role-name">' . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . $vacantClass . '">'
        . htmlspecialchars($names ? implode(', ', $names) : $vacantText, ENT_QUOTES, 'UTF-8') . '</span>';
      $roleDescription = getCommitteeRoleMetadata($role)['description'];
      if ($roleDescription !== '') {
        echo '<p class="rr-dance-role-description">' . htmlspecialchars($roleDescription, ENT_QUOTES, 'UTF-8') . '</p>';
      }
      echo '</div>';
    }
    echo '</div>';

    if (empty($members)) {
      echo '<p class="rr-social-feed-status">Inga publicerade kommittémedlemmar i denna dansstil ännu.</p>';
    } else {
      echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . ' - danskommitté">';
      foreach ($members as $member) {
        $name = (string) $member['name'];
        $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
        $personImage = trim((string) ($person['image'] ?? ''));
        $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

        echo '<article class="rr-trainer-card">';
        echo '<div class="rr-trainer-photo-shell">';
        if ($personImage !== '') {
          echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
            . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . '" class="rr-trainer-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
            . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
        } else {
          echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Bild saknas för '
            . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
        }
        echo '</div><div class="rr-trainer-card-content">';
        echo '<h4 class="rr-trainer-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
        echo '<div class="rr-trainer-role-list" aria-label="Roller i ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($member['roles'] as $role) {
          $roleClass = getCommitteeRoleStyleClass((string) $role);
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</div></div></article>';
      }

      echo '</div>';
    }
    echo '</div>';
  }

  function showStandaloneCommitteeGroup(string $groupName, array $roles, array $peopleCatalog): void {
    $membersByName = [];
    foreach ($roles as $role => $names) {
      if (!is_array($names)) {
        continue;
      }
      foreach ($names as $name) {
        $name = trim((string) $name);
        if ($name === '') {
          continue;
        }
        if (!isset($membersByName[$name])) {
          $membersByName[$name] = ['name' => $name, 'roles' => []];
        }
        $membersByName[$name]['roles'][] = (string) $role;
      }
    }

    $members = array_values($membersByName);
    foreach ($members as &$member) {
      $member['roles'] = array_values(array_unique($member['roles']));
      usort($member['roles'], 'compareCommitteeMemberRoles');
    }
    unset($member);
    usort($members, static function(array $left, array $right): int {
      $leftResponsible = in_array('Ungdomskommittéansvarig', $left['roles'], true);
      $rightResponsible = in_array('Ungdomskommittéansvarig', $right['roles'], true);
      if ($leftResponsible !== $rightResponsible) {
        return $leftResponsible ? -1 : 1;
      }
      return strcasecmp((string) $left['name'], (string) $right['name']);
    });

    $sectionId = 'rr-standalone-committee-' . md5($groupName);
    echo '<section class="rr-association-card rr-association-card--section rr-committee-card-section" aria-labelledby="' . $sectionId . '">';
    echo '<p class="rr-style-label" aria-hidden="true">Kommitté</p>';
    echo '<h2 id="' . $sectionId . '">' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<div class="rr-trainer-sections rr-dance-committee-sections">';
    echo '<div class="rr-association-roster-block rr-trainer-section rr-trainer-section--barndans" aria-labelledby="' . $sectionId . '-heading">';
    echo '<div class="rr-trainer-section-header">';
    echo '<h3 id="' . $sectionId . '-heading" class="rr-association-roster-title">' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '</h3>';
    echo '<p class="rr-association-roster-meta">' . count($members) . ' personer</p>';
    echo '</div>';

    echo '<div class="rr-dance-role-overview" aria-label="Roller i ' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '">';
    foreach ($roles as $role => $names) {
      $names = array_values(array_filter(
        is_array($names) ? $names : [],
        static fn($name) => is_string($name) && trim($name) !== ''
      ));
      $roleClass = getCommitteeRoleStyleClass($role);
      echo '<div class="rr-dance-role-item">';
      echo '<span class="rr-dance-role-name">' . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . (empty($names) ? ' rr-trainer-role-pill--vacant' : '') . '">'
        . htmlspecialchars($names ? implode(', ', $names) : 'Vakant – saknas, rekrytering pågår', ENT_QUOTES, 'UTF-8') . '</span>';
      echo '</div>';
    }
    echo '</div>';

    if (!empty($members)) {
      echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . ' i kortformat">';
      foreach ($members as $member) {
        $name = (string) $member['name'];
        $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
        $personImage = trim((string) ($person['image'] ?? ''));
        $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

        echo '<article class="rr-trainer-card">';
        echo '<div class="rr-trainer-photo-shell">';
        if ($personImage !== '') {
          echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
            . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . '" class="rr-trainer-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
            . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
        } else {
          echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Bild saknas för '
            . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
        }
        echo '</div><div class="rr-trainer-card-content">';
        echo '<h4 class="rr-trainer-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
        echo '<div class="rr-trainer-role-list">';
        foreach ($member['roles'] as $role) {
          $roleClass = getCommitteeRoleStyleClass((string) $role);
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</div></div></article>';
      }
      echo '</div>';
    }

    echo '</div></div>';
    echo '</section>';
  }

  function showSupportFunctionBlock(string $title, array $roles, array $peopleCatalog): void {
    $membersByName = [];
    foreach ($roles as $role => $names) {
      foreach (is_array($names) ? $names : [] as $name) {
        $name = trim((string) $name);
        if ($name === '') {
          continue;
        }
        if (!isset($membersByName[$name])) {
          $membersByName[$name] = ['name' => $name, 'roles' => []];
        }
        $membersByName[$name]['roles'][] = (string) $role;
      }
    }

    $members = array_values($membersByName);
    foreach ($members as &$member) {
      $member['roles'] = array_values(array_unique($member['roles']));
      usort($member['roles'], 'compareCommitteeMemberRoles');
    }
    unset($member);
    usort($members, static fn(array $left, array $right) => strcasecmp((string) $left['name'], (string) $right['name']));

    $blockId = 'support-' . committeeSlug($title);
    echo '<div class="rr-association-roster-block rr-trainer-section rr-support-function-block" aria-labelledby="' . $blockId . '">';
    echo '<div class="rr-trainer-section-header">';
    echo '<h3 id="' . $blockId . '" class="rr-association-roster-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h3>';
    echo '<p class="rr-association-roster-meta">' . count($members) . ' personer</p>';
    echo '</div>';

    echo '<div class="rr-dance-role-overview rr-support-role-overview" aria-label="Roller i ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">';
    foreach ($roles as $role => $names) {
      $names = array_values(array_filter(
        is_array($names) ? $names : [],
        static fn($name) => is_string($name) && trim($name) !== ''
      ));
      $roleClass = getCommitteeRoleStyleClass($role);
      echo '<div class="rr-dance-role-item">';
      echo '<span class="rr-dance-role-name">' . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . (empty($names) ? ' rr-trainer-role-pill--vacant' : '') . '">'
        . htmlspecialchars($names ? implode(', ', $names) : 'Vakant – saknas, rekrytering pågår', ENT_QUOTES, 'UTF-8') . '</span>';
      echo '</div>';
    }
    echo '</div>';

    if (!empty($members)) {
      echo '<div class="rr-trainer-grid rr-dance-committee-grid rr-support-person-grid" aria-label="Personer i ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">';
      foreach ($members as $member) {
        $name = (string) $member['name'];
        $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
        $personImage = trim((string) ($person['image'] ?? ''));
        $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

        echo '<article class="rr-trainer-card">';
        echo '<div class="rr-trainer-photo-shell">';
        if ($personImage !== '') {
          echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
            . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . '" class="rr-trainer-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
            . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
        } else {
          echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Bild saknas för '
            . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
        }
        echo '</div><div class="rr-trainer-card-content">';
        echo '<h4 class="rr-trainer-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
        echo '<div class="rr-trainer-role-list">';
        foreach ($member['roles'] as $role) {
          $roleClass = getCommitteeRoleStyleClass((string) $role);
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</div></div></article>';
      }
      echo '</div>';
    }

    echo '</div>';
  }

  function showSupportFunctionsGroup(array $groups, array $peopleCatalog, array $commonCommitteeHeadPeople): void {
    echo '<section id="foreningsgemensammastodfunktioner" class="rr-association-card rr-association-card--section" aria-labelledby="support-functions-heading">';
    echo '<p class="rr-style-label" aria-hidden="true">Föreningen</p>';
    echo '<h2 id="support-functions-heading">Föreningsgemensamma stödfunktioner</h2>';
    $mainGroupDescription = getCommitteeMainGroupDescription('Föreningsgemensamma stödfunktioner');
    if ($mainGroupDescription !== '') {
      echo '<p class="rr-association-lead">' . htmlspecialchars($mainGroupDescription, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '<div class="rr-trainer-sections rr-dance-committee-sections">';

    showSupportFunctionBlock('Ansvariga roller', getCommitteeJsonValue($groups, 'Foreningsgemensammaroller', []), $peopleCatalog);
    $economyHead = getCommitteeJsonValue($commonCommitteeHeadPeople, 'Ekonomikommitte', []);
    $economyHeadNames = is_array($economyHead) ? $economyHead : ($economyHead !== '' ? [$economyHead] : []);
    showSupportFunctionBlock('Ekonomikommitté', [
      'Ekonomikommittéansvarig' => $economyHeadNames,
      'Ekonomikommittégrupp' => getCommitteeJsonValue(
        getCommitteeJsonValue($groups, 'Ekonomikommitte', []),
        'Ekonomikommittegrupp',
        []
      ),
    ], $peopleCatalog);

    showSupportFunctionBlock('Eventkommitté', [
      'Eventkommittéansvarig' => getCommitteeJsonValue($commonCommitteeHeadPeople, 'Eventkommitte', []),
      'Eventkommittégrupp' => getCommitteeJsonValue(getCommitteeJsonValue($groups, 'Foreningsgemensammaroller', []), 'Eventkommitte', []),
    ], $peopleCatalog);

    showSupportFunctionBlock('Ungdomskommitté', getCommitteeJsonValue($groups, 'Ungdomskommitte', []), $peopleCatalog);
    showSupportFunctionBlock('Festkommitté', getCommitteeJsonValue($groups, 'Festkommitte', []), $peopleCatalog);
    $teknikHead = getCommitteeJsonValue($commonCommitteeHeadPeople, 'Teknikommitte', []);
    $teknikRoles = getCommitteeJsonValue($groups, 'Teknikkommitte', []);
    showSupportFunctionBlock('Teknikkommitté', [
      'Teknikkommittéansvarig' => normalizeCommitteeHeadPeople($teknikHead),
      'Teknikkommittégrupp' => getCommitteeJsonValue(is_array($teknikRoles) ? $teknikRoles : [], 'Teknikkommittegrupp', []),
    ], $peopleCatalog);

    echo '</div>';
    echo '</section>';
  }

  function showAssociationRolesGroup(array $roles, array $peopleCatalog): void {
    echo '<section class="rr-association-card rr-association-card--section rr-committee-card-section" aria-labelledby="association-roles-heading">';
    echo '<p class="rr-style-label" aria-hidden="true">Föreningsgemensamma uppdrag</p>';
    echo '<h2 id="association-roles-heading">Föreningsgemensamma roller</h2>';
    echo '<div class="rr-trainer-sections rr-dance-committee-sections">';
    echo '<div class="rr-association-roster-block rr-trainer-section rr-association-roles-section" aria-labelledby="association-roles-list-heading">';
    echo '<div class="rr-trainer-section-header">';
    echo '<h3 id="association-roles-list-heading" class="rr-association-roster-title">Ansvariga roller</h3>';
    echo '<p class="rr-association-roster-meta">' . count(array_filter($roles, static fn($names) => is_array($names) && count(array_filter($names, static fn($name) => is_string($name) && trim($name) !== '')) > 0)) . ' tillsatta roller</p>';
    echo '</div>';

    echo '<div class="rr-dance-role-overview rr-association-role-overview" aria-label="Föreningsgemensamma roller">';
    foreach ($roles as $role => $names) {
      $names = array_values(array_filter(
        is_array($names) ? $names : [],
        static fn($name) => is_string($name) && trim($name) !== ''
      ));
      $roleClass = getCommitteeRoleStyleClass($role);
      $vacantClass = empty($names) ? ' rr-trainer-role-pill--vacant' : '';
      echo '<div class="rr-dance-role-item">';
      echo '<span class="rr-dance-role-name">' . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . $vacantClass . '">';
      echo htmlspecialchars($names ? implode(', ', $names) : 'Vakant – saknas, rekrytering pågår', ENT_QUOTES, 'UTF-8');
      echo '</span></div>';
    }
    echo '</div>';

    echo '<div class="rr-trainer-grid rr-dance-committee-grid rr-association-role-grid" aria-label="Personer med föreningsgemensamma roller">';
    $membersByName = [];
    foreach ($roles as $role => $names) {
      foreach (is_array($names) ? $names : [] as $name) {
        $name = trim((string) $name);
        if ($name === '') continue;
        if (!isset($membersByName[$name])) {
          $membersByName[$name] = ['name' => $name, 'roles' => []];
        }
        $membersByName[$name]['roles'][] = (string) $role;
      }
    }
    $members = array_values($membersByName);
    usort($members, static fn(array $left, array $right) => strcasecmp((string) $left['name'], (string) $right['name']));
    foreach ($members as $member) {
      $name = (string) $member['name'];
      $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
      $personImage = trim((string) ($person['image'] ?? ''));
      $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);
      echo '<article class="rr-trainer-card">';
      echo '<div class="rr-trainer-photo-shell">';
      if ($personImage !== '') {
        echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
          . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
          . '" class="rr-trainer-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
          . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
      } else {
        echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Bild saknas för '
          . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
      }
      echo '</div><div class="rr-trainer-card-content">';
      echo '<h4 class="rr-trainer-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
      echo '<div class="rr-trainer-role-list">';
      foreach ($member['roles'] as $role) {
        $roleClass = getCommitteeRoleStyleClass((string) $role);
        echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . '">'
          . htmlspecialchars(getCommitteeRoleLabel((string) $role), ENT_QUOTES, 'UTF-8') . '</span>';
      }
      echo '</div></div></article>';
    }
    echo '</div>';
    echo '</div></div>';
    echo '</section>';
  }

  function showCommitteeCards(string $groupName, array $roles, array $peopleCatalog, array $sectionAffiliations, array $headPeople, array $danceSections): void {
    $sectionId = $groupName === 'Gemensamma danskommittéer' ? 'gemensammadanskommitteer' : 'committee-' . md5($groupName);
    echo '<section id="' . $sectionId . '" class="rr-association-card rr-association-card--section rr-committee-card-section" aria-labelledby="committee-' . md5($groupName) . '">';
    echo '<p class="rr-style-label" aria-hidden="true">Gemensamma uppdrag</p>';
    echo '<h2 id="committee-' . md5($groupName) . '">' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '</h2>';
    $mainGroupDescription = getCommitteeMainGroupDescription($groupName);
    if ($mainGroupDescription !== '') {
  echo '<p class="rr-association-lead">' . htmlspecialchars($mainGroupDescription, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '<div class="rr-trainer-sections rr-dance-committee-sections">';

    foreach ($roles as $role => $names) {
      if ($role === 'Roll ej angiven' || $role === 'Huvudansvariga') {
        continue;
      }

      $committeeRoleKeys = [
        'Tränarkommitté' => 'Tränar- och utbildningsansvarig',
        'Kursadministrationskommitté' => 'Kursadministratör',
        'Marknadsföringskommitté' => 'Marknadsföringsansvarig (sociala media)',
        'Tävlingskommitté' => 'Tävlingsansvarig',
        'Socialdanskommitté' => 'Socialdansansvarig',
        'Musikkommitté' => 'Musikansvarig',
      ];
      $danceRoleKey = $committeeRoleKeys[$role] ?? '';
      if ($danceRoleKey !== '') {
        $syncedNames = [];
        foreach (['Bugg', 'Fox', 'West Coast Swing'] as $sectionName) {
          $sectionRoles = getCommitteeJsonValue($danceSections, $sectionName, []);
          foreach (getCommitteeJsonValue(is_array($sectionRoles) ? $sectionRoles : [], $danceRoleKey, []) as $name) {
            $name = trim((string) $name);
            if ($name !== '' && !in_array($name, $syncedNames, true)) {
              $syncedNames[] = $name;
            }
          }
        }
        $names = $syncedNames;
      } else {
        $names = array_values(array_filter(
          is_array($names) ? $names : [],
          static fn($name) => is_string($name) && trim($name) !== ''
        ));
      }
      $committeeRoleKeys = [
        'Tränarkommitté' => 'Tränar- och utbildningsansvarig',
        'Kursadministrationskommitté' => 'Kursadministratör',
        'Marknadsföringskommitté' => 'Marknadsföringsansvarig (sociala media)',
        'Tävlingskommitté' => 'Tävlingsansvarig',
        'Socialdanskommitté' => 'Socialdansansvarig',
        'Musikkommitté' => 'Musikansvarig',
      ];
      $danceRoleKey = $committeeRoleKeys[$role] ?? '';
      $roleSectionNames = [];
      if ($danceRoleKey !== '') {
        foreach (['Bugg', 'Fox', 'West Coast Swing'] as $sectionName) {
          $sectionRoles = getCommitteeJsonValue($danceSections, $sectionName, []);
          $sectionNames = getCommitteeJsonValue(is_array($sectionRoles) ? $sectionRoles : [], $danceRoleKey, []);
          foreach ($sectionNames as $sectionNamePerson) {
            $sectionNamePerson = trim((string) $sectionNamePerson);
            if ($sectionNamePerson !== '') {
              $roleSectionNames[$sectionNamePerson][$sectionName] = true;
            }
          }
        }
      }
      $roleClass = getCommitteeRoleStyleClass($role);
      $sectionId = 'committee-' . committeeSlug($role);

      echo '<div class="rr-association-roster-block rr-trainer-section rr-committee-role-section" aria-labelledby="' . $sectionId . '">';
      echo '<div class="rr-trainer-section-header">';
      echo '<h3 id="' . $sectionId . '" class="rr-association-roster-title">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</h3>';
      echo '<div class="rr-committee-head-status">';
      $headPeopleForRole = normalizeCommitteeHeadPeople(getCommitteeJsonValue($headPeople, $role, []));
      if (!empty($headPeopleForRole)) {
        echo '<span class="rr-trainer-role-pill rr-committee-responsible-pill">Huvudansvarig: '
          . htmlspecialchars(implode(', ', $headPeopleForRole), ENT_QUOTES, 'UTF-8') . '</span>';
      } else {
        echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Huvudansvarig: Vakant – saknas, rekrytering pågår</span>';
      }
      echo '</div>';
      echo '</div>';
      echo '<p class="rr-association-roster-meta">' . ($names ? count($names) . ' personer' : 'Vakant') . '</p>';

      if (empty($names)) {
        if ($danceRoleKey !== '') {
          echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ' per dansstil">';
          foreach (['Bugg', 'Fox', 'West Coast Swing'] as $sectionName) {
            echo '<article class="rr-trainer-card rr-committee-vacant-card">';
            echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Vakant inom ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '"><span>Vakant</span></div>';
            echo '<div class="rr-trainer-card-content"><h4 class="rr-trainer-name">Vakant – ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</h4>';
            echo '<div class="rr-trainer-role-list">';
            echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Vakant – saknas, rekrytering pågår</span>';
            echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--committee-section rr-committee-section-pill--' . htmlspecialchars(strtolower(strtr($sectionName, ['å'=>'a','ä'=>'a','ö'=>'o',' '=>'-'])), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</span>';
            echo '</div></div></article>';
          }
          echo '</div>';
        } else {
          echo '<div class="rr-dance-role-item rr-dance-role-item--vacant">';
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Vakant – saknas, rekrytering pågår</span>';
          echo '</div>';
        }
      } else {
        echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ' i kortformat">';
        foreach ($names as $name) {
          $name = trim((string) $name);
          $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
          $personImage = trim((string) ($person['image'] ?? ''));
          $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

          echo '<article class="rr-trainer-card">';
          echo '<div class="rr-trainer-photo-shell">';
          if ($personImage !== '') {
            echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
              . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
              . '" class="rr-trainer-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
              . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
          } else {
            echo '<div class="rr-trainer-photo-placeholder" role="img" aria-label="Bild saknas för '
              . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
          }
          echo '</div><div class="rr-trainer-card-content">';
          echo '<h4 class="rr-trainer-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
          echo '<div class="rr-trainer-role-list">';
          $headPeopleForRole = normalizeCommitteeHeadPeople(getCommitteeJsonValue($headPeople, $role, []));
          if (in_array($name, $headPeopleForRole, true)) {
            echo '<span class="rr-trainer-role-pill rr-committee-responsible-pill">Huvudansvarig</span>';
          }
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($role === 'Kursadministrationskommitté' ? 'Kursadministration' : $role, ENT_QUOTES, 'UTF-8') . '</span>';
          $personSections = array_keys($roleSectionNames[$name] ?? []);
          if ($danceRoleKey === '') {
            $personSections = [];
          }
          foreach ($personSections as $sectionName) {
            $sectionClass = $sectionName === 'West Coast Swing' ? 'wcs' : strtolower(strtr($sectionName, ['å'=>'a','ä'=>'a','ö'=>'o',' '=>'-']));
            echo '<span class="rr-trainer-role-pill rr-committee-section-pill rr-committee-section-pill--' . htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') . '">'
              . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</span>';
          }
          echo '</div></div></article>';
        }
        echo '</div>';
      }

      echo '</div>';
    }

    echo '</div>';
    echo '</section>';
  }

  function showCommitteeRoles(array $roles, array $peopleCatalog): void {
    foreach ($roles as $role => $names) {
      if ($role === 'Roll ej angiven' || isCommitteeTrainerRole($role)) {
        continue;
      }

      $names = array_values(array_filter(
        $names,
        static fn($name) => is_string($name) && trim($name) !== ''
      ));
      $roleId = 'rr-committee-role-' . md5($role);

      echo '<div class="rr-association-roster-block rr-people-role-block" aria-labelledby="' . $roleId . '">';
      echo '<h3 id="' . $roleId . '" class="rr-association-roster-title">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</h3>';
      echo '<p class="rr-association-roster-meta">' . ($names ? count($names) . ' personer' : 'Vakant') . '</p>';

      if (empty($names)) {
        echo '<div class="rr-people-vacant" role="status"><span>Vakant</span></div>';
      } else {
        echo '<div class="rr-board-grid rr-people-grid" aria-label="' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ' i kortformat">';
        foreach ($names as $name) {
          $person = $peopleCatalog[$name] ?? ['image' => '', 'thumbnailOffsetY' => 50];
          $personImage = trim((string) ($person['image'] ?? ''));
          $thumbFocusY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

          echo '<article class="rr-board-card">';
          echo '<div class="rr-board-photo-shell">';
          if ($personImage !== '') {
            echo '<img src="' . htmlspecialchars(productionPersonImageUrl($personImage), ENT_QUOTES, 'UTF-8')
              . '" alt="Porträtt av ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
              . '" class="rr-board-photo" style="--rr-thumb-focus-y: center ' . $thumbFocusY
              . '%; object-position: center ' . $thumbFocusY . '%;" loading="lazy" />';
          } else {
            echo '<div class="rr-board-photo-placeholder" role="img" aria-label="Bild saknas för '
              . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"><span>Bild saknas</span></div>';
          }
          echo '</div><div class="rr-board-card-content">';
          echo '<p class="rr-board-role">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</p>';
          echo '<h4 class="rr-board-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
          echo '</div></article>';
        }
        echo '</div>';
      }
      echo '</div>';
    }
  }

  $groups = getOrganisationCommitteeGroups();
  setCommitteeUiConfig(is_array($groups['UI'] ?? null) ? $groups['UI'] : []);
  $sections = getCommitteeJsonValue($groups, 'Sektioner', []);
  $danceRoles = getCommitteeJsonValue($groups, 'Danskommitte', []);

  $peopleCatalog = [];
  $board = getOrganisationPeopleWithAssignments('styrelsen');
  foreach ($board as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }
  $trainers = getOrganisationPeopleWithAssignments('tranare');
  foreach ($trainers as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }
  $committeeMembers = getOrganisationPeopleWithAssignments('kommitteer');
  foreach ($committeeMembers as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }

  foreach ($sections as $section => $assignments) {
    $sections[$section] = array_replace($danceRoles, $assignments);
  }

  $sectionAffiliations = [];
  foreach ($sections as $sectionName => $roles) {
    foreach ($roles as $names) {
      if (!is_array($names)) {
        continue;
      }
      foreach ($names as $name) {
        $name = trim((string) $name);
        if ($name !== '' && !in_array($sectionName, $sectionAffiliations[$name] ?? [], true)) {
          $sectionAffiliations[$name][] = $sectionName;
        }
      }
    }
  }

  $commonCommitteeHeadPeople = getCommitteeJsonValue(
    getCommitteeJsonValue($groups, 'UI', []),
    'Huvudansvariga',
    []
  );
  if (!is_array($commonCommitteeHeadPeople)) {
    $commonCommitteeHeadPeople = [];
  }

  $committeeUniquePeople = [];
  $committeeRoleAssignments = 0;

  foreach ($sections as $sectionRoles) {
    if (!is_array($sectionRoles)) {
      continue;
    }
    foreach ($sectionRoles as $roleNames) {
      if (!is_array($roleNames)) {
        continue;
      }
      foreach ($roleNames as $name) {
        $name = trim((string) $name);
        if ($name === '') {
          continue;
        }
        $committeeUniquePeople[$name] = true;
        $committeeRoleAssignments++;
      }
    }
  }

  foreach ($groups['Föreningsgemensamma roller'] ?? [] as $roleNames) {
    if (!is_array($roleNames)) {
      continue;
    }
    foreach ($roleNames as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      $committeeUniquePeople[$name] = true;
      $committeeRoleAssignments++;
    }
  }

  foreach (['Ungdomskommitté', 'Teknikkommitté', 'Festkommitté'] as $supportGroupName) {
    foreach ($groups[$supportGroupName] ?? [] as $roleNames) {
      if (!is_array($roleNames)) {
        continue;
      }
      foreach ($roleNames as $name) {
        $name = trim((string) $name);
        if ($name === '') {
          continue;
        }
        $committeeUniquePeople[$name] = true;
        $committeeRoleAssignments++;
      }
    }
  }

  $committeeMeta = getCommitteeJsonValue(getCommitteeJsonValue($groups, 'UI', []), 'meta', []);
  $committeeUpdated = is_array($committeeMeta) ? trim((string) ($committeeMeta['senastUppdaterad'] ?? '')) : '';

  include_once '../../../includes/header.php';
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Kommittéer</span>
      </div>
      <section class="rr-association-layout" aria-labelledby="kommitteer-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Roller och uppdrag</p>
          <h1 id="kommitteer-heading">Kommittéer</h1>
          <p class="rr-association-lead">Här hittar du föreningens kommittéer och deras ansvariga personer, grupperade enligt <a href="/foreningen/styrande-dokument/dkrr-004-organisation-och-rollbeskrivning#kap4">DKRR-004 organisationens rollbeskrivning</a>.</p>
          <p class="rr-association-lead">Om du vill uppdatera något på sidan, kontakta oss via <a href="mailto:info@rockrullarna.se" title="Kontakta Rockrullarna om uppdateringar">info@rockrullarna.se</a>.</p>
          <p class="rr-association-lead">Ser du en vakant position är du varmt välkommen att höra av dig om du vill hjälpa till i den. Det kan finnas flera personer i samma roll, och ju fler vi är som engagerar oss ideellt desto enklare och roligare blir det att träffas och samarbeta.</p>
          <div class="rr-trainer-highlights rr-committee-highlights" aria-label="Översikt av kommittéer">
            <div class="rr-trainer-highlight">
              <strong><?php echo count($committeeUniquePeople); ?></strong>
              <span>unika personer</span>
            </div>
            <div class="rr-trainer-highlight">
              <strong><?php echo $committeeRoleAssignments; ?></strong>
              <span>rolltilldelningar</span>
            </div>
            <div class="rr-trainer-highlight">
              <strong>3</strong>
              <span>huvudgrupper</span>
            </div>
            <?php if ($committeeUpdated !== '') { ?>
              <div class="rr-trainer-highlight">
                <strong><?php echo htmlspecialchars($committeeUpdated); ?></strong>
                <span>senast uppdaterad</span>
              </div>
            <?php } ?>
          </div>
        </div>

        <aside class="rr-association-card rr-association-card--aside" aria-labelledby="kommitteer-lankar-heading">
          <p class="rr-style-label" aria-hidden="true">Fler organisationssidor</p>
          <h2 id="kommitteer-lankar-heading">Andra uppdrag</h2>
          <div class="rr-association-meta">
            <a class="rr-association-meta-item rr-association-meta-link" href="/foreningen/organisation/styrelsen" title="Se styrelsen och dess ledamöter">
              <strong>Styrelsen</strong>
              <p>Se styrelsen och dess ledamöter</p>
            </a>
            <a class="rr-association-meta-item rr-association-meta-link" href="/foreningen/organisation/tranare" title="Se tränare och assistenter med bilder">
              <strong>Tränarteamet</strong>
              <p>Se tränare och assistenter med bilder</p>
            </a>
          </div>
        </aside>
      </section>

      <section id="innehallsforteckning" class="rr-association-card rr-association-card--section rr-committee-toc-card" aria-labelledby="innehallsforteckning-heading">
        <p class="rr-style-label" aria-hidden="true">Snabb navigering</p>
        <h2 id="innehallsforteckning-heading">Innehållsförteckning</h2>
        <nav class="rr-committee-toc" aria-label="Innehållsförteckning för kommittésidan">
          <div class="rr-committee-toc-section">
            <a class="rr-committee-toc-kapitel" href="#danskommittegrupper">Danskommittégrupper</a>
            <a class="rr-committee-toc-avsnitt" href="#bugg-kommitte">Bugg</a>
            <a class="rr-committee-toc-avsnitt" href="#fox-kommitte">Fox</a>
            <a class="rr-committee-toc-avsnitt" href="#wcs-kommitte">West Coast Swing</a>
          </div>
          <div class="rr-committee-toc-section">
            <a class="rr-committee-toc-kapitel" href="#gemensammadanskommitteer">Gemensamma danskommittéer</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-tranarkommitte">Tränarkommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-kursadministrationskommitte">Kursadministrationskommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-marknadsforingskommitte">Marknadsföringskommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-tavlingskommitte">Tävlingskommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-socialdanskommitte">Socialdanskommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#committee-musikkommitte">Musikkommitté</a>
          </div>
          <div class="rr-committee-toc-section">
            <a class="rr-committee-toc-kapitel" href="#foreningsgemensammastodfunktioner">Föreningsgemensamma stödfunktioner</a>
            <a class="rr-committee-toc-avsnitt" href="#support-ansvarigaroller">Ansvariga roller</a>
            <a class="rr-committee-toc-avsnitt" href="#support-ekonomikommitte">Ekonomikommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#support-eventkommitte">Eventkommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#support-ungdomskommitte">Ungdomskommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#support-festkommitte">Festkommitté</a>
            <a class="rr-committee-toc-avsnitt" href="#support-teknikkommitte">Teknikkommitté</a>
          </div>
        </nav>
      </section>

      <section id="danskommittegrupper" class="rr-association-card rr-association-card--section" aria-labelledby="danskommittegrupper-heading">
        <p class="rr-style-label" aria-hidden="true">Dansstilar</p>
        <h2 id="danskommittegrupper-heading">Danskommittégrupper</h2>
        <?php $mainGroupDescription = getCommitteeMainGroupDescription('Danskommittégrupper'); ?>
        <?php if ($mainGroupDescription !== '') { ?>
          <p class="rr-association-lead"><?php echo htmlspecialchars($mainGroupDescription, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <div class="rr-trainer-sections rr-dance-committee-sections">
          <?php foreach (['Bugg', 'Fox', 'West Coast Swing'] as $sectionName) { ?>
            <?php showDanceCommitteeGroup($sectionName, getCommitteeJsonValue($sections, $sectionName, $danceRoles), $peopleCatalog); ?>
          <?php } ?>
        </div>
      </section>

      <?php
        $commonCommitteeRoles = [];
        foreach (getCommitteeJsonValue(getCommitteeJsonValue($groups, 'UI', []), 'GemensammadanskommitteRollOrdning', []) as $committeeName) {
          $commonCommitteeRoles[(string) $committeeName] = [];
        }
        showCommitteeCards('Gemensamma danskommittéer', $commonCommitteeRoles, $peopleCatalog, $sectionAffiliations, $commonCommitteeHeadPeople, $sections);
      ?>
      <?php showSupportFunctionsGroup($groups, $peopleCatalog, $commonCommitteeHeadPeople); ?>
    </div>
    <script>
      (() => {
        const tocLinks = document.querySelectorAll('.rr-committee-toc a[href^="#"]');
        tocLinks.forEach((link) => {
          link.addEventListener('click', (event) => {
            const target = document.querySelector(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            const headerOffset = 120;
            const top = target.getBoundingClientRect().top + window.scrollY - headerOffset;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            history.replaceState(null, '', link.getAttribute('href'));
          });
        });
      })();
    </script>
    <script src="/filer/js/personbilder.js"></script>
    <script src="/filer/js/till-topp.js"></script>
<?php
  include_once '../../../includes/footer.php';
?>
