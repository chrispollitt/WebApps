<?php
/*
 * Browser Info (Lite)
 *
 * Works with text browsers (Lynx, w3m, ELinks, Links...), Internet Explorer / Edge IE mode,
 * and very old browsers. The report is built on the SERVER from the HTTP request headers, so
 * it needs no JavaScript. If the browser does run JavaScript, an extra section is filled in
 * with values measured in the browser itself.
 *
 * Plain-text version: add ?format=text  (also handy with curl or "lynx -dump").
 *
 * Written to run on old PHP (5.2+): no short arrays, closures, or ?? operators.
 */
@ini_set('display_errors', '0');
@ini_set('zlib.output_compression', 'Off');

/* ------------------------------------------------------------------ */
/* Helpers                                                            */
/* ------------------------------------------------------------------ */

// Header values are attacker-controlled and get echoed into terminals: keep printable ASCII only.
function clean($s, $max = 300) {
    $s = preg_replace('/[^\x20-\x7e]/', '?', (string)$s);
    if (strlen($s) > $max) { $s = substr($s, 0, $max) . '...'; }
    return $s;
}
function h($s) { return htmlspecialchars($s, ENT_QUOTES); }
function hdr($k) { return isset($_SERVER[$k]) ? clean($_SERVER[$k]) : ''; }
function maj($v) { return preg_match('/^(\d+)/', $v, $m) ? (int)$m[1] : 0; }

// Last row of $table whose minimum version is <= $ver.
function tier($table, $ver) {
    if ($ver === '') { return ''; }
    $out = '';
    foreach ($table as $row) {
        if (version_compare($ver, $row[0], '>=')) { $out = $row[1]; }
    }
    return $out;
}

function parents($key) {
    $p = array(
        'chromium' => array('Chromium', 'the open-source project this browser is built from (Blink + V8)'),
        'firefox'  => array('Mozilla Firefox', 'a fork or derivative of Firefox (Gecko)'),
        'ios'      => array('Apple WebKit / Safari', 'a shell around WebKit, which Apple requires for iOS browsers'),
        'webkit'   => array('WebKit', 'the open-source engine behind Safari; this is a build that is not Safari itself'),
        'system'   => array('The operating system web engine', 'this browser wraps the platform engine rather than shipping its own'),
        'links'    => array('Links', 'ELinks is a fork of the Links text browser'),
        'libwww'   => array('W3C libwww', 'the W3C reference web library that Lynx grew out of'),
        'mozilla'  => array('Mozilla application suite', 'the Netscape / Mozilla code base'),
    );
    return isset($p[$key]) ? $p[$key] : array('', '');
}

/*
 * Standards estimated from version numbers. Each row: array(first version, label).
 * These are approximations from release history, shown as estimates only.
 */
function std_tables() {
    return array(
    'chromium' => array(
        'html' => array(array('0', 'HTML 4.01 + early HTML5'), array('19', 'HTML5'),
            array('37', 'HTML5 + some Living Standard additions'), array('114', 'HTML Living Standard (current)')),
        'css'  => array(array('0', 'CSS 2.1 + a few CSS3 modules'), array('29', 'CSS3 (flexbox, transitions, animations)'),
            array('57', 'CSS3 + Grid and variables'), array('105', 'CSS3 + early modern CSS (:has, container queries)'),
            array('120', 'CSS3 + current modern CSS (nesting, subgrid, layers)')),
        'es'   => array(array('0', 'ES3'), array('5', 'ES5'), array('51', 'ES2015'), array('52', 'ES2016'),
            array('58', 'ES2017'), array('64', 'ES2018'), array('73', 'ES2019'), array('80', 'ES2020'),
            array('85', 'ES2021'), array('94', 'ES2022'), array('110', 'ES2023'), array('119', 'ES2024'),
            array('136', 'ES2025')),
    ),
    'firefox' => array(
        'html' => array(array('0', 'HTML 4.01 + some HTML5'), array('4', 'HTML5'),
            array('98', 'HTML5 + some Living Standard additions'), array('125', 'HTML Living Standard (current)')),
        'css'  => array(array('0', 'CSS 2.1 + a few CSS3 modules'), array('28', 'CSS3 (flexbox, transitions, animations)'),
            array('52', 'CSS3 + Grid and variables'), array('97', 'CSS3 + early modern CSS'),
            array('121', 'CSS3 + current modern CSS (:has, containers, nesting)')),
        'es'   => array(array('0', 'ES3 (JavaScript 1.5+)'), array('4', 'ES5'), array('45', 'ES2015'), array('47', 'ES2016'),
            array('52', 'ES2017'), array('78', 'ES2020'), array('79', 'ES2021'), array('101', 'ES2022'),
            array('115', 'ES2023'), array('121', 'ES2024'), array('134', 'ES2025')),
    ),
    'safari' => array(
        'html' => array(array('0', 'HTML 4.01 + early HTML5'), array('5', 'HTML5'),
            array('15.4', 'HTML5 + some Living Standard additions'), array('17', 'HTML Living Standard (current)')),
        'css'  => array(array('0', 'CSS 2.1 + a few CSS3 modules'), array('9', 'CSS3 (flexbox, transitions, animations)'),
            array('10.1', 'CSS3 + Grid and variables'), array('15.4', 'CSS3 + early modern CSS (:has, layers)'),
            array('17.2', 'CSS3 + current modern CSS (nesting, containers)')),
        'es'   => array(array('0', 'ES3'), array('5.1', 'ES5'), array('10', 'ES2015'), array('10.1', 'ES2017'),
            array('16.4', 'ES2023'), array('17.4', 'ES2024'), array('18.4', 'ES2025')),
    ),
    'ie' => array(
        'html' => array(array('0', 'HTML 2.0 / 3.2 (partial)'), array('4', 'HTML 3.2 + early HTML 4 (partial)'),
            array('6', 'HTML 4.01'), array('9', 'HTML 4.01 + some HTML5 (canvas, audio, video)'),
            array('10', 'HTML5 (most; no <dialog> or custom elements)')),
        'css'  => array(array('0', 'None'), array('3', 'CSS 1 (partial)'), array('5', 'CSS 1 + some CSS 2'),
            array('7', 'CSS 2.1 (mostly)'), array('8', 'CSS 2.1 (complete)'),
            array('9', 'CSS 2.1 + some CSS3 (selectors, border-radius)'),
            array('10', 'CSS3 partial (transitions, animations, -ms- flexbox and grid)'),
            array('11', 'CSS3 partial (flexbox, transitions, animations; no variables)')),
        'es'   => array(array('0', 'JScript 1-2 (before ECMAScript)'), array('4', 'JScript 3 (about ES1)'),
            array('5.5', 'JScript 5.5-5.8 (ES3)'), array('9', 'ES5 (plus a few ES2015 pieces)')),
    ),
    'edgehtml' => array(
        'html' => array(array('0', 'HTML5')),
        'css'  => array(array('0', 'CSS3 (flexbox, transitions, animations)'), array('16', 'CSS3 + Grid and variables')),
        'es'   => array(array('0', 'ES5 + most of ES2015'), array('14', 'ES2016'), array('15', 'ES2017')),
    ),
    'presto' => array(
        'html' => array(array('0', 'HTML 4.01 (partial)'), array('9', 'HTML 4.01 + some HTML5'), array('10.5', 'HTML5 (partial)')),
        'css'  => array(array('0', 'CSS 1 / 2 (partial)'), array('7', 'CSS 2.1 (mostly)'),
            array('10', 'CSS3 partial (selectors, transforms, transitions)'), array('12', 'CSS3 partial (+ animations, flexbox)')),
        'es'   => array(array('0', 'JavaScript 1.x'), array('7', 'ES3'), array('11.6', 'ES5')),
    ),
    );
}

