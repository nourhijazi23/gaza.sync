(function () {
  const DB_NAME = 'gaza-sync-field';
  const STORE_NAME = 'deliveries';
  const API_URL = '../php/field_delivery_api.php';
  const defaults = [
    { code: 'water', name: 'مياه', cooldown_days: 30 },
    { code: 'gas', name: 'غاز', cooldown_days: 30 },
    { code: 'food_basket', name: 'طرد غذائي', cooldown_days: 30 }
  ];
  let csrfToken = '';
  let aidTypes = defaults;
  let scanner = null;
  let eligible = null;

  const elements = {};

  function openDatabase() {
    return new Promise((resolve, reject) => {
      const request = indexedDB.open(DB_NAME, 1);
      request.onupgradeneeded = () => {
        const database = request.result;
        if (!database.objectStoreNames.contains(STORE_NAME)) {
          database.createObjectStore(STORE_NAME, { keyPath: 'idempotency_key' });
        }
      };
      request.onsuccess = () => resolve(request.result);
      request.onerror = () => reject(request.error);
    });
  }

  async function queueTransaction(mode, callback) {
    const database = await openDatabase();
    return new Promise((resolve, reject) => {
      const transaction = database.transaction(STORE_NAME, mode);
      const store = transaction.objectStore(STORE_NAME);
      const result = callback(store);
      transaction.oncomplete = () => {
        database.close();
        resolve(result && result.result);
      };
      transaction.onerror = () => {
        database.close();
        reject(transaction.error);
      };
    });
  }

  async function getQueue() {
    const database = await openDatabase();
    return new Promise((resolve, reject) => {
      const request = database.transaction(STORE_NAME).objectStore(STORE_NAME).getAll();
      request.onsuccess = () => {
        database.close();
        resolve(request.result || []);
      };
      request.onerror = () => {
        database.close();
        reject(request.error);
      };
    });
  }

  function makeIdempotencyKey() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
  }

  function showMessage(message, type) {
    elements.message.textContent = message;
    elements.message.className = `field-message visible ${type}`;
  }

  async function apiRequest(payload) {
    const response = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({}, payload, { csrf_token: csrfToken }))
    });
    const data = await response.json();
    if (!response.ok) {
      const error = new Error(data.error || 'تعذر إكمال الطلب.');
      error.status = response.status;
      throw error;
    }
    return data;
  }

  async function loadBootstrap() {
    const response = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'get_bootstrap' })
    });
    const data = await response.json();
    if (!response.ok) {
      throw new Error(data.error || 'سجّل الدخول بحساب عامل ميداني للمتابعة.');
    }
    csrfToken = data.csrf_token;
    if (Array.isArray(data.aid_types) && data.aid_types.length) {
      aidTypes = data.aid_types;
    }
    elements.aidType.innerHTML = '';
    aidTypes.forEach(type => {
      const option = document.createElement('option');
      option.value = type.code;
      option.textContent = type.name;
      elements.aidType.appendChild(option);
    });
  }

  function updateConnectionState() {
    const isOnline = navigator.onLine;
    elements.connection.textContent = isOnline ? 'متصل' : 'غير متصل - وضع الحفظ المحلي';
    elements.connection.className = `connection-state ${isOnline ? 'online' : 'offline'}`;
  }

  function validateEntry() {
    const nationalId = elements.nationalId.value.trim();
    const quantity = Number(elements.quantity.value);
    if (!/^[0-9]{9}$/.test(nationalId)) {
      showMessage('رقم الهوية يجب أن يتكون من 9 أرقام.', 'error');
      return null;
    }
    if (!Number.isFinite(quantity) || quantity <= 0) {
      showMessage('أدخل كمية أكبر من صفر.', 'error');
      return null;
    }
    return {
      national_id: nationalId,
      aid_type: elements.aidType.value,
      quantity
    };
  }

  async function checkEligibility() {
    const entry = validateEntry();
    if (!entry) return false;
    eligible = null;
    if (!navigator.onLine) {
      showMessage('تعذر التحقق المركزي دون إنترنت. يمكن حفظ التسليم للمزامنة، وسيُحسم الاستحقاق عند اتصال الجهاز.', 'info');
      return null;
    }
    try {
      const result = await apiRequest(Object.assign({ action: 'check_eligibility' }, entry));
      eligible = result.eligible;
      showMessage(
        result.eligible
          ? `مستحق لاستلام ${result.aid_type}.`
          : `غير مستحق حاليًا؛ آخر استلام: ${result.last_delivered_at || 'مسجل'}.`,
        result.eligible ? 'success' : 'error'
      );
      return result.eligible;
    } catch (error) {
      showMessage(error.message, 'error');
      return error.status ? false : null;
    }
  }

  async function savePendingDelivery(delivery) {
    const queue = await getQueue();
    const type = aidTypes.find(aid => aid.code === delivery.aid_type);
    const cooldownDays = type ? Number(type.cooldown_days) || 30 : 30;
    const cutoff = Date.now() - cooldownDays * 86400000;
    const alreadyQueued = queue.some(item =>
      item.national_id === delivery.national_id &&
      item.aid_type === delivery.aid_type &&
      Date.parse(item.queued_at) >= cutoff
    );
    if (alreadyQueued) {
      showMessage('هذه الهوية لديها تسليم معلّق من النوع نفسه على هذا الجهاز.', 'error');
      return;
    }
    delivery.source = 'offline';
    delivery.queued_at = new Date().toISOString();
    delivery.state = 'pending';
    await queueTransaction('readwrite', store => store.add(delivery));
    eligible = null;
    showMessage('حُفظ التسليم على الجهاز كعملية معلّقة. ستتم مراجعة الأهلية عند المزامنة.', 'info');
    await renderQueue();
  }

  async function recordDelivery() {
    const entry = validateEntry();
    if (!entry) return;
    const delivery = Object.assign({}, entry, {
      action: 'record_delivery',
      idempotency_key: makeIdempotencyKey(),
      source: navigator.onLine ? 'online' : 'offline'
    });

    if (!navigator.onLine) {
      try {
        await savePendingDelivery(delivery);
      } catch (error) {
        showMessage('تعذر حفظ العملية محليًا على هذا الجهاز.', 'error');
      }
      return;
    }

    if (eligible !== true) {
      const eligibility = await checkEligibility();
      if (eligibility === false) return;
      if (eligibility === null) {
        try {
          await savePendingDelivery(delivery);
        } catch (error) {
          showMessage('تعذر حفظ العملية محليًا على هذا الجهاز.', 'error');
        }
        return;
      }
    }

    elements.recordButton.disabled = true;
    try {
      const result = await apiRequest(delivery);
      eligible = null;
      showMessage(`تم تسجيل التسليم بنجاح. رقم العملية: ${result.delivery_id}`, 'success');
    } catch (error) {
      eligible = null;
      if (!error.status) {
        try {
          await savePendingDelivery(delivery);
        } catch (queueError) {
          showMessage('تعذر الاتصال بالخادم ولم يمكن حفظ العملية محليًا.', 'error');
        }
      } else {
        showMessage(error.message, 'error');
      }
    } finally {
      elements.recordButton.disabled = false;
    }
  }

  async function syncQueue() {
    if (!navigator.onLine) {
      showMessage('لا يوجد اتصال. ستبدأ المزامنة تلقائيًا عند عودة الإنترنت.', 'info');
      return;
    }
    try {
      if (!csrfToken) await loadBootstrap();
      const queue = await getQueue();
      for (const delivery of queue) {
        if (delivery.state === 'conflict') continue;
        try {
          await apiRequest(delivery);
          await queueTransaction('readwrite', store => store.delete(delivery.idempotency_key));
        } catch (error) {
          if (error.status === 409 || error.status === 422) {
            delivery.state = 'conflict';
            delivery.error = error.message;
            await queueTransaction('readwrite', store => store.put(delivery));
          } else {
            throw error;
          }
        }
      }
      await renderQueue();
      showMessage('اكتملت محاولة المزامنة. راجع العمليات التي تتطلب تدخل المشرف.', 'success');
    } catch (error) {
      showMessage(error.message, 'error');
    }
  }

  async function renderQueue() {
    const queue = await getQueue();
    elements.queue.innerHTML = '';
    if (!queue.length) {
      const item = document.createElement('li');
      item.textContent = 'لا توجد عمليات معلّقة على هذا الجهاز.';
      elements.queue.appendChild(item);
      return;
    }
    queue.forEach(delivery => {
      const item = document.createElement('li');
      const summary = document.createElement('span');
      const type = aidTypes.find(aid => aid.code === delivery.aid_type);
      summary.textContent = `${delivery.national_id} - ${type ? type.name : delivery.aid_type} - ${delivery.quantity}`;
      const state = document.createElement('span');
      state.className = `queue-state ${delivery.state === 'conflict' ? 'conflict' : ''}`;
      state.textContent = delivery.state === 'conflict' ? 'تعارض - راجع المشرف' : 'بانتظار المزامنة';
      item.append(summary, state);
      if (delivery.state === 'conflict') {
        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'button-secondary';
        removeButton.textContent = 'إزالة محليًا';
        removeButton.addEventListener('click', async () => {
          await queueTransaction('readwrite', store => store.delete(delivery.idempotency_key));
          await renderQueue();
        });
        item.appendChild(removeButton);
      }
      elements.queue.appendChild(item);
    });
  }

  async function startScanner() {
    if (!window.Html5QrcodeScanner) {
      showMessage('ماسح QR يحتاج اتصالًا أول مرة لتحميل أداة المسح. استخدم إدخال الهوية يدويًا الآن.', 'info');
      return;
    }
    elements.qrReader.hidden = false;
    if (!scanner) {
      scanner = new Html5QrcodeScanner('qrReader', { fps: 8, qrbox: { width: 240, height: 180 } }, false);
    }
    scanner.render(decodedText => {
      const parts = decodedText.split('|');
      const candidate = parts.length > 1 && parts[0] === 'GazaSync' ? parts[1] : decodedText;
      if (/^[0-9]{9}$/.test(candidate)) {
        elements.nationalId.value = candidate;
        scanner.clear();
        scanner = null;
        elements.qrReader.hidden = true;
        checkEligibility();
      } else {
        showMessage('رمز QR لا يحتوي رقم هوية معروفًا.', 'error');
      }
    }, () => {});
  }

  async function initialize() {
    elements.connection = document.getElementById('connectionState');
    elements.nationalId = document.getElementById('nationalId');
    elements.aidType = document.getElementById('aidType');
    elements.quantity = document.getElementById('quantity');
    elements.message = document.getElementById('fieldMessage');
    elements.queue = document.getElementById('deliveryQueue');
    elements.qrReader = document.getElementById('qrReader');
    elements.recordButton = document.getElementById('recordButton');

    document.getElementById('checkButton').addEventListener('click', checkEligibility);
    document.getElementById('recordButton').addEventListener('click', recordDelivery);
    document.getElementById('syncButton').addEventListener('click', syncQueue);
    document.getElementById('scanButton').addEventListener('click', startScanner);
    elements.nationalId.addEventListener('input', () => {
      elements.nationalId.value = elements.nationalId.value.replace(/[^0-9]/g, '');
      eligible = null;
    });
    window.addEventListener('online', () => {
      updateConnectionState();
      syncQueue();
    });
    window.addEventListener('offline', updateConnectionState);

    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('../service-worker.js').catch(() => {
        showMessage('تعذر تفعيل وضع التطبيق دون اتصال على هذا المتصفح.', 'info');
      });
    }

    updateConnectionState();
    await renderQueue();
    if (navigator.onLine) {
      try {
        await loadBootstrap();
        await syncQueue();
      } catch (error) {
        showMessage(error.message, 'error');
      }
    } else {
      showMessage('وضع عدم الاتصال: سيُحفظ التسليم محليًا ويُعاد فحص الاستحقاق عند المزامنة.', 'info');
    }
  }

  document.addEventListener('DOMContentLoaded', initialize);
})();
