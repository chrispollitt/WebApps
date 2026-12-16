# Browser Info

Single-page app that shows what browser you are running and what it supports:

- Browser name and version (Client Hints where available, User-Agent otherwise)
- Parent browser, if it is a fork/customized build (e.g. Edge, Opera, Brave → Chromium)
- HTML/CSS engine and version (Blink, WebKit, Gecko, ...)
- JavaScript engine and version (V8, SpiderMonkey, JavaScriptCore, ...), plus a runtime check that the engine really behaves like the one the User-Agent claims
- High-level HTML, CSS and ECMAScript support, measured with feature probes (expand "Show feature probes" for detail)

No build step, no dependencies: open `index.html` in a browser, or serve the folder
(e.g. via GitHub Pages: https://chrispollitt.github.io/WebApps/BrowserInfo/).

Notes: JS engine versions are derived (V8 from the Chromium version, SpiderMonkey from the Gecko/Firefox
version); JavaScriptCore has no separate public version. Firefox forks that keep Firefox's User-Agent
(LibreWolf, Tor Browser, ...) cannot be told apart from Firefox.
