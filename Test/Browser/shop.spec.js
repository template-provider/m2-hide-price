import { expect, test } from '@playwright/test';

// What only a browser shows: the scripts of the shop calculate prices on their own when a customer chooses something.

const anyPrice = /\$\s?\d/;

async function logIn(page, email) {
  await page.goto('/default/customer/account/login/');
  // every page also contains a hidden pop-up with the same fields
  const form = page.locator('.login-container');
  await form.locator('[name="login[username]"]').fill(email);
  await form.locator('[name="login[password]"]').fill('Password-123');
  // a script replaces the form key of the cached page, before that the shop refuses the form
  await page.waitForFunction(() => {
    const key = document.cookie.match(/(?:^|; )form_key=([^;]+)/)?.[1];
    return key && document.querySelector('.login-container [name="form_key"]').value === key;
  });
  await form.getByRole('button', { name: 'Sign In' }).click();
  await expect(page).toHaveURL(/customer\/account\/$/);
}

// Magento shows options only for products that can be bought, so guests choose something in the view "no_price".

test('a guest chooses a variant and sees no price', async ({ page }) => {
  await page.goto('/no_price/configurable.html');
  const size = page.locator('#product-options-wrapper select');
  await expect(size.locator('option')).toHaveCount(3);
  await size.selectOption({ index: 2 });

  await expect(page.locator('.product-info-main .price-hidden')).toBeVisible();
  await expect(page.locator('main')).not.toContainText(anyPrice);
});

test('a guest chooses an option and sees no surcharge', async ({ page }) => {
  await page.goto('/no_price/simple.html');
  const engraving = page.locator('#product-options-wrapper select');
  await engraving.selectOption({ index: 1 });

  await expect(engraving.locator('option').nth(1)).toHaveText(/Engraving/);
  await expect(page.locator('main')).not.toContainText(anyPrice);
});

test('a customer of an allowed group sees the price of the variant and buys it', async ({ page }) => {
  await logIn(page, 'trusted@example.com');
  await page.goto('/default/configurable.html');
  const size = page.locator('#product-options-wrapper select');
  await expect(size.locator('option')).toHaveCount(3);
  await size.selectOption({ index: 2 });

  await expect(page.locator('.product-info-main .price-box')).toContainText('$5,888.88');
  await page.locator('#product-addtocart-button').click();
  await expect(page.locator('.message-success')).toContainText('shopping cart');
});

test('prices disappear again after logging out', async ({ page }) => {
  await logIn(page, 'trusted@example.com');
  await page.goto('/default/simple.html');
  await expect(page.locator('.product-info-main .price-box')).toContainText('$4,622.22');

  await page.goto('/default/customer/account/logout/');
  await page.goto('/default/simple.html');
  await expect(page.locator('.product-info-main .price-hidden')).toHaveText('Log in to see prices');
  await expect(page.locator('main')).not.toContainText(anyPrice);
  await expect(page.locator('#product-addtocart-button')).toHaveCount(0);
});
