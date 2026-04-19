const express = require('express');
const crypto = require('crypto');

const WEBHOOK_SECRET = process.env.WC_WEBHOOK_SECRET || process.env.WOOCOMMERCE_WEBHOOK_SECRET;

/**
 * Format a phone number to WhatsApp format (e.g. 96879123456@c.us)
 * Handles Oman local numbers (8 digits), international format, etc.
 */
function formatPhone(phone) {
  if (!phone) return null;

  // Remove all non-digits
  let clean = phone.replace(/\D/g, '');

  // Remove leading 00 (international prefix)
  if (clean.startsWith('00')) clean = clean.slice(2);

  // Oman local number: 8 digits starting with 7 or 9
  if (clean.length === 8 && (clean.startsWith('7') || clean.startsWith('9'))) {
    clean = '968' + clean;
  }

  // Remove leading single 0
  if (clean.startsWith('0') && clean.length > 9) {
    clean = clean.slice(1);
  }

  if (clean.length < 10) return null;

  return clean + '@c.us';
}

function buildOrderMessage(order) {
  const name = order.billing?.first_name || 'عزيزي العميل';
  const orderId = order.id;
  const total = parseFloat(order.total || 0).toFixed(3);
  const currency = order.currency || 'OMR';
  const status = order.status;

  const items = (order.line_items || [])
    .map(i => `  • ${i.name} × ${i.quantity}`)
    .join('\n');

  switch (status) {
    case 'processing':
      return (
        `مرحباً ${name}! 🎉\n\n` +
        `تم استلام طلبك رقم *#${orderId}* بنجاح وهو قيد المعالجة.\n` +
        (items ? `\n📦 الطلب:\n${items}\n` : '') +
        `\n💰 المجموع: *${total} ${currency}*\n\n` +
        `سيتم التواصل معك قريباً.\n` +
        `شكراً لتسوقك من *كهربني* ⚡`
      );

    case 'completed':
      return (
        `✅ مرحباً ${name}!\n\n` +
        `تم إتمام طلبك رقم *#${orderId}* بنجاح.\n` +
        `شكراً لتسوقك من *كهربني* ⚡`
      );

    case 'on-hold':
      return (
        `⏸ مرحباً ${name}،\n\n` +
        `طلبك رقم *#${orderId}* قيد الانتظار حتى تأكيد الدفع.\n` +
        `للاستفسار تواصل معنا مباشرة.`
      );

    case 'cancelled':
      return (
        `❌ مرحباً ${name}،\n\n` +
        `تم إلغاء طلبك رقم *#${orderId}*.\n` +
        `للاستفسار تواصل معنا مباشرة.`
      );

    default:
      return null;
  }
}

function verifyWebhookSignature(req) {
  if (!WEBHOOK_SECRET) return true;

  const received = req.get('x-wc-webhook-signature');
  if (!received || !req.rawBody) return false;

  const computed = crypto
    .createHmac('sha256', WEBHOOK_SECRET)
    .update(req.rawBody)
    .digest('base64');

  const receivedBuffer = Buffer.from(received, 'utf8');
  const computedBuffer = Buffer.from(computed, 'utf8');

  if (receivedBuffer.length !== computedBuffer.length) return false;
  return crypto.timingSafeEqual(receivedBuffer, computedBuffer);
}

function startWebhookServer(waClient) {
  const app = express();
  app.use(
    express.json({
      verify: (req, res, buf) => {
        req.rawBody = buf;
      }
    })
  );

  // Health check
  app.get('/health', (req, res) => res.json({ ok: true }));

  // WooCommerce order webhook (order.created & order.updated)
  app.post('/webhook/order', async (req, res) => {
    if (!verifyWebhookSignature(req)) {
      console.log('❌ Rejected webhook: invalid signature');
      return res.sendStatus(401);
    }

    // Acknowledge immediately so WooCommerce doesn't retry
    res.sendStatus(200);

    const order = req.body;
    if (!order?.id) return;

    const phone = formatPhone(order.billing?.phone);
    if (!phone) {
      console.log(`⚠️  Order #${order.id}: no valid phone number`);
      return;
    }

    const message = buildOrderMessage(order);
    if (!message) return; // Status we don't notify about

    try {
      await waClient.sendMessage(phone, message);
      console.log(`✅ Notified customer for order #${order.id} → ${phone}`);
    } catch (err) {
      console.error(`❌ Failed to notify order #${order.id}: ${err.message}`);
    }
  });

  const port = process.env.PORT || 3000;
  app.listen(port, () => {
    console.log(`\n🚀 Webhook server running on port ${port}`);
    if (!WEBHOOK_SECRET) {
      console.log('⚠️  WC_WEBHOOK_SECRET غير موجود، التحقق من التوقيع معطل.');
    }
    console.log(`📌 أضف هذا الرابط في WooCommerce webhooks:`);
    console.log(`   http://host.docker.internal:${port}/webhook/order\n`);
  });
}

module.exports = { startWebhookServer, formatPhone };
