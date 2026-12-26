import { test, expect } from '@playwright/test';

test.describe('Innehåll på sidan', () => {
  test('links to all content headings and marks the active section', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/kontakt/');

    const toc = page.locator('.rr-page-toc');
    const headings = page.locator('#ContentStart h1, #ContentStart h2, #ContentStart h3, #ContentStart h4');
    const links = toc.locator('.rr-page-toc-link');

    await expect(toc).toHaveAttribute('open', '');
    await expect(toc.locator('nav')).toHaveAttribute('aria-label', 'Innehåll på sidan');
    await expect(links).toHaveCount(await headings.count());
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

    await expect(levelFourHeadings).not.toHaveCount(0);
    await expect(links).toHaveCount(await headings.count());

    const firstLevelFourHeading = (await levelFourHeadings.first().innerText()).trim();
    await expect(links.filter({ hasText: firstLevelFourHeading })).toHaveCount(1);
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
        <h1>Top-level section</h1>
        <h3>Deep subsection</h3>
        <h2>Next subsection</h2>
      </main>
    `);
    await page.addScriptTag({ url: '/filer/js/page-contents.js' });

    const rootSection = page.locator('.rr-page-toc > nav > ol > li');
    const subsections = rootSection.locator(':scope > ol > li');

    await expect(subsections).toHaveCount(2);
    await expect(subsections.nth(0).locator('a')).toHaveText('Deep subsection');
    await expect(subsections.nth(1).locator('a')).toHaveText('Next subsection');
  });
});
