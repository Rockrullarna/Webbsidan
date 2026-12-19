<?php
  $header_title = "Organisation - Föreningen";
  $header_description = "Vår ideella förenings organisationsträd";

  $page_updated = "2026-12-19 22:23";
  $page_url = "/foreningen/organisation";
  $page_contact_name = "Styrelsen";
  $page_contact_email = "styrelsen@rockrullarna.se";

  include_once '../../includes/header.php'
?>
    <div class="rr-page-shell rr-association-page">
      <div id="BreadCrumbsDiv">
        <a href="../../">Rockrullarna.se</a> / <a href="../">Föreningen</a> / <span>Organisation</span>
      </div>

      <section class="rr-association-layout" aria-labelledby="organisation-heading">
        <div class="rr-association-card rr-association-card--hero">
          <p class="rr-style-label" aria-hidden="true">Roller och ansvar</p>
          <h1 id="organisation-heading">Så är föreningen <em>organiserad</em></h1>
          <p class="rr-association-lead">
            Här hittar du en översikt av hur Rockrullarna är uppbyggd, vilka delar som ingår i
            organisationen och vilka roller som behövs för att verksamheten ska fungera.
          </p>
          <p class="rr-association-lead">
            Fullständig organisation, roll- och uppdragsbeskrivning finns i
            <a href="/foreningen/styrande-dokument/dkrr-004-organisation-och-rollbeskrivning" title="DKRR-004 Organisation och rollbeskrivning"><strong>DKRR-004 Organisation och rollbeskrivning</strong></a>.
          </p>
        </div>

        <aside class="rr-association-card rr-association-card--aside" aria-labelledby="organisation-snabblankar-heading">
          <p class="rr-style-label" aria-hidden="true">Utforska</p>
          <h2 id="organisation-snabblankar-heading">Viktiga delar</h2>
          <ul class="rr-association-list">
            <li><strong>Styrelsen</strong><br /><a href="./styrelsen" title="Styrelsen">Nuvarande styrelse</a></li>
            <li><strong>Valberedning och revisorer</strong><br /><a href="./valberedningen" title="Valberedningen">Valberedningen</a> och <a href="./revisorer" title="Revisorer">revisorer</a></li>
            <li><strong>Kommittéer</strong><br /><a href="./kommitteer" title="Kommittéer">Se kommittéer och ansvariga personer</a></li>
          </ul>
        </aside>
      </section>

      <section class="rr-association-card rr-association-card--section rr-org-diagrams" aria-labelledby="organisation-diagram-heading">
        <p class="rr-style-label" aria-hidden="true">Organisationsmodell</p>
        <h2 id="organisation-diagram-heading">Så hänger <em>organisationen</em> ihop</h2>

        <div class="rr-org-diagram-grid">
          <figure class="rr-org-diagram">
            <img
              src="./bilder/organisationstradet.svg"
              data-org-svg="./bilder/organisationstradet.svg"
              alt="Översikt av Rockrullarnas organisationsstruktur"
              loading="lazy"
            />
            <figcaption>Styrelse, danskommittéer och gemensamma kommittéer.</figcaption>
          </figure>
          <figure class="rr-org-diagram">
            <img
              src="./bilder/sektionernas-koppling-till-styrelsen.svg"
              data-org-svg="./bilder/sektionernas-koppling-till-styrelsen.svg"
              alt="Danssektionernas koppling till styrelsen"
              loading="lazy"
            />
            <figcaption>Danssektionernas samarbete med styrelsen och verksamheten.</figcaption>
          </figure>
          <figure class="rr-org-diagram rr-org-diagram--wide">
            <img
              src="./bilder/omrades-kommitteer.svg"
              data-org-svg="./bilder/omrades-kommitteer.svg"
              alt="Gemensamma områdeskommittéer"
              loading="lazy"
            />
            <figcaption>Gemensamma områdeskommittéer bildas över danssektionerna.</figcaption>
          </figure>
        </div>
      </section>

      <section class="rr-courses-links-section" aria-labelledby="organisation-links-heading">
        <div class="rr-courses-links-header">
          <div>
            <p class="rr-style-label" aria-hidden="true">Navigera vidare</p>
            <h2 id="organisation-links-heading">Sidor om <em>organisationen</em></h2>
          </div>
        </div>

        <div class="rr-courses-links-grid">
          <a class="rr-courses-link-card" href="./styrelsen" title="Se nuvarande styrelse">
            <span class="rr-courses-link-kicker">Nuvarande mandatperiod</span>
            <h3>Styrelsen</h3>
            <p>Se vilka som sitter i styrelsen just nu och hur du enklast kommer i kontakt med den.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
          <a class="rr-courses-link-card" href="./tidigare-styrelser" title="Se tidigare styrelser">
            <span class="rr-courses-link-kicker">Historik</span>
            <h3>Tidigare styrelser</h3>
            <p>Ta del av styrelsesammansättningar från tidigare årsmöten och mandatperioder.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
          <a class="rr-courses-link-card" href="./valberedningen" title="Läs om valberedningen">
            <span class="rr-courses-link-kicker">Valarbete</span>
            <h3>Valberedningen</h3>
            <p>Läs om uppdraget och hur du nominerar personer till styrelse och andra roller.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
          <a class="rr-courses-link-card" href="./revisorer" title="Läs om revisorerna">
            <span class="rr-courses-link-kicker">Granskning</span>
            <h3>Revisorer</h3>
            <p>Se vilka som granskar föreningens ekonomi och förvaltning samt hur revisionen fungerar.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
          <a class="rr-courses-link-card" href="./kommitteer" title="Se kommittéer">
            <span class="rr-courses-link-kicker">Kommittéer och roller</span>
            <h3>Kommittéer</h3>
            <p>Se kommittéer, ansvariga personer och uppdrag i föreningen.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
          <a class="rr-courses-link-card" href="./tranare" title="Se tränare och assistenter">
            <span class="rr-courses-link-kicker">Tränarteamet</span>
            <h3>Tränare och assistenter</h3>
            <p>Se klubbens tränare och assistenter uppdelade per dansstil.</p>
            <span class="rr-courses-link-arrow" aria-hidden="true">&rarr;</span>
          </a>
        </div>
      </section>

    </div>
    <script>
      (() => {
        const updateOrganizationDiagrams = () => {
          const theme = document.documentElement.getAttribute('data-bs-theme') || 'dark';
          document.querySelectorAll('img[data-org-svg]').forEach((image) => {
            const baseSource = image.dataset.orgSvg;
            const dotIndex = baseSource.lastIndexOf('.');
            const themedSource = theme === 'light'
              ? `${baseSource.slice(0, dotIndex)}-light.svg`
              : baseSource;
            if (image.getAttribute('src') !== themedSource) {
              image.setAttribute('src', themedSource);
            }
          });
        };

        updateOrganizationDiagrams();
        new MutationObserver(updateOrganizationDiagrams).observe(document.documentElement, {
          attributes: true,
          attributeFilter: ['data-bs-theme'],
        });
      })();
    </script>
<?php
  include_once '../../includes/footer.php'
?>