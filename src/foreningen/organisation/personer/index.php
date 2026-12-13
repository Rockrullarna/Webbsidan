<?php
  $header_title = "Personer i föreningen - Organisation - Föreningen";
  $header_description = "Personer och roller i Dansklubben Rockrullarna";
  $page_updated = "2026-12-13 22:39";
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

  function showPeopleRoles(array $roles): void {
    echo '<div class="rr-association-table"><table class="table table-striped"><thead><tr><th scope="col">Roll</th><th scope="col">Personer</th></tr></thead><tbody>';
    foreach ($roles as $role => $names) {
      if ($role === 'Roll ej angiven' && empty($names)) {
        continue;
      }
      $names = array_filter($names, static fn($name) => is_string($name) && trim($name) !== '');
      echo '<tr><th scope="row">' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . '</th><td>'
        . htmlspecialchars($names ? implode(', ', $names) : 'Vakant', ENT_QUOTES, 'UTF-8') . '</td></tr>';
    }
    echo '</tbody></table></div>';
  }

  $groups = readPeopleJson(__DIR__ . '/roller.json');
  $sections = $groups['Sektioner'];
  unset($groups['Sektioner']);
  $danceRoles = $groups['Danskommitté'];
  unset($groups['Danskommitté']);

  foreach (readPeopleJson(__DIR__ . '/../styrelsen/medlemmar-styrelsen.json') as $person) {
    addRolePerson($groups['Styrelse'], (string) ($person['role'] ?? ''), (string) ($person['name'] ?? ''));
  }
  foreach (readPeopleJson(__DIR__ . '/../valberedningen/medlemmar-valberedningen.json') as $person) {
    $role = (string) ($person['role'] ?? 'Roll ej angiven');
    addRolePerson($groups['Valberedning'], isset($groups['Valberedning'][$role]) ? $role : 'Roll ej angiven', (string) ($person['name'] ?? ''));
  }
  foreach ($sections as $section => $assignments) {
    $sections[$section] = array_replace($danceRoles, $assignments);
  }
  $trainers = readPeopleJson(__DIR__ . '/../tranare/klubbens-tranare.json');
  foreach ($trainers['data'] ?? [] as $person) {
    foreach ($person['assignments'] ?? [] as $assignment) {
      $section = $assignment['section'] ?? '';
      $role = $assignment['role'] ?? '';
      if (isset($sections[$section])) {
        addRolePerson($sections[$section], $role, (string) ($person['name'] ?? ''));
      }
    }
  }

  include_once '../../../includes/header.php';
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Personer i föreningen</span>
      </div>
      <section class="rr-association-card rr-association-card--hero" aria-labelledby="personer-heading">
        <p class="rr-style-label" aria-hidden="true">Roller och ansvar</p>
        <h1 id="personer-heading">Personer i föreningen</h1>
        <p class="rr-association-lead">Här hittar du föreningens personer och roller, grupperade enligt <a href="/foreningen/styrande-dokument/dkrr-004-organisation-och-rollbeskrivning#kap4">organisationens rollbeskrivning</a>. En person kan ha flera uppdrag.</p>
        <p>Se även <a href="/foreningen/organisation/tranare">tränare och assistenter med bilder</a>.</p>
      </section>

      <?php foreach (['Styrelse', 'Valberedning', 'Revisor'] as $group) { ?>
        <section class="rr-association-card rr-association-card--section">
          <h2><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></h2>
          <?php showPeopleRoles($groups[$group]); ?>
        </section>
      <?php } ?>

      <section class="rr-association-card rr-association-card--section">
        <h2>Danskommittéer och danssektioner</h2>
        <?php foreach ($sections as $section => $roles) { ?>
          <div class="rr-association-roster-block">
            <h3><?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?> – Danskommitté</h3>
            <?php showPeopleRoles($roles); ?>
          </div>
        <?php } ?>
      </section>

      <?php foreach (['Ungdomskommitté', 'Teknikkommitté', 'Festkommitté', 'Föreningsgemensamma roller', 'Övriga kommittéer'] as $group) { ?>
        <section class="rr-association-card rr-association-card--section">
          <h2><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></h2>
          <?php showPeopleRoles($groups[$group]); ?>
        </section>
      <?php } ?>
    </div>
<?php
  include_once '../../../includes/footer.php';
?>
