<?php
  $header_title = "Kommittéer - Organisation - Föreningen";
  $header_description = "Kommittéer och ansvarsroller i Dansklubben Rockrullarna";
  $page_updated = "2026-12-19 22:11";
  $page_url = "/foreningen/organisation/kommitteer";
  $page_contact_name = "Styrelsen";
  $page_contact_email = "styrelsen@rockrullarna.se";

  function readCommitteeJson(string $file): array {
    $data = json_decode((string) @file_get_contents($file), true);
    return is_array($data) ? $data : [];
  }

  function clampCommitteeThumbnailOffset($value): int {
    if (!is_numeric($value)) {
      return 50;
    }

    $number = (int) round((float) $value);
    return max(0, min(100, $number));
  }

  function isCommitteeTrainerRole(string $role): bool {
    $role = mb_strtolower(trim($role), 'UTF-8');
    return str_contains($role, 'tränare')
      || str_contains($role, 'tränar')
      || str_contains($role, 'assistent')
      || str_contains($role, 'hjälpdansare');
  }

  function getCommitteePersonImageCatalog(array $peopleCatalog, string $name): array {
    return $peopleCatalog[$name] ?? ['image' => '', 'thumbnailOffsetY' => 50];
  }

  function getCommitteeProductionImageUrl(string $image): string {
    $image = trim($image);
    if ($image === '') {
      return '';
    }
    $marker = '/filer/bilder/webb/personer/';
    $markerIndex = strpos($image, $marker);
    if ($markerIndex !== false) {
      $image = substr($image, $markerIndex);
    }
    return 'https://rockrullarna.se' . $image;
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

  function getCommitteeRoleStyleClass(string $role): string {
    $roleStyleClasses = [
      'Danskommittéansvarig' => 'danskommitteansvarig',
      'Danskommitté' => 'danskommitte',
      'Tränar- och utbildningsansvarig' => 'tranar-utbildningsansvarig',
      'Kursadministratör' => 'kursadministrator',
      'Marknadsföringsansvarig (sociala media)' => 'marknadsforingsansvarig',
      'Tävlingsansvarig' => 'tavlingsansvarig',
      'Socialdansansvarig' => 'socialdansansvarig',
      'Socialdans' => 'socialdans',
      'Socialdansgrupp' => 'socialdansgrupp',
      'Socialdansgruppen' => 'socialdansgrupp',
      'Musikansvarig' => 'musikansvarig',
      'Musikgrupp' => 'musikgrupp',
      'Musikgruppen' => 'musikgrupp',
      'Ungdomskommittéansvarig' => 'ungdom-kommitteansvarig',
      'Ungdomskommittégrupp' => 'ungdom-kommittegrupp',
      'Teknikkommittéansvarig' => 'teknik-kommitteansvarig',
      'Teknikkommittégrupp' => 'teknik-kommittegrupp',
      'Festkommittéansvarig' => 'fest-kommitteansvarig',
      'Festkommittégrupp' => 'fest-kommittegrupp',
      'Musikgruppen' => 'musikgrupp',
    ];

    return $roleStyleClasses[$role] ?? 'committee-other';
  }

  function getCommitteeRoleLabel(string $role): string {
    $labels = [
      'Socialdansgrupp' => 'Socialdansgruppen',
      'Musikgrupp' => 'Musikgruppen',
    ];
    return $labels[$role] ?? $role;
  }

  function showDanceCommitteeGroup(string $sectionName, array $roles, array $peopleCatalog): void {
    $membersByName = [];

    foreach (($roles['Danskommittéansvarig'] ?? []) as $name) {
      $name = trim((string) $name);
      if ($name !== '') {
        $membersByName[$name] = [
          'name' => $name,
          'roles' => ['Danskommittéansvarig'],
        ];
      }
    }

    foreach (($roles['Socialdansansvarig'] ?? []) as $name) {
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

    foreach (($roles['Socialdans'] ?? []) as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      if (!isset($membersByName[$name])) {
        $membersByName[$name] = ['name' => $name, 'roles' => []];
      }
      $membersByName[$name]['roles'][] = 'Socialdansgruppen';
    }

    foreach (($roles['Danskommitté'] ?? []) as $name) {
      $name = trim((string) $name);
      if ($name === '') {
        continue;
      }
      if (!isset($membersByName[$name])) {
        $membersByName[$name] = ['name' => $name, 'roles' => []];
      }
      $membersByName[$name]['roles'][] = 'Danskommitté';
    }

    foreach ($roles as $role => $names) {
      if (!is_array($names) || in_array($role, ['Danskommitté', 'Danskommittéansvarig', 'Socialdansansvarig', 'Socialdans'], true)) {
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
      usort($member['roles'], 'compareCommitteeMemberRoles');
    }
    unset($member);
    usort($members, 'compareCommitteePeople');

    $sectionId = 'rr-dance-committee-' . md5($sectionName);
    $sectionClass = [
      'Barndans' => 'barndans',
      'Bugg' => 'bugg',
      'Fox' => 'fox',
      'West Coast Swing' => 'wcs',
    ][$sectionName] ?? 'committee';

    echo '<div id="' . htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') . '" class="rr-association-roster-block rr-trainer-section rr-trainer-section--' . htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') . ' rr-dance-committee-section rr-dance-committee-section--' . htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') . '" aria-labelledby="' . htmlspecialchars($sectionId . '-heading', ENT_QUOTES, 'UTF-8') . '">';
    echo '<div class="rr-trainer-section-header">';
    echo '<h3 id="' . htmlspecialchars($sectionId . '-heading', ENT_QUOTES, 'UTF-8') . '" class="rr-association-roster-title">' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</h3>';
    echo '<p class="rr-association-roster-meta">' . count($members) . ' personer</p>';
    echo '</div>';

    echo '<div class="rr-dance-role-overview" aria-label="Sektionsroller för ' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '">';
    $overviewRoles = [
      'Danskommittéansvarig',
      'Tränar- och utbildningsansvarig',
      'Kursadministratör',
      'Marknadsföringsansvarig (sociala media)',
      'Tävlingsansvarig',
      'Socialdansgruppen',
      'Socialdansansvarig',
      'Musikansvarig',
      'Musikgruppen',
    ];
    foreach ($overviewRoles as $role) {
      if ($role === 'Socialdansgruppen') {
        $names = [];
        foreach (['Socialdansansvarig', 'Socialdans'] as $socialRole) {
          foreach (is_array($roles[$socialRole] ?? null) ? $roles[$socialRole] : [] as $name) {
            $name = trim((string) $name);
            if ($name !== '' && !in_array($name, $names, true)) {
              $names[] = $name;
            }
          }
        }
      } elseif ($role === 'Musikgruppen') {
        $names = array_values(array_filter(
          is_array($roles['Musikgruppen'] ?? null) ? $roles['Musikgruppen'] : [],
          static fn($name) => is_string($name) && trim($name) !== ''
        ));
      } else {
        $names = array_values(array_filter(
          is_array($roles[$role] ?? null) ? $roles[$role] : [],
          static fn($name) => is_string($name) && trim($name) !== ''
        ));
      }
      $roleClass = getCommitteeRoleStyleClass($role);
      $vacantClass = empty($names) ? ' rr-trainer-role-pill--vacant' : '';
      $vacantText = 'Vakant – saknas';
      if ($role === 'Marknadsföringsansvarig (sociala media)' && $sectionName === 'West Coast Swing') {
        $vacantText = 'Vakant – Försöka rekrytera bland våra kursdeltagare';
      }

      echo '<div class="rr-dance-role-item">';
      echo '<span class="rr-dance-role-name">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . $vacantClass . '">'
        . htmlspecialchars($names ? implode(', ', $names) : $vacantText, ENT_QUOTES, 'UTF-8') . '</span>';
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
        $thumbFocusY = clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

        echo '<article class="rr-trainer-card">';
        echo '<div class="rr-trainer-photo-shell">';
        if ($personImage !== '') {
          echo '<img src="' . htmlspecialchars(getCommitteeProductionImageUrl($personImage), ENT_QUOTES, 'UTF-8')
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
            . htmlspecialchars((string) $role, ENT_QUOTES, 'UTF-8') . '</span>';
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
      echo '<span class="rr-dance-role-name">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . (empty($names) ? ' rr-trainer-role-pill--vacant' : '') . '">'
        . htmlspecialchars($names ? implode(', ', $names) : 'Vakant – saknas', ENT_QUOTES, 'UTF-8') . '</span>';
      echo '</div>';
    }
    echo '</div>';

    if (!empty($members)) {
      echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . ' i kortformat">';
      foreach ($members as $member) {
        $name = (string) $member['name'];
        $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
        $personImage = trim((string) ($person['image'] ?? ''));
        $thumbFocusY = clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

        echo '<article class="rr-trainer-card">';
        echo '<div class="rr-trainer-photo-shell">';
        if ($personImage !== '') {
          echo '<img src="' . htmlspecialchars(getCommitteeProductionImageUrl($personImage), ENT_QUOTES, 'UTF-8')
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
            . htmlspecialchars((string) $role, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</div></div></article>';
      }
      echo '</div>';
    }

    echo '</div></div>';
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
      echo '<span class="rr-dance-role-name">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</span>';
      echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--' . htmlspecialchars($roleClass, ENT_QUOTES, 'UTF-8') . $vacantClass . '">';
      echo htmlspecialchars($names ? implode(', ', $names) : 'Vakant – saknas', ENT_QUOTES, 'UTF-8');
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
      $thumbFocusY = clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50);
      echo '<article class="rr-trainer-card">';
      echo '<div class="rr-trainer-photo-shell">';
      if ($personImage !== '') {
        echo '<img src="' . htmlspecialchars(getCommitteeProductionImageUrl($personImage), ENT_QUOTES, 'UTF-8')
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
          . htmlspecialchars((string) $role, ENT_QUOTES, 'UTF-8') . '</span>';
      }
      echo '</div></div></article>';
    }
    echo '</div>';
    echo '</div></div>';
    echo '</section>';
  }

  function showCommitteeCards(string $groupName, array $roles, array $peopleCatalog, array $sectionAffiliations, array $headPeople, array $danceSections): void {
    echo '<section class="rr-association-card rr-association-card--section rr-committee-card-section" aria-labelledby="committee-' . md5($groupName) . '">';
    echo '<p class="rr-style-label" aria-hidden="true">Kommitté</p>';
    echo '<h2 id="committee-' . md5($groupName) . '">' . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '</h2>';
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
          foreach (is_array($danceSections[$sectionName][$danceRoleKey] ?? null) ? $danceSections[$sectionName][$danceRoleKey] : [] as $name) {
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
          $sectionNames = is_array($danceSections[$sectionName][$danceRoleKey] ?? null)
            ? $danceSections[$sectionName][$danceRoleKey]
            : [];
          foreach ($sectionNames as $sectionNamePerson) {
            $sectionNamePerson = trim((string) $sectionNamePerson);
            if ($sectionNamePerson !== '') {
              $roleSectionNames[$sectionNamePerson][$sectionName] = true;
            }
          }
        }
      }
      $roleClass = getCommitteeRoleStyleClass($role);
      $sectionId = 'rr-committee-role-' . md5($role);

      echo '<div class="rr-association-roster-block rr-trainer-section rr-committee-role-section" aria-labelledby="' . $sectionId . '">';
      echo '<div class="rr-trainer-section-header">';
      echo '<h3 id="' . $sectionId . '" class="rr-association-roster-title">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</h3>';
      echo '<div class="rr-committee-head-status">';
      if (isset($headPeople[$role]) && trim((string) $headPeople[$role]) !== '') {
        echo '<span class="rr-trainer-role-pill rr-committee-responsible-pill">Huvudansvarig: '
          . htmlspecialchars((string) $headPeople[$role], ENT_QUOTES, 'UTF-8') . '</span>';
      } else {
        echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Huvudansvarig: Vakant – saknas</span>';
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
            echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Vakant – saknas</span>';
            echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--committee-section rr-committee-section-pill--' . htmlspecialchars(strtolower(strtr($sectionName, ['å'=>'a','ä'=>'a','ö'=>'o',' '=>'-'])), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') . '</span>';
            echo '</div></div></article>';
          }
          echo '</div>';
        } else {
          echo '<div class="rr-dance-role-item rr-dance-role-item--vacant">';
          echo '<span class="rr-trainer-role-pill rr-trainer-role-pill--vacant">Vakant – saknas</span>';
          echo '</div>';
        }
      } else {
        echo '<div class="rr-trainer-grid rr-dance-committee-grid" aria-label="' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ' i kortformat">';
        foreach ($names as $name) {
          $name = trim((string) $name);
          $person = getCommitteePersonImageCatalog($peopleCatalog, $name);
          $personImage = trim((string) ($person['image'] ?? ''));
          $thumbFocusY = clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

          echo '<article class="rr-trainer-card">';
          echo '<div class="rr-trainer-photo-shell">';
          if ($personImage !== '') {
            echo '<img src="' . htmlspecialchars(getCommitteeProductionImageUrl($personImage), ENT_QUOTES, 'UTF-8')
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
          if (($headPeople[$role] ?? '') === $name) {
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
          $thumbFocusY = clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50);

          echo '<article class="rr-board-card">';
          echo '<div class="rr-board-photo-shell">';
          if ($personImage !== '') {
            echo '<img src="' . htmlspecialchars(getCommitteeProductionImageUrl($personImage), ENT_QUOTES, 'UTF-8')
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

  $groups = readCommitteeJson(__DIR__ . '/roller.json');
  $sections = $groups['Sektioner'] ?? [];
  $danceRoles = $groups['Danskommitté'] ?? [];

  $peopleCatalog = [];
  $board = readCommitteeJson(__DIR__ . '/../styrelsen/medlemmar-styrelsen.json');
  foreach ($board as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }
  $trainers = readCommitteeJson(__DIR__ . '/../tranare/klubbens-tranare.json');
  foreach ($trainers['data'] ?? [] as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampCommitteeThumbnailOffset($person['thumbnailOffsetY'] ?? 50),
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

  $commonCommitteeHeadPeople = $groups['Övriga kommittéer']['Huvudansvariga'] ?? [];
  if (!is_array($commonCommitteeHeadPeople)) {
    $commonCommitteeHeadPeople = [];
  }

  include_once '../../../includes/header.php';
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Kommittéer</span>
      </div>
      <script src="/filer/js/personbilder.js"></script>

      <section class="rr-association-layout" aria-labelledby="kommitteer-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Roller och uppdrag</p>
          <h1 id="kommitteer-heading">Kommittéer</h1>
          <p class="rr-association-lead">Här hittar du föreningens kommittéer och deras ansvariga personer, grupperade enligt <a href="/foreningen/styrande-dokument/dkrr-004-organisation-och-rollbeskrivning#kap4">organisationens rollbeskrivning</a>.</p>
        </div>

        <aside class="rr-association-card rr-association-card--aside" aria-labelledby="kommitteer-lankar-heading">
          <p class="rr-style-label" aria-hidden="true">Fler organisationssidor</p>
          <h2 id="kommitteer-lankar-heading">Andra uppdrag</h2>
          <div class="rr-association-meta">
            <div class="rr-association-meta-item">
              <strong>Styrelsen</strong>
              <p><a href="/foreningen/organisation/styrelsen">Se styrelsen och dess ledamöter</a></p>
            </div>
            <div class="rr-association-meta-item">
              <strong>Tränarteamet</strong>
              <p><a href="/foreningen/organisation/tranare">Se tränare och assistenter med bilder</a></p>
            </div>
          </div>
        </aside>
      </section>

      <section class="rr-association-card rr-association-card--section" aria-labelledby="danskommittegrupper-heading">
        <p class="rr-style-label" aria-hidden="true">Dansstilar</p>
        <h2 id="danskommittegrupper-heading">Danskommittégrupper</h2>
        <div class="rr-trainer-sections rr-dance-committee-sections">
          <?php foreach (['Bugg', 'Fox', 'West Coast Swing'] as $sectionName) { ?>
            <?php showDanceCommitteeGroup($sectionName, $sections[$sectionName] ?? $danceRoles, $peopleCatalog); ?>
          <?php } ?>
        </div>
      </section>

      <?php foreach ([
        'Ungdomskommitté' => 'Ungdomskommitté',
        'Teknikkommitté' => 'Teknikkommitté',
        'Festkommitté' => 'Festkommitté',
        'Ekonomikommitté' => 'Övriga kommittéer',
        'Gemensamma danskommittéer' => 'Övriga kommittéer',
        'Föreningsgemensamma roller' => 'Föreningsgemensamma roller',
      ] as $displayName => $sourceName) { ?>
        <?php if (!isset($groups[$sourceName]) || !is_array($groups[$sourceName])) continue; ?>
        <?php if ($displayName === 'Ungdomskommitté') { ?>
          <?php showStandaloneCommitteeGroup($displayName, $groups[$sourceName], $peopleCatalog); ?>
        <?php } elseif ($displayName === 'Teknikkommitté' || $displayName === 'Festkommitté') { ?>
          <?php showStandaloneCommitteeGroup($displayName, $groups[$sourceName], $peopleCatalog); ?>
        <?php } elseif ($displayName === 'Ekonomikommitté') { ?>
          <?php
            $economyRoles = $groups[$sourceName]['Ekonomikommitté'] ?? [];
            $economyHead = $commonCommitteeHeadPeople['Ekonomikommitté'] ?? '';
            $economicCommitteeRoles = [
              'Ekonomikommittéansvarig' => $economyHead !== '' ? [$economyHead] : [],
              'Ekonomikommittégrupp' => is_array($economyRoles) ? $economyRoles : [],
            ];
            showStandaloneCommitteeGroup('Ekonomikommitté', $economicCommitteeRoles, $peopleCatalog);
          ?>
        <?php } elseif ($displayName === 'Gemensamma danskommittéer') { ?>
          <?php
            $commonCommitteeRoles = $groups[$sourceName];
            unset($commonCommitteeRoles['Ekonomikommitté']);
            unset($commonCommitteeRoles['Huvudansvariga']);
            showCommitteeCards($displayName, $commonCommitteeRoles, $peopleCatalog, $sectionAffiliations, $commonCommitteeHeadPeople, $sections);
          ?>
        <?php } else { ?>
          <?php
            if ($displayName === 'Föreningsgemensamma roller') {
              showAssociationRolesGroup($groups[$sourceName], $peopleCatalog);
            } else {
              showCommitteeCards($displayName, $groups[$sourceName], $peopleCatalog, $sectionAffiliations, $commonCommitteeHeadPeople, $sections);
            }
          ?>
        <?php } ?>
      <?php } ?>
    </div>
<?php
  include_once '../../../includes/footer.php';
?>
