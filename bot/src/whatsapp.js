const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');

let waClient = null;

async function initWhatsApp() {
  const useHeadless = process.env.WA_HEADLESS === 'true';

  const client = new Client({
    authStrategy: new LocalAuth({ dataPath: './.wwebjs_auth' }),
    puppeteer: {
      headless: useHeadless,
      args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage']
    }
  });

  client.on('qr', (qr) => {
    console.log('\n📱 امسح هذا الكود بواتساب (الإعدادات → الأجهزة المرتبطة → ربط جهاز):\n');
    qrcode.generate(qr, { small: true });
  });

  client.on('loading_screen', (percent) => {
    if (percent % 25 === 0) console.log(`⏳ جاري التحميل... ${percent}%`);
  });

  client.on('authenticated', () => {
    console.log('🔐 تم التحقق من الهوية');
  });

  client.on('ready', () => {
    console.log('✅ واتساب متصل وجاهز!');
  });

  if (!useHeadless) {
    console.log('🌐 وضع المتصفح المرئي مفعل (WA_HEADLESS=false)');
  }

  client.on('disconnected', (reason) => {
    console.log('❌ واتساب انقطع:', reason);
    console.log('⚠️  أعد تشغيل البوت لإعادة الاتصال');
  });

  await client.initialize();
  waClient = client;
  return client;
}

function getClient() {
  return waClient;
}

module.exports = { initWhatsApp, getClient };
