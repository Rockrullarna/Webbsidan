(function () {
  var main = document.querySelector('#ContentStart');

  if (!main) {
    return;
  }

  var existingContentsNav = main.querySelector('.rr-committee-toc');

  if (existingContentsNav) {
    var existingLinks = Array.from(existingContentsNav.querySelectorAll('a[href^="#"]'))
      .map(function (link) {
        var targetId = link.getAttribute('href').slice(1);
        var target;

        try {
          target = document.getElementById(decodeURIComponent(targetId));
        } catch (error) {
          target = document.getElementById(targetId);
        }

        return target ? { link: link, target: target } : null;
      })
      .filter(Boolean);

    function updateExistingContentsActiveLink() {
      var navbar = document.querySelector('.navbar.fixed-top');
      var threshold = (navbar ? navbar.getBoundingClientRect().height : 0) + 80;
      var activeEntry = existingLinks[0];
      var activeTop = -Infinity;

      if (window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2) {
        activeEntry = existingLinks[existingLinks.length - 1];
      } else {
        existingLinks.forEach(function (entry) {
          var top = entry.target.getBoundingClientRect().top;

          if (top <= threshold && top > activeTop) {
            activeEntry = entry;
            activeTop = top;
          }
        });
      }

      existingLinks.forEach(function (entry) {
        var isCurrent = entry === activeEntry;

        entry.link.classList.toggle('active', isCurrent);

        if (isCurrent) {
          entry.link.setAttribute('aria-current', 'location');
        } else {
          entry.link.removeAttribute('aria-current');
        }
      });
    }

    var existingUpdateScheduled = false;
    window.addEventListener('scroll', function () {
      if (!existingUpdateScheduled) {
        window.requestAnimationFrame(function () {
          updateExistingContentsActiveLink();
          existingUpdateScheduled = false;
        });
        existingUpdateScheduled = true;
      }
    }, { passive: true });

    updateExistingContentsActiveLink();
  }

  if (main.querySelector('#navbar-scrollspy')) {
    return;
  }

  function getHeadingText(heading) {
    var headingCopy = heading.cloneNode(true);

    headingCopy.querySelectorAll('.anchor-link, [aria-hidden="true"]').forEach(function (element) {
      element.remove();
    });

    return headingCopy.textContent.replace(/\s+/g, ' ').trim();
  }

  var allHeadings = Array.from(main.querySelectorAll('h1, h2, h3, h4'));
  var headings = allHeadings
    .filter(function (heading) {
      return !heading.matches('.rr-trainer-name, .rr-board-name');
    })
    .filter(function (heading) {
      return getHeadingText(heading) !== '';
    });
  var headingLabels = headings.map(getHeadingText);

  if (headings.length === 0) {
    return;
  }

  function createHeadingId(heading, index) {
    if (heading.id) {
      return heading.id;
    }

    var baseId = headingLabels[index]
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '') || 'avsnitt-' + (index + 1);
    var id = baseId;
    var suffix = 2;

    while (document.getElementById(id) && document.getElementById(id) !== heading) {
      id = baseId + '-' + suffix;
      suffix += 1;
    }

    heading.id = id;
    return id;
  }

  var details = document.createElement('details');
  details.className = 'rr-page-toc';
  details.open = window.matchMedia('(min-width: 1280px)').matches;

  var summary = document.createElement('summary');
  summary.textContent = 'Innehåll på sidan';
  details.appendChild(summary);

  var nav = document.createElement('nav');
  nav.setAttribute('aria-label', 'Innehåll på sidan');

  var rootList = document.createElement('ol');
  var headingStack = [];
  var headingNumbers = [0, 0, 0];

  headings.forEach(function (heading, index) {
    var level = Number(heading.tagName.substring(1));
    var id = createHeadingId(heading, index);
    var numberingLevel = level - 2;
    var numbering = [];

    if (numberingLevel >= 0 && numberingLevel < headingNumbers.length) {
      for (var currentLevel = 0; currentLevel <= numberingLevel; currentLevel += 1) {
        if (headingNumbers[currentLevel] === 0) {
          headingNumbers[currentLevel] = 1;
        } else if (currentLevel === numberingLevel) {
          headingNumbers[currentLevel] += 1;
        }

        numbering.push(headingNumbers[currentLevel]);
      }

      for (var resetLevel = numberingLevel + 1; resetLevel < headingNumbers.length; resetLevel += 1) {
        headingNumbers[resetLevel] = 0;
      }
    }

    while (headingStack.length > 0 && headingStack[headingStack.length - 1].level >= level) {
      headingStack.pop();
    }

    var currentList = rootList;

    if (headingStack.length > 0) {
      var parentHeading = headingStack[headingStack.length - 1];

      if (!parentHeading.childList) {
        parentHeading.childList = document.createElement('ol');
        parentHeading.listItem.appendChild(parentHeading.childList);
      }

      currentList = parentHeading.childList;
    }

    var listItem = document.createElement('li');
    listItem.setAttribute('data-level', String(level));

    var link = document.createElement('a');
    link.className = 'rr-page-toc-link';
    link.href = '#' + encodeURIComponent(id);
    link.dataset.headingId = id;
    link.textContent = (numbering.length > 0 ? numbering.join('.') + '. ' : '') + headingLabels[index];

    listItem.appendChild(link);
    currentList.appendChild(listItem);
    headingStack.push({ level: level, listItem: listItem, childList: null });
  });

  nav.appendChild(rootList);
  details.appendChild(nav);
  main.insertBefore(details, main.firstChild);
  main.classList.add('rr-page-toc-layout');

  var pageHero = main.querySelector('.rr-hero');

  if (pageHero) {
    main.classList.add('rr-page-toc-home');
  }

  var desktop = window.matchMedia('(min-width: 1280px)');
  desktop.addEventListener('change', function (event) {
    details.open = event.matches;
  });

  function updatePageTocVisibility() {
    if (!pageHero) {
      return;
    }

    var navbar = document.querySelector('.navbar.fixed-top');
    var threshold = (navbar ? navbar.getBoundingClientRect().height : 0) + 16;
    var isPastHero = pageHero.getBoundingClientRect().bottom <= threshold;

    main.classList.toggle('rr-page-toc-visible', isPastHero);
  }

  function updateActiveHeading() {
    updatePageTocVisibility();

    var navbar = document.querySelector('.navbar.fixed-top');
    var threshold = (navbar ? navbar.getBoundingClientRect().height : 0) + 32;
    var currentHeading = headings[0];
    var currentTop = headings[0].getBoundingClientRect().top;

    if (window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2) {
      currentHeading = headings[headings.length - 1];
    } else {
      headings.forEach(function (heading) {
        var top = heading.getBoundingClientRect().top;

        if (top <= threshold && top > currentTop) {
          currentHeading = heading;
          currentTop = top;
        }
      });
    }

    nav.querySelectorAll('.rr-page-toc-link').forEach(function (link) {
      var isCurrent = link.dataset.headingId === currentHeading.id;

      link.classList.toggle('active', isCurrent);

      if (isCurrent) {
        link.setAttribute('aria-current', 'location');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  }

  var updateScheduled = false;
  window.addEventListener('scroll', function () {
    if (!updateScheduled) {
      window.requestAnimationFrame(function () {
        updateActiveHeading();
        updateScheduled = false;
      });
      updateScheduled = true;
    }
  }, { passive: true });
  window.addEventListener('resize', updatePageTocVisibility, { passive: true });

  nav.addEventListener('click', function (event) {
    var link = event.target.closest('.rr-page-toc-link');

    if (!link) {
      return;
    }

    if (!desktop.matches) {
      details.open = false;
    }

    var heading = document.getElementById(link.dataset.headingId);

    if (heading) {
      heading.setAttribute('tabindex', '-1');
      window.requestAnimationFrame(function () {
        heading.focus({ preventScroll: true });
        updateActiveHeading();
      });
    }
  });

  updateActiveHeading();
})();
