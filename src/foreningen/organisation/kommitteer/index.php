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

  $groups = readCommitteeJson(__DIR__ . '/roller.json');
  $sections = $groups['Sektioner'] ?? [];
  $danceRoles = $groups['Danskommitté'] ?? [];

  $peopleCatalog = [];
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

      <section class="rr-association-card rr-association-card--section">
        <h2>Danskommittéer och danssektioner</h2>
        <?php foreach ($sections as $section => $roles) { ?>
          <div class="rr-association-roster-block">
            <h3><?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?> – Danskommitté</h3>
            <?php showCommitteeRoles($roles, $peopleCatalog); ?>
          </div>
        <?php } ?>
      </section>

      <?php foreach (['Ungdomskommitté', 'Teknikkommitté', 'Festkommitté', 'Föreningsgemensamma roller', 'Övriga kommittéer'] as $group) { ?>
        <?php if (!isset($groups[$group]) || !is_array($groups[$group])) continue; ?>
        <section class="rr-association-card rr-association-card--section">
          <h2><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></h2>
          <?php showCommitteeRoles($groups[$group], $peopleCatalog); ?>
        </section>
      <?php } ?>
    </div>
<?php
  include_once '../../../includes/footer.php';
?>
