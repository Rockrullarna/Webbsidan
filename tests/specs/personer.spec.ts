import { test, expect } from '@playwright/test';

test('person-API:t returnerar gemensamma personer och kan kombinera filter', async ({ request }) => {
  const response = await request.get('/foreningen/organisation/personer/');
  expect(response.ok()).toBeTruthy();
  expect(response.headers()['content-type']).toContain('application/json');

  const allPeople = await response.json();
  expect(allPeople.count).toBeGreaterThan(0);
  expect(allPeople.data).toContainEqual(expect.objectContaining({
    name: 'Petra Johansson',
    assignments: expect.arrayContaining([
      expect.objectContaining({ section: 'Styrelsen', role: 'Ordförande', term: '2 år' }),
    ]),
  }));

  const boardPeople = await request.get(
    '/foreningen/organisation/personer/?person[]=Petra%20Johansson&person[]=Daniel%20Hjalmarsson&section=Styrelsen&role[]=Ordf%C3%B6rande&role[]=Vice%20ordf%C3%B6rande',
  );
  const filteredPeople = await boardPeople.json();
  expect(filteredPeople.count).toBe(2);
  expect(filteredPeople.data.map((person: { name: string }) => person.name).sort()).toEqual([
    'Daniel Hjalmarsson',
    'Petra Johansson',
  ]);
  expect(filteredPeople.data.every((person: { assignments: Array<{ section: string; role: string }> }) =>
    person.assignments.every((assignment) => assignment.section === 'Styrelsen'),
  )).toBeTruthy();

  const trainer = await request.get(
    '/foreningen/organisation/personer/?person=jonas-arvidson&section=Fox&role=Tr%C3%A4nare',
  );
  const filteredTrainer = await trainer.json();
  expect(filteredTrainer.count).toBe(1);
  expect(filteredTrainer.data[0].name).toBe('Jonas Arvidson');
  expect(filteredTrainer.data[0].assignments).toEqual([
    { section: 'Fox', role: 'Tränare' },
  ]);

  const committeeRole = await request.get(
    '/foreningen/organisation/personer/?section=Bugg&role=Danskommitt%C3%A9ansvarig',
  );
  const filteredCommittee = await committeeRole.json();
  expect(filteredCommittee.data.map((person: { name: string }) => person.name)).toContain('Linnea Sohlberg Modin');
});

test('person-API:t tillåter endast GET', async ({ request }) => {
  const response = await request.post('/foreningen/organisation/personer/');
  expect(response.status()).toBe(405);
  expect(response.headers().allow).toBe('GET');
});

test('organisationssidorna visar personer från den gemensamma källan', async ({ request }) => {
  const pages = [
    ['/foreningen/organisation/valberedningen/', 'Martin Braf'],
    ['/foreningen/organisation/tranare/', 'Jonas Arvidson'],
    ['/foreningen/organisation/styrelsen/', 'Petra Johansson'],
    ['/foreningen/organisation/kommitteer/', 'Thomas Modin'],
    ['/foreningen/organisation/revisorer/', 'Revisorernas arbete'],
  ];

  for (const [path, expectedText] of pages) {
    const response = await request.get(path);
    expect(response.ok()).toBeTruthy();
    expect(await response.text()).toContain(expectedText);
  }
});