/* ------------------------------------------------------------------ */
/* Detection                                                          */
/* ------------------------------------------------------------------ */

function set_std(&$r, $fam, $ver) {
    $t = std_tables();
    if (isset($t[$fam]) && $ver !== '') {
        $r['html'] = tier($t[$fam]['html'], $ver);
        $r['css']  = tier($t[$fam]['css'], $ver);
        $r['es']   = tier($t[$fam]['es'], $ver);
        $r['stdnote'] = 'Estimated from the version number; no code was run in your browser to get this.';
    }
}

function set_fixed(&$r, $html, $css, $es, $note) {
    $r['html'] = $html; $r['css'] = $css; $r['es'] = $es; $r['stdnote'] = $note;
}

function detect($ua, $brands) {
    $r = array('name' => 'Unknown browser', 'ver' => '', 'parent' => '', 'pnote' => '',
        'engine' => 'Unknown', 'ever' => '', 'enote' => '', 'js' => 'Unknown', 'jsver' => '', 'jshow' => '',
        'claim' => '', 'html' => '', 'css' => '', 'es' => '', 'stdnote' => '', 'notes' => array());
    $m = array();

    if ($ua === '') {
        $r['name'] = 'No User-Agent header sent';
        $r['notes'][] = 'The browser (or a proxy/privacy tool) sent no User-Agent, so nothing can be deduced.';
        return $r;
    }

    // ---- Text-mode browsers and other non-graphical clients (fixed, well-known capabilities) ----
    $tuinote = 'Fixed capabilities of this browser (it has no version-dependent engine to measure).';
    if (preg_match('/\bLynx\/([\w.]+)/', $ua, $m)) {
        $r['name'] = 'Lynx'; $r['ver'] = $m[1];
        $r['engine'] = 'libwww-FM (built-in HTML renderer)';
        if (preg_match('/libwww-FM\/([\w.]+)/', $ua, $e)) { $r['ever'] = $e[1]; }
        $r['parent'] = 'libwww';
        $r['js'] = 'None'; $r['jshow'] = 'Lynx is a text browser and has no JavaScript engine'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 2.0 / 3.2 core plus parts of HTML 4 (tables, forms); little HTML5',
            'None (stylesheets are ignored)', 'None (no JavaScript)', $tuinote);
    } elseif (preg_match('/\bw3m\/([\w.+]+)/', $ua, $m)) {
        $r['name'] = 'w3m'; $r['ver'] = $m[1];
        $r['engine'] = 'w3m (built-in HTML renderer)';
        $r['js'] = 'None'; $r['jshow'] = 'w3m is a text browser and has no JavaScript engine'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 3.2 / 4 core (tables, frames, forms)', 'None (stylesheets are ignored)', 'None (no JavaScript)', $tuinote);
    } elseif (preg_match('/\bELinks[\/ ]\(?([\d.]+)/', $ua, $m)) {
        $r['name'] = 'ELinks'; $r['ver'] = $m[1];
        $r['engine'] = 'ELinks (built-in HTML renderer)'; $r['parent'] = 'links';
        $r['js'] = 'Optional (usually disabled)'; $r['jshow'] = 'ELinks can embed a SpiderMonkey engine (ES 1.5 era), but most builds ship without it'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 4-ish (tables, frames, forms)', 'Partial CSS 1 / 2 (colors, basic layout)',
            'Usually none (optional old SpiderMonkey)', $tuinote);
    } elseif (preg_match('/^Links \(([\w.]+)/', $ua, $m)) {
        $r['name'] = 'Links'; $r['ver'] = $m[1];
        $r['engine'] = 'Links (built-in HTML renderer)';
        $r['js'] = 'None by default'; $r['jshow'] = 'Links 2.x can include a limited JavaScript engine in some builds'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 4-ish (tables, frames, forms)', 'None in text mode (basic in graphics mode)', 'None by default', $tuinote);
    } elseif (preg_match('/\bNetSurf\/([\d.]+)/', $ua, $m)) {
        $r['name'] = 'NetSurf'; $r['ver'] = $m[1];
        $r['engine'] = 'NetSurf (Hubbub HTML5 parser + libcss)';
        $r['js'] = 'Optional (Duktape)'; $r['jshow'] = 'ES5.1 via Duktape when built with JavaScript, usually off'; $r['claim'] = 'none';
        set_fixed($r, 'HTML5 parsing, partial HTML5 elements', 'CSS 2.1 + some CSS3', 'Usually none (optional ES5.1)', $tuinote);
    } elseif (preg_match('/\bDillo\/([\d.]+)/', $ua, $m)) {
        $r['name'] = 'Dillo'; $r['ver'] = $m[1];
        $r['engine'] = 'Dillo (built-in HTML and CSS renderer)';
        $r['js'] = 'None'; $r['jshow'] = 'Dillo has no JavaScript engine'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 4.01 (partial)', 'CSS 2.1 (partial)', 'None (no JavaScript)', $tuinote);
    } elseif (preg_match('/Arachne(?:[\/ ;]+v?(\d+(?:\.\d+)*))?/i', $ua, $m)) {
        // Arachne: graphical web browser for MS-DOS (Michal Polak, later GPL). Real UA seen:
        //   "xChaos_Arachne/5.1.95;GPL,387+ (www.glennmcc.org)"  = Arachne 1.95, GPL edition, needs a 387+ FPU.
        // The leading "5." is a Mozilla-style prefix, so "5.1.95" is shown as "1.95". No \b before the
        // name because "xChaos_Arachne" has none ("_" is a word character).
        $r['name'] = 'Arachne'; $r['ver'] = isset($m[1]) ? $m[1] : '';
        if (preg_match('/^5\.(\d+\.\d+)$/', $r['ver'], $v)) { $r['ver'] = $v[1]; }
        if (preg_match('/Arachne[^;]*;\s*(GPL|Commercial|Shareware)\b[,;\s]*(\d+\+)?/i', $ua, $ed)) {
            $r['notes'][] = 'Edition: ' . $ed[1] . (isset($ed[2]) && $ed[2] !== '' ? '; build for ' . $ed[2] . ' (a 387 or newer maths coprocessor)' : '') . '.';
        }
        if (preg_match('/\((www\.[\w.-]+)\)/', $ua, $s)) {
            $r['notes'][] = 'This build names ' . $s[1] . ' in its User-Agent.';
        }
        $r['engine'] = 'Arachne (built-in HTML renderer for MS-DOS)';
        $r['js'] = 'None'; $r['jshow'] = 'Arachne has no JavaScript engine'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 3.2 core plus frames, tables and forms; little HTML 4 or HTML5',
            'None (stylesheets are essentially ignored)', 'None (no JavaScript)', $tuinote);
        $r['notes'][] = 'Arachne is a graphical browser that runs under MS-DOS (386 or newer). It cannot do modern TLS, so it needs plain HTTP.';
    } elseif (preg_match('/\bMicroWeb(?:[\/ ]+v?(\d+(?:\.\d+)*))?/i', $ua, $m)) {
        // MicroWeb: small 16-bit real-mode graphical browser for DOS. Real UA seen: "MicroWeb 2.1".
        $r['name'] = 'MicroWeb'; $r['ver'] = isset($m[1]) ? $m[1] : '';
        $r['engine'] = 'MicroWeb (built-in HTML renderer for MS-DOS)';
        $r['js'] = 'None'; $r['jshow'] = 'MicroWeb has no JavaScript engine'; $r['claim'] = 'none';
        set_fixed($r, 'Basic HTML (a small subset of HTML 3.2: text, links, lists, images; little else)',
            'None (stylesheets are ignored)', 'None (no JavaScript)', $tuinote);
        $r['notes'][] = 'MicroWeb is a lightweight graphical browser for MS-DOS that runs in 16-bit real mode on very modest hardware. It cannot do modern TLS, so it needs plain HTTP.';
    } elseif (preg_match('/^chawan(?:\/([\w.+-]+))?(?:\s|$)/i', $ua, $m)) {
        // Chawan sends just "chawan" by default (no version, no engine tokens).
        $r['name'] = 'Chawan'; $r['ver'] = isset($m[1]) ? $m[1] : '';
        $r['engine'] = 'Chawan (own HTML5 parser, CSS and layout engine)';
        $r['js'] = 'QuickJS'; $r['jsver'] = ''; $r['claim'] = 'QuickJS';
        $r['jshow'] = 'Chawan embeds QuickJS; scripting can be switched off in its configuration, and the version is not sent';
        set_fixed($r, 'HTML5 parsing; partial HTML5 DOM (no audio/video, workers or geolocation)',
            'CSS 2.1 plus some CSS3 (flexbox); character-cell layout', 'Modern ECMAScript (ES2023 or newer, from QuickJS)', $tuinote);
        $r['notes'][] = 'Chawan sends only "chawan" as its User-Agent, so its version cannot be read from the request.';
    } elseif (preg_match('/^(Wget|curl|libwww-perl|python-requests|Python-urllib|Go-http-client|Java)\/?([\w.]*)/', $ua, $m)) {
        $r['name'] = $m[1] . ' (command-line / library HTTP client)'; $r['ver'] = $m[2];
        $r['engine'] = 'None (not a browser)'; $r['js'] = 'None'; $r['claim'] = 'none';
        $r['notes'][] = 'This is not a web browser; it only fetches the page text.';
    } elseif (preg_match('/(Googlebot|bingbot|DuckDuckBot|Baiduspider|YandexBot|Slurp|crawler|spider)/i', $ua, $m)) {
        $r['name'] = 'Search engine / crawler (' . $m[1] . ')'; $r['engine'] = 'None (not a browser)'; $r['js'] = 'Unknown'; $r['claim'] = 'none';
        $r['notes'][] = 'Automated crawler, not an interactive browser.';
    } elseif (preg_match('/(?:NCSA_)?Mosaic\/([\d.]+)/i', $ua, $m)) {
        $r['name'] = 'NCSA Mosaic'; $r['ver'] = $m[1]; $r['engine'] = 'Mosaic (built-in)';
        $r['js'] = 'None'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 2.0 (partial)', 'None', 'None (no JavaScript)', $tuinote);
    } else {
        detect_graphical($r, $ua, $brands);
    }

    if ($r['parent'] !== '') { $p = parents($r['parent']); $r['parent'] = $p[0]; $r['pnote'] = $p[1]; }
    return $r;
}

