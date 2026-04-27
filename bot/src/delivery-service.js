const { resolveOrderDelivery } = require('./delivery-resolver');

const ENABLE_DELIVERY_AUTOMATION =
  String(process.env.ENABLE_DELIVERY_AUTOMATION || 'false').toLowerCase() === 'true';

function summarizePlan(plan) {
  const eligible = plan.eligible_items.map((item) => item.product_id).join(', ') || 'none';
  const blocked = plan.blocked_items
    .map((item) => `${item.product_id}:${item.reason}`)
    .join(', ') || 'none';

  return `order=${plan.order_id} strategy=${plan.strategy} eligible=[${eligible}] blocked=[${blocked}]`;
}

async function handleOrderDelivery({ order, phone, waClient }) {
  const plan = resolveOrderDelivery(order);

  console.log(`📦 Delivery plan -> ${summarizePlan(plan)}`);

  if (!ENABLE_DELIVERY_AUTOMATION) {
    return {
      handled: false,
      mode: 'analysis_only',
      phone,
      plan
    };
  }

  if (!plan.should_auto_deliver) {
    return {
      handled: false,
      mode: plan.strategy,
      phone,
      plan
    };
  }

  void waClient;
  return {
    handled: false,
    mode: 'build_integration_pending',
    phone,
    plan
  };
}

module.exports = {
  handleOrderDelivery
};
