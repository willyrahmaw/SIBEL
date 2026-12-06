import { chromium } from 'playwright-core';
import fs from 'node:fs/promises';
import path from 'node:path';

const BASE_URL = (process.env.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const TUTOR_EMAIL = process.env.TUTOR_EMAIL || 'tutor@sibel.test';
const TUTOR_PASSWORD = process.env.TUTOR_PASSWORD || 'password';
const PARENT_EMAIL = process.env.PARENT_EMAIL || 'wali@sibel.test';
const PARENT_PASSWORD = process.env.PARENT_PASSWORD || 'password';

const isMobile = process.argv.includes('--mobile');
const OUT_DIR = path.resolve(process.cwd(), isMobile ? 'screenshots/mobile' : 'screenshots/desktop');
const VIEWPORT = isMobile ? { width: 390, height: 844 } : { width: 1440, height: 900 };

async function launchBrowser() {
    for (const channel of ['chrome', 'msedge']) {
        try {
            return await chromium.launch({ channel, headless: true });
        } catch {
            // Try next installed browser channel
        }
    }

    return await chromium.launch({ headless: true });
}

async function ensureDir(dir) {
    await fs.mkdir(dir, { recursive: true });
}

async function capture(page, relativeFile, urlPath) {
    const fullUrl = `${BASE_URL}${urlPath}`;
    const outPath = path.join(OUT_DIR, relativeFile);
    await ensureDir(path.dirname(outPath));

    console.log(`Capturing ${urlPath} -> ${path.relative(process.cwd(), outPath)}`);
    const response = await page.goto(fullUrl, { waitUntil: 'networkidle', timeout: 30000 });
    if (response && response.status() >= 400) {
        console.warn(`  [WARN] HTTP ${response.status()} on ${fullUrl}`);
    }

    // Allow Alpine.js, Chart.js, and fonts to finish rendering
    await page.waitForTimeout(800);

    // Anchor sidebar profile/logout cleanly to the bottom of the full-page sidebar
    if (!isMobile) {
        await page.addStyleTag({
            content: '.sibel-sidebar-inner { position: static !important; height: 100% !important; }',
        });
    }

    await page.screenshot({ path: outPath, fullPage: true });
}

async function login(page, email, password) {
    await page.goto(`${BASE_URL}/masuk`, { waitUntil: 'networkidle', timeout: 30000 });
    await page.fill('input[name="identifier"]', email);
    await page.fill('input[name="password"]', password);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle', timeout: 30000 }),
        page.click('button[type="submit"]'),
    ]);
    await page.waitForTimeout(500);
}

async function run() {
    console.log(`SIBEL Screenshot Runner`);
    console.log(`Base URL : ${BASE_URL}`);
    console.log(`Viewport : ${VIEWPORT.width}x${VIEWPORT.height} (${isMobile ? 'mobile' : 'desktop'})`);
    console.log(`Output   : ${OUT_DIR}\n`);

    await ensureDir(OUT_DIR);
    const browser = await launchBrowser();

    try {
        // 1. Guest / Auth Pages
        const guestContext = await browser.newContext({ viewport: VIEWPORT });
        const guestPage = await guestContext.newPage();

        await capture(guestPage, 'auth/01-login.png', '/masuk');
        await capture(guestPage, 'auth/02-forgot-password.png', '/lupa-kata-sandi');
        await guestContext.close();

        // 2. Tutor Portal
        const tutorContext = await browser.newContext({ viewport: VIEWPORT });
        const tutorPage = await tutorContext.newPage();

        console.log(`\nLogging in as Tutor (${TUTOR_EMAIL})...`);
        await login(tutorPage, TUTOR_EMAIL, TUTOR_PASSWORD);

        const tutorPages = [
            ['tutor/01-dashboard.png', '/tutor/dashboard'],
            ['tutor/02-students.png', '/tutor/siswa-wali'],
            ['tutor/03-parents.png', '/tutor/siswa-wali?tab=parents'],
            ['tutor/04-onboard.png', '/tutor/siswa-wali/tambah'],
            ['tutor/07-schedules-agenda.png', '/tutor/jadwal?viewMode=week'],
            ['tutor/08-schedules-calendar.png', '/tutor/jadwal?viewMode=calendar'],
            ['tutor/09-schedules-list.png', '/tutor/jadwal?viewMode=list'],
            ['tutor/10-sessions.png', '/tutor/sesi'],
            ['tutor/11-materials-assignments.png', '/tutor/materi-tugas'],
            ['tutor/12-assessments-reports.png', '/tutor/penilaian-laporan'],
            ['tutor/13-packages.png', '/tutor/paket-tarif'],
            ['tutor/14-student-packages.png', '/tutor/paket-tarif?tab=student-packages'],
            ['tutor/15-invoices.png', '/tutor/tagihan'],
            ['tutor/16-finance.png', '/tutor/keuangan'],
            ['tutor/17-messages.png', '/tutor/pesan'],
            ['tutor/18-profile.png', '/tutor/profil'],
        ];

        for (const [file, route] of tutorPages) {
            await capture(tutorPage, file, route);
        }

        // Dynamic detail pages: first student & first parent
        await tutorPage.goto(`${BASE_URL}/tutor/siswa-wali`, { waitUntil: 'networkidle' });
        const firstStudentHref = await tutorPage.locator('a[href*="/tutor/siswa/"]').first().getAttribute('href');
        if (firstStudentHref) {
            const studentPath = new URL(firstStudentHref, BASE_URL).pathname;
            await capture(tutorPage, 'tutor/05-student-detail.png', studentPath);
        }

        await tutorPage.goto(`${BASE_URL}/tutor/siswa-wali?tab=parents`, { waitUntil: 'networkidle' });
        const firstParentHref = await tutorPage.locator('a[href*="/tutor/wali-murid/"]').first().getAttribute('href');
        if (firstParentHref) {
            const parentPath = new URL(firstParentHref, BASE_URL).pathname;
            await capture(tutorPage, 'tutor/06-parent-detail.png', parentPath);
        }

        await tutorContext.close();

        // 3. Parent (Wali Murid) Portal
        const parentContext = await browser.newContext({ viewport: VIEWPORT });
        const parentPage = await parentContext.newPage();

        console.log(`\nLogging in as Parent (${PARENT_EMAIL})...`);
        await login(parentPage, PARENT_EMAIL, PARENT_PASSWORD);

        const parentPages = [
            ['parent/01-dashboard.png', '/wali-murid/dashboard'],
            ['parent/02-children.png', '/wali-murid/anak-saya'],
            ['parent/03-schedules.png', '/wali-murid/jadwal'],
            ['parent/04-sessions.png', '/wali-murid/pembelajaran'],
            ['parent/05-materials-assignments.png', '/wali-murid/materi-tugas'],
            ['parent/06-progress.png', '/wali-murid/perkembangan'],
            ['parent/07-invoices.png', '/wali-murid/tagihan'],
            ['parent/08-messages.png', '/wali-murid/pesan'],
            ['parent/09-profile.png', '/wali-murid/profil'],
        ];

        for (const [file, route] of parentPages) {
            await capture(parentPage, file, route);
        }

        await parentContext.close();

        console.log(`\nSelesai! Semua screenshot tersimpan di: ${OUT_DIR}`);
    } finally {
        await browser.close();
    }
}

run().catch((err) => {
    console.error('\nGagal mengambil screenshot:', err.message);
    console.error('Pastikan server Laravel sudah berjalan (mis. php artisan serve atau LiveEnv di BASE_URL).');
    process.exit(1);
});
