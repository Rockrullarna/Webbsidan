<?php
  include_once __DIR__ . '/../../../includes/person-data.php';

  $header_title = "Personer och uppdrag - Organisation - Föreningen";
  $header_description = "Personer med uppdrag i Dansklubben Rockrullarna";
  $page_updated = "2026-12-20";
  $page_url = "/foreningen/organisation/personer";
  $people = getOrganisationPeopleWithAssignments();
  usort($people, static fn($left, $right) => strcasecmp($left['name'], $right['name']));

  include_once '../../../includes/header.php';
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Personer</span>
      </div>

      <section class="rr-association-layout" aria-labelledby="people-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Föreningens uppdrag</p>
          <h1 id="people-heading">Personer och uppdrag</h1>
          <p class="rr-association-lead">Här visas personerna och deras uppdrag i föreningen. Personuppgifterna delas av organisationens sidor.</p>
          <p><a href="/foreningen/organisation/personer/data.php">Hämta persondata som JSON</a></p>
        </div>
      </section>

      <section class="rr-association-card rr-association-card--section" aria-label="Personer och deras uppdrag">
        <div class="rr-trainer-grid rr-dance-committee-grid">
          <?php foreach ($people as $person) { ?>
            <?php
              $name = (string) $person['name'];
              $image = trim((string) ($person['image'] ?? ''));
              $thumbnailOffsetY = clampPersonThumbnailOffset($person['thumbnailOffsetY'] ?? 50);
            ?>
            <article class="rr-trainer-card">
              <div class="rr-trainer-photo-shell">
                <?php if ($image !== '') { ?>
                  <img
                    src="<?php echo htmlspecialchars(productionPersonImageUrl($image), ENT_QUOTES, 'UTF-8'); ?>"
                    alt="Porträtt av <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                    class="rr-trainer-photo"
                    style="object-position: center <?php echo $thumbnailOffsetY; ?>%;"
                    loading="lazy"
                  />
                <?php } else { ?>
                  <div class="rr-board-photo-placeholder" role="img" aria-label="Bild saknas för <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
                    <span>Bild saknas</span>
                  </div>
                <?php } ?>
              </div>
              <div class="rr-trainer-card-content">
                <h2 class="rr-board-name"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h2>
                <ul class="rr-people-role-list">
                  <?php foreach ($person['assignments'] as $assignment) { ?>
                    <li>
                      <strong><?php echo htmlspecialchars((string) $assignment['role'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      — <?php echo htmlspecialchars((string) $assignment['section'], ENT_QUOTES, 'UTF-8'); ?>
                      <?php if (!empty($assignment['term'])) { ?>
                        (<?php echo htmlspecialchars((string) $assignment['term'], ENT_QUOTES, 'UTF-8'); ?>)
                      <?php } ?>
                    </li>
                  <?php } ?>
                </ul>
              </div>
            </article>
          <?php } ?>
        </div>
      </section>
    </div>
<?php
  include_once '../../../includes/footer.php';
?>
