// Disables Playwright's TS ESM loader so plain JS E2E tests do not hang on Node 24+.
process.env.PW_DISABLE_TS_ESM = '1';

await import('@playwright/test/cli');
