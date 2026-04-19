require('dotenv').config();

const { initWhatsApp } = require('./src/whatsapp');
const { startWebhookServer } = require('./src/webhook');
const { handleMessage } = require('./src/ai');

const ADMIN_NUMBER = process.env.ADMIN_WHATSAPP;
const processedMessageIds = new Set();
const recentBotReplies = [];

function normalizePhone(value) {
  if (!value) return '';
  let digits = String(value).replace(/\D/g, '');
  if (digits.startsWith('00')) digits = digits.slice(2);
  return digits;
}

function normalizeSenderJid(jid) {
  if (!jid) return '';
  return normalizePhone(String(jid).replace('@c.us', '').replace('@s.whatsapp.net', ''));
}

function rememberBotReply(text) {
  recentBotReplies.push({ text: String(text || ''), at: Date.now() });
  while (recentBotReplies.length > 50) recentBotReplies.shift();
}

function isRecentBotReply(text) {
  const now = Date.now();
  const value = String(text || '');
  return recentBotReplies.some((item) => item.text === value && now - item.at < 60000);
}

async function main() {
  if (!process.env.GEMINI_API_KEY) {
    console.error('❌ GEMINI_API_KEY غير موجود في ملف .env');
    process.exit(1);
  }
  if (!ADMIN_NUMBER) {
    console.error('❌ ADMIN_WHATSAPP غير موجود في ملف .env');
    process.exit(1);
  }

  console.log('🤖 جاري تشغيل بوت كهربني...');
  console.log(`👤 رقم المدير: ${ADMIN_NUMBER}`);

  const client = await initWhatsApp();
  const adminNormalized = normalizePhone(ADMIN_NUMBER);

  const onMessage = async (msg, source = 'message') => {
    // Ignore group messages
    if (msg.isGroupMsg || msg.from.includes('@g.us')) return;

    const messageId = msg?.id?._serialized;
    if (messageId) {
      if (processedMessageIds.has(messageId)) return;
      processedMessageIds.add(messageId);
      if (processedMessageIds.size > 1000) {
        const first = processedMessageIds.values().next().value;
        processedMessageIds.delete(first);
      }
    }

    // Ignore bot-authored replies to prevent loops on message_create.
    if (msg.fromMe && isRecentBotReply(msg.body)) return;

    const senderNumber = normalizeSenderJid(msg.from);
    const authorizedIncoming = senderNumber === adminNormalized;
    const authorizedFromMe = msg.fromMe;
    if (!authorizedIncoming && !authorizedFromMe) return;

    console.log(`\n📨 [${new Date().toLocaleTimeString('ar-SA')}] (${source}) ${msg.body}`);

    try {
      // Best effort typing indicator only.
      try {
        const chat = await msg.getChat();
        await chat.sendStateTyping();
      } catch {
        // Ignore typing indicator failures.
      }

      const reply = await handleMessage(msg.body, msg.from);
      rememberBotReply(reply);
      const targetChatId = msg.fromMe ? msg.to : msg.from;
      await client.sendMessage(targetChatId, reply);

      console.log(`↩️  ${reply.substring(0, 80)}...`);
    } catch (err) {
      console.error('Error handling message:', err);
      try {
        const targetChatId = msg.fromMe ? msg.to : msg.from;
        await client.sendMessage(targetChatId, 'حدث خطأ داخلي، حاول مرة أخرى.');
      } catch (sendErr) {
        console.error('Error sending fallback message:', sendErr);
      }
    }
  };

  client.on('message', (msg) => onMessage(msg, 'message'));
  client.on('message_create', async (msg) => {
    if (msg.isGroupMsg || msg.from.includes('@g.us')) return;
    if (!msg.fromMe) return;

    // Instant acknowledgement so the sender sees immediate feedback even
    // when store commands are slow (wpcli containers can take >1 minute).
    const targetChatId = msg.to;
    const ack = 'تم استلام طلبك، جاري التنفيذ...';
    if (!isRecentBotReply(ack)) {
      rememberBotReply(ack);
      try {
        await client.sendMessage(targetChatId, ack);
      } catch {
        // Ignore ack send failures; main handler will still run.
      }
    }

    await onMessage(msg, 'message_create');
  });

  // Start webhook server for WooCommerce order notifications
  startWebhookServer(client);
}

main().catch((err) => {
  console.error('Fatal error:', err);
  process.exit(1);
});
