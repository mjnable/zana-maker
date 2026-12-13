// The theme switch (the Zana UI/UX standard, section 6): System, Light or Dark. Each .theme-switch holds a button and a
// menu of radio items with data-theme-value; it stays hidden without JavaScript, where the system setting applies.
// The menu opens on click; arrows, Home and End move; Escape closes it and returns to the button; a click outside or
// Tab closes it. The choice is saved under the key theme.js reads, other open tabs follow, and any
// <meta name="theme-color"> takes the chosen background. Load it with defer.
(() => {
  const KEY = 'theme';
  const root = document.documentElement;
  const switches = [...document.querySelectorAll('.theme-switch')];
  const metas = [...document.querySelectorAll('meta[name="theme-color"]')].map((meta) => [meta, meta.getAttribute('content')]);

  const saved = () => {
    try {
      const theme = localStorage.getItem(KEY);
      return theme === 'light' || theme === 'dark' ? theme : 'system';
    } catch {
      return 'system';
    }
  };
  const show = (choice) => {
    if (choice === 'system') {
      delete root.dataset.theme;
    } else {
      root.dataset.theme = choice;
    }
    const background = getComputedStyle(root).getPropertyValue('--color-bg').trim();
    metas.forEach(([meta, content]) => meta.setAttribute('content', choice === 'system' ? content : background));
    switches.forEach((item) => {
      item.dataset.choice = choice;
      item.querySelectorAll('[data-theme-value]').forEach((option) => option.setAttribute('aria-checked', String(option.dataset.themeValue === choice)));
    });
  };
  const choose = (choice) => {
    try {
      if (choice === 'system') {
        localStorage.removeItem(KEY);
      } else {
        localStorage.setItem(KEY, choice);
      }
    } catch {
      // Storage blocked: the choice lasts for this page only.
    }
    show(choice);
  };

  switches.forEach((item) => {
    const button = item.querySelector('.theme-switch__button');
    const menu = item.querySelector('.theme-switch__menu');
    if (!button || !menu) {
      return;
    }
    const options = [...menu.querySelectorAll('[data-theme-value]')];
    const open = () => {
      menu.hidden = false;
      button.setAttribute('aria-expanded', 'true');
      (options.find((option) => option.getAttribute('aria-checked') === 'true') || options[0]).focus();
    };
    const close = (focusButton) => {
      if (menu.hidden) {
        return;
      }
      menu.hidden = true;
      button.setAttribute('aria-expanded', 'false');
      if (focusButton) {
        button.focus();
      }
    };

    item.hidden = false;
    button.addEventListener('click', () => (menu.hidden ? open() : close(true)));
    button.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        open();
      }
    });
    options.forEach((option, index) => {
      option.addEventListener('click', () => {
        choose(option.dataset.themeValue);
        close(true);
      });
      option.addEventListener('keydown', (event) => {
        const move = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: options.length - 1 }[event.key];
        if (move !== undefined) {
          event.preventDefault();
          options[(move + options.length) % options.length].focus();
        } else if (event.key === 'Escape') {
          event.preventDefault();
          event.stopPropagation();
          close(true);
        } else if (event.key === 'Tab') {
          close(false);
        }
      });
    });
    document.addEventListener('click', (event) => {
      if (!item.contains(event.target)) {
        close(false);
      }
    });
  });

  show(saved());
  window.addEventListener('storage', (event) => {
    if (event.key === KEY || event.key === null) {
      show(saved());
    }
  });
})();
