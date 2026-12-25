import { expect, test } from '@playwright/test';

async function signInManager(page: import('@playwright/test').Page) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('manager@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('a transport manager can assign, change and cancel a job from the calendar', async ({
  page,
}, testInfo) => {
  const registration = `WP JOB ${testInfo.project.name}`;

  await signInManager(page);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await page.getByRole('link', { name: 'Create vehicle' }).click();
  await page.getByLabel('Registration number').fill(registration);
  await page.getByLabel('Type', { exact: true }).selectOption({ label: 'Van' });
  await page.getByLabel('Group').selectOption({ label: 'Colombo' });
  await page.getByLabel('Fuel type').selectOption({ label: 'Diesel' });
  await page.getByLabel('Ownership').fill('Organisation');
  await page.getByLabel('Tank size').fill('70');
  await page.getByLabel('Current mileage').fill('12000');
  await page.getByRole('button', { name: 'Create vehicle' }).click();
  await expect(page.getByText('Vehicle created.')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Vehicle' })
    .getByRole('link', { name: 'Documents' })
    .click();
  await page.getByLabel('Document type').selectOption('insurance');
  await page.getByLabel('Number', { exact: true }).fill('INS-200');
  await page.getByLabel('Start date', { exact: true }).fill('2026-01-01');
  await page.getByLabel('Expiry date', { exact: true }).fill('2027-06-30');
  await page.getByLabel('File', { exact: true }).setInputFiles({
    name: 'insurance.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 test'),
  });
  await page.getByRole('button', { name: 'Add document' }).click();
  await expect(page.getByText('Document added.')).toBeVisible();
  await page.getByLabel('Document type').selectOption('revenue_licence');
  await page.getByLabel('Number', { exact: true }).fill('REV-200');
  await page.getByLabel('Start date', { exact: true }).fill('2026-01-01');
  await page.getByLabel('Expiry date', { exact: true }).fill('2027-06-30');
  await page.getByLabel('File', { exact: true }).setInputFiles({
    name: 'revenue.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 test'),
  });
  await page.getByRole('button', { name: 'Add document' }).click();
  await expect(page.getByText('REV-200')).toBeVisible();

  await page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Jobs' }).click();
  await expect(page.getByRole('heading', { name: 'Jobs' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'By vehicle' })).toBeVisible();
  await page.getByRole('link', { name: 'By driver' }).click();
  await expect(page.getByRole('link', { name: 'By driver' })).toBeVisible();
  const driverLeave = page.getByRole('listitem').filter({ hasText: 'Nimal Perera' });
  await driverLeave.getByRole('button', { name: 'Mark on leave' }).click();
  await expect(driverLeave.getByText('On leave or not working')).toBeVisible();
  await driverLeave.getByRole('button', { name: 'Mark working' }).click();
  await expect(driverLeave.getByRole('button', { name: 'Mark on leave' })).toBeVisible();

  await page.getByRole('link', { name: 'Assign job' }).click();
  await expect(page.getByRole('heading', { name: 'Assign job' })).toBeVisible();
  await page.getByLabel('Purpose').fill('Office run');
  await page.getByLabel('Destination').fill('Kandy');
  await page.getByLabel('Planned start').fill('2026-12-25T08:00');
  await page.getByLabel('Planned end').fill('2026-12-25T12:00');
  await page.getByLabel('Vehicle').selectOption({ label: registration });
  await page.getByRole('button', { name: 'Assign job' }).click();
  await expect(page.getByText('Job assigned.')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Office run' })).toBeVisible();

  await page.getByLabel('Destination').fill('Galle');
  await page.getByRole('button', { name: 'Save changes' }).click();
  await expect(page.getByText('Job updated.')).toBeVisible();
  await expect(page.getByText('Galle')).toBeVisible();

  await page.getByLabel('Reason').fill('Trip called off');
  await page.getByRole('button', { name: 'Cancel job' }).click();
  await expect(page.getByText('Job cancelled.')).toBeVisible();
  await expect(page.getByText('This job is cancelled: Trip called off')).toBeVisible();

  await page.getByRole('link', { name: 'Back to jobs' }).click();
  await page.getByRole('link', { name: 'By vehicle' }).click();
  await expect(page.getByRole('columnheader', { name: registration, exact: true })).toBeVisible();
});

test('a clerk cannot open the jobs screen', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await page.goto('/jobs');
  await expect(page.getByRole('heading', { name: 'Jobs' })).toHaveCount(0);
});
