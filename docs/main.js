(function () {
  "use strict";

  var LANGUAGES = ["en", "ja", "zh", "es", "ru", "de"];
  var STORAGE_KEY = "hovelapi-lang";

  // <title>, <meta name="description"> and button labels are outside the [language] templates
  var META = {
    en: {
      title: "HovelAPI - A tiny framework-less REST API for PHP",
      description: "A tiny framework-less REST API for PHP, built on AltoRouter. Routing, Basic authentication and multilingual messages in a handful of plain PHP files.",
      copy: "Copy",
      copied: "Copied"
    },
    ja: {
      title: "HovelAPI - フレームワーク不要の小さな PHP 製 REST API",
      description: "AltoRouter をベースにした、フレームワークを使わない PHP 製の小さな REST API です。ルーティング、Basic 認証、多言語メッセージを、わずかな素の PHP ファイルで実現します。",
      copy: "コピー",
      copied: "コピーしました"
    },
    zh: {
      title: "HovelAPI - 无需框架的小型 PHP REST API",
      description: "基于 AltoRouter、不依赖框架的 PHP 小型 REST API。只用少量纯 PHP 文件即可实现路由、Basic 认证和多语言消息。",
      copy: "复制",
      copied: "已复制"
    },
    es: {
      title: "HovelAPI - Una pequeña API REST para PHP sin framework",
      description: "Una pequeña API REST para PHP sin framework, construida sobre AltoRouter. Enrutamiento, autenticación Basic y mensajes multilingües en unos pocos archivos PHP simples.",
      copy: "Copiar",
      copied: "Copiado"
    },
    ru: {
      title: "HovelAPI — небольшой REST API на PHP без фреймворка",
      description: "Небольшой REST API на PHP без фреймворка, построенный на AltoRouter. Маршрутизация, Basic-аутентификация и многоязычные сообщения в нескольких простых PHP-файлах.",
      copy: "Копировать",
      copied: "Скопировано"
    },
    de: {
      title: "HovelAPI - Eine kleine, frameworklose REST-API für PHP",
      description: "Eine kleine, frameworklose REST-API für PHP auf Basis von AltoRouter. Routing, Basic-Authentifizierung und mehrsprachige Meldungen in wenigen einfachen PHP-Dateien.",
      copy: "Kopieren",
      copied: "Kopiert"
    }
  };

  var ml = new MultilanguageJS({ languages: LANGUAGES, defaultLanguage: "en" });
  var select = document.getElementById("lang-select");

  function detectLanguage() {
    var saved = null;
    try {
      saved = localStorage.getItem(STORAGE_KEY);
    } catch (e) {
      saved = null;
    }
    if (saved && LANGUAGES.indexOf(saved) !== -1) {
      return saved;
    }
    var browser = (navigator.language || "en").toLowerCase().split("-")[0];
    return LANGUAGES.indexOf(browser) !== -1 ? browser : "en";
  }

  function applyLanguage(lang) {
    ml.setLanguage(lang);
    var meta = META[lang] || META.en;
    document.documentElement.lang = lang;
    document.title = meta.title;
    var description = document.querySelector('meta[name="description"]');
    if (description) {
      description.setAttribute("content", meta.description);
    }
    document.querySelectorAll(".copy-btn").forEach(function (button) {
      button.setAttribute("aria-label", meta.copy);
      button.setAttribute("title", meta.copy);
    });
    if (select) {
      select.value = lang;
    }
  }

  applyLanguage(detectLanguage());

  if (select) {
    select.addEventListener("change", function () {
      var lang = select.value;
      try {
        localStorage.setItem(STORAGE_KEY, lang);
      } catch (e) {
        // Storage may be unavailable (e.g. private mode); the language still switches.
      }
      applyLanguage(lang);
    });
  }

  // Copy-to-clipboard buttons
  document.querySelectorAll(".copy-btn").forEach(function (button) {
    button.addEventListener("click", function () {
      var code = button.parentElement.querySelector("code");
      if (!code || !navigator.clipboard) {
        return;
      }
      navigator.clipboard.writeText(code.textContent).then(function () {
        var meta = META[document.documentElement.lang] || META.en;
        button.classList.add("copied");
        button.setAttribute("aria-label", meta.copied);
        setTimeout(function () {
          button.classList.remove("copied");
          button.setAttribute("aria-label", meta.copy);
        }, 1500);
      });
    });
  });
})();
