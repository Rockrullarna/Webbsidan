<?php
  $header_title = "Revisorer - Organisation - Föreningen";
  $header_description = "Information om den ideella föreningens valberedning";

  $page_updated = "2026-12-20 13:37";
  $page_url = "/foreningen/organisation/revisorer";
  $page_contact_name = "Revisorerna";
  $page_contact_email = "ekonomi@rockrullarna.se";

  include_once __DIR__ . '/../../../includes/person-data.php';
  $auditors = getOrganisationPeopleWithAssignments('revisorer');

  include_once '../../../includes/header.php'
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../../">Rockrullarna.se</a> / <a href="../../">Föreningen</a> / <a href="../">Organisation</a> / <span>Revisorer</span>
      </div>

      <section class="rr-association-layout" aria-labelledby="revisorer-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Oberoende granskning</p>
          <h1 id="revisorer-heading">Revisorer</h1>
          <p class="rr-association-lead">Revisorernas uppgift är att årligen granska föreningens räkenskaper och förvaltning. De ska vara oberoende i sitt uppdrag och ha tillgång till det underlag som behövs för revisionen.</p>
        </div>

        <aside class="rr-association-card rr-association-card--aside" aria-labelledby="revisorer-kontakt-heading">
          <p class="rr-style-label" aria-hidden="true">Kontakt</p>
          <h2 id="revisorer-kontakt-heading">Nå revisorerna</h2>
          <div class="rr-association-meta">
            <a class="rr-association-meta-item rr-association-meta-link" href="mailto:ekonomi@rockrullarna.se" title="Mejla till ekonomi@rockrullarna.se">
              <strong>Ekonomi</strong>
              <p>ekonomi@rockrullarna.se</p>
            </a>
            <a class="rr-association-meta-item rr-association-meta-link" href="mailto:styrelsen@rockrullarna.se" title="Mejla till styrelsen@rockrullarna.se">
              <strong>Styrelsen</strong>
              <p>styrelsen@rockrullarna.se</p>
            </a>
          </div>
        </aside>
      </section>

      <section class="rr-association-card rr-association-card--section" aria-labelledby="revisorer-uppdrag-heading">
        <p class="rr-style-label" aria-hidden="true">Uppdrag och mandatperiod</p>
        <h2 id="revisorer-uppdrag-heading">Revisorernas arbete 2026-2027</h2>
        <div class="rr-association-prose">
          <p>Revisorerna har rätt att fortlöpande ta del av föreningens räkenskaper, årsmötes- och styrelseprotokoll och övriga handlingar som kan tänkas behövas för revisionen.</p>
          <p>Föreningens räkenskaper för det senaste verksamhets- och räkenskapsåret ska vara revisorerna tillhanda <strong>senast en månad</strong> före årsmötet.</p>
          <p>Revisorerna ska granska styrelsens förvaltning och räkenskaper för det senaste verksamhets- och räkenskapsåret samt överlämna revisionsberättelse till styrelsen senast 14 dagar före årsmötet.</p>
          <p>Revisorerna ska även granska att styrelsen följer föreningens stadgar och de beslut som årsmötet fattat.</p>
        </div>
        <ul class="rr-association-inline-list">
          <?php foreach ($auditors as $person) { ?>
            <?php foreach ($person['assignments'] as $assignment) { ?>
              <li><strong><?php echo htmlspecialchars((string) $assignment['role'], ENT_QUOTES, 'UTF-8'); ?> (1 år):</strong> <?php echo htmlspecialchars((string) $person['name'], ENT_QUOTES, 'UTF-8'); ?></li>
            <?php } ?>
          <?php } ?>
        </ul>
      </section>
    </div>
<?php
  include_once '../../../includes/footer.php'
?>