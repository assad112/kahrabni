require('dotenv').config();

const { run } = require('./openclaw');

const GEMINI_API_KEY = process.env.GEMINI_API_KEY;
const GEMINI_MODEL = process.env.GEMINI_MODEL || 'gemini-2.0-flash';
const BOT_FAST_MODE = String(process.env.BOT_FAST_MODE || 'true').toLowerCase() === 'true';

const SYSTEM_PROMPT = `أنت مساعد ذكي لإدارة متجر كهربني على WooCommerce.
تستقبل رسائل من صاحب المتجر وتنفذ العمليات المطلوبة باستخدام الأدوات المتاحة.
- رد دائماً بالعربية بشكل موجز وواضح
- استخدم الأرقام والإحصائيات من نتائج الأدوات مباشرة
- إذا كان الطلب غير واضح، اطلب توضيحاً
- لا تنفذ أي عملية تعديل أو حذف بدون تأكيد صريح من المستخدم`;

const MUTATING_TOOLS = new Set([
  'update_order_status',
  'add_order_note',
  'update_stock',
  'create_product',
  'update_product',
  'create_coupon',
  'update_coupon',
  'delete_coupon',
  'create_category',
  'update_category',
  'delete_category',
  'create_refund'
]);

const TOOLS = [
  {
    name: 'store_summary',
    description: 'ملخص المتجر: عدد المنتجات، المستخدمين، إحصائيات الطلبات، آخر الطلبات',
    input_schema: {
      type: 'object',
      properties: {
        limit: { type: 'number', description: 'عدد الطلبات الأخيرة (افتراضي 5)' }
      }
    }
  },
  {
    name: 'list_orders',
    description: 'قائمة الطلبات الأخيرة مع إمكانية التصفية حسب الحالة',
    input_schema: {
      type: 'object',
      properties: {
        limit: { type: 'number', description: 'عدد الطلبات' },
        status: {
          type: 'string',
          enum: ['pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded'],
          description: 'فلتر الحالة'
        }
      }
    }
  },
  {
    name: 'get_order',
    description: 'تفاصيل طلب محدد برقمه',
    input_schema: {
      type: 'object',
      properties: { id: { type: 'number', description: 'رقم الطلب' } },
      required: ['id']
    }
  },
  {
    name: 'sales_report',
    description: 'تقرير المبيعات لفترة زمنية',
    input_schema: {
      type: 'object',
      properties: {
        period: {
          type: 'string',
          enum: ['today', '7d', '30d', 'month'],
          description: 'الفترة الزمنية'
        }
      }
    }
  },
  {
    name: 'list_products',
    description: 'البحث في المنتجات أو عرض قائمتها',
    input_schema: {
      type: 'object',
      properties: {
        search: { type: 'string', description: 'كلمة البحث' },
        limit: { type: 'number', description: 'عدد النتائج' }
      }
    }
  },
  {
    name: 'low_stock_report',
    description: 'تقرير المنتجات منخفضة المخزون',
    input_schema: {
      type: 'object',
      properties: {
        threshold: { type: 'number', description: 'حد المخزون المنخفض (افتراضي 5)' }
      }
    }
  },
  {
    name: 'site_health',
    description: 'فحص صحة الموقع والبلاجنات والخادم',
    input_schema: { type: 'object', properties: {} }
  },
  {
    name: 'list_customers',
    description: 'قائمة العملاء مع إمكانية البحث بالاسم أو الهاتف',
    input_schema: {
      type: 'object',
      properties: {
        search: { type: 'string', description: 'البحث بالاسم أو الإيميل أو الهاتف' },
        limit: { type: 'number' }
      }
    }
  },
  {
    name: 'list_coupons',
    description: 'قائمة كوبونات الخصم',
    input_schema: {
      type: 'object',
      properties: {
        search: { type: 'string' },
        limit: { type: 'number' }
      }
    }
  },
  {
    name: 'get_coupon',
    description: 'جلب كوبون محدد بالكود أو المعرّف',
    input_schema: {
      type: 'object',
      properties: {
        code: { type: 'string', description: 'كود الكوبون مثل SUMMER10' },
        id: { type: 'number', description: 'معرّف الكوبون' }
      }
    }
  },
  {
    name: 'list_categories',
    description: 'عرض تصنيفات المنتجات',
    input_schema: {
      type: 'object',
      properties: {
        search: { type: 'string' },
        limit: { type: 'number' }
      }
    }
  },
  {
    name: 'list_refunds',
    description: 'عرض آخر عمليات الاسترجاع',
    input_schema: {
      type: 'object',
      properties: {
        limit: { type: 'number' },
        order_id: { type: 'number', description: 'تصفية حسب رقم الطلب' }
      }
    }
  },
  {
    name: 'clear_cache',
    description: 'مسح كاش الموقع',
    input_schema: { type: 'object', properties: {} }
  },
  {
    name: 'update_order_status',
    description: 'تغيير حالة طلب - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number', description: 'رقم الطلب' },
        status: {
          type: 'string',
          enum: ['pending', 'processing', 'on-hold', 'completed', 'cancelled'],
          description: 'الحالة الجديدة'
        },
        note: { type: 'string', description: 'ملاحظة اختيارية' }
      },
      required: ['id', 'status']
    }
  },
  {
    name: 'add_order_note',
    description: 'إضافة ملاحظة على طلب - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number', description: 'رقم الطلب' },
        note: { type: 'string', description: 'نص الملاحظة' },
        customer_visible: { type: 'boolean', description: 'هل تظهر للعميل؟' }
      },
      required: ['id', 'note']
    }
  },
  {
    name: 'update_stock',
    description: 'تحديث كمية المخزون لمنتج - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number', description: 'رقم المنتج' },
        quantity: { type: 'number', description: 'الكمية الجديدة' }
      },
      required: ['id', 'quantity']
    }
  },
  {
    name: 'create_product',
    description: 'إنشاء منتج جديد - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        name: { type: 'string' },
        regular_price: { type: 'number' },
        sku: { type: 'string' },
        quantity: { type: 'number' },
        description: { type: 'string' },
        category_ids: { type: 'array', items: { type: 'number' } }
      },
      required: ['name', 'regular_price']
    }
  },
  {
    name: 'update_product',
    description: 'تحديث منتج موجود - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number' },
        name: { type: 'string' },
        regular_price: { type: 'number' },
        sale_price: { type: 'number' },
        status: { type: 'string', enum: ['publish', 'draft', 'pending', 'private'] },
        sku: { type: 'string' },
        description: { type: 'string' },
        category_ids: { type: 'array', items: { type: 'number' } }
      },
      required: ['id']
    }
  },
  {
    name: 'create_coupon',
    description: 'إنشاء كوبون خصم - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        code: { type: 'string' },
        discount_type: { type: 'string', enum: ['percent', 'fixed_cart', 'fixed_product'] },
        amount: { type: 'number' },
        expires_at: { type: 'string', description: 'مثال: 2026-12-31' },
        usage_limit: { type: 'number' },
        individual_use: { type: 'boolean' },
        description: { type: 'string' }
      },
      required: ['code', 'amount']
    }
  },
  {
    name: 'update_coupon',
    description: 'تحديث كوبون خصم - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number' },
        discount_type: { type: 'string', enum: ['percent', 'fixed_cart', 'fixed_product'] },
        amount: { type: 'number' },
        expires_at: { type: 'string' },
        usage_limit: { type: 'number' },
        individual_use: { type: 'boolean' },
        description: { type: 'string' }
      },
      required: ['id']
    }
  },
  {
    name: 'delete_coupon',
    description: 'حذف كوبون - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number' }
      },
      required: ['id']
    }
  },
  {
    name: 'create_category',
    description: 'إنشاء تصنيف منتجات - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        name: { type: 'string' },
        slug: { type: 'string' },
        parent: { type: 'number' },
        description: { type: 'string' }
      },
      required: ['name']
    }
  },
  {
    name: 'update_category',
    description: 'تحديث تصنيف منتجات - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number' },
        name: { type: 'string' },
        slug: { type: 'string' },
        parent: { type: 'number' },
        description: { type: 'string' }
      },
      required: ['id']
    }
  },
  {
    name: 'delete_category',
    description: 'حذف تصنيف منتجات - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        id: { type: 'number' }
      },
      required: ['id']
    }
  },
  {
    name: 'create_refund',
    description: 'إنشاء استرجاع لطلب - يتطلب تأكيد المستخدم أولاً',
    input_schema: {
      type: 'object',
      properties: {
        order_id: { type: 'number' },
        amount: { type: 'number' },
        reason: { type: 'string' },
        restock: { type: 'boolean' }
      },
      required: ['order_id', 'amount']
    }
  }
];

