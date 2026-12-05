document.addEventListener("DOMContentLoaded", () => {
  initLoader();
  initNavToggle();
  initRevealOnScroll();
  initBackToTop();
  initPortfolioFilter();
  initTestimonialSlider();
  initStatCounters();
  initHeaderScroll();
  initIntro();
  initNavIndicator();
});

function initLoader() {
  const loader = document.querySelector(".loader");
  const startIntro = () => document.documentElement.classList.add("is-intro");
  if (!loader) {
    startIntro();
    return;
  }
  window.addEventListener("load", () => {
    loader.classList.add("is-hidden");
    startIntro();
  });
  // Never leave the page hidden if `load` is slow (e.g. a stalled image).
  setTimeout(() => {
    loader.classList.add("is-hidden");
    startIntro();
  }, 4000);
}

function initNavToggle() {
  const toggle = document.querySelector(".nav-toggle");
  const nav = document.querySelector(".site-nav");
  if (!toggle || !nav) return;

  toggle.addEventListener("click", () => {
    const isOpen = nav.classList.toggle("is-open");
    toggle.setAttribute("aria-expanded", String(isOpen));
  });

  nav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      nav.classList.remove("is-open");
      toggle.setAttribute("aria-expanded", "false");
    });
  });
}

function initRevealOnScroll() {
  const items = document.querySelectorAll(".reveal");
  if (!items.length) return;

  if (!("IntersectionObserver" in window)) {
    items.forEach((el) => el.classList.add("is-active"));
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-active");
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.15 }
  );

  items.forEach((el) => observer.observe(el));
}

function initBackToTop() {
  const button = document.querySelector(".back-to-top");
  if (!button) return;

  window.addEventListener("scroll", () => {
    button.classList.toggle("is-visible", window.scrollY > 400);
  });

  button.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
}

function initPortfolioFilter() {
  const buttons = document.querySelectorAll(".filter-btn");
  const cards = document.querySelectorAll(".portfolio-card");
  if (!buttons.length || !cards.length) return;

  buttons.forEach((button) => {
    button.addEventListener("click", () => {
      buttons.forEach((b) => b.classList.remove("active"));
      button.classList.add("active");

      const filter = button.dataset.filter;
      cards.forEach((card) => {
        const matches = filter === "all" || card.dataset.category === filter;
        card.hidden = !matches;
      });
    });
  });
}

function initTestimonialSlider() {
  const slider = document.querySelector(".testimonial-slider");
  const cards = document.querySelectorAll(".testimonial-card");
  const dotsWrap = document.querySelector(".dots");
  if (!slider || !cards.length || !dotsWrap) return;

  let current = Math.max(0, [...cards].findIndex((c) => c.classList.contains("active")));

  cards.forEach((_, index) => {
    const dot = document.createElement("button");
    dot.type = "button";
    dot.setAttribute("aria-label", `Show testimonial ${index + 1}`);
    if (index === current) dot.classList.add("active");
    dot.addEventListener("click", () => goTo(index));
    dotsWrap.appendChild(dot);
  });

  function goTo(index) {
    cards[current].classList.remove("active");
    dotsWrap.children[current].classList.remove("active");
    current = index;
    cards[current].classList.add("active");
    dotsWrap.children[current].classList.add("active");
  }

  setInterval(() => {
    goTo((current + 1) % cards.length);
  }, 6000);
}

function initStatCounters() {
  const stats = document.querySelectorAll(".stat strong[data-count]");
  if (!stats.length) return;

  const animate = (el) => {
    const target = Number(el.dataset.count);
    const duration = 1200;
    const start = performance.now();

    const step = (now) => {
      const progress = Math.min((now - start) / duration, 1);
      el.textContent = Math.round(target * progress);
      if (progress < 1) requestAnimationFrame(step);
    };

    requestAnimationFrame(step);
  };

  if (!("IntersectionObserver" in window)) {
    stats.forEach(animate);
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animate(entry.target);
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.5 }
  );

  stats.forEach((el) => observer.observe(el));
}

function initHeaderScroll() {
  const header = document.querySelector(".site-header");
  if (!header) return;

  const update = () => header.classList.toggle("is-scrolled", window.scrollY > 10);
  update();
  window.addEventListener("scroll", update, { passive: true });
}


/*
 * Hero intro: split the headline into letters and wrap short lines in masks,
 * so the CSS can animate them in once <html> gets .is-intro.
 */
function initIntro() {
  let letterIndex = 0;

  document.querySelectorAll("[data-split-letters]").forEach((heading) => {
    const text = heading.textContent.trim();
    heading.setAttribute("aria-label", text);
    heading.textContent = "";

    text.split(/\s+/).forEach((word, w, words) => {
      const wordEl = document.createElement("span");
      wordEl.className = "split-word";
      wordEl.setAttribute("aria-hidden", "true");
      [...word].forEach((char) => {
        const letter = document.createElement("span");
        letter.className = "split-letter";
        letter.style.setProperty("--i", letterIndex++);
        letter.textContent = char;
        wordEl.appendChild(letter);
      });
      heading.appendChild(wordEl);
      if (w < words.length - 1) heading.appendChild(document.createTextNode(" "));
    });
  });

  // Buttons and badges start once the headline has mostly landed.
  const introEnd = 0.35 + letterIndex * 0.022 + 0.3;
  document.documentElement.style.setProperty("--intro-end", `${introEnd}s`);

  document.querySelectorAll("[data-mask-in]").forEach((el, i) => {
    const inner = document.createElement("span");
    inner.className = "mask-line__inner";
    inner.style.setProperty("--delay", `${i === 0 ? 0.15 : introEnd - 0.25}s`);
    while (el.firstChild) inner.appendChild(el.firstChild);
    const mask = document.createElement("span");
    mask.className = "mask-line";
    mask.appendChild(inner);
    el.appendChild(mask);
  });

  document.querySelectorAll("[data-intro] .hero__actions .btn, [data-intro] .hero__badges li").forEach((el) => {
    const siblings = [...el.parentElement.children];
    el.style.setProperty("--n", siblings.indexOf(el));
  });
}

/* A line under the primary nav links that glides to whichever link is hovered. */
function initNavIndicator() {
  const nav = document.querySelector(".site-nav");
  if (!nav) return;

  const links = [...nav.querySelectorAll("a:not(.btn):not(.nav-staff)")];
  if (!links.length) return;

  const indicator = document.createElement("span");
  indicator.className = "nav-indicator";
  indicator.setAttribute("aria-hidden", "true");
  nav.appendChild(indicator);

  const current = links.find((a) => a.classList.contains("is-current"));

  const moveTo = (link) => {
    if (!link) {
      indicator.style.opacity = "0";
      return;
    }
    indicator.style.width = `${link.offsetWidth}px`;
    indicator.style.transform = `translateX(${link.offsetLeft}px)`;
    indicator.style.top = `${link.offsetTop + link.offsetHeight + 4}px`;
    indicator.style.bottom = "auto";
    indicator.style.opacity = "1";
  };

  links.forEach((link) => {
    link.addEventListener("mouseenter", () => moveTo(link));
    link.addEventListener("focus", () => moveTo(link));
  });
  nav.addEventListener("mouseleave", () => moveTo(current));
  window.addEventListener("resize", () => moveTo(current));
  // Fonts change link widths, so place it once they are ready.
  (document.fonts ? document.fonts.ready : Promise.resolve()).then(() => moveTo(current));
}
