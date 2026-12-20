import { test, expect } from '@playwright/test';

test('person-API:t returnerar gemensamma personer och kan kombinera filter', async ({ request }) => {
  const response = await request.get('/foreningen/organisation/personer/data.php');
  expect(response.ok()).toBeTruthy();
  expect(response.headers()['content-type']).toContain('application/json');

  const allPeople = await response.json();
  expect(allPeople.count).toBeGreaterThan(0);
  expect(allPeople.availableAssignments.length).toBeGreaterThan(0);
  expect(allPeople.data).toContainEqual(expect.objectContaining({
    name: 'Petra Johansson',
    assignments: expect.arrayContaining([
      expect.objectContaining({ section: 'Styrelsen', role: 'Ordförande', term: '2 år', assignmentId: expect.any(String) }),
    ]),
  }));

  const boardPeople = await request.get(
    '/foreningen/organisation/personer/data.php?person[]=Petra%20Johansson&person[]=Daniel%20Hjalmarsson&section=Styrelsen&role[]=Ordf%C3%B6rande&role[]=Vice%20ordf%C3%B6rande',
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
    '/foreningen/organisation/personer/data.php?person=jonas-arvidson&section=Fox&role=Tr%C3%A4nare',
  );
  const filteredTrainer = await trainer.json();
  expect(filteredTrainer.count).toBe(1);
  expect(filteredTrainer.data[0].name).toBe('Jonas Arvidson');
  expect(filteredTrainer.data[0].assignments).toEqual([
    expect.objectContaining({ section: 'Fox', role: 'Tränare', assignmentId: expect.any(String) }),
  ]);

  const committeeRole = await request.get(
    '/foreningen/organisation/personer/data.php?section=Bugg&role=Danskommitt%C3%A9ansvarig',
  );
  const filteredCommittee = await committeeRole.json();
  expect(filteredCommittee.data.map((person: { name: string }) => person.name)).toContain('Linnea Sohlberg Modin');
});

test('person-API:t tillåter endast GET', async ({ request }) => {
  const response = await request.post('/foreningen/organisation/personer/data.php');
  expect(response.status()).toBe(405);
  expect(response.headers().allow).toBe('GET');
});

test('personkatalogen håller uppdragen centralt och listar personer på översiktssidan', async ({ request }) => {
  const source = await (await request.get('/foreningen/organisation/personer/personer.json')).json();
  const personIds = source.people.map((person: { id: string }) => person.id);
  const assignmentIds = source.availableAssignments.map((assignment: { id: string }) => assignment.id);

  expect(new Set(personIds).size).toBe(personIds.length);
  expect(new Set(assignmentIds).size).toBe(assignmentIds.length);
  for (const person of source.people) {
    expect(person).not.toHaveProperty('role');
    expect(person).not.toHaveProperty('section');
    expect(person.assignments.length).toBeGreaterThan(0);
    for (const assignment of person.assignments) {
      expect(assignmentIds).toContain(assignment.assignmentId);
      expect(assignment).not.toHaveProperty('name');
    }
  }

  const page = await request.get('/foreningen/organisation/personer/');
  const html = await page.text();
  expect(page.headers()['content-type']).toContain('text/html');
  expect(html).toContain('Personer och uppdrag');
  expect(html).toContain('Petra Johansson');
  expect(html).toContain('Ordförande');
  expect(html).toContain('Tränare');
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
