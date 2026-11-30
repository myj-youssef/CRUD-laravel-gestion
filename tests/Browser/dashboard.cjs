const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.RUNNER_TEMP, 'browser/node_modules/playwright'));

async function checkDashboard() {
    const browser = await chromium.launch({ channel: 'chrome' });
    try {
        const origin = 'http://127.0.0.1:8000';
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('**/*', route => {
            if (route.request().url().startsWith(origin + '/')) {
                return route.continue();
            }
            return route.abort();
        });
        await page.goto(origin + '/statistiques');
        await page.getByLabel('Adresse e-mail').fill('browser@example.test');
        await page.getByLabel('Mot de passe').fill('browser-test-password');
        await page.getByRole('button', { name: 'Se connecter' }).click();
        await page.waitForURL(origin + '/statistiques');
        await page.waitForFunction(() => window.Chart && Object.keys(Chart.instances).length === 2);

        const charts = await page.evaluate(() => Object.values(Chart.instances).map(chart => ({
            labels: chart.data.labels,
            values: chart.data.datasets[0].data,
            bars: chart.getDatasetMeta(0).data.length,
            width: chart.canvas.width,
        })));
        assert.deepEqual(charts[0].labels, ['1998', '1999', '2000', '2001', '2002']);
        assert.deepEqual(charts[0].values, [1, 1, 1, 1, 1]);
        assert.equal(charts[0].bars, 5);
        assert.equal(charts[1].bars, 4);
        assert.equal(charts[1].values.reduce((total, n) => total + n, 0), 5);
        assert.ok(charts.every(chart => chart.width > 0));
        assert.deepEqual(errors, []);
        console.log('Both Laravel Daily charts rendered with the local Chart.js asset.');
    } finally {
        await browser.close();
    }
}

checkDashboard().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
