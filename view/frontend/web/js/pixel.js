(function () {
  var cfg = window.MessagePollyConfig || {};
  var PIXEL = cfg.pixelId;
  if (!PIXEL) return;

  var APP_URL = cfg.appUrl || "";
  var ROUTING_HOST = cfg.routingHost || "routing.messagepolly.com";
  var GATEWAY = "https://" + ROUTING_HOST + "/capi/" + PIXEL + "/events";
  var EVENTS_API = cfg.eventsApiUrl || "https://events-api.polymessage.com/events";
  var CLICK_ID_KEYS = ["fbclid", "gclid", "gbraid", "wbraid"];
  var CLICK_ID_COOKIE_MAX_AGE = 90 * 24 * 60 * 60;
  var user_data = {};
  var clientId = getOrCreateClientId();

  function uuid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    return "mp-" + Date.now() + "-" + Math.random().toString(16).slice(2);
  }

  function getCookie(name) {
    var parts = ("; " + document.cookie).split("; " + name + "=");
    if (parts.length < 2) return "";
    return decodeURIComponent(parts.pop().split(";").shift() || "");
  }

  function setCookie(name, value) {
    document.cookie =
      name +
      "=" +
      encodeURIComponent(value) +
      "; path=/; max-age=" +
      CLICK_ID_COOKIE_MAX_AGE +
      "; SameSite=Lax";
  }

  function getOrCreateClientId() {
    var existing = getCookie("_mp_cid");
    if (existing) return existing;
    var id = uuid();
    setCookie("_mp_cid", id);
    return id;
  }

  function getQueryParam(key) {
    try {
      return new URLSearchParams(window.location.search).get(key) || "";
    } catch (_e) {
      return "";
    }
  }

  function fbcFromFbclid(fbclid) {
    if (!fbclid) return "";
    if (/^fb\.\d+\.\d+\./.test(fbclid)) return fbclid;
    return "fb.1." + Date.now() + "." + fbclid;
  }

  function rememberSessionAttribution() {
    try {
      var href = window.location.href || "";
      if (!getCookie("_mp_landing") && /[?&](fbclid|gclid|gbraid|wbraid)=/.test(href)) {
        setCookie("_mp_landing", href);
      }
      var ref = document.referrer || "";
      if (!getCookie("_mp_referrer") && ref) {
        setCookie("_mp_referrer", ref);
      }
    } catch (_e) {}
  }

  function captureClickIds() {
    rememberSessionAttribution();
    for (var i = 0; i < CLICK_ID_KEYS.length; i++) {
      var key = CLICK_ID_KEYS[i];
      var fromUrl = getQueryParam(key);
      var fromCookie = getCookie("_mp_" + key);
      var value = fromUrl || fromCookie;
      if (value) {
        user_data[key] = value;
        if (fromUrl) setCookie("_mp_" + key, fromUrl);
      }
    }
    var fbp = getCookie("_fbp");
    var fbc = getCookie("_fbc");
    if (fbp) user_data.fbp = fbp;
    if (fbc) user_data.fbc = fbc;
    if (user_data.fbclid && !user_data.fbc) {
      user_data.fbc = fbcFromFbclid(user_data.fbclid);
      setCookie("_fbc", user_data.fbc);
    }
    if (getCookie("_mp_wa") === "1") user_data._mp_wa = "1";
  }

  function clickIdPayload() {
    var out = {};
    if (user_data.fbp) out.fbp = user_data.fbp;
    if (user_data.fbc) out.fbc = user_data.fbc;
    for (var i = 0; i < CLICK_ID_KEYS.length; i++) {
      if (user_data[CLICK_ID_KEYS[i]]) out[CLICK_ID_KEYS[i]] = user_data[CLICK_ID_KEYS[i]];
    }
    return out;
  }

  function isWhatsApp() {
    var ua = navigator.userAgent || "";
    var ref = document.referrer || "";
    var href = window.location.href || "";
    return (
      user_data._mp_wa === "1" ||
      /whatsapp/i.test(ua) ||
      /app\.messagepolly\.com/i.test(ref + " " + href)
    );
  }

  function rememberWhatsApp() {
    if (!isWhatsApp()) return;
    user_data._mp_wa = "1";
    setCookie("_mp_wa", "1");
  }

  function readField(selectors) {
    for (var i = 0; i < selectors.length; i++) {
      var el = document.querySelector(selectors[i]);
      if (el && el.value && String(el.value).trim()) {
        return String(el.value).trim();
      }
    }
    return "";
  }

  function harvestCheckoutUserData() {
    var em = readField([
      'input[name="username"]',
      "#customer-email",
      'input[name="billing[email]"]',
      'input[type="email"]',
    ]);
    if (em) user_data.em = em;
    var ph = readField([
      'input[name="billing[telephone]"]',
      'input[name="telephone"]',
      'input[name="shipping[telephone]"]',
    ]);
    if (ph) user_data.ph = ph;
    var fn = readField(['input[name="billing[firstname]"]', 'input[name="firstname"]']);
    if (fn) user_data.fn = fn;
    var ln = readField(['input[name="billing[lastname]"]', 'input[name="lastname"]']);
    if (ln) user_data.ln = ln;
    var ct = readField(['input[name="billing[city]"]', 'input[name="city"]']);
    if (ct) user_data.ct = ct;
    var st = readField([
      'select[name="billing[region_id]"] option:checked',
      'input[name="billing[region]"]',
    ]);
    if (st) user_data.st = st;
    var zp = readField(['input[name="billing[postcode]"]', 'input[name="postcode"]']);
    if (zp) user_data.zp = zp;
    var country = readField(['select[name="billing[country_id]"]']);
    if (country) user_data.country = country;
    var gender = readField([
      'select[name="gender"]',
      'input[name="gender"]:checked',
      'select[name="billing[gender]"]',
    ]);
    if (gender) user_data.ge = normalizeGender(gender);
    var dob = readField(['input[name="dob"]', 'input[name="billing[dob]"]']);
    if (dob) user_data.db = String(dob).replace(/-/g, "");
  }

  function normalizeGender(value) {
    var g = String(value || "").toLowerCase();
    if (g === "2" || g === "female" || g === "f" || g === "woman") return "f";
    if (g === "1" || g === "male" || g === "m" || g === "man") return "m";
    return g;
  }

  function seedUserDataFromOrder(order) {
    if (!order) return;
    if (order.email) user_data.em = order.email;
    if (order.phone) user_data.ph = order.phone;
    if (order.firstName) user_data.fn = order.firstName;
    if (order.lastName) user_data.ln = order.lastName;
    if (order.city) user_data.ct = order.city;
    if (order.region) user_data.st = order.region;
    if (order.postcode) user_data.zp = order.postcode;
    if (order.country) user_data.country = order.country;
    if (order.gender) user_data.ge = normalizeGender(order.gender);
    if (order.dob) user_data.db = String(order.dob).replace(/-/g, "");
  }

  function cartCustomData(cart) {
    var items = (cart && cart.items) || [];
    var contentIds = [];
    var contents = [];
    var numItems = 0;
    var contentType = "product";
    for (var i = 0; i < items.length; i++) {
      var item = items[i] || {};
      var id = item.id || item.sku;
      var qty = Number(item.quantity || 1);
      numItems += qty;
      if (!id) continue;
      contentIds.push(String(id));
      if (item.id) contentType = "product_group";
      var row = { id: String(id), quantity: qty };
      if (item.price != null && item.price !== "") row.item_price = Number(item.price);
      contents.push(row);
    }
    return {
      content_ids: contentIds,
      contents: contents,
      content_type: contentType,
      num_items: numItems || (cart && cart.numItems) || 0,
      currency: (cart && cart.currency) || "USD",
      value: cart && cart.value != null ? cart.value : undefined,
    };
  }

  function capiUserData() {
    var out = {};
    for (var key in user_data) {
      if (Object.prototype.hasOwnProperty.call(user_data, key) && key !== "fbclid" && key !== "_mp_wa") {
        out[key] = user_data[key];
      }
    }
    return out;
  }

  function postJson(url, body) {
    if (!url) return;
    try {
      fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body),
        keepalive: true,
      }).catch(function () {});
    } catch (_e) {}
  }

  function maybeBridgeClickIds() {
    if (!APP_URL) return;
    var ids = clickIdPayload();
    if (!ids.fbp && !ids.fbc && !ids.fbclid && !ids.gclid && !ids.gbraid && !ids.wbraid) return;
    postJson(APP_URL.replace(/\/$/, "") + "/pixel/click-ids", {
      pixelId: PIXEL,
      clientId: clientId,
      cartToken: cfg.cartId || cfg.quoteId || undefined,
      ...ids,
    });
  }

  function sendBrowserBeacon(eventId, eventName) {
    postJson(EVENTS_API, {
      data: [
        {
          event_id: eventId,
          event_name: eventName,
          event_time: Math.floor(Date.now() / 1000),
          action_source: "website",
          event_meta_info: {
            dataset_id: PIXEL,
            source_channel: "browser",
            integration_method: "magentoBrowserBeacon@1.0",
          },
        },
      ],
    });
  }

  function sendEvent(eventName, customData, eventIdOverride) {
    try {
      captureClickIds();
      rememberWhatsApp();
      if (cfg.pageType === "checkout") harvestCheckoutUserData();
      maybeBridgeClickIds();
      var eventId = eventIdOverride || uuid();
      sendBrowserBeacon(eventId, eventName);
      var wa = isWhatsApp();
      postJson(GATEWAY, {
        data: [
          {
            event_name: eventName,
            event_time: Math.floor(Date.now() / 1000),
            event_id: eventId,
            action_source: wa ? "chat" : "website",
            event_source_url: window.location.href,
            referrer_url: wa ? "https://app.messagepolly.com" : document.referrer || undefined,
            user_data: Object.assign({}, capiUserData(), {
              external_id: clientId,
              client_user_agent: navigator.userAgent || undefined,
            }),
            custom_data: customData || {},
            event_meta_info: {
              dataset_id: PIXEL,
              integration_method: wa ? "WhatsApp" : "Magento",
              source_channel: wa ? "chat" : "magento_pixel",
            },
          },
        ],
        partner_agent: "messagepolly",
      });
      return eventId;
    } catch (_e) {
      return eventIdOverride || "";
    }
  }

  function isPendingPayment(method) {
    var blob = String(method || "").toLowerCase();
    if (/bank|checkmo|cashondelivery|purchaseorder|money.?order|\bcod\b/.test(blob)) return true;
    if (/card|stripe|paypal|braintree|adyen|apple|google/.test(blob)) return false;
    return true;
  }

  captureClickIds();
  rememberWhatsApp();
  sendEvent("PageView", {});

  if (cfg.pageType === "product" && cfg.product) {
    sendEvent("ViewContent", {
      content_ids: [cfg.product.id || cfg.product.sku],
      content_type: cfg.product.id ? "product_group" : "product",
      content_name: cfg.product.name,
      content_category: cfg.product.category || "",
      currency: cfg.product.currency || "USD",
      value: cfg.product.price,
    });
  }

  if (cfg.pageType === "search" && cfg.searchQuery) {
    sendEvent("Search", { search_string: cfg.searchQuery });
  }

  if (cfg.pageType === "checkout") {
    document.addEventListener(
      "input",
      function () {
        harvestCheckoutUserData();
      },
      true
    );
    document.addEventListener(
      "change",
      function () {
        harvestCheckoutUserData();
      },
      true
    );
    var icCart = cartCustomData(cfg.cart);
    icCart.checkout_token = cfg.quoteId;
    var icId = sendEvent("InitiateCheckout", icCart);
    if (APP_URL && cfg.quoteId) {
      postJson(APP_URL.replace(/\/$/, "") + "/pixel/initiate-checkout-event-id", {
        pixelId: PIXEL,
        checkoutToken: cfg.quoteId,
        eventId: icId,
        clientId: clientId,
        fbp: user_data.fbp,
        userAgent: navigator.userAgent,
        ...clickIdPayload(),
      });
    }
  }

  if (cfg.pageType === "success" && cfg.order && cfg.order.incrementId) {
    seedUserDataFromOrder(cfg.order);
    var pending = isPendingPayment(cfg.order.paymentMethod);
    if (!pending && Number(cfg.order.totalPaid || 0) <= 0) {
      var state = String(cfg.order.state || "").toLowerCase();
      pending = state !== "processing" && state !== "complete";
    }
    var purchaseId = "magento-order-" + cfg.order.incrementId;
    var purchaseData = cartCustomData({
      items: cfg.order.items || [],
      currency: cfg.order.currency,
      value: cfg.order.grandTotal,
    });
    purchaseData.order_id = cfg.order.incrementId;
    purchaseData.payment_status = pending ? "pending" : "paid";
    sendEvent("Purchase", purchaseData, purchaseId);
    if (APP_URL) {
      postJson(APP_URL.replace(/\/$/, "") + "/pixel/purchase-event-id", {
        pixelId: PIXEL,
        orderId: cfg.order.incrementId,
        eventId: purchaseId,
        checkoutToken: cfg.order.quoteId || cfg.quoteId,
        clientId: clientId,
        fbp: user_data.fbp,
        userAgent: navigator.userAgent,
        paymentPending: pending,
        referrerUrl: isWhatsApp() ? "https://app.messagepolly.com" : document.referrer || undefined,
        ...clickIdPayload(),
      });
    }
  }

  document.addEventListener("click", function (event) {
    var target = event.target;
    if (!target || !target.closest) return;
    var button = target.closest("#product-addtocart-button, .tocart, [data-role=tocart]");
    if (!button) return;
    var product = cfg.product || {};
    var qtyEl = document.querySelector("#qty, input[name=qty]");
    var qty = qtyEl && qtyEl.value ? Number(qtyEl.value) || 1 : 1;
    sendEvent("AddToCart", {
      content_ids: [product.id || product.sku].filter(Boolean),
      content_type: product.id ? "product_group" : "product",
      content_name: product.name,
      content_category: product.category || "",
      currency: product.currency || "USD",
      value: product.price,
      num_items: qty,
    });
  });

  document.addEventListener(
    "change",
    function (event) {
      var el = event.target;
      if (!el || !el.name) return;
      var name = String(el.name).toLowerCase();
      if (name.indexOf("payment") !== -1 || name === "payment[method]") {
        var apCart = cartCustomData(cfg.cart);
        apCart.checkout_token = cfg.quoteId;
        var apId = sendEvent("AddPaymentInfo", {
          checkout_token: cfg.quoteId,
          currency: apCart.currency,
          value: apCart.value,
        });
        if (APP_URL && cfg.quoteId) {
          postJson(APP_URL.replace(/\/$/, "") + "/pixel/payment-event-id", {
            pixelId: PIXEL,
            checkoutToken: cfg.quoteId,
            eventId: apId,
            clientId: clientId,
            fbp: user_data.fbp,
            userAgent: navigator.userAgent,
            ...clickIdPayload(),
          });
        }
      }
    },
    true
  );
})();