function detect_graphical(&$r, $ua, $brands) {
    $m = array();
    $ios = (bool)preg_match('/\((iPhone|iPad|iPod)/', $ua);
    $pk = '';      // parent key
    $fam = '';     // standards-table family
    $sver = '';    // version used for the standards tables
    $webkit = preg_match('/AppleWebKit\/([\d.]+)/', $ua, $w) ? $w[1] : '';
    $chrome = preg_match('/Chrome\/([\d.]+)/', $ua, $c) ? $c[1] : '';
    $trident = preg_match('/Trident\/([\d.]+)/', $ua, $t) ? $t[1] : '';
    $gecko = (preg_match('/Gecko\/\d/', $ua) && preg_match('/rv:([\d.]+)/', $ua, $g)) ? $g[1] : '';
    $isopera = preg_match('/Opera[\/ ]([\d.]+)/', $ua, $op);

    // ---- name ----
    if (preg_match('/EdgiOS\/([\d.]+)/', $ua, $m))        { $n = 'Microsoft Edge (iOS)'; $pk = 'ios'; }
    elseif (preg_match('/EdgA\/([\d.]+)/', $ua, $m))      { $n = 'Microsoft Edge (Android)'; $pk = 'chromium'; }
    elseif (preg_match('/Edg\/([\d.]+)/', $ua, $m))       { $n = 'Microsoft Edge'; $pk = 'chromium'; }
    elseif (preg_match('/Edge\/([\d.]+)/', $ua, $m))      { $n = 'Microsoft Edge Legacy'; $fam = 'edgehtml'; $sver = maj($m[1]) . ''; }
    elseif (preg_match('/OPR\/([\d.]+)/', $ua, $m))       { $n = 'Opera'; $pk = 'chromium'; }
    elseif (preg_match('/OPiOS\/([\d.]+)/', $ua, $m))     { $n = 'Opera (iOS)'; $pk = 'ios'; }
    elseif ($isopera)                                      { $n = 'Opera (Presto engine)'; $m = array(1 => preg_match('/Version\/([\d.]+)/', $ua, $v) ? $v[1] : $op[1]); $fam = 'presto'; $sver = $m[1]; }
    elseif (preg_match('/Vivaldi\/([\d.]+)/', $ua, $m))   { $n = 'Vivaldi'; $pk = 'chromium'; }
    elseif (preg_match('/SamsungBrowser\/([\d.]+)/', $ua, $m)) { $n = 'Samsung Internet'; $pk = 'chromium'; }
    elseif (preg_match('/YaBrowser\/([\d.]+)/', $ua, $m)) { $n = 'Yandex Browser'; $pk = 'chromium'; }
    elseif (preg_match('/UCBrowser\/([\d.]+)/', $ua, $m)) { $n = 'UC Browser'; $pk = 'chromium'; }
    elseif (preg_match('/Silk\/([\d.]+)/', $ua, $m))      { $n = 'Amazon Silk'; $pk = 'chromium'; }
    elseif (preg_match('/DuckDuckGo\/([\d.]+)/', $ua, $m)) { $n = 'DuckDuckGo'; $pk = 'system'; }
    elseif (preg_match('/FxiOS\/([\d.]+)/', $ua, $m))     { $n = 'Firefox (iOS)'; $pk = 'ios'; }
    elseif (preg_match('/CriOS\/([\d.]+)/', $ua, $m))     { $n = 'Chrome (iOS)'; $pk = 'ios'; }
    elseif (preg_match('/Konqueror\/([\d.]+)/', $ua, $m)) { $n = 'Konqueror'; }
    elseif (preg_match('/Epiphany\/([\d.]+)/', $ua, $m))  { $n = 'GNOME Web (Epiphany)'; $pk = 'webkit'; }
    elseif (preg_match('/Midori\/([\d.]+)/', $ua, $m))    { $n = 'Midori'; }
    elseif (preg_match('/Waterfox\/([\d.]+)/', $ua, $m))  { $n = 'Waterfox'; $pk = 'firefox'; }
    elseif (preg_match('/PaleMoon\/([\d.]+)/', $ua, $m))  { $n = 'Pale Moon'; $pk = 'firefox'; }
    elseif (preg_match('/SeaMonkey\/([\d.]+)/', $ua, $m)) { $n = 'SeaMonkey'; $pk = 'mozilla'; }
    elseif (preg_match('/Firefox\/([\d.]+)/', $ua, $m))   { $n = 'Firefox'; }
    elseif (preg_match('/Netscape6?\/([\d.]+)/', $ua, $m) || preg_match('/Navigator\/([\d.]+)/', $ua, $m)) { $n = 'Netscape'; $pk = 'mozilla'; }
    elseif (preg_match('/MSIE ([\d.]+)/', $ua, $m) || $trident !== '') {
        $n = 'Internet Explorer';
        $m = array(1 => ($trident !== '') ? (string)(maj($trident) + 4) : $m[1]);   // Trident 7 = IE 11 even in Compatibility View
        $fam = 'ie'; $sver = $m[1];
        if ($trident !== '' && preg_match('/MSIE ([\d.]+)/', $ua, $q) && maj($q[1]) != (maj($trident) + 4)) {
            $r['notes'][] = 'The UA says MSIE ' . $q[1] . ' but the engine is Trident ' . $trident . ' (IE ' . (maj($trident) + 4) . '): this is Compatibility View / Enterprise Mode emulation.';
        }
        if (maj($m[1]) >= 11) {
            $r['notes'][] = 'Internet Explorer 11 was retired in June 2022, so on a current Windows this is most likely Microsoft Edge running a page in IE mode (same engine and same User-Agent as IE 11).';
        }
    }
    elseif (preg_match('/HeadlessChrome\/([\d.]+)/', $ua, $m)) { $n = 'Headless Chrome'; $pk = 'chromium'; }
    elseif (preg_match('/; wv\).*Chrome\/([\d.]+)/', $ua, $m)) { $n = 'Android WebView'; $pk = 'chromium'; }
    elseif (preg_match('/Chrome\/([\d.]+)/', $ua, $m))    { $n = 'Google Chrome'; $pk = 'chromium'; }
    elseif (preg_match('/Version\/([\d.]+).*Safari\//', $ua, $m)) { $n = 'Safari'; }
    elseif (preg_match('/^Mozilla\/([1-4]\.\d+)/', $ua, $m) && !preg_match('/compatible|MSIE|Gecko|AppleWebKit/', $ua)) {
        $n = 'Netscape Navigator (or compatible)'; $fam = ''; $pk = 'mozilla';
    }
    else { $n = ''; $m = array(1 => ''); }

    if ($n === '' && $ios && $webkit !== '') { $n = 'iOS in-app browser (WebView)'; $pk = 'ios'; }
    if ($n === '' && $webkit !== '' && !preg_match('/Chrome|Firefox/', $ua)) {
        $n = 'WebKit-based browser (unidentified)'; $pk = 'webkit'; $m = array(1 => '');
        $r['notes'][] = preg_match('/Windows|Linux|X11/', $ua)
            ? 'No "Safari/" token, and Safari does not exist on Windows or Linux, so this is a bare WebKit port (for example Playwright\'s WebKit build / MiniBrowser, WebKitGTK or WPE).'
            : 'No "Safari/" token: probably an app embedding WebKit rather than Safari itself.';
    }
    if ($n === '' && $gecko !== '') { $n = 'Gecko-based browser (unidentified)'; $pk = 'mozilla'; $m = array(1 => ''); }
    if ($n === '') { return; }

    $r['name'] = $n;
    $r['ver'] = isset($m[1]) ? $m[1] : '';
    $ver = $r['ver'];

    // Client Hints (HTTPS only): name Chromium forks that hide behind a plain "Chrome/" token.
    if ($n === 'Google Chrome' && count($brands) > 0) {
        $real = array();
        foreach ($brands as $b) { if (!preg_match('/not.?a.?brand/i', $b)) { $real[] = $b; } }
        $other = '';
        foreach ($real as $b) { if ($b !== 'Chromium' && $b !== 'Google Chrome') { $other = $b; } }
        if ($other !== '') { $r['name'] = $other; $r['notes'][] = 'Name taken from the Sec-CH-UA header; this is a Chromium-based browser.'; }
        elseif (!in_array('Google Chrome', $real) && in_array('Chromium', $real)) { $r['name'] = 'Chromium (unbranded)'; $pk = ''; }
    }
    if ($pk === 'chromium' && $r['name'] === 'Google Chrome') { $pk = 'chromium'; }

    // ---- engine ----
    $r['parent'] = $pk;
    $ioshint = preg_match('/OS (\d+)_(\d+)/', $ua, $o) ? $o[1] . '.' . $o[2] : '';
    if ($ios) {
        $r['engine'] = 'WebKit'; $r['ever'] = $webkit; $r['js'] = 'JavaScriptCore';
        $r['enote'] = 'Every iOS browser renders with Apple\'s WebKit (outside the EU).';
        $fam = 'safari'; $sver = preg_match('/Version\/([\d.]+)/', $ua, $vv) ? $vv[1] : $ioshint;
    } elseif ($trident !== '' || $fam === 'ie') {
        $r['engine'] = ($trident !== '') ? 'Trident' : 'Trident (MSHTML)'; $r['ever'] = $trident;
        if ($trident === '') { $r['enote'] = 'Internet Explorer 7 and older do not put a Trident version in the User-Agent.'; }
        $r['js'] = 'JScript'; $r['claim'] = (maj($r['ver']) >= 9) ? 'Chakra' : 'JScript';
    } elseif ($fam === 'edgehtml') {
        $r['engine'] = 'EdgeHTML'; $r['ever'] = $r['ver']; $r['js'] = 'Chakra'; $r['claim'] = 'Chakra';
    } elseif ($fam === 'presto') {
        $r['engine'] = 'Presto'; $r['ever'] = preg_match('/Presto\/([\d.]+)/', $ua, $pp) ? $pp[1] : '';
        $r['js'] = 'Opera JS engine'; $r['jshow'] = (version_compare($sver, '10.5', '>=') ? 'Carakan' : 'Linear A/B or Futhark') . ' (name only; no public version)'; $r['claim'] = 'Opera';
    } elseif ($gecko !== '' && $pk !== 'ios' && !preg_match('/Chrome\/|AppleWebKit/', $ua)) {
        $r['engine'] = 'Gecko'; $r['ever'] = $gecko; $r['js'] = 'SpiderMonkey'; $r['claim'] = 'SpiderMonkey';
        if (maj($gecko) >= 5) {   // from Firefox 5 on, Gecko and SpiderMonkey are versioned with Firefox
            $r['jsver'] = $gecko; $r['jshow'] = 'derived: SpiderMonkey is released together with Gecko ' . $gecko;
        } else { $r['jshow'] = 'version not exposed (pre-Firefox-5 SpiderMonkey was JavaScript 1.5 to 1.8)'; }
        if ($n === 'Pale Moon') { $r['engine'] = 'Goanna'; $r['enote'] = 'Goanna is Pale Moon\'s fork of Gecko.'; $r['js'] = 'SpiderMonkey (UXP fork)'; $r['jsver'] = ''; $r['jshow'] = 'Pale Moon uses its own fork; version not exposed'; }
        if ($fam === '' && $n !== 'Pale Moon') {
            $fam = (preg_match('/Netscape|Navigator/', $n)) ? '' : 'firefox';
            $sver = ($n === 'Firefox') ? $ver : $gecko;
            if ($fam === '' ) { set_fixed($r, 'HTML 4.01', 'CSS 1 + most of CSS 2.1', 'ES3 (JavaScript 1.5)', 'Estimated from the browser generation.'); }
        }
    } elseif ($chrome !== '' && $n !== 'Konqueror' || $chrome !== '' && preg_match('/QtWebEngine/', $ua)) {
        $r['engine'] = 'Blink'; $r['ever'] = $chrome; $r['js'] = 'V8'; $r['claim'] = 'V8';
        $r['enote'] = 'Blink uses the Chromium version number. The "AppleWebKit/' . $webkit . '" and "Safari/" tokens in the UA are frozen compatibility strings.';
        if (maj($chrome) >= 70) {
            $r['jsver'] = floor(maj($chrome) / 10) . '.' . (maj($chrome) % 10);
            $r['jshow'] = 'derived: V8 ships in lockstep with Chromium (Chromium ' . maj($chrome) . ' = V8 ' . $r['jsver'] . ')';
        } else { $r['jshow'] = 'V8 does not report its version to pages'; }
        if (preg_match('/Chrome\/\d+\.0\.0\.0/', $ua)) { $r['notes'][] = 'The UA string only carries the Chromium major version ("' . $chrome . '"); the full version needs JavaScript / Client Hints.'; }
        $fam = 'chromium'; $sver = (string)maj($chrome);
    } elseif ($webkit !== '') {
        $r['engine'] = 'WebKit'; $r['ever'] = $webkit; $r['js'] = 'JavaScriptCore'; $r['claim'] = 'JavaScriptCore';
        $r['jsver'] = 'built into WebKit ' . $webkit; $r['jshow'] = 'JavaScriptCore has no separate public version';
        if ($n === 'Safari') { $fam = 'safari'; $sver = $ver; }
    } elseif (preg_match('/Netscape|Navigator/', $n) && $gecko === '') {
        $r['engine'] = 'Netscape layout engine (pre-Gecko)'; $r['js'] = 'Netscape JavaScript'; $r['claim'] = 'none';
        set_fixed($r, 'HTML 3.2 + some HTML 4.0 (layers, no standard DOM)', 'CSS 1 (partial, buggy)', 'JavaScript 1.2-1.3 (about ES1)', 'Estimated from the browser generation.');
    }
    if ($r['js'] === 'JavaScriptCore' && $r['jsver'] === '') { $r['jsver'] = 'built into WebKit ' . $r['ever']; $r['jshow'] = 'JavaScriptCore has no separate public version'; $r['claim'] = 'JavaScriptCore'; }
    if ($r['js'] === 'JScript') {
        $jv = array('3' => '1.0', '4' => '3.0', '5' => '5.0', '5.5' => '5.5', '6' => '5.6', '7' => '5.7', '8' => '5.8', '9' => '9', '10' => '10', '11' => '11');
        $iev = maj($r['ver']); $r['jsver'] = isset($jv[(string)$iev]) ? $jv[(string)$iev] : '';
        if ($iev >= 9) { $r['js'] = 'Chakra (JScript ' . $r['jsver'] . ')'; $r['jsver'] = ''; $r['jshow'] = 'IE 9+ run JScript on the Chakra engine; the engine version equals the IE version'; }
        else { $r['js'] = 'JScript'; $r['jshow'] = 'Microsoft\'s ES3-era engine (version shown is the typical one for this IE)'; }
    }

    // ---- standards ----
    if ($fam !== '' && $sver !== '') { set_std($r, $fam, $sver); }
    elseif ($r['html'] === '') {
        $r['stdnote'] = ($r['engine'] === 'WebKit' && maj($r['ever']) >= 605)
            ? 'No Safari version to go on. This is a modern WebKit (605+), so probably HTML5, CSS3 and ES2015 or newer; see the measured results below if JavaScript is available.'
            : 'No version-to-standards data for this browser. Use the measured results below if JavaScript is available.';
    }
}