function extractJsonBlock(text) {
  if (!text) return null;
  const trimmed = String(text).trim();
  const fenceMatch = trimmed.match(/```(?:json)?\s*([\s\S]*?)```/i);
  const candidate = fenceMatch ? fenceMatch[1].trim() : trimmed;
  const firstBrace = candidate.indexOf('{');
  const lastBrace = candidate.lastIndexOf('}');
  if (firstBrace < 0 || lastBrace < firstBrace) return null;
  return candidate.slice(firstBrace, lastBrace + 1);
}

async function callGeminiText(prompt, maxOutputTokens = 700) {
  if (!GEMINI_API_KEY) {
    throw new Error('GEMINI_API_KEY is missing');
  }

  const endpoint =
    `https://generativelanguage.googleapis.com/v1beta/models/${GEMINI_MODEL}:generateContent?key=${encodeURIComponent(GEMINI_API_KEY)}`;
  const response = await fetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      contents: [{ role: 'user', parts: [{ text: prompt }] }],
      generationConfig: {
        temperature: 0.2,
        maxOutputTokens
      }
    })
  });

  const data = await response.json();
  if (!response.ok) {
    const message = data?.error?.message || `Gemini HTTP ${response.status}`;
    throw new Error(message);
  }

  const text = data?.candidates?.[0]?.content?.parts?.map((p) => p.text || '').join('\n').trim();
  if (!text) throw new Error('Gemini returned empty response');
  return text;
}

async function chooseToolWithGemini(userText) {
  const catalog = TOOLS.map((t) => ({
    name: t.name,
    description: t.description,
    input_schema: t.input_schema
  }));

  const prompt = [
    SYSTEM_PROMPT,
    'اختر أداة واحدة فقط من القائمة أو none إذا لا تحتاج أداة.',
    'أرجع JSON فقط بهذا الشكل:',
    '{"tool":"tool_name_or_none","input":{},"answer":"text_when_tool_none"}',
    'قائمة الأدوات:',
    JSON.stringify(catalog),
    'رسالة المستخدم:',
    userText
  ].join('\n\n');

  const raw = await callGeminiText(prompt, 900);
  const jsonBlock = extractJsonBlock(raw);
  if (!jsonBlock) {
    return { tool: 'none', input: {}, answer: raw };
  }

  try {
    const parsed = JSON.parse(jsonBlock);
    return {
      tool: parsed?.tool || 'none',
      input: parsed?.input && typeof parsed.input === 'object' ? parsed.input : {},
      answer: parsed?.answer || ''
    };
  } catch {
    return { tool: 'none', input: {}, answer: raw };
  }
}

async function formatResultWithGemini(userText, toolName, result) {
  const prompt = [
    SYSTEM_PROMPT,
    'لخص النتيجة برد عربي واضح وقصير (3-6 أسطر)، بدون JSON.',
    `الطلب الأصلي: ${userText}`,
    `الأداة: ${toolName}`,
    `نتيجة الأداة JSON: ${JSON.stringify(result)}`
  ].join('\n\n');

  return callGeminiText(prompt, 450);
}

function parseLimit(text, fallback = 10) {
  const match = String(text).match(/\b(\d{1,3})\b/);
  if (!match) return fallback;
  const value = Number(match[1]);
  return Number.isFinite(value) && value > 0 ? value : fallback;
}

