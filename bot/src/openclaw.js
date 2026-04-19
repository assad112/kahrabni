const { execSync } = require('child_process');
const path = require('path');

const SCRIPT = path.resolve(__dirname, '../../openclaw/kahrabni-manager.ps1');

function quoteForPowerShell(value) {
  return `"${String(value).replace(/"/g, '`"')}"`;
}

function buildArgs(params = {}) {
  return Object.entries(params)
    .flatMap(([key, value]) => {
      if (value === undefined || value === null || value === '' || value === false) return [];
      if (value === true) return [`-${key}`];
      if (Array.isArray(value)) {
        if (!value.length) return [];
        return [`-${key}`, quoteForPowerShell(value.join(','))];
      }
      return [`-${key}`, quoteForPowerShell(value)];
    })
    .join(' ');
}

function parseJsonOutput(output) {
  const text = String(output || '').trim();
  if (!text) return null;

  const startIndex = text.search(/[\{\[]/);
  if (startIndex < 0) return null;

  const payload = text.slice(startIndex);
  return JSON.parse(payload);
}

function run(action, params = {}) {
  const args = buildArgs(params);

  const cmd = `powershell -ExecutionPolicy Bypass -File "${SCRIPT}" ${action} ${args}`;

  try {
    const output = execSync(cmd, { encoding: 'utf8', timeout: 150000 });
    try {
      return parseJsonOutput(output) || { ok: true, data: output.trim() };
    } catch {
      return { ok: true, data: output.trim() };
    }
  } catch (err) {
    if (err && err.code === 'ETIMEDOUT') {
      return {
        ok: false,
        error: 'تنفيذ أمر المتجر تأخر كثيرًا. أعد المحاولة بعد دقيقة، أو استخدم أمر أبسط مثل: آخر الطلبات.'
      };
    }

    const errText = err.stderr || err.stdout || err.message;
    try {
      const parsed = parseJsonOutput(errText);
      if (parsed) return parsed;
    } catch {
      // Ignore parse failures and return plain text below.
    }
    return { ok: false, error: String(errText).trim() };
  }
}

module.exports = { run };
