import { test, expect } from '@playwright/test';

test('personöversikten visar befintliga uppdrag och vakanta roller', async ({ page, request }) => {
  const root = '/foreningen/organisation';
  const roles = await (await request.get(`${root}/personer/roller.json`)).json();
  const board = await (await request.get(`${root}/styrelsen/medlemmar-styrelsen.json`)).json();
  const trainers = await (await request.get(`${root}/tranare/klubbens-tranare.json`)).json();
  const committee = await (await request.get(`${root}/valberedningen/medlemmar-valberedningen.json`)).json();

  expect(Object.keys(roles.Danskommitté)).toEqual(expect.arrayContaining([
    'Danskommittéansvarig', 'Tränar- och utbildningsansvarig', 'Kursadministratör',
    'Marknadsföringsansvarig (sociala media)', 'Tävlingsansvarig', 'Tävlingsverksamhet',
    'Socialdansansvarig', 'Musikansvarig', 'Tränare', 'Assistent', 'Hjälpdansare',
  ]));
  expect(Object.keys(roles.Styrelse)).toEqual(expect.arrayContaining([
    'Firmatecknare', 'Ordförande', 'Vice ordförande', 'Ledamot', 'Suppleant', 'Sekreterare', 'Kassör',
  ]));
  expect(Object.keys(roles['Föreningsgemensamma roller'])).toEqual(expect.arrayContaining([
    'Rollutbildningsansvarig', 'Bidragsansvarig', 'Marknadsföringsansvarig', 'Lokalansvarig', 'Dataskyddsombud', 'Café och receptionsansvarig',
  ]));
  await page.goto(`${root}/personer/`);
  await expect(page.getByRole('heading', { name: 'Personer i föreningen', level: 1 })).toBeVisible();
  for (const group of ['Styrelse', 'Valberedning', 'Revisor', 'Ungdomskommitté', 'Teknikkommitté', 'Festkommitté', 'Föreningsgemensamma roller']) {
    const section = page.locator('section').filter({ has: page.getByRole('heading', { name: group, exact: true }) });
    await expect(section).toBeVisible();
    for (const role of Object.keys(roles[group]).filter(role => role !== 'Roll ej angiven')) {
      await expect(section.getByRole('rowheader', { name: role, exact: true })).toBeVisible();
    }
  }
  for (const sectionName of ['Bugg', 'Fox', 'West Coast Swing']) {
    const section = page.locator('.rr-association-roster-block').filter({ has: page.getByRole('heading', { name: `${sectionName} – Danskommitté` }) });
    for (const role of Object.keys(roles.Danskommitté)) {
      await expect(section.getByRole('rowheader', { name: role, exact: true })).toBeVisible();
    }
    for (const name of roles.Sektioner[sectionName].Danskommitté) {
      await expect(section.getByRole('row').filter({ has: page.getByRole('rowheader', { name: 'Danskommitté', exact: true }) })).toContainText(name);
    }
  }
  await expect(page.getByRole('row').filter({ has: page.getByRole('rowheader', { name: 'Dataskyddsombud' }) })).toContainText('Vakant');
  for (const person of [...board, ...committee, ...trainers.data]) {
    await expect(page.locator('main')).toContainText(person.name);
  }
  for (const names of Object.values(roles.Revisor) as string[][]) {
    for (const name of names) {
      await expect(page.locator('main')).toContainText(name);
    }
  }
});

test('navigation och befintliga tränarlänkar fungerar', async ({ page }) => {
  await page.goto('/foreningen/organisation/');
  await expect(page.getByRole('link', { name: 'Personer i föreningen' }).first()).toHaveAttribute('href', /personer/);
  await page.goto('/foreningen/organisation/tranare/#fox');
  await expect(page.locator('#fox')).toBeVisible();
  await expect(page.locator('#fox')).not.toContainText('Socialdans');
  await expect(page.getByRole('link', { name: 'personer och roller i föreningen' })).toBeVisible();
});