function parseSimpleReadOnlyCommand(text) {
  const raw = String(text || '').trim();
  const lower = raw.toLowerCase();

  if (lower.includes('ملخص')) {
    return { action: 'summary', params: { Limit: parseLimit(raw, 5) } };
  }

  if (lower.includes('site-health') || lower.includes('صحة') || lower.includes('health')) {
    return { action: 'site-health', params: {} };
  }

  if (lower.includes('طلبات') || lower.includes('orders')) {
    if (lower.includes('تفاصيل') || lower.includes('detail') || lower.includes('رقم')) {
      const id = parseLimit(raw, 0);
      if (id > 0) return { action: 'order', params: { Id: id } };
    }
    return { action: 'orders', params: { Limit: parseLimit(raw, 10) } };
  }

  if (lower.includes('عملاء') || lower.includes('customers')) {
    return { action: 'customers', params: { Limit: parseLimit(raw, 10) } };
  }

  if (lower.includes('كوبون') || lower.includes('coupon')) {
    return { action: 'coupons', params: { Limit: parseLimit(raw, 10) } };
  }

  if (lower.includes('تصنيف') || lower.includes('categories')) {
    return { action: 'categories', params: { Limit: parseLimit(raw, 50) } };
  }

  if (lower.includes('منخفض') || lower.includes('low stock')) {
    return { action: 'report-low-stock', params: { Threshold: 5, Limit: 20 } };
  }

  if (lower.includes('مبيعات') || lower.includes('sales')) {
    let period = '7d';
    if (lower.includes('اليوم') || lower.includes('today')) period = 'today';
    else if (lower.includes('30') || lower.includes('month')) period = '30d';
    return { action: 'report-sales', params: { Period: period } };
  }

  if (lower.includes('منتج') || lower.includes('products')) {
    return { action: 'products', params: { Limit: parseLimit(raw, 10) } };
  }

  return null;
}

function formatSimpleResult(action, result) {
  if (!result?.ok) {
    return `فشل التنفيذ: ${result?.error || 'خطأ غير معروف'}`;
  }

  let data = result.data;
  if (typeof data === 'string') {
    try {
      const jsonBlock = extractJsonBlock(data);
      if (jsonBlock) {
        const parsed = JSON.parse(jsonBlock);
        if (parsed && typeof parsed === 'object') {
          data = parsed.data ?? parsed;
        }
      }
    } catch {
      // Keep original data string if parsing fails.
    }
  }

  if (action === 'summary' && data) {
    const products = Number.isFinite(Number(data.products)) ? Number(data.products) : 0;
    const users = Number.isFinite(Number(data.registered_users)) ? Number(data.registered_users) : 0;
    const recentCount = Array.isArray(data.recent_orders) ? data.recent_orders.length : 0;
    return `ملخص سريع:\n- المنتجات: ${products}\n- المستخدمون: ${users}\n- الطلبات الأخيرة: ${recentCount}`;
  }

  if (action === 'orders' && Array.isArray(data)) {
    if (!data.length) return 'لا توجد طلبات مطابقة.';
    const lines = data.slice(0, 5).map((o) => `#${o.id} | ${o.status} | ${o.total} ${o.currency}`);
    return `آخر الطلبات:\n${lines.join('\n')}`;
  }

  if (action === 'order' && data) {
    return `تفاصيل الطلب #${data.id}\n- الحالة: ${data.status}\n- الإجمالي: ${data.total} ${data.currency}\n- العميل: ${data.billing?.name || '-'}`;
  }

  if (action === 'site-health' && data) {
    return `صحة الموقع:\n- WordPress: ${data.wordpress}\n- WooCommerce: ${data.woocommerce}\n- PHP: ${data.php}`;
  }

  return 'تم تنفيذ الطلب بنجاح.';
}

function toCsv(value) {
  if (!Array.isArray(value) || !value.length) return undefined;
  return value.join(',');
}

