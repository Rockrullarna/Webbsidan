<?php
  $header_title = "Personer i föreningen - Organisation - Föreningen";
  $header_description = "Personer och roller i Dansklubben Rockrullarna";
  $page_updated = "2026-12-19 21:57";
  $page_url = "/foreningen/organisation/personer";
  $page_contact_name = "Styrelsen";
  $page_contact_email = "styrelsen@rockrullarna.se";

  function readPeopleJson(string $file): array {
    $data = json_decode((string) @file_get_contents($file), true);
    return is_array($data) ? $data : [];
  }

  function addRolePerson(array &$roles, string $role, string $name): void {
    $name = trim($name);
    if ($name !== '' && isset($roles[$role]) && !in_array($name, $roles[$role], true)) {
      $roles[$role][] = $name;
    }
  }

  function clampThumbnailOffsetPercent($value): int {
    if (!is_numeric($value)) {
      return 50;
    }

    $number = (int) round((float) $value);
    return max(0, min(100, $number));
  }

  function showPeopleRoles(array $roles, array $peopleCatalog): void {
    foreach ($roles as $role => $names) {
      if ($role === 'Roll ej angiven' && empty($names)) {
        continue;
      }
      $names = array_filter($names, static fn($name) => is_string($name) && trim($name) !== '');
      $roleId = 'rr-role-' . md5($role);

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
          $thumbFocusY = clampThumbnailOffsetPercent($person['thumbnailOffsetY'] ?? 50);

          echo '<article class="rr-board-card">';
          echo '<div class="rr-board-photo-shell">';
          if ($personImage !== '') {
            echo '<img src="https://rockrullarna.se' . htmlspecialchars($personImage, ENT_QUOTES, 'UTF-8')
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

  $groups = readPeopleJson(__DIR__ . '/roller.json');
  $sections = $groups['Sektioner'];
  unset($groups['Sektioner']);
  $danceRoles = $groups['Danskommitté'];
  unset($groups['Danskommitté']);

  $peopleCatalog = [];
  foreach (readPeopleJson(__DIR__ . '/../styrelsen/medlemmar-styrelsen.json') as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    addRolePerson($groups['Styrelse'], (string) ($person['role'] ?? ''), $name);
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampThumbnailOffsetPercent($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }
  foreach (readPeopleJson(__DIR__ . '/../valberedningen/medlemmar-valberedningen.json') as $person) {
    $role = (string) ($person['role'] ?? 'Roll ej angiven');
    $name = trim((string) ($person['name'] ?? ''));
    addRolePerson($groups['Valberedning'], isset($groups['Valberedning'][$role]) ? $role : 'Roll ej angiven', $name);
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampThumbnailOffsetPercent($person['thumbnailOffsetY'] ?? 50),
      ];
    }
  }
  foreach ($sections as $section => $assignments) {
    $sections[$section] = array_replace($danceRoles, $assignments);
  }
  $trainers = readPeopleJson(__DIR__ . '/../tranare/klubbens-tranare.json');
  foreach ($trainers['data'] ?? [] as $person) {
    $name = trim((string) ($person['name'] ?? ''));
    if ($name !== '') {
      $peopleCatalog[$name] = [
        'image' => trim((string) ($person['image'] ?? '')),
        'thumbnailOffsetY' => clampThumbnailOffsetPercent($person['thumbnailOffsetY'] ?? 50),
      ];
    }
    foreach ($person['assignments'] ?? [] as $assignment) {
      $section = $assignment['section'] ?? '';
      $role = $assignment['role'] ?? '';
      if (isset($sections[$section])) {
        addRolePerson($sections[$section], $role, $name);
      }
    }
  }

  include_once '../../../includes/header.php';
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Personer i föreningen</span>
      </div>
      <section class="rr-association-layout" aria-labelledby="personer-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Roller och ansvar</p>
          <h1 id="personer-heading">Personer i föreningen</h1>
          <p class="rr-association-lead">Här hittar du föreningens personer och roller, grupperade enligt <a href="/foreningen/styrande-dokument/dkrr-004-organisation-och-rollbeskrivning#kap4">organisationens rollbeskrivning</a>. En person kan ha flera uppdrag.</p>
        </div>

        <aside class="rr-association-card rr-association-card--aside" aria-labelledby="personer-lankar-heading">
          <p class="rr-style-label" aria-hidden="true">Fler översikter</p>
          <h2 id="personer-lankar-heading">Ledande grupper</h2>
          <div class="rr-association-meta">
            <div class="rr-association-meta-item">
              <strong>Tränare och assistenter</strong>
              <p><a href="/foreningen/organisation/tranare">Se tränarsidan med bilder</a></p>
            </div>
            <div class="rr-association-meta-item">
              <strong>Styrelse</strong>
              <p><a href="/foreningen/organisation/styrelsen">Se styrelsens mandatperiod</a></p>
            </div>
          </div>
        </aside>
      </section>

      <?php foreach (['Styrelse', 'Valberedning', 'Revisor'] as $group) { ?>
        <section class="rr-association-card rr-association-card--section">
          <h2><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></h2>
          <?php showPeopleRoles($groups[$group], $peopleCatalog); ?>
        </section>
      <?php } ?>

      <section class="rr-association-card rr-association-card--section">
        <h2>Danskommittéer och danssektioner</h2>
        <?php foreach ($sections as $section => $roles) { ?>
          <div class="rr-association-roster-block">
            <h3><?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?> – Danskommitté</h3>
            <?php showPeopleRoles($roles, $peopleCatalog); ?>
          </div>
        <?php } ?>
      </section>

      <?php foreach (['Ungdomskommitté', 'Teknikkommitté', 'Festkommitté', 'Föreningsgemensamma roller', 'Övriga kommittéer'] as $group) { ?>
        <section class="rr-association-card rr-association-card--section">
          <h2><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></h2>
          <?php showPeopleRoles($groups[$group], $peopleCatalog); ?>
        </section>
      <?php } ?>
    </div>
<?php
  include_once '../../../includes/footer.php';
?>
