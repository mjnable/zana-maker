// The theme the visitor chose, Light or Dark, kept in this browser (the Zana UI/UX standard, section 6). Without a
// choice the system setting applies (tokens.css). Load it in <head>, before the stylesheets and without defer, so the
// page is drawn in the chosen theme at once. theme-switch.js changes the choice.
(() => {
  try {
    const theme = localStorage.getItem('theme');
    if (theme === 'light' || theme === 'dark') {
      document.documentElement.dataset.theme = theme;
    }
  } catch {
    // Storage blocked: the system setting applies.
  }
})();