function toolToOpenclaw(name, input) {
  switch (name) {
    case 'store_summary':
      return { action: 'summary', params: { Limit: input.limit || 5 } };
    case 'list_orders': {
      const p = { Limit: input.limit || 10 };
      if (input.status) p.Status = input.status;
      return { action: 'orders', params: p };
    }
    case 'get_order':
      return { action: 'order', params: { Id: input.id } };
    case 'sales_report':
      return { action: 'report-sales', params: { Period: input.period || '7d' } };
    case 'list_products': {
      const p = { Limit: input.limit || 10 };
      if (input.search) p.Search = input.search;
      return { action: 'products', params: p };
    }
    case 'low_stock_report':
      return { action: 'report-low-stock', params: { Threshold: input.threshold || 5, Limit: 20 } };
    case 'site_health':
      return { action: 'site-health', params: {} };
    case 'list_customers': {
      const p = { Limit: input.limit || 10 };
      if (input.search) p.Search = input.search;
      return { action: 'customers', params: p };
    }
    case 'list_coupons': {
      const p = { Limit: input.limit || 10 };
      if (input.search) p.Search = input.search;
      return { action: 'coupons', params: p };
    }
    case 'get_coupon': {
      const p = {};
      if (input.code) p.Code = input.code;
      if (input.id) p.Id = input.id;
      return { action: 'coupon', params: p };
    }
    case 'list_categories': {
      const p = { Limit: input.limit || 50 };
      if (input.search) p.Search = input.search;
      return { action: 'categories', params: p };
    }
    case 'list_refunds': {
      const p = { Limit: input.limit || 10 };
      if (input.order_id) p.OrderId = input.order_id;
      return { action: 'refunds', params: p };
    }
    case 'clear_cache':
      return { action: 'cache-clear', params: {} };
    case 'update_order_status':
      return {
        action: 'update-order',
        params: { Id: input.id, Status: input.status, Note: input.note || '' }
      };
    case 'add_order_note':
      return {
        action: 'order-add-note',
        params: { Id: input.id, Note: input.note, CustomerVisible: Boolean(input.customer_visible) || undefined }
      };
    case 'update_stock':
      return {
        action: 'update-stock',
        params: { Id: input.id, Quantity: input.quantity }
      };
    case 'create_product':
      return {
        action: 'product-create',
        params: {
          Name: input.name,
          RegularPrice: input.regular_price,
          Quantity: input.quantity,
          Sku: input.sku,
          Description: input.description,
          CategoryIds: toCsv(input.category_ids)
        }
      };
    case 'update_product':
      return {
        action: 'product-update',
        params: {
          Id: input.id,
          Name: input.name,
          RegularPrice: input.regular_price,
          SalePrice: input.sale_price,
          Status: input.status,
          Sku: input.sku,
          Description: input.description,
          CategoryIds: toCsv(input.category_ids)
        }
      };
    case 'create_coupon':
      return {
        action: 'coupon-create',
        params: {
          Code: input.code,
          DiscountType: input.discount_type,
          Amount: input.amount,
          ExpiresAt: input.expires_at,
          UsageLimit: input.usage_limit,
          IndividualUse: Boolean(input.individual_use) || undefined,
          Description: input.description
        }
      };
    case 'update_coupon':
      return {
        action: 'coupon-update',
        params: {
          Id: input.id,
          DiscountType: input.discount_type,
          Amount: input.amount,
          ExpiresAt: input.expires_at,
          UsageLimit: input.usage_limit,
          IndividualUse: Boolean(input.individual_use) || undefined,
          Description: input.description
        }
      };
    case 'delete_coupon':
      return { action: 'coupon-delete', params: { Id: input.id } };
    case 'create_category':
      return {
        action: 'category-create',
        params: {
          Name: input.name,
          Slug: input.slug,
          Parent: input.parent,
          Description: input.description
        }
      };
    case 'update_category':
      return {
        action: 'category-update',
        params: {
          Id: input.id,
          Name: input.name,
          Slug: input.slug,
          Parent: input.parent,
          Description: input.description
        }
      };
    case 'delete_category':
      return { action: 'category-delete', params: { Id: input.id } };
    case 'create_refund':
      return {
        action: 'refund-create',
        params: {
          OrderId: input.order_id,
          Amount: input.amount,
          Reason: input.reason,
          Restock: Boolean(input.restock) || undefined
        }
      };
    default:
      return null;
  }
}

