const { getProductDeliveryConfig } = require('./delivery-map');

function normalizeOrderItems(order) {
  return (order?.line_items || []).map((item) => ({
    product_id: Number(item.product_id || item.productId || 0),
    name: item.name || 'Unknown product',
    quantity: Number(item.quantity || 1)
  }));
}

function resolveLineItem(orderStatus, item) {
  const mapping = getProductDeliveryConfig(item.product_id);

  if (!mapping) {
    return {
      ...item,
      mapping: null,
      resolution: 'unmapped',
      reason: 'PRODUCT_NOT_MAPPED'
    };
  }

  if (mapping.trigger_status && mapping.trigger_status !== orderStatus) {
    return {
      ...item,
      mapping,
      resolution: 'waiting_status',
      reason: 'INVALID_ORDER_STATUS'
    };
  }

  if (!mapping.delivery_enabled) {
    return {
      ...item,
      mapping,
      resolution: 'manual_review',
      reason: 'DELIVERY_DISABLED'
    };
  }

  if (mapping.delivery_type !== 'account_link') {
    return {
      ...item,
      mapping,
      resolution: 'manual_review',
      reason: 'UNSUPPORTED_DELIVERY_TYPE'
    };
  }

  if (item.quantity !== 1) {
    return {
      ...item,
      mapping,
      resolution: 'manual_review',
      reason: 'UNSUPPORTED_QUANTITY'
    };
  }

  return {
    ...item,
    mapping,
    resolution: 'eligible',
    reason: null
  };
}

function resolveOrderDelivery(order) {
  const orderId = Number(order?.id || 0);
  const orderStatus = String(order?.status || '').trim();
  const customerName = order?.billing?.first_name || 'عميل';
  const items = normalizeOrderItems(order).map((item) => resolveLineItem(orderStatus, item));

  const eligibleItems = items.filter((item) => item.resolution === 'eligible');
  const blockedItems = items.filter((item) => item.resolution !== 'eligible');

  const shouldAutoDeliver =
    orderStatus === 'processing' &&
    items.length > 0 &&
    eligibleItems.length === items.length;

  let strategy = 'fallback';
  if (shouldAutoDeliver) strategy = 'account_link';
  else if (blockedItems.length) strategy = 'manual_review';

  return {
    order_id: orderId,
    order_status: orderStatus,
    customer_name: customerName,
    strategy,
    should_auto_deliver: shouldAutoDeliver,
    items,
    eligible_items: eligibleItems,
    blocked_items: blockedItems
  };
}

module.exports = {
  resolveOrderDelivery
};
