// Writes resources/data/kb.json: what the Hooli app knows about ingredients and medicines (src/kb), in English,
// so the site's ingredient and medicine pages say what the app says.
//
//   node scripts/export-kb.mjs [path/to/hooli-app/src/kb]   (default ~/MobileApps/hooli/src/kb)
//
// Re-run whenever src/kb changes in the app.
import { execFileSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { homedir, tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const kb = resolve(process.argv[2] ?? join(homedir(), 'MobileApps/hooli/src/kb'));
const app = join(kb, '../..');
const site = join(dirname(fileURLToPath(import.meta.url)), '..');
const work = mkdtempSync(join(tmpdir(), 'hooli-kb-'));

// The notes and what they import: hormones.ts and match.ts only need the others for their types and names.
const files = ['types', 'substances', 'medicines', 'hormones', 'match'];
for (const f of files) copyFileSync(join(kb, `${f}.ts`), join(work, `${f}.ts`));

let tscOutput = '';
try {
    execFileSync('node', [join(app, 'node_modules/typescript/bin/tsc'), '--ignoreConfig', '--outDir', join(work, 'js'),
        '--module', 'commonjs', '--target', 'es2020', '--skipLibCheck', ...files.map((f) => join(work, `${f}.ts`))], { cwd: app, stdio: 'pipe' });
} catch (error) {
    // tsc exits non-zero on warnings; the JS is still emitted. Only a missing file is a failure.
    tscOutput = `${error.stdout ?? ''}${error.stderr ?? ''}`;
}
for (const f of files) {
    if (!existsSync(join(work, `js/${f}.js`))) throw new Error(`tsc did not emit ${f}.js:\n${tscOutput}`);
}

const require = createRequire(join(work, 'js/'));
const { SUBSTANCES } = require('./substances.js');
const { MEDICINES } = require('./medicines.js');
const { STUDIED } = require('./hormones.js');

const en = (text) => {
    if (typeof text?.en !== 'string') throw new Error(`No English text in ${JSON.stringify(text)}`);
    return text.en;
};
const enEach = (texts = {}) => Object.fromEntries(Object.entries(texts).map(([flag, text]) => [flag, en(text)]));

const data = {
    exported: new Date().toLocaleDateString('en-CA'),
    substances: Object.fromEntries(SUBSTANCES.map((s) => [s.id, {
        names: s.names,
        role: en(s.role),
        level: s.level,
        levelFor: s.levelFor ?? {},
        why: en(s.why),
        forYou: enEach(s.forYou),
        hormones: STUDIED[s.id] ?? {},
        sources: s.sources,
    }])),
    medicines: Object.fromEntries(MEDICINES.map((m) => [m.id, {
        names: m.names,
        family: en(m.family),
        tone: m.tone,
        summary: en(m.summary),
        tips: (m.tips ?? []).map(en),
        forYou: enEach(m.forYou),
        questions: m.questions.map(en),
        sources: m.sources,
    }])),
};

rmSync(work, { recursive: true, force: true });
writeFileSync(join(site, 'resources/data/kb.json'), JSON.stringify(data, null, 2) + '\n');
console.log(`wrote resources/data/kb.json (${Object.keys(data.substances).length} substances, ${Object.keys(data.medicines).length} medicines)`);