function getMutationSuccessMessage(toolName, input) {
  switch (toolName) {
    case 'update_order_status':
      return `تم تغيير حالة الطلب #${input.id} إلى ${input.status}`;
    case 'add_order_note':
      return `تمت إضافة ملاحظة للطلب #${input.id}`;
    case 'update_stock':
      return `تم تحديث مخزون المنتج #${input.id} إلى ${input.quantity}`;
    case 'create_product':
      return `تم إنشاء المنتج "${input.name}"`;
    case 'update_product':
      return `تم تحديث المنتج #${input.id}`;
    case 'create_coupon':
      return `تم إنشاء الكوبون ${input.code}`;
    case 'update_coupon':
      return `تم تحديث الكوبون #${input.id}`;
    case 'delete_coupon':
      return `تم حذف الكوبون #${input.id}`;
    case 'create_category':
      return `تم إنشاء التصنيف "${input.name}"`;
    case 'update_category':
      return `تم تحديث التصنيف #${input.id}`;
    case 'delete_category':
      return `تم حذف التصنيف #${input.id}`;
    case 'create_refund':
      return `تم إنشاء استرجاع بقيمة ${input.amount} للطلب #${input.order_id}`;
    default:
      return 'تم تنفيذ العملية بنجاح';
  }
}

function getMutationConfirmPrompt(toolName, input) {
  const success = getMutationSuccessMessage(toolName, input);
  return {
    success,
    prompt: `${success}.\nهل تؤكد التنفيذ؟\nرد بـ "نعم" للتأكيد أو أي شيء آخر للإلغاء.`
  };
}

// State to track pending confirmations
const pendingConfirmations = new Map();

async function handleMessage(text, senderId) {
  // Check if user is confirming a pending action
  if (pendingConfirmations.has(senderId)) {
    const pending = pendingConfirmations.get(senderId);
    const lower = text.trim().toLowerCase();

    if (['نعم', 'yes', 'يس', 'ok', 'موافق', 'تمام', 'اوك', 'أكيد', 'اي'].includes(lower)) {
      pendingConfirmations.delete(senderId);
      const result = run(pending.action, pending.params);
      return result.ok
        ? `تم بنجاح! ${pending.successMsg}`
        : `فشل التنفيذ: ${result.error}`;
    } else {
      pendingConfirmations.delete(senderId);
      return 'تم الإلغاء.';
    }
  }

  try {
    const simple = parseSimpleReadOnlyCommand(text);
    if (simple) {
      const simpleResult = run(simple.action, simple.params);
      return formatSimpleResult(simple.action, simpleResult);
    }

    if (BOT_FAST_MODE) {
      return 'لرد سريع استخدم أمر مباشر مثل: ملخص المتجر، آخر 5 طلبات، تفاصيل الطلب 6203، صحة الموقع.';
    }

    const decision = await chooseToolWithGemini(text);
    if (!decision.tool || decision.tool === 'none') {
      return decision.answer || 'وضح طلبك أكثر لأتمكن من مساعدتك.';
    }

    const mapping = toolToOpenclaw(decision.tool, decision.input || {});
    if (!mapping) return 'لم أتمكن من تنفيذ هذا الأمر.';

    // Mutating actions require explicit confirmation
    if (MUTATING_TOOLS.has(decision.tool)) {
      const confirmation = getMutationConfirmPrompt(decision.tool, decision.input || {});
      pendingConfirmations.set(senderId, {
        ...mapping,
        successMsg: confirmation.success
      });
      return confirmation.prompt;
    }

    // Execute the openclaw command
    const result = run(mapping.action, mapping.params);

    if (!result?.ok) {
      return `فشل التنفيذ: ${result?.error || 'خطأ غير معروف'}`;
    }

    try {
      return await formatResultWithGemini(text, decision.tool, result);
    } catch {
      return formatSimpleResult(mapping.action, result);
    }
  } catch (err) {
    console.error('AI error:', err);
    const errText = String(err?.message || err || '');
    if (errText.toLowerCase().includes('api key')) {
      return 'مفتاح Gemini غير صالح أو غير مضبوط. تحقق من GEMINI_API_KEY في ملف .env.';
    }
    if (errText.toLowerCase().includes('quota') || errText.toLowerCase().includes('rate limit')) {
      return 'Gemini quota انتهت أو غير مفعلة على هذا المفتاح. فعّل الفوترة/الكوتا في Google AI Studio، أو استخدم الأوامر المباشرة مثل: ملخص المتجر، آخر الطلبات، صحة الموقع.';
    }
    return `حدث خطأ في Gemini: ${errText}`;
  }
}

module.exports = { handleMessage };
