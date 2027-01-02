import { test, expect } from '@playwright/test';

test.describe('Innehåll på sidan', () => {
  test('links to all content headings and marks the active section', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const headings = page.locator('#ContentStart h1, #ContentStart h2, #ContentStart h3, #ContentStart h4');
    const links = toc.locator('.rr-page-toc-link');
    const headingCount = await headings.count();
    const firstH1Count = await page.locator('#ContentStart h1').count();
    const personNameHeadingCount = await page.locator('#ContentStart .rr-trainer-name, #ContentStart .rr-board-name').count();

    await expect(toc).toHaveAttribute('open', '');
    await expect(toc.locator('nav')).toHaveAttribute('aria-label', 'Innehåll på sidan');
    await expect(links).toHaveCount(headingCount - Math.min(firstH1Count, 1) - personNameHeadingCount);
    await expect(toc.locator('ol ol')).toHaveCount(1);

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
    await expect(links).toHaveCount(await headings.count() - 1 - await personNameHeadings.count());

    for (const heading of await personNameHeadings.all()) {
      await expect(links.filter({ hasText: (await heading.innerText()).trim() })).toHaveCount(0);
    }
  });

  test('uses the existing contents list and scroll-spy on curated pages', async ({ page }) => {
    await page.goto('/foreningen/organisation/kommitteer/');

    const existingToc = page.locator('.rr-committee-toc');

    await expect(existingToc).toBeVisible();
    await expect(page.locator('.rr-page-toc')).toHaveCount(0);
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
      '1. First section',
      '1.1. First subsection',
      '1.2. Second subsection',
      '1.2.1. Nested detail',
      '2. Second section',
      '2.1. Deep subsection',
    ]);
    await expect(links.filter({ hasText: 'Page title' })).toHaveCount(0);
    await expect(links.filter({ hasText: 'Trainer name' })).toHaveCount(0);
    await expect(links.filter({ hasText: 'Board member name' })).toHaveCount(0);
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
});
