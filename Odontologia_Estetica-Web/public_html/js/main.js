/* ==========================================================================
   Odontología Estética | Pablo López Requena
   JavaScript único del sitio
   ========================================================================== */
(function () {
  "use strict";

  const $ = (selector, context = document) => context.querySelector(selector);
  const $$ = (selector, context = document) => Array.from(context.querySelectorAll(selector));
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const TIMEZONE = "America/Argentina/Buenos_Aires";

  /* ------------------------------------------------------------------------
     Header con estado al hacer scroll
     ------------------------------------------------------------------------ */
  const header = $("#site-header");

  if (header) {
    let ticking = false;
    let scrolled = false;

    const updateHeader = () => {
      const next = window.scrollY > 8;
      if (next !== scrolled) {
        scrolled = next;
        header.classList.toggle("is-scrolled", next);
      }
      ticking = false;
    };

    const onScroll = () => {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(updateHeader);
    };

    updateHeader();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* ------------------------------------------------------------------------
     Navegación móvil
     ------------------------------------------------------------------------ */
  const navToggle = $(".nav-toggle");
  const mobileNav = $("#mobile-nav");

  if (navToggle && mobileNav) {
    const mobileLinks = $$("a, button", mobileNav);
    let navOpen = false;
    let lastFocused = null;

    const focusable = () => [navToggle, ...$$("a, button", mobileNav)].filter((el) => !el.disabled);

    const openNav = () => {
      if (navOpen) return;
      navOpen = true;
      lastFocused = document.activeElement;
      mobileNav.classList.add("is-open");
      mobileNav.removeAttribute("inert");
      mobileNav.setAttribute("aria-hidden", "false");
      navToggle.setAttribute("aria-expanded", "true");
      navToggle.setAttribute("aria-label", "Cerrar menú");
      document.body.classList.add("nav-open");
      window.setTimeout(() => {
        const first = $("a", mobileNav);
        if (first) first.focus();
      }, 0);
    };

    const closeNav = (restoreFocus = true) => {
      if (!navOpen) return;
      navOpen = false;
      mobileNav.classList.remove("is-open");
      mobileNav.setAttribute("inert", "");
      mobileNav.setAttribute("aria-hidden", "true");
      navToggle.setAttribute("aria-expanded", "false");
      navToggle.setAttribute("aria-label", "Abrir menú");
      document.body.classList.remove("nav-open");
      if (restoreFocus) {
        const target = lastFocused instanceof HTMLElement ? lastFocused : navToggle;
        target.focus({ preventScroll: true });
      }
    };

    navToggle.addEventListener("click", () => {
      if (navOpen) closeNav();
      else openNav();
    });

    mobileLinks.forEach((link) => {
      if (link.tagName === "A") {
        link.addEventListener("click", () => closeNav(false));
      }
    });

    document.addEventListener("keydown", (event) => {
      if (!navOpen) return;

      if (event.key === "Escape") {
        event.preventDefault();
        closeNav();
        return;
      }

      if (event.key !== "Tab") return;

      const items = focusable();
      if (!items.length) return;

      const first = items[0];
      const last = items[items.length - 1];
      const active = document.activeElement;

      if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    });

    window.addEventListener("resize", () => {
      if (window.innerWidth >= 1024 && navOpen) closeNav(false);
    });
  }

  /* ------------------------------------------------------------------------
     Estado abierto / cerrado según horarios de Mendoza
     ------------------------------------------------------------------------ */
  const schedule = {
    1: [9 * 60, 19 * 60], // lunes
    2: [9 * 60, 19 * 60],
    3: [9 * 60, 19 * 60],
    4: [9 * 60, 19 * 60],
    5: [9 * 60, 19 * 60],
    6: null, // sábado
    7: null, // domingo
  };

  const dayNames = {
    1: "lunes",
    2: "martes",
    3: "miércoles",
    4: "jueves",
    5: "viernes",
    6: "sábado",
    7: "domingo",
  };

  const weekdayIndex = { Sun: 7, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };

  function mendozaNow() {
    const parts = new Intl.DateTimeFormat("en-US", {
      timeZone: TIMEZONE,
      weekday: "short",
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
    }).formatToParts(new Date());

    const get = (type) => parts.find((part) => part.type === type)?.value;
    let hour = parseInt(get("hour") || "0", 10);
    if (hour === 24) hour = 0;

    return {
      day: weekdayIndex[get("weekday")] || 1,
      minutes: hour * 60 + parseInt(get("minute") || "0", 10),
    };
  }

  function nextOpening(day) {
    for (let offset = 1; offset <= 7; offset += 1) {
      const candidate = ((day - 1 + offset) % 7) + 1;
      if (schedule[candidate]) {
        return { day: candidate, offset };
      }
    }
    return { day: 1, offset: 1 };
  }

  function getOpenStatus() {
    const now = mendozaNow();
    const today = schedule[now.day];

    if (today && now.minutes >= today[0] && now.minutes < today[1]) {
      return { open: true, text: "Abierto ahora · cierra a las 19:00" };
    }

    if (today && now.minutes < today[0]) {
      return { open: false, text: "Cerrado · abre hoy a las 9:00" };
    }

    const next = nextOpening(now.day);
    const when = next.offset === 1 ? "mañana" : `el ${dayNames[next.day]}`;
    return { open: false, text: `Cerrado · abre ${when} a las 9:00` };
  }

  function renderOpenStatus() {
    let status;
    try {
      status = getOpenStatus();
    } catch (error) {
      return;
    }

    $$("[data-open-status]").forEach((element) => {
      element.dataset.state = status.open ? "open" : "closed";
      const text = $("[data-open-text]", element);
      if (text) text.textContent = status.text;
    });

    let today = 1;
    try {
      today = mendozaNow().day;
    } catch (error) {
      today = 1;
    }

    $$(".hours tr[data-day]").forEach((row) => {
      row.classList.toggle("is-today", Number(row.dataset.day) === today);
    });
  }

  if (document.querySelector("[data-open-status]")) {
    renderOpenStatus();
    window.setInterval(renderOpenStatus, 60000);
    document.addEventListener("visibilitychange", () => {
      if (!document.hidden) renderOpenStatus();
    });
  }

  /* ------------------------------------------------------------------------
     Navegación activa según sección visible
     ------------------------------------------------------------------------ */
  const desktopNavLinks = $$(".nav__list a");

  if (desktopNavLinks.length && "IntersectionObserver" in window) {
    const linksBySection = new Map();
    desktopNavLinks.forEach((link) => {
      const id = link.getAttribute("href")?.replace("#", "");
      if (id) linksBySection.set(id, link);
    });

    const navObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          desktopNavLinks.forEach((link) => link.classList.remove("is-active"));
          const link = linksBySection.get(entry.target.id);
          if (link) link.classList.add("is-active");
        });
      },
      { rootMargin: "-40% 0px -55% 0px", threshold: 0 }
    );

    linksBySection.forEach((link, id) => {
      const section = document.getElementById(id);
      if (section) navObserver.observe(section);
    });
  }

  /* ------------------------------------------------------------------------
     Animaciones de entrada (respetan reduced motion)
     ------------------------------------------------------------------------ */
  const revealItems = $$(".reveal");

  if (revealItems.length) {
    document.documentElement.classList.add("js");

    if (reduceMotion || !("IntersectionObserver" in window)) {
      revealItems.forEach((item) => item.classList.add("is-visible"));
    } else {
      const revealObserver = new IntersectionObserver(
        (entries, observer) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add("is-visible");
              observer.unobserve(entry.target);
            }
          });
        },
        { rootMargin: "0px 0px -8% 0px", threshold: 0.12 }
      );

      revealItems.forEach((item) => revealObserver.observe(item));
    }
  }

  /* ------------------------------------------------------------------------
     Utilidades de fecha (zona horaria de Argentina)
     ------------------------------------------------------------------------ */
  function todayISO() {
    const parts = new Intl.DateTimeFormat("en-GB", {
      timeZone: TIMEZONE,
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    }).formatToParts(new Date());

    const get = (type) => parts.find((part) => part.type === type)?.value;
    return `${get("year")}-${get("month")}-${get("day")}`;
  }

  function addDaysISO(isoDate, days) {
    const date = new Date(`${isoDate}T12:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);
    return date.toISOString().slice(0, 10);
  }

  /* ------------------------------------------------------------------------
     Botones "Consultar" de tratamientos
     ------------------------------------------------------------------------ */
  const treatmentSelect = $("#tipo");

  $$("[data-treatment]").forEach((link) => {
    link.addEventListener("click", (event) => {
      if (!treatmentSelect) return;

      const value = link.dataset.treatment;
      const matchingOption = $$("option", treatmentSelect).some((option) => option.value === value);

      if (!matchingOption) return;

      event.preventDefault();
      treatmentSelect.value = value;
      treatmentSelect.dispatchEvent(new Event("change", { bubbles: true }));

      const target = $("#appointment-form");
      if (target) {
        target.scrollIntoView({
          behavior: reduceMotion ? "auto" : "smooth",
          block: "start",
        });
      }

      window.setTimeout(() => {
        treatmentSelect.focus({ preventScroll: true });
      }, reduceMotion ? 0 : 550);
    });
  });

  /* ------------------------------------------------------------------------
     Formulario de turnos
     ------------------------------------------------------------------------ */
  const form = $("#appointment-form");

  if (form) {
    const dateInput = $("#fecha");
    const submitButton = $("#form-submit");
    const submitText = $(".form__submit-text", submitButton);
    const formStatus = $("#form-status");
    const successPanel = $("#form-success");
    const successWhatsapp = $("#success-whatsapp");
    const newRequestButton = $("#new-request");
    const startedInput = $("#form_started");
    const originalSubmitLabel = submitText ? submitText.textContent : "Enviar solicitud";

    const setStarted = () => {
      if (startedInput) startedInput.value = String(Date.now());
    };

    const setDateBounds = () => {
      if (!dateInput) return;
      const today = todayISO();
      dateInput.min = today;
      dateInput.max = addDaysISO(today, 180);
    };

    const validateWeekday = () => {
      if (!dateInput) return true;

      dateInput.setCustomValidity("");

      if (!dateInput.value) return true;

      const selected = new Date(`${dateInput.value}T12:00:00`);
      const weekday = selected.getDay();

      if (weekday === 0 || weekday === 6) {
        dateInput.setCustomValidity("Atendemos de lunes a viernes. Elegí una fecha de lunes a viernes.");
        return false;
      }

      return true;
    };

    const clearStatus = () => {
      if (!formStatus) return;
      formStatus.hidden = true;
      formStatus.textContent = "";
      formStatus.classList.remove("is-success");
    };

    const showStatus = (message) => {
      if (!formStatus) return;
      formStatus.textContent = message;
      formStatus.classList.remove("is-success");
      formStatus.hidden = false;
    };

    const setLoading = (loading) => {
      if (!submitButton) return;

      if (loading) {
        submitButton.dataset.loading = "true";
        submitButton.disabled = true;
        submitButton.setAttribute("aria-busy", "true");
        if (submitText) submitText.textContent = "Enviando…";
      } else {
        delete submitButton.dataset.loading;
        submitButton.disabled = false;
        submitButton.removeAttribute("aria-busy");
        if (submitText) submitText.textContent = originalSubmitLabel;
      }
    };

    const focusFirstError = (errors) => {
      if (!errors) return;
      const keys = Object.keys(errors);
      if (!keys.length) return;

      const field = form.elements.namedItem(keys[0]);
      if (field && typeof field.focus === "function") {
        field.focus({ preventScroll: false });
        return;
      }

      const fallback = $(`[name="${keys[0]}"]`, form);
      if (fallback) fallback.focus();
    };

    const showSuccess = (payload) => {
      if (!successPanel) return;

      if (successWhatsapp) {
        const url = typeof payload.whatsapp_url === "string" ? payload.whatsapp_url : "";
        successWhatsapp.href = /^https:\/\/wa\.me\//.test(url)
          ? url
          : "https://wa.me/5492612769702?text=Hola%2C%20quisiera%20consultar%20por%20un%20turno.";
      }

      form.hidden = true;
      clearStatus();
      successPanel.hidden = false;

      successPanel.scrollIntoView({
        behavior: reduceMotion ? "auto" : "smooth",
        block: "start",
      });

      window.setTimeout(() => {
        successPanel.focus({ preventScroll: true });
      }, reduceMotion ? 0 : 350);
    };

    setDateBounds();
    setStarted();

    if (dateInput) {
      dateInput.addEventListener("change", validateWeekday);
      dateInput.addEventListener("input", validateWeekday);
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();

      if (submitButton && submitButton.disabled) return;

      clearStatus();
      validateWeekday();

      if (!form.checkValidity()) {
        form.reportValidity();
        const invalid = $(":invalid", form);
        if (invalid) invalid.focus();
        return;
      }

      setLoading(true);

      try {
        const response = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          headers: { Accept: "application/json" },
          credentials: "same-origin",
        });

        let payload = null;
        try {
          payload = await response.json();
        } catch (error) {
          payload = null;
        }

        if (!response.ok || !payload || payload.ok !== true) {
          const message =
            payload && typeof payload.message === "string"
              ? payload.message
              : "No pudimos enviar la solicitud. Revisá los datos e intentá nuevamente.";
          showStatus(message);
          focusFirstError(payload?.errors);
          return;
        }

        showSuccess(payload);
      } catch (error) {
        showStatus(
          "No pudimos enviar la solicitud. Revisá tu conexión o escribinos por WhatsApp al +54 261 276-9702."
        );
      } finally {
        setLoading(false);
      }
    });

    if (newRequestButton) {
      newRequestButton.addEventListener("click", () => {
        if (!successPanel) return;

        successPanel.hidden = true;
        form.hidden = false;
        form.reset();
        setDateBounds();
        setStarted();
        validateWeekday();
        clearStatus();

        const target = $("#appointment-form");
        if (target) {
          target.scrollIntoView({
            behavior: reduceMotion ? "auto" : "smooth",
            block: "start",
          });
        }

        window.setTimeout(() => {
          const firstField = $("#tipo");
          if (firstField) firstField.focus({ preventScroll: true });
        }, reduceMotion ? 0 : 350);
      });
    }

    // Si el navegador restaura el formulario desde la caché, actualizamos el inicio.
    window.addEventListener("pageshow", (event) => {
      if (event.persisted) {
        setDateBounds();
        setStarted();
      }
    });
  }

})();
