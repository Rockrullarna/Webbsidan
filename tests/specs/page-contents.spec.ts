import { test, expect } from '@playwright/test';

test.describe('Innehåll på sidan', () => {
  test('links to all content headings and marks the active section', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const headings = page.locator('#ContentStart h1, #ContentStart h2, #ContentStart h3, #ContentStart h4');
    const links = toc.locator('.rr-page-toc-link');
    const headingCount = await headings.count();
    const personNameHeadingCount = await page.locator('#ContentStart .rr-trainer-name, #ContentStart .rr-board-name').count();

    await expect(toc).toHaveAttribute('open', '');
    await expect(toc.locator('nav')).toHaveAttribute('aria-label', 'Innehåll på sidan');
    await expect(links).toHaveCount(headingCount - personNameHeadingCount);
    await expect(toc.locator('ol ol')).toHaveCount(2);

    const targetLink = links.filter({ hasText: 'Vanliga frågor först' });
    await targetLink.click();

    await expect(targetLink).toHaveAttribute('aria-current', 'location');
    await expect(page).toHaveURL(/#vanliga-fragor-forst$/);

    const nextSectionLink = links.filter({ hasText: 'Rätt väg för rätt ärende' });
    await page.locator('#kontakt-vagar-heading').evaluate((heading) => heading.scrollIntoView());
    await expect(nextSectionLink).toHaveAttribute('aria-current', 'location');
  });

  test('can be opened with the keyboard on mobile and closes after navigation', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const summary = toc.locator('summary');

    await expect(toc).not.toHaveAttribute('open', '');
    await summary.focus();
    await page.keyboard.press('Enter');
    await expect(toc).toHaveAttribute('open', '');

    await toc.getByRole('link', { name: 'Praktisk information' }).click();

    await expect(toc).not.toHaveAttribute('open', '');
    await expect(page).toHaveURL(/#kontakt-uppgifter-heading$/);
  });

  test('includes level-four headings on pages that contain them', async ({ page }) => {
    await page.goto('/foreningen/organisation/styrelsen/');

    const headings = page.locator('#ContentStart h1, #ContentStart h2, #ContentStart h3, #ContentStart h4');
    const levelFourHeadings = page.locator('#ContentStart h4');
    const links = page.locator('.rr-page-toc-link');
    const personNameHeadings = page.locator('#ContentStart .rr-trainer-name, #ContentStart .rr-board-name');

    await expect(levelFourHeadings).not.toHaveCount(0);
    await expect(links).toHaveCount(await headings.count() - await personNameHeadings.count());

    for (const heading of await personNameHeadings.all()) {
      await expect(links.filter({ hasText: (await heading.innerText()).trim() })).toHaveCount(0);
    }
  });

  test('uses the existing contents list and scroll-spy on curated pages', async ({ page }) => {
    await page.goto('/foreningen/organisation/kommitteer/');

    const existingToc = page.locator('.rr-committee-toc');
    const pageToc = page.locator('.rr-page-toc');

    await expect(existingToc).toBeVisible();
    await expect(pageToc).toBeVisible();
    await expect(pageToc.locator('.rr-page-toc-link').first()).toHaveText('Kommittéer');
    await expect(existingToc.locator('a[aria-current="location"]')).toHaveCount(1);

    const nextLink = existingToc.locator('a[href^="#"]').nth(1);
    await nextLink.click();
    await expect(nextLink).toHaveAttribute('aria-current', 'location');
  });

  test('keeps skipped heading levels attached to the nearest shallower heading', async ({ page }) => {
    await page.goto('/');
    await page.setContent(`
      <main id="ContentStart">
        <h1>Page title</h1>
        <h2>First section</h2>
        <h4 class="rr-trainer-name">Trainer name</h4>
        <h3>First subsection</h3>
        <h3>Second subsection</h3>
        <h4>Nested detail</h4>
        <h2>Second section</h2>
        <h3>Deep subsection</h3>
        <h4 class="rr-board-name">Board member name</h4>
      </main>
    `);
    await page.addScriptTag({ url: '/filer/js/page-contents.js' });

    const links = page.locator('.rr-page-toc-link');

    await expect(links).toHaveText([
      'Page title',
      '1. First section',
      '1.1. First subsection',
      '1.2. Second subsection',
      '1.2.1. Nested detail',
      '2. Second section',
      '2.1. Deep subsection',
    ]);
    await expect(links.filter({ hasText: 'Trainer name' })).toHaveCount(0);
    await expect(links.filter({ hasText: 'Board member name' })).toHaveCount(0);
  });

  test('keeps headings with duplicate IDs as separate active links', async ({ page }) => {
    await page.goto('/');
    await page.setContent(`
      <main id="ContentStart">
        <h1>Page title</h1>
        <h2 id="shared-heading">First section</h2>
        <div style="height: 900px"></div>
        <h2 id="shared-heading">Second section</h2>
      </main>
    `);
    await page.addScriptTag({ url: '/filer/js/page-contents.js' });

    const links = page.locator('.rr-page-toc-link');

    await expect(links).toHaveText([
      'Page title',
      '1. First section',
      '2. Second section',
    ]);
    await expect(links.nth(1)).toHaveAttribute('href', '#shared-heading');
    await expect(links.nth(2)).toHaveAttribute('href', '#shared-heading-2');

    await page.locator('#shared-heading').evaluate((heading) => heading.scrollIntoView({ block: 'start' }));
    await expect(links.nth(1)).toHaveAttribute('aria-current', 'location');
    await expect(page.locator('.rr-page-toc-link[aria-current="location"]')).toHaveCount(1);
  });

  test('shows a fixed, collapsible contents control on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const summary = toc.locator('summary');

    await expect(toc).not.toHaveAttribute('open', '');
    await expect(toc).toHaveCSS('position', 'fixed');
    await summary.click();
    await expect(toc).toHaveAttribute('open', '');
    await summary.click();
    await expect(toc).not.toHaveAttribute('open', '');
  });

  test('uses the collapsible contents control on a portrait tablet', async ({ page }) => {
    await page.setViewportSize({ width: 800, height: 1024 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');

    await expect(toc).not.toHaveAttribute('open', '');
    await expect(toc).toHaveCSS('position', 'fixed');
    await toc.locator('summary').click();
    await expect(toc).toHaveAttribute('open', '');
  });

  test('keeps the compact contents sidebar at the right on desktop', async ({ page }) => {
    await page.setViewportSize({ width: 1600, height: 1000 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const main = page.locator('#ContentStart');

    await expect(toc).toHaveAttribute('open', '');
    await expect(toc).toHaveCSS('position', 'fixed');
    await expect(toc).toHaveCSS('right', '16px');
    await expect(main).toHaveClass(/rr-page-toc-layout/);

    const navbarZIndex = Number.parseInt(
      await page.locator('.navbar.fixed-top').evaluate((element) => getComputedStyle(element).zIndex),
      10,
    );
    const tocZIndex = Number.parseInt(
      await toc.evaluate((element) => getComputedStyle(element).zIndex),
      10,
    );
    const contentBounds = await main.evaluate((element) => {
      const bounds = element.getBoundingClientRect();
      const paddingRight = Number.parseFloat(getComputedStyle(element).paddingRight);
      return { width: bounds.width, contentRight: bounds.right - paddingRight };
    });
    const tocLeft = await toc.evaluate((element) => element.getBoundingClientRect().left);
    const fontSize = Number.parseFloat(
      await toc.locator('.rr-page-toc-link').first().evaluate((element) => getComputedStyle(element).fontSize),
    );

    expect(navbarZIndex).toBeGreaterThan(tocZIndex);
    expect(contentBounds.width).toBeGreaterThan(1320);
    expect(contentBounds.contentRight).toBeLessThan(tocLeft);
    expect(fontSize).toBeLessThan(16);
  });

  test('shows the contents after a short desktop scroll and keeps the hero full width', async ({ page }) => {
    await page.setViewportSize({ width: 1600, height: 1000 });
    await page.goto('/');

    const main = page.locator('#ContentStart');
    const hero = main.locator('.rr-hero');
    const toc = main.locator('.rr-page-toc');

    await expect(main).toHaveClass(/rr-page-toc-home/);
    await expect(page.locator('#aktiviteter-heading')).toHaveCount(1);
    await expect(page.locator('#aktivitetskalender-heading')).toHaveCount(1);
    await expect(toc).toHaveCSS('visibility', 'hidden');

    const mainBounds = await main.boundingBox();
    const heroBounds = await hero.boundingBox();
    expect(heroBounds?.width).toBeGreaterThan((mainBounds?.width ?? 0) - 40);

    await page.evaluate(() => window.scrollTo(0, 750));
    await expect(toc).toHaveCSS('visibility', 'visible');

    await page.locator('#dansstilar-heading').evaluate((heading) => heading.scrollIntoView());
    await expect(toc).toHaveCSS('visibility', 'visible');
    const tocTopBeforeScroll = (await toc.boundingBox())?.y;

    await page.locator('#intro-heading').evaluate((heading) => heading.scrollIntoView());
    expect((await toc.boundingBox())?.y).toBe(tocTopBeforeScroll);
  });

  test('fades the home contents out above the hero and back in below it', async ({ page }) => {
    await page.setViewportSize({ width: 1600, height: 400 });
    await page.goto('/');

    const toc = page.locator('#ContentStart .rr-page-toc');

    await expect(toc).toHaveCSS('visibility', 'hidden');
    const transitionDurations = await toc.evaluate((element) => getComputedStyle(element).transitionDuration);
    expect(transitionDurations.split(',').some((duration) => Number.parseFloat(duration) > 0)).toBe(true);

    await page.evaluate(() => window.scrollTo(0, 750));
    await expect(toc).toHaveCSS('visibility', 'visible');
    await expect(toc).toHaveCSS('opacity', '1');

    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(toc).toHaveCSS('visibility', 'hidden');
    await expect(toc).toHaveCSS('opacity', '0');
  });
});
