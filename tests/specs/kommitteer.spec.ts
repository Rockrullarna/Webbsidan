import { test, expect } from '@playwright/test';

test('kommittésidan visar kommittéer men inte styrelse, valberedning eller tränarroller', async ({ page, request }) => {
  const root = '/foreningen/organisation';
  const roles = await (await request.get(`${root}/kommitteer/roller.json`)).json();

  await page.goto(`${root}/kommitteer/`);
  await expect(page.getByRole('heading', { name: 'Kommittéer', level: 1 })).toBeVisible();

  for (const group of ['Ungdomskommitté', 'Teknikkommitté', 'Festkommitté', 'Ekonomikommitté', 'Gemensamma danskommittéer', 'Föreningsgemensamma stödfunktioner']) {
    const section = page.locator('section').filter({ has: page.getByRole('heading', { name: group, exact: true }) });
    await expect(section).toBeVisible();
  }

  await expect(page.getByRole('heading', { name: 'Danskommittégrupper', exact: true, level: 2 })).toBeVisible();
  for (const sectionName of ['Bugg', 'Fox', 'West Coast Swing']) {
    await expect(page.getByRole('heading', { name: sectionName, exact: true, level: 3 })).toBeVisible();
  }
  const buggGroup = page.locator('.rr-dance-committee-section--bugg');
  await expect(buggGroup.locator('.rr-dance-role-overview')).toContainText('Socialdansgruppen');
  await expect(buggGroup.locator('.rr-trainer-role-pill--socialdansgrupp').first()).toBeVisible();
  await expect(buggGroup.locator('.rr-dance-role-overview')).toContainText('Thomas Modin');
  await expect(buggGroup.locator('.rr-dance-role-overview')).toContainText('Vakant – saknas');
  await expect(buggGroup.locator('.rr-trainer-role-pill--vacant').first()).toBeVisible();
  await expect(buggGroup.locator('.rr-trainer-card').first()).toContainText('Danskommittéansvarig');

  const wcsGroup = page.locator('.rr-dance-committee-section--wcs');
  await expect(wcsGroup).toContainText('Kalle Burbeck');
  await expect(wcsGroup).toContainText('Håkan Viklund');
  await expect(wcsGroup).toContainText('Elin Reuterwall');
  await expect(wcsGroup).toContainText('Annette Asplund');
  await expect(wcsGroup).toContainText('Gunnar Håkansson');
  await expect(wcsGroup).toContainText('Regina Holmberg');
  await expect(wcsGroup).toContainText('Daniel Stephansen');
  await expect(wcsGroup).toContainText('Vakant – saknas, rekrytering pågår');
  await expect(wcsGroup).toContainText('Alf Hulldin');
  const alfCard = wcsGroup.locator('.rr-trainer-card').filter({ hasText: 'Alf Hulldin' });
  await expect(alfCard).toContainText('Musikansvarig');

  const commonCommitteeSection = page.locator('section').filter({ has: page.getByRole('heading', { name: 'Gemensamma danskommittéer', exact: true }) });
  await expect(commonCommitteeSection).not.toContainText('Helena Luthman');
  await expect(commonCommitteeSection).toContainText('Huvudansvarig');
  await expect(commonCommitteeSection).toContainText('Tränarkommitté');
  await expect(commonCommitteeSection).toContainText('Thomas Modin');
  await expect(commonCommitteeSection).toContainText('Jens Wiklund');
  await expect(commonCommitteeSection).toContainText('Jonas Arvidson');
  await expect(commonCommitteeSection).toContainText('Kursadministration');
  await expect(commonCommitteeSection).toContainText('Huvudansvarig: Vakant – saknas');
  await expect(commonCommitteeSection).toContainText('Håkan Viklund');
  await expect(commonCommitteeSection).toContainText('Elin Reuterwall');

  const roleClassNames = [
    'danskommitteansvarig',
    'tranar-utbildningsansvarig',
    'kursadministrator',
    'marknadsforingsansvarig',
    'tavlingsansvarig',
    'socialdansansvarig',
    'socialdansgrupp',
  ];
  for (const roleClassName of roleClassNames) {
    await expect(buggGroup.locator(`.rr-trainer-role-pill--${roleClassName}`).first()).toBeVisible();
  }

  await expect(page.getByRole('heading', { name: 'Styrelse', exact: true })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Valberedning', exact: true })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Revisor', exact: true })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Tränare', exact: true, level: 3 })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Assistent', exact: true, level: 3 })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Hjälpdansare', exact: true, level: 3 })).toHaveCount(0);

  const supportFunctions = page.locator('#foreningsgemensammastodfunktioner');
  await expect(supportFunctions).toContainText('Dataskyddsombud');
  await expect(supportFunctions).toContainText('Jonas Arvidson');

  expect(roles.Sektionen).toBeUndefined();
});

test('organisationen länkar till kommittésidan', async ({ page }) => {
  await page.goto('/foreningen/organisation/');
  const committeeCard = page.locator('.rr-courses-link-card').filter({
    has: page.getByRole('heading', { name: 'Kommittéer', exact: true }),
  });
  await expect(committeeCard).toHaveAttribute('href', /kommitteer/);
  await expect(page.locator('.rr-org-diagram-grid')).toBeVisible();
  await expect(page.locator('.rr-org-diagram object[data="./bilder/organisationstradet.svg"]')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Organisationens roller', exact: true })).toHaveCount(0);
  await expect(page.locator('table')).toHaveCount(0);
  await expect(page.getByRole('link', { name: 'Strukturen', exact: true })).toHaveCount(0);

  await page.goto('/foreningen/organisation/kommitteer/');
  await expect(page.getByRole('heading', { name: 'Kommittéer', level: 1 })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Styrelsen', exact: false }).first()).toBeVisible();
  await expect(page.getByRole('link', { name: /Se tränare och assistenter med bilder/ })).toBeVisible();

  await page.goto('/foreningen/organisation/tranare/');
  await expect(page.getByRole('heading', { name: 'Tränare', level: 1 })).toBeVisible();
  await expect(page.getByRole('link', { name: /Se kommittéer och ansvarsroller/ })).toBeVisible();
  await expect(page.getByRole('link', { name: /Se styrelsen och dess ledamöter/ })).toBeVisible();
});
