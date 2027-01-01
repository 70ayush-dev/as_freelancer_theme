import { defineConfig, devices } from '@playwright/test';
import path from 'path';

export default defineConfig({
  testDir: './specs',
  timeout: 120000,
  expect: { timeout: 15000 },
  fullyParallel: false,
  workers: 1,
  reporter: [['list'], ['html', { open: 'never', outputFolder: '../../Build/E2E/report' }]],
  use: {
  ...devices['Desktop Chrome'],
    ignoreHTTPSErrors: true,
    colorScheme: 'light',
    reducedMotion: 'reduce',
    locale: 'en-US',
  },
  projects: [
    { name: 'visual-desktop', use: { viewport: { width: 1440, height: 900 } } },
    { name: 'visual-laptop', use: { viewport: { width: 1024, height: 768 } } },
    { name: 'visual-tablet', use: { viewport: { width: 768, height: 1024 } } },
    { name: 'visual-mobile', use: { viewport: { width: 390, height: 844 } } },
  ],
});