/* ------------------------------------------------------------------ */
/* Build the report                                                   */
/* ------------------------------------------------------------------ */

$ua = hdr('HTTP_USER_AGENT');
$brands = array();
$chua = hdr('HTTP_SEC_CH_UA');
if ($chua !== '' && preg_match_all('/"([^"]+)";v="/', $chua, $bm)) { $brands = $bm[1]; }
$r = detect($ua, $brands);

function val_or($v, $d) { return $v !== '' ? $v : $d; }
$full = trim($r['name'] . ' ' . $r['ver']);
$eng = trim($r['engine'] . ' ' . $r['ever']);
$jse = trim($r['js'] . ' ' . $r['jsver']);

$id = array(
    array('Browser', $full, ''),
    array('Based on', $r['parent'] !== '' ? $r['parent'] : 'Nothing: original / upstream browser', $r['pnote']),
    array('HTML / CSS engine', $eng, $r['enote']),
    array('JavaScript engine', $jse, $r['jshow']),
);
$std = array(
    array('HTML', val_or($r['html'], 'Unknown'), ''),
    array('CSS', val_or($r['css'], 'Unknown'), ''),
    array('JavaScript', val_or($r['es'], 'Unknown'), $r['stdnote']),
);
$raw = array(
    array('User-Agent', $ua !== '' ? $ua : '(none)', ''),
    array('Accept', val_or(hdr('HTTP_ACCEPT'), '(none)'), ''),
    array('Accept-Language', val_or(hdr('HTTP_ACCEPT_LANGUAGE'), '(none)'), ''),
    array('Sec-CH-UA (Client Hints)', val_or($chua, '(not sent)'), ''),
    array('Connection', hdr('SERVER_PROTOCOL') . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off' ? ', HTTPS' : ', plain HTTP'), ''),
);

/* ------------------------------------------------------------------ */
/* Output                                                             */
/* ------------------------------------------------------------------ */

$text = (isset($_GET['format']) && $_GET['format'] === 'text');
ob_start();

if ($text) {
    function trows($title, $rows) {
        echo $title . "\n" . str_repeat('-', strlen($title)) . "\n";
        foreach ($rows as $row) {
            echo str_pad($row[0] . ':', 26) . $row[1] . "\n";
            if ($row[2] !== '') { echo str_repeat(' ', 26) . '(' . $row[2] . ")\n"; }
        }
        echo "\n";
    }
    echo "Browser Info (Lite)\n===================\n\n";
    trows('Browser and engines', $id);
    foreach ($r['notes'] as $n) { echo '* ' . $n . "\n"; }
    if (count($r['notes'])) { echo "\n"; }
    trows('Standards (estimated)', $std);
    trows('Raw request data', $raw);
    $ctype = 'text/plain; charset=ISO-8859-1';
} else {
    function hrows($rows) {
        foreach ($rows as $row) {
            echo '<tr><th align="left" valign="top" nowrap>' . h($row[0]) . '</th><td valign="top"><b>' . h($row[1]) . '</b>';
            if ($row[2] !== '') { echo '<br><small>' . h($row[2]) . '</small>'; }
            echo "</td></tr>\n";
        }
    }
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1">
<title>Browser Info (Lite)</title>
<style type="text/css"><!--
body { font-family: Arial, Helvetica, sans-serif; margin: 12px 18px; }
th { background-color: #eeeeee; }
.raw { width: 100%; table-layout: fixed; }
.raw th { width: 12em; }
.raw td { word-break: break-all; }
--></style>
</head>
<body>
<h1>Browser Info (Lite)</h1>
<p>This page was built on the server from the headers your browser sent, so it works without
JavaScript. If your browser does run JavaScript, a last section is filled in with values
measured inside your browser.
[<a href="?format=text">plain-text version</a>]</p>

<h2>Browser and engines</h2>
<table border="1" cellpadding="5" cellspacing="0">
<?php hrows($id); ?>
</table>
<?php if (count($r['notes'])) { echo "<ul>\n"; foreach ($r['notes'] as $n) { echo '<li>' . h($n) . "</li>\n"; } echo "</ul>\n"; } ?>

<h2>Standards supported (estimated from the version)</h2>
<table border="1" cellpadding="5" cellspacing="0">
<?php hrows($std); ?>
</table>

<h2>Measured in your browser (needs JavaScript)</h2>
<table border="1" cellpadding="5" cellspacing="0">
<tr><th align="left" valign="top" nowrap>Status</th><td valign="top" id="m_status">Nothing measured: JavaScript is turned off or this browser does not support it.</td></tr>
<tr><th align="left" valign="top" nowrap>JavaScript engine (behaviour)</th><td valign="top" id="m_engine">-</td></tr>
<tr><th align="left" valign="top" nowrap>Rendering mode</th><td valign="top" id="m_mode">-</td></tr>
<tr><th align="left" valign="top" nowrap>HTML</th><td valign="top" id="m_html">-</td></tr>
<tr><th align="left" valign="top" nowrap>CSS</th><td valign="top" id="m_css">-</td></tr>
<tr><th align="left" valign="top" nowrap>JavaScript</th><td valign="top" id="m_js">-</td></tr>
</table>

<h2>Raw request data</h2>
<table class="raw" border="1" cellpadding="5" cellspacing="0">
<?php hrows($raw); ?>
</table>

<p><small>Standards values above are estimates from release history; the measured section uses
quick feature probes, not conformance tests. Browser identity comes from the User-Agent header,
which can be spoofed or frozen. Firefox forks that keep Firefox's User-Agent (LibreWolf, Tor
Browser...) look like Firefox. Full-featured version for modern browsers:
<a href="../BrowserInfo/">BrowserInfo</a>.</small></p>

<script type="text/javascript">
<!--
window.onerror = function () { return true; };
// -->
</script>
<script type="text/javascript">
<!--
(function () {
  var D = document, W = window;
  var claimed = '<?php echo addslashes($r['claim']); ?>';

  function byId(id) { return D.getElementById ? D.getElementById(id) : (D.all ? D.all[id] : null); }
  function put(id, t) {
    var e = byId(id);
    if (!e) { return; }
    if (typeof e.textContent !== 'undefined') { e.textContent = t; }
    else if (typeof e.innerText !== 'undefined') { e.innerText = t; }
    else { e.innerHTML = t; }
  }
  function safe(fn) { try { return !!fn(); } catch (e) { return false; } }
  function syn(code) { return function () { new Function(code); return true; }; }
  function val(expr) { return function () { return new Function('return (' + expr + ')')(); }; }
  function run(tests) {
    var out = [], i;
    for (i = 0; i < tests.length; i++) { out[i] = { name: tests[i][0], ok: safe(tests[i][1]) }; }
    return out;
  }
  function count(res) { var n = 0, i; for (i = 0; i < res.length; i++) { if (res[i].ok) { n++; } } return n; }
  function missing(res) { var n = [], i; for (i = 0; i < res.length; i++) { if (!res[i].ok) { n[n.length] = res[i].name; } } return n; }
  function fmt(label, res) { return label + ' ' + count(res) + '/' + res.length; }

  /* ---- JS engine by behaviour ---- */
  function probeEngine() {
    var o = null;
    if (typeof ScriptEngine !== 'undefined') {
      var major = ScriptEngineMajorVersion();
      var v = ScriptEngine() + ' ' + major + '.' + ScriptEngineMinorVersion() + '.' + ScriptEngineBuildVersion();
      return { name: major >= 9 ? 'Chakra' : 'JScript', text: (major >= 9 ? 'Chakra (JScript ' : 'JScript (') + v + ')' };
    }
    if (W.opera) { return { name: 'Opera', text: 'Opera JavaScript engine' }; }
    try { o.x; } catch (e) {
      var stack = String(e.stack || '');
      // QuickJS (Chawan) also prints "    at ..." frames, but names the top one <eval> and words errors in lower case
      if (/^\s+at <eval>/m.test(stack) || /^cannot read property/.test(String(e.message || ''))) { return { name: 'QuickJS', text: 'QuickJS' }; }
      if (/^\s+at /m.test(stack)) { return { name: 'V8', text: 'V8' }; }
      if (typeof e.fileName === 'string' || typeof e.lineNumber !== 'undefined') { return { name: 'SpiderMonkey', text: 'SpiderMonkey' }; }
      if (typeof e.sourceURL !== 'undefined' || typeof e.line !== 'undefined') { return { name: 'JavaScriptCore', text: 'JavaScriptCore' }; }
    }
    return { name: '', text: 'could not tell' };
  }

  var eng = probeEngine();
  var verdict = '';
  if (claimed !== '' && claimed !== 'none' && eng.name !== '' && claimed !== eng.name) {
    verdict = ' - differs from the User-Agent, which says ' + claimed + ' (the UA may be spoofed or modified)';
  } else if (claimed !== '' && claimed === eng.name) {
    verdict = ' - consistent with the User-Agent';
  }
  put('m_engine', 'Behaves like ' + eng.text + verdict);

  var mode = [];
  if (D.documentMode) { mode[mode.length] = 'IE document mode ' + D.documentMode; }
  if (D.compatMode) { mode[mode.length] = D.compatMode === 'CSS1Compat' ? 'standards mode' : 'quirks mode (' + D.compatMode + ')'; }
  put('m_mode', mode.length ? mode.join(', ') : 'not reported');

  /* ---- HTML ---- */
  var htmlCore = [
    ['Canvas 2D', function () { return D.createElement('canvas').getContext('2d'); }],
    ['Audio / video elements', function () { return D.createElement('video').canPlayType; }],
    ['Form input types', function () { var i = D.createElement('input'); i.setAttribute('type', 'date'); return i.type === 'date'; }],
    ['Web Storage', function () { return W.localStorage; }],
    ['Web Workers', function () { return W.Worker; }],
    ['History API', function () { return W.history.pushState; }],
    ['Drag and drop', function () { return 'draggable' in D.createElement('div'); }],
    ['template element', function () { return 'content' in D.createElement('template'); }],
    ['Geolocation', function () { return 'geolocation' in W.navigator; }]
  ];
  var htmlNew = [
    ['dialog element', function () { return W.HTMLDialogElement; }],
    ['Popover attribute', function () { return 'popover' in W.HTMLElement.prototype; }],
    ['Custom elements', function () { return W.customElements; }],
    ['Shadow DOM', function () { return W.Element.prototype.attachShadow; }],
    ['Declarative Shadow DOM', function () { return W.Element.prototype.setHTMLUnsafe; }],
    ['Lazy-loading images', function () { return 'loading' in W.HTMLImageElement.prototype; }],
    ['picture element', function () { return W.HTMLPictureElement; }],
    ['inert attribute', function () { return 'inert' in W.HTMLElement.prototype; }]
  ];
  var hc = run(htmlCore), hn = run(htmlNew), hl;
  if (count(hc) === hc.length) {
    hl = count(hn) === hn.length ? 'HTML Living Standard (current)' : (count(hn) * 2 >= hn.length ? 'HTML5 + most of the Living Standard' : 'HTML5');
  } else {
    hl = (count(hc) * 4 >= hc.length * 3) ? 'HTML5 (nearly complete)' : (count(hc) > 0 ? 'Partial HTML5' : 'HTML 4 or older (no HTML5 features found)');
  }
  var hm = missing(hc).concat(missing(hn));
  put('m_html', hl + ' (' + fmt('core', hc) + ', ' + fmt('additions', hn) + ')' + (hm.length ? '. Missing: ' + hm.join(', ') : ''));

  /* ---- CSS ---- */
  function setOk(prop, value) {
    var s = D.createElement('div').style;
    if (typeof s[prop] === 'undefined') { return false; }
    try { s[prop] = value; } catch (e) { return false; }
    return typeof s[prop] === 'string' && s[prop] !== '';
  }
  function hasProp(names) { var s = D.createElement('div').style, i; for (i = 0; i < names.length; i++) { if (typeof s[names[i]] !== 'undefined') { return true; } } return false; }
  function sel(s) { return function () { D.querySelector(s); return true; }; }
  function nesting() {
    var st = D.createElement('style'), head = D.getElementsByTagName('head')[0], ok = false;
    st.appendChild(D.createTextNode('.x{ .y{color:red} }'));
    head.appendChild(st);
    try { var r0 = st.sheet.cssRules[0]; ok = !!(r0 && r0.cssRules && r0.cssRules.length === 1); } catch (e) { ok = false; }
    head.removeChild(st);
    return ok;
  }
  var cssCore = [
    ['Flexbox', function () { return setOk('display', 'flex') || setOk('display', '-ms-flexbox') || setOk('display', '-webkit-box'); }],
    ['Grid', function () { return setOk('display', 'grid') || setOk('display', '-ms-grid'); }],
    ['Custom properties', function () { var s = D.createElement('div').style; s.setProperty('--x', '1'); return s.getPropertyValue('--x') === '1'; }],
    ['calc()', function () { return setOk('width', 'calc(1px + 1%)') || setOk('width', '-webkit-calc(1px + 1%)'); }],
    ['Transforms, transitions, animations', function () {
      return hasProp(['transform', 'msTransform', 'webkitTransform', 'MozTransform']) &&
             hasProp(['transition', 'msTransition', 'webkitTransition', 'MozTransition']) &&
             hasProp(['animation', 'msAnimation', 'webkitAnimation', 'MozAnimation']); }],
    ['Media queries (matchMedia)', function () { return W.matchMedia && W.matchMedia('(min-width:1px)').matches; }],
    ['Selectors 3', sel(':nth-child(2n):not(.a)')]
  ];
  var cssNew = [
    [':is() / :where()', sel(':is(a, b)')],
    [':has()', sel(':has(a)')],
    ['Container queries', function () { return setOk('containerType', 'inline-size'); }],
    ['Nesting', nesting],
    ['Cascade layers', function () { return W.CSSLayerBlockRule; }],
    ['Subgrid', function () { return setOk('gridTemplateColumns', 'subgrid'); }],
    ['color-mix() and oklch()', function () { return setOk('color', 'color-mix(in srgb, red, blue)') && setOk('color', 'oklch(0.5 0.2 200)'); }],
    ['aspect-ratio and clamp()', function () { return setOk('aspectRatio', '1/1') && setOk('width', 'clamp(1px, 2px, 3px)'); }],
    ['@property', function () { return W.CSSPropertyRule; }],
    ['View transitions', function () { return 'startViewTransition' in D; }],
    ['Scroll-driven animations', function () { return setOk('animationTimeline', 'scroll()'); }],
    ['Anchor positioning', function () { return setOk('anchorName', '--a'); }]
  ];
  var cc = run(cssCore), cn = run(cssNew), cl;
  if (count(cc) === cc.length) {
    cl = count(cn) * 100 >= cn.length * 85 ? 'CSS3 + current modern CSS' : (count(cn) * 2 >= cn.length ? 'CSS3 + most modern CSS' : (count(cn) > 0 ? 'CSS3 + some modern CSS' : 'CSS3'));
  } else {
    cl = count(cc) >= 3 ? 'Partial CSS3' : 'CSS 2.1 or older';
  }
  var cm = missing(cc).concat(missing(cn));
  put('m_css', cl + ' (' + fmt('foundations', cc) + ', ' + fmt('modern', cn) + ')' + (cm.length ? '. Missing: ' + cm.join(', ') : ''));

  /* ---- ECMAScript ---- */
  var ES = [
    ['ES5', [
      ['Object.create, Array.isArray, bind, JSON', val('Object.create && Array.isArray && Function.prototype.bind && window.JSON && JSON.parse')]]],
    ['ES2015', [
      ['let / const, arrows, template strings', syn('let a=1;const b=()=>`${a}`;')],
      ['Classes', syn('class A{constructor(){}}')],
      ['Destructuring and spread', syn('const [a,...r]=[1];const {x}={x:1};f(...r)')],
      ['Promise, Map, Set, Symbol', val('Promise && Map && Set && Symbol')]]],
    ['ES2016', [['Array.includes', val('[].includes')], ['** operator', syn('2**3')]]],
    ['ES2017', [['async / await', syn('async function f(){await 1}')], ['Object.entries / values', val('Object.entries && Object.values')]]],
    ['ES2018', [['Object rest / spread', syn('const a={...{}};const {x,...r}=a')], ['for await', syn('async function f(){for await(const x of []){}}')],
      ['Promise finally', val('Promise.prototype["finally"]')], ['RegExp named groups, lookbehind', syn('/(?<n>a)(?<=b)/')]]],
    ['ES2019', [['flat / flatMap', val('[].flat && [].flatMap')], ['Object.fromEntries', val('Object.fromEntries')], ['Optional catch binding', syn('try{}catch{}')]]],
    ['ES2020', [['Optional chaining', syn('a?.b')], ['Nullish coalescing', syn('a??b')], ['BigInt', val('typeof BigInt === "function"')],
      ['globalThis, allSettled, matchAll', val('globalThis && Promise.allSettled && "".matchAll')]]],
    ['ES2021', [['Logical assignment', syn('let a;a||=1;a&&=2;a??=3')], ['Numeric separators', syn('1_000')], ['replaceAll', val('"".replaceAll')], ['Promise.any, WeakRef', val('Promise.any && WeakRef')]]],
    ['ES2022', [['Class fields, private, static blocks', syn('class A{x=1;#p=2;static s=3;#m(){}static{}}')], ['.at(), Object.hasOwn', val('[].at && Object.hasOwn')],
      ['Error cause', val('new Error("x",{cause:1}).cause === 1')], ['RegExp d flag', syn('/a/d')]]],
    ['ES2023', [['findLast', val('[].findLast && [].findLastIndex')], ['toSorted, toReversed, with', val('[].toSorted && [].toReversed && [].with')]]],
    ['ES2024', [['groupBy', val('Object.groupBy && Map.groupBy')], ['Promise.withResolvers', val('Promise.withResolvers')],
      ['isWellFormed', val('"".isWellFormed && "".toWellFormed')], ['RegExp v flag', syn('/[\\p{L}--[a-z]]/v')]]],
    ['ES2025', [['Set methods', val('new Set().union')], ['Iterator helpers', val('typeof Iterator === "function" && Iterator.prototype.map')],
      ['Promise.try', val('Promise.try')], ['RegExp.escape', val('RegExp.escape')]]]
  ];
  var level = 'ES3 (baseline)', partial = '', allMiss = [], i, res, ok;
  var stop = false;
  for (i = 0; i < ES.length; i++) {
    res = run(ES[i][1]);
    ok = count(res) === res.length;
    allMiss = allMiss.concat(missing(res));
    if (!stop) {
      if (ok) { level = ES[i][0]; }
      else { stop = true; if (count(res) > 0) { partial = ' + ' + count(res) + '/' + res.length + ' of ' + ES[i][0]; } }
    }
  }
  var canEval = safe(function () { return new Function('return 1')() === 1; });
  put('m_js', canEval ? 'Fully supports up to ' + level + partial : 'Cannot test (code evaluation is blocked)');

  put('m_status', 'Measured in your browser just now.');
})();
// -->
</script>
</body>
</html>
<?php
    $ctype = 'text/html; charset=ISO-8859-1';
}

$body = ob_get_clean();
if (!headers_sent()) {
    header('Content-Type: ' . $ctype);
    header('Content-Length: ' . strlen($body));
    header('Cache-Control: no-cache, must-revalidate');
    header('Vary: User-Agent');
    header('X-UA-Compatible: IE=edge');   // IE / Edge IE mode: use the newest document mode, not Compatibility View
}
echo $body;
