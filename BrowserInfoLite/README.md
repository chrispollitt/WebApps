# Browser Info (Lite)

Second version of [BrowserInfo](../BrowserInfo/) for browsers that cannot run modern JavaScript:

- text browsers (Lynx, w3m, ELinks, Links, Dillo, NetSurf, Chawan); most have no JavaScript, Chawan
  has QuickJS
- Internet Explorer and Edge IE mode (IE 11 and the Trident engine family)
- very old browsers (Netscape 4+, IE 4+, old Opera, Mosaic, Arachne and MicroWeb for MS-DOS...)

It shows the same things: browser name/version, parent browser, HTML/CSS engine, JavaScript engine,
and HTML / CSS / ECMAScript support.

## How it works

A browser with no JavaScript can only tell the page what is in its HTTP request, so the page is
**PHP** and the report is built on the server from the `User-Agent` header (and `Sec-CH-UA` when sent).
Standards support in that part is *estimated* from the version number (or fixed, for text browsers).

If the browser does run JavaScript, a last section is filled in with **measured** values: JS engine by
behaviour (V8 / SpiderMonkey / JavaScriptCore / JScript / Chakra), IE document mode, and HTML / CSS /
ECMAScript feature probes. That script is plain ES3 (no `let`, arrows, etc.), is hidden from browsers
that don't understand `<script>`, and silences errors so old engines just show the server-side report.

`?format=text` returns the report as plain text (handy for `curl`, `lynx -dump`, or ancient browsers).

## Run / deploy

Needs PHP (written for 5.2+; no composer, no extensions). Locally:

```bash
php -S 127.0.0.1:8099 -t BrowserInfoLite
```

GitHub Pages cannot run PHP, so deploy this folder to a PHP host (like the other PHP apps here).
Serve it over **plain HTTP as well as HTTPS** if you want really old browsers to reach it: they
cannot negotiate modern TLS.

## Notes

- IE 11 and Edge IE mode send the same User-Agent. IE 11 was retired in June 2022, so on a current
  Windows an IE 11 User-Agent is most likely Edge IE mode; the page says so. The header
  `X-UA-Compatible: IE=edge` is sent so IE mode uses the newest document mode.
- IE 7 and older put no `Trident/` token in the User-Agent, so no engine version is shown for them.
- Chawan sends only `chawan` as its User-Agent (no version), so the page shows no version for it. Its
  JavaScript engine (QuickJS) is recognised by behaviour: stack frames start `at <eval>` and error
  messages are lower case.
- Arachne (MS-DOS) sends `xChaos_Arachne/5.1.95;GPL,387+ (www.glennmcc.org)`: that is Arachne 1.95, the
  leading `5.` being a Mozilla-style prefix. The name has no word boundary before it (`xChaos_`), so
  the match is not anchored with `\b`.
- Header values are reduced to printable ASCII before being echoed, so a hostile User-Agent cannot
  inject terminal escape sequences into a text browser.
- Tested here with Lynx, w3m, ELinks, Links, Chawan 0.5.4 (WSL Ubuntu 24.04), and Chromium, plus synthetic User-Agents for IE 6/8/11,
  Netscape 4/7, Opera 9/12, Firefox, Safari and iOS. The inline script was checked to parse as ES3.
  It has **not** been run in a real IE or Netscape.
