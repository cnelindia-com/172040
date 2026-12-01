<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Plenty of Feet</title>
  <style>
    :root{
      --bg:#0b0b0b;
      --panel:#101010;
      --text:#f2f2f2;
      --muted:#bdbdbd;
      --accent:#ffb300;			/* warm yellow accent */
      --accent-dark:#1a1a1a;
      --border:rgba(255,255,255,.18);
      --shadow:0 18px 60px rgba(0,0,0,.55);
      --radius:10px;
      --max: 860px;
    }

    *{box-sizing:border-box}
    body{
      margin:0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding: 28px 16px;
    }

    .wrap{
      width:min(var(--max), 100%);
      text-align:center;
    }

    .brand{
      display:inline-flex;
      align-items:center;
      gap: 0;
      font-weight:900;
      font-size: 34px;
      line-height: 1;
      margin-bottom: 12px;
      letter-spacing: .2px;
    }
    .brand .mark{
      display:inline-block;
      padding: 4px 10px 6px;
      margin-left: 4px;
      border-radius: 4px;
      background: var(--accent);
      color: #000;
      font-weight: 1000;
      transform: translateY(1px);
    }

    h1{
      margin: 0 0 12px 0;
      font-size: clamp(26px, 4vw, 40px);
      letter-spacing: -0.3px;
    }

    .notice-btn{
      display:inline-block;
      margin: 6px 0 14px;
      padding: 10px 14px;
      border-radius: 6px;
      border: 2px solid var(--accent);
      background: transparent;
      color: var(--text);
      font-weight: 800;
      cursor: pointer;
      transition: transform .12s ease, background .12s ease;
    }
    .notice-btn:hover{
      transform: translateY(-1px);
      background: rgba(255,179,0,.10);
    }

    .panel{
      margin: 0 auto;
      padding: 18px 16px 14px;
      border-radius: var(--radius);
      background: rgba(255,255,255,.02);
      border: 1px solid var(--border);
      box-shadow: var(--shadow);
    }

    .copy{
      margin: 0 auto;
      max-width: 68ch;
      color: var(--muted);
      font-size: 14px;
      line-height: 1.55;
    }
    .copy strong{ color: var(--text); }

    .callout{
      margin-top: 10px;
      color: var(--muted);
      font-size: 13px;
    }
    .callout a{
      color: var(--accent);
      text-decoration: none;
      font-weight: 800;
    }
    .callout a:hover{ text-decoration: underline; }

    .actions{
      display:grid;
      gap: 12px;
      margin: 18px auto 10px;
      max-width: 720px;
      grid-template-columns: 1fr;
    }

    .action{
      padding: 14px 14px;
      border-radius: 6px;
      border: 2px solid var(--border);
      background: transparent;
      color: var(--text);
      font-weight: 900;
      cursor: pointer;
      transition: transform .12s ease, border-color .12s ease, background .12s ease;
      font-size: 16px;
    }
    .action:hover{
      transform: translateY(-1px);
      border-color: rgba(255,255,255,.32);
      background: rgba(255,255,255,.04);
    }

    .action.primary{
      border-color: rgba(255,179,0,.75);
      background: rgba(255,179,0,.10);
    }
    .action.primary:hover{
      border-color: var(--accent);
      background: rgba(255,179,0,.16);
    }

    @media (min-width: 700px){
      .actions{ grid-template-columns: 1fr 1fr; }
      .panel{ padding: 22px 22px 16px; }
    }

    /* Notice dialog */
    dialog{
      width: min(640px, calc(100% - 24px));
      border: 1px solid var(--border);
      border-radius: 12px;
      background: #0f0f0f;
      color: var(--text);
      box-shadow: var(--shadow);
    }
    dialog::backdrop{ background: rgba(0,0,0,.75); }
    .modal-head{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 10px;
      padding: 14px 14px 10px;
      border-bottom: 1px solid rgba(255,255,255,.10);
    }
    .modal-head h2{
      margin:0;
      font-size: 16px;
      letter-spacing: -0.2px;
    }
    .x{
      border: 1px solid rgba(255,255,255,.18);
      background: transparent;
      color: var(--text);
      border-radius: 8px;
      padding: 8px 10px;
      cursor:pointer;
      font-weight:900;
    }
    .modal-body{
      padding: 12px 14px 14px;
      color: var(--muted);
      font-size: 14px;
      line-height: 1.55;
    }
    .account-modal{
      width: min(420px, calc(100% - 24px));
      padding: 0;
    }
    .account-modal .modal-body{
      display: grid;
      gap: 12px;
    }
    .account-label{
      display: grid;
      gap: 6px;
      color: var(--text);
      font-weight: 700;
      font-size: 14px;
    }
    .account-input{
      width: 100%;
      padding: 12px 14px;
      border-radius: 8px;
      border: 1px solid rgba(255,255,255,.18);
      background: #161616;
      color: var(--text);
      font: inherit;
    }
    .account-input:focus{
      outline: 2px solid rgba(255,179,0,.35);
      border-color: rgba(255,179,0,.75);
    }
    .account-help{
      margin: 0;
      font-size: 13px;
      color: var(--muted);
    }
    .account-error{
      min-height: 18px;
      margin: 0;
      color: #ff8f8f;
      font-size: 13px;
    }
    .account-actions{
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 4px;
    }
    .modal-btn{
      padding: 10px 14px;
      border-radius: 8px;
      border: 1px solid rgba(255,255,255,.18);
      background: transparent;
      color: var(--text);
      font-weight: 800;
      cursor: pointer;
    }
    .modal-btn.primary{
      border-color: rgba(255,179,0,.75);
      background: rgba(255,179,0,.12);
    }
    .modal-btn:disabled{
      cursor: not-allowed;
      opacity: .55;
    }
    .alert-copy{
      margin: 0;
    }
	
	.cookieNotice{
		position: fixed;
		left: 12px;
		right: 12px;
		bottom: 12px;
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		padding: 10px 14px;
		background: rgba(240,240,240,0.92);
		color: #444;
		font-size: 13px;
		border-radius: 8px;
		box-shadow: 0 6px 20px rgba(0,0,0,.12);
		z-index: 5000;
	}

	.cookieNotice a{
		color: #555;
		text-decoration: underline;
	}

	.cookieNotice button{
		background: none;
		border: none;
		font-size: 18px;
		line-height: 1;
		cursor: pointer;
		color: #666;
	}

    .modal-body a{ color: var(--accent); font-weight: 800; text-decoration:none; }
    .modal-body a:hover{ text-decoration: underline; }

    /* ===============================
       Parental Controls Modal - Full Page Look
       =============================== */
    .pcModal{
      position: fixed;
      inset: 0;
      z-index: 7000;
      display: none;
    }
    .pcModal.open{ display:block; }

    .pcBackdrop{
      position:absolute;
      inset:0;
      background: rgba(0,0,0,0.75);
      backdrop-filter: blur(6px);
    }

    .pcPanel{
      position:absolute;
      left:50%;
      top:50%;
      transform: translate(-50%, -50%);
      width: min(1100px, calc(100vw - 24px));
      height: min(88vh, 920px);
      border: 1px solid rgba(255,255,255,.15);
      border-radius: 16px;
      box-shadow: 0 30px 90px rgba(0,0,0,.8);
      overflow: hidden;
      background: #0b0b0b;
    }

    .pcViewport{
      height: 100%;
      overflow: auto;
      background: #0b0b0b;
      color: #f2f2f2;
      line-height: 1.55;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    .pcClose{
      position: absolute;
      top: 10px;
      right: 14px;
      z-index: 50;
      border: 1px solid rgba(255,255,255,.18);
      background: rgba(0,0,0,.35);
      color: #ffb300;
      border-radius: 10px;
      padding: 8px 10px;
      cursor: pointer;
      font-weight: 900;
    }
    .pcClose:hover{ opacity:.85; }

    /* Scope Parental Controls page styles to modal only */
    .pcViewport a{ color: #ffd36a; text-decoration:none; font-weight:700; }
    .pcViewport a:hover{ text-decoration: underline; }

    .pcViewport header{
      position: sticky; top:0; z-index:10;
      background: rgba(11,11,11,.8);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(255,255,255,.14);
    }
    .pcViewport .wrap{ width: min(1100px, calc(100% - 32px)); margin: 0 auto; }
    .pcViewport .nav{
      display:flex; align-items:center; justify-content:space-between; gap:12px;
      padding: 14px 0;
    }
    .pcViewport .brand2{
      display:flex; align-items:center; gap:10px;
      font-weight: 950;
      letter-spacing: .2px;
    }
    .pcViewport .logo{
      width: 34px; height: 34px; border-radius: 10px;
      background: linear-gradient(135deg, #ffb300, #ff7a00);
      box-shadow: 0 18px 60px rgba(0,0,0,.55);
    }
    .pcViewport .brand2 span{
      display:inline-block;
      padding: 3px 8px;
      border-radius: 8px;
      background: rgba(255,179,0,.10);
      border: 1px solid rgba(255,179,0,.35);
      font-size: 12px;
      color: rgba(255,255,255,.85);
      font-weight: 800;
      margin-left: 8px;
    }
    .pcViewport .navlinks{
      display:flex; gap:12px; flex-wrap:wrap;
      color: rgba(255,255,255,.75);
      font-weight: 700;
      font-size: 14px;
    }
    .pcViewport .navlinks a{
      padding: 8px 10px;
      border-radius: 10px;
      border: 1px solid transparent;
      color: rgba(255,255,255,.78);
    }
    .pcViewport .navlinks a:hover{
      border-color: rgba(255,255,255,.14);
      background: rgba(255,255,255,.04);
      text-decoration:none;
      color: #f2f2f2;
    }

	.pcViewport main.wrap{
		text-align: left;
	}

    .pcViewport main{ padding: 26px 0 40px; }
    .pcViewport .hero{
      background: rgba(255,255,255,.02);
      border: 1px solid rgba(255,255,255,.14);
      border-radius: 14px;
      box-shadow: 0 18px 60px rgba(0,0,0,.55);
      padding: 18px;
    }
    .pcViewport h1{
      margin: 4px 0 8px;
      font-size: clamp(26px, 3.6vw, 40px);
      letter-spacing: -0.4px;
      line-height:1.12;
    }
    .pcViewport .sub{
      margin: 0;
      color: #bdbdbd;
      max-width: 75ch;
      font-size: 15px;
    }
    .pcViewport .chips{
      display:flex; flex-wrap:wrap; gap:8px;
      margin-top: 14px;
    }
    .pcViewport .chip{
      display:inline-flex; align-items:center; gap:8px;
      padding: 8px 10px;
      border-radius: 999px;
      border: 1px solid rgba(255,255,255,.14);
      background: rgba(255,255,255,.03);
      color: rgba(255,255,255,.85);
      font-size: 13px;
      font-weight: 800;
    }
    .pcViewport .chip b{ color: #ffb300; }

    .pcViewport .grid{
      display:grid;
      grid-template-columns: 1fr;
      gap: 14px;
      margin-top: 16px;
    }
    @media (min-width: 900px){
      .pcViewport .grid{ grid-template-columns: 0.9fr 1.1fr; }
    }

    .pcViewport .card{
      background: rgba(255,255,255,.02);
      border: 1px solid rgba(255,255,255,.14);
      border-radius: 14px;
      box-shadow: 0 18px 60px rgba(0,0,0,.55);
      padding: 16px;
    }
    .pcViewport .card h2{
      margin: 0 0 8px;
      font-size: 18px;
      letter-spacing: -0.2px;
    }
    .pcViewport .card p, .pcViewport .card li{ color: rgba(255,255,255,.82); }
    .pcViewport .muted{ color: #bdbdbd; }

    .pcViewport .toc a{
      display:block;
      padding: 10px 10px;
      border-radius: 12px;
      border: 1px solid rgba(255,255,255,.10);
      background: rgba(255,255,255,.02);
      margin: 8px 0;
      color: rgba(255,255,255,.88);
      font-weight: 800;
      text-decoration:none;
    }
    .pcViewport .toc a:hover{
      border-color: rgba(255,179,0,.40);
      background: rgba(255,179,0,.08);
    }

    .pcViewport .section{
      margin-top: 14px;
      padding: 16px;
      border-radius: 14px;
      border: 1px solid rgba(255,255,255,.14);
      background: rgba(255,255,255,.02);
      box-shadow: 0 18px 60px rgba(0,0,0,.55);
    }
    .pcViewport .section h3{
      margin: 0 0 8px;
      font-size: 18px;
      letter-spacing: -0.2px;
    }
    .pcViewport .steps{ margin: 8px 0 0; padding-left: 18px; }
    .pcViewport .steps li{ margin: 8px 0; }

    .pcViewport code{
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.10);
      padding: 2px 6px;
      border-radius: 8px;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
      font-size: 13px;
      color: rgba(255,255,255,.92);
    }

    .pcViewport .callout{
      margin-top: 10px;
      padding: 12px;
      border-radius: 12px;
      border: 1px solid rgba(255,179,0,.35);
      background: rgba(255,179,0,.08);
      color: rgba(255,255,255,.9);
    }

    .pcViewport .faq details{
      border: 1px solid rgba(255,255,255,.12);
      background: rgba(255,255,255,.02);
      border-radius: 12px;
      padding: 10px 12px;
      margin: 10px 0;
    }
    .pcViewport .faq summary{
      cursor:pointer;
      font-weight: 900;
      color: rgba(255,255,255,.92);
      list-style:none;
    }
    .pcViewport .faq summary::-webkit-details-marker{ display:none; }
    .pcViewport .faq p{ margin: 10px 0 0; color: rgba(255,255,255,.82); }

    .pcViewport footer{
      margin-top: 22px;
      padding: 18px 0 36px;
      border-top: 1px solid rgba(255,255,255,.10);
      color: rgba(255,255,255,.55);
      font-size: 13px;
    }
  </style>
</head>

<body>
  <main class="wrap">
    <div class="brand" aria-label="Brand">
      Plenty of<span class="mark">Feet</span>
    </div>

    <h1>This is an age-restricted website</h1>

    <button class="notice-btn" type="button" onclick="document.getElementById('notice').showModal()">
      Notice to users
    </button>

    <div class="panel">
      <p class="copy">
        This site may contain content intended for adults. By continuing, you confirm you are at least
        <strong>18 years old</strong> (or the age of majority where you live) and you agree to our Terms.
      </p>

      <p class="copy" style="margin-top:10px;">
        If you are under the required age, please exit now.
      </p>

      <div class="actions">
        <button class="action primary" type="button" onclick="enterSite()">
          I am 18 or older — Enter
        </button>
        <button class="action" type="button" onclick="exitSite()">
          I am under 18 — Exit
        </button>
      </div>

      <div class="callout">
        Need help? See our
        <a href="#" id="openParentalControls">parental controls</a>.
      </div>
    </div>
  </main>

  <dialog id="notice">
    <div class="modal-head">
      <h2>Notice to users</h2>
      <button class="x" onclick="document.getElementById('notice').close()" aria-label="Close">✕</button>
    </div>
    <div class="modal-body">
      <p>
        This page is used to restrict access to age-limited content and to inform visitors about acceptable use.
        Update this text to match your local laws, your Terms, and your privacy policy.
      </p>
      <p>
        Add links here:
        <a href="Terms" target="_blank" rel="noopener noreferrer">Terms of Service</a>
        •
        <a href="Privacy" target="_blank" rel="noopener noreferrer">Privacy Policy</a>
      </p>
    </div>
  </dialog>

  <!-- Parental Controls Modal -->
  <div class="pcModal" id="pcModal" aria-hidden="true">
    <div class="pcBackdrop"></div>

    <div class="pcPanel" role="dialog" aria-modal="true" aria-label="Parental Controls">
      <button class="pcClose" type="button" aria-label="Close parental controls">✕</button>

      <div class="pcViewport">
        <header>
          <div class="wrap nav">
            <div class="brand2">
              <div class="logo" aria-hidden="true"></div>
              PlentyOfFeet <span>Help Center</span>
            </div>
            <div class="navlinks">
              <a href="#quick">Quick options</a>
              <a href="#router">Router</a>
              <a href="#dns">DNS</a>
              <a href="#faq">FAQ</a>
            </div>
          </div>
        </header>

        <main class="wrap">
          <div class="hero">
            <h1>Parental Controls</h1>
            <p class="sub">
              This guide explains common ways to help restrict access to PlentyOfFeet using device and network settings.
              The steps below depend on your device, browser, and internet provider.
            </p>

            <div class="chips">
              <div class="chip">Best results: <b>Network + Device</b></div>
              <div class="chip">Works for: <b>Phones, tablets, PCs</b></div>
              <div class="chip">Tip: protect settings with a <b>PIN/password</b></div>
            </div>
          </div>

          <div class="grid">
            <aside class="card toc" aria-label="Table of contents">
              <h2>On this page</h2>
              <a href="#quick">Quick options</a>
              <a href="#router">Router / Wi-Fi controls</a>
              <a href="#dns">DNS filtering</a>
              <a href="#ios">iPhone / iPad (iOS)</a>
              <a href="#android">Android</a>
              <a href="#windows">Windows</a>
              <a href="#mac">Mac (macOS)</a>
              <a href="#browser">Browser settings</a>
              <a href="#faq">FAQ</a>
            </aside>

            <section class="card" id="quick">
              <h2>Quick options (fastest)</h2>
              <p class="muted">
                If you want the quickest approach, start here. You can combine options for stronger coverage.
              </p>
              <ul>
                <li><strong>Use your router’s parental controls</strong> to block sites across your whole home Wi-Fi.</li>
                <li><strong>Enable built-in controls on devices</strong> (Screen Time / Family Link / Windows Family Safety).</li>
                <li><strong>Add DNS filtering</strong> to reduce the chances of bypassing blocks.</li>
              </ul>
              <div class="callout">
                If you set controls, make sure you protect the admin settings with a strong password (and keep it private).
              </div>
            </section>
          </div>

          <section class="section" id="router">
            <h3>Router / Wi-Fi controls (whole-home)</h3>
            <p class="muted">
              Many routers and internet providers include parental controls that can block sites for every device on your Wi-Fi.
            </p>
            <ol class="steps">
              <li>Open your router’s admin page (often <code>192.168.0.1</code> or <code>192.168.1.1</code>).</li>
              <li>Find a menu called <strong>Parental Controls</strong>, <strong>Access Control</strong>, or <strong>Content Filtering</strong>.</li>
              <li>Add a rule to block the domain: <code>plentyoffeet.com</code> (and any subdomains if listed).</li>
              <li>Apply the rule to the devices/users you want restricted.</li>
              <li>Set an admin password so settings can’t be changed easily.</li>
            </ol>
            <p class="muted">Tip: Some routers can schedule blocks (e.g., after 9 PM).</p>
          </section>

          <section class="section" id="dns">
            <h3>DNS filtering (network-level)</h3>
            <p class="muted">
              DNS filtering can help block categories of sites or specific domains. This is commonly used alongside router/device controls.
            </p>
            <ul>
              <li><strong>Router DNS</strong>: Set filtered DNS on your router so it applies to all devices on the network.</li>
              <li><strong>Device DNS</strong>: Set filtered DNS directly on a phone/tablet/PC if you can’t change the router.</li>
            </ul>
            <div class="callout">
              Important: DNS filtering isn’t perfect. For best results, combine DNS + device restrictions + router controls.
            </div>
          </section>

          <section class="section" id="ios">
            <h3>iPhone / iPad (iOS) — Screen Time</h3>
            <p class="muted">Apple’s Screen Time can restrict websites and prevent installing apps without permission.</p>
            <ol class="steps">
              <li>Open <strong>Settings</strong> → <strong>Screen Time</strong>.</li>
              <li>Turn on Screen Time (and set a <strong>Screen Time Passcode</strong>).</li>
              <li>Go to <strong>Content &amp; Privacy Restrictions</strong> → turn it on.</li>
              <li>Open <strong>Content Restrictions</strong> → <strong>Web Content</strong>.</li>
              <li>Select <strong>Limit Adult Websites</strong> or <strong>Allowed Websites Only</strong>.</li>
              <li>Under <strong>Never Allow</strong>, add: <code>plentyoffeet.com</code>.</li>
            </ol>
          </section>

          <section class="section" id="android">
            <h3>Android — Google Family Link</h3>
            <p class="muted">Family Link can manage apps, browsing, and screen time for a child’s Google account.</p>
            <ol class="steps">
              <li>Install <strong>Google Family Link</strong> on the parent device.</li>
              <li>Create/link the child account to Family Link.</li>
              <li>In Family Link, open the child profile → <strong>Controls</strong> → <strong>Google Chrome</strong>.</li>
              <li>Choose restrictions (e.g., try to block certain sites or limit web content).</li>
              <li>Optionally restrict installing new browsers/apps without approval.</li>
            </ol>
            <p class="muted">Tip: If the child can install a different browser or change DNS, blocks can be bypassed—lock those down too.</p>
          </section>

          <section class="section" id="windows">
            <h3>Windows — Family Safety</h3>
            <p class="muted">Microsoft Family Safety can filter websites and set activity limits.</p>
            <ol class="steps">
              <li>Create a child account and add it to your Microsoft Family group.</li>
              <li>Open <strong>Family Safety</strong> settings and enable web filtering.</li>
              <li>Add blocked websites including: <code>plentyoffeet.com</code>.</li>
              <li>Restrict installing other browsers if possible (web filtering may depend on browser choice).</li>
            </ol>
          </section>

          <section class="section" id="mac">
            <h3>Mac (macOS) — Screen Time</h3>
            <p class="muted">macOS Screen Time can restrict websites and limit content.</p>
            <ol class="steps">
              <li>Open <strong>System Settings</strong> → <strong>Screen Time</strong>.</li>
              <li>Enable Screen Time for the user account you want restricted.</li>
              <li>Set a passcode so changes can’t be made easily.</li>
              <li>Use <strong>Content &amp; Privacy</strong> settings to limit web content and block domains like <code>plentyoffeet.com</code>.</li>
            </ol>
          </section>

          <section class="section" id="browser">
            <h3>Browser settings (extra layer)</h3>
            <p class="muted">Browser-level controls can help, but they’re easiest to bypass if the user can install another browser.</p>
            <ul>
              <li><strong>SafeSearch</strong> (search engines): Turn on filtering where available.</li>
              <li><strong>Extensions / add-ons</strong>: Some families use site blockers, but protect extension settings with a password where possible.</li>
              <li><strong>Private browsing</strong>: Consider restricting private/incognito mode if your platform/device allows it.</li>
            </ul>
          </section>

          <section class="section faq" id="faq">
            <h3>FAQ</h3>

            <details>
              <summary>Is there a “built-in” parental control inside PlentyOfFeet?</summary>
              <p>
                PlentyOfFeet provides age confirmation and policy information, but the strongest controls are usually set at the
                <strong>device</strong> and <strong>network</strong> level (Screen Time, Family Link, router controls, etc.).
              </p>
            </details>

            <details>
              <summary>Why do I still see the site after blocking it?</summary>
              <p>
                Try restarting the device and your router, clear browser cache, and double-check you blocked the correct domain
                (<code>plentyoffeet.com</code>). If you use DNS filtering, it may take a little time to update.
              </p>
            </details>

            <details>
              <summary>What’s the most reliable setup?</summary>
              <p>
                Use a combination: <strong>router/Wi-Fi blocking</strong> + <strong>device restrictions</strong> + <strong>DNS filtering</strong>.
                Also restrict installing new browsers and protect admin settings with a password.
              </p>
            </details>

            <details>
              <summary>Where do I report an issue or request help?</summary>
              <p>
                Add your support email or ticket link here (example: <a href="contact.html">Contact Support</a>).
              </p>
            </details>
          </section>

          <footer>
            <div class="wrap">
              © <span id="pcYear"></span> PlentyOfFeet. All rights reserved. •
              <a href="Terms.html" target="_blank" rel="noopener noreferrer">Terms</a>
              •
              <a href="Privacy.html" target="_blank" rel="noopener noreferrer">Privacy</a>
            </div>
          </footer>
        </main>
      </div>
    </div>
  </div>

  <script>
  function enterSite() {
    // Set age verification cookie (30 days)
    document.cookie =
      "age_verified=1; Max-Age=" + (60 * 60 * 24 * 30) +
      "; Path=/; SameSite=Lax; Secure";

    // Redirect to Landing (clean URL)
    window.location.href = "/Landing";
  }

  function exitSite() {
    // Redirect away
    window.location.href = "https://www.google.com";
  }

  document.addEventListener('DOMContentLoaded', () => {
    const pcModal = document.getElementById('pcModal');
    const openPC = document.getElementById('openParentalControls');
    const closePC = pcModal.querySelector('.pcClose');
    const backdrop = pcModal.querySelector('.pcBackdrop');
    const viewport = pcModal.querySelector('.pcViewport');

    function openModal() {
      pcModal.classList.add('open');
      document.body.style.overflow = 'hidden';
      viewport.scrollTop = 0;
    }

    function closeModal() {
      pcModal.classList.remove('open');
      document.body.style.overflow = '';
    }

    openPC.addEventListener('click', (e) => { e.preventDefault(); openModal(); });
    closePC.addEventListener('click', closeModal);
    backdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && pcModal.classList.contains('open')) closeModal();
    });

    // year inside parental controls footer
    const pcYear = document.getElementById('pcYear');
    if (pcYear) pcYear.textContent = new Date().getFullYear();
  });
</script>

<div id="cookieNotice" class="cookieNotice" hidden>
  <span>
    This site uses a necessary cookie for operational purposes only, including age verification.
    <a href="/Privacy">Privacy Policy</a>
  </span>
  <button type="button" class="cookieClose" aria-label="Close">×</button>
</div>

<script>
  (function(){
    const notice = document.getElementById('cookieNotice');
    if (!notice) return;

    // show only if not previously dismissed
    if (!document.cookie.includes("cookie_notice_dismissed=1")) {
      notice.hidden = false;
    }

    notice.querySelector('.cookieClose').addEventListener('click', () => {
      document.cookie =
        "cookie_notice_dismissed=1; Max-Age=31536000; Path=/; SameSite=Lax; Secure";
      notice.hidden = true;
    });
  })();



  //google login

  (async function () {
  const BASE_URL = "https://plentyoffeet.com/laravel/public/api";

  const params = new URLSearchParams(window.location.search);
  const google_login = params.get("google_login");
  const unknown_token = localStorage.getItem("pof_anon_token");

  if (!google_login) return;

  try {

    /* -------------------------
       STEP 1: Check Username
    --------------------------*/

    const checkResponse = await fetch(`${BASE_URL}/check-google-username`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({ google_login })
    });

    const checkResult = await checkResponse.json();
    console.log(checkResult)

    if (!checkResult.status) {
      await showAlertModal(checkResult.message || "Error checking username");
      return;
    }

    const needsProfileCompletion =
      checkResult.username_exists !== true || checkResult.dob_exists !== true;

    if (!needsProfileCompletion) {
      await completeLogin();
      return;
    }

    await openUsernamePopup(checkResult);

// Username does NOT exist

// Login flow → always login
    /* -------------------------
       IF USERNAME DOES NOT EXIST
    --------------------------*/

    

    /* -------------------------
       LOGIN FUNCTION
    --------------------------*/

    async function completeLogin(username = null, dob = null) {

      const requestBody = {
        google_login,
        unknown_token
      };

      if (username) {
        requestBody.username = username;
      }

      if (dob) {
        requestBody.dob = dob;
      }

      const response = await fetch(`${BASE_URL}/googlelogin`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json"
        },
        body: JSON.stringify(requestBody)
      });

      const result = await response.json();

      if (!response.ok) {
        await showAlertModal(result.message || "Login failed");
        return;
      }

      localStorage.setItem("pof_token", result.access_token);
      localStorage.setItem("pof_logged_in", "1");

      localStorage.setItem("pof_user", JSON.stringify({
        id: result.user.id,
        username: result.user.username,
        email: result.user.email,
        profile_image: result.user.profile_image,
      }));

      window.location.replace("/Landing");
    }

    /* -------------------------
       POPUP FUNCTION
    --------------------------*/

    async function openUsernamePopup(checkResult) {
      const needsUsername = checkResult.username_exists !== true;
      const needsDob = checkResult.dob_exists !== true;

      let username = null;
      let dob = null;

      if (needsUsername) {
        username = await showInputModal({
          title: "Choose your username",
          label: "Username",
          inputType: "text",
          placeholder: "Enter a unique username",
          emptyMessage: "Username is required"
        });

        if (!username) {
          return;
        }
      }

      if (needsDob) {
        dob = await showInputModal({
          title: "Add your date of birth",
          label: "Date of birth",
          inputType: "date",
          emptyMessage: "Please pick your date of birth",
          helpText: "You need to select your birthday before continuing."
        });

        if (!dob) {
          return;
        }

        await completeLogin(username, dob);
        return;
      }

      await completeLogin(username);
    }

    function showInputModal({
      title,
      label,
      inputType = "text",
      placeholder = "",
      emptyMessage,
      helpText = ""
    }) {
      return new Promise((resolve) => {
        const dialog = document.createElement("dialog");
        dialog.className = "account-modal";

        const maxDob = inputType === "date"
          ? new Date(new Date().setFullYear(new Date().getFullYear() - 18)).toISOString().split("T")[0]
          : "";

        dialog.innerHTML = `
          <div class="modal-head">
            <h2>${title}</h2>
            <button type="button" class="x js-close" aria-label="Close">×</button>
          </div>
          <form method="dialog" class="modal-body">
            <label class="account-label">
              <span>${label}</span>
              <input
                class="account-input js-input"
                type="${inputType}"
                ${placeholder ? `placeholder="${placeholder}"` : ""}
                ${maxDob ? `max="${maxDob}"` : ""}
                ${inputType === "date" ? "required" : ""}
                autocomplete="off"
              />
            </label>
            ${helpText ? `<p class="account-help">${helpText}</p>` : ""}
            <p class="account-error js-error"></p>
            <div class="account-actions">
              <button type="button" class="modal-btn js-cancel">Cancel</button>
              <button type="submit" class="modal-btn primary js-submit"${inputType === "date" ? " disabled" : ""}>Continue</button>
            </div>
          </form>
        `;

        document.body.appendChild(dialog);

        const input = dialog.querySelector(".js-input");
        const error = dialog.querySelector(".js-error");
        const submit = dialog.querySelector(".js-submit");
        const close = (value = null) => {
          dialog.close();
          dialog.remove();
          resolve(value);
        };

        dialog.querySelector(".js-close").addEventListener("click", () => close(null));
        dialog.querySelector(".js-cancel").addEventListener("click", () => close(null));
        dialog.addEventListener("cancel", (event) => {
          event.preventDefault();
          close(null);
        });

        if (inputType === "date") {
          input.addEventListener("input", () => {
            submit.disabled = !input.value;
            error.textContent = "";
          });
        } else {
          input.addEventListener("input", () => {
            error.textContent = "";
          });
        }

        dialog.querySelector("form").addEventListener("submit", (event) => {
          event.preventDefault();
          const value = input.value.trim();

          if (!value) {
            error.textContent = emptyMessage;
            submit.disabled = inputType === "date";
            input.focus();
            return;
          }

          close(value);
        });

        dialog.showModal();
        setTimeout(() => input.focus(), 0);
      });
    }

    function showAlertModal(message, title = "Notice") {
      return new Promise((resolve) => {
        const dialog = document.createElement("dialog");
        dialog.className = "account-modal";
        dialog.innerHTML = `
          <div class="modal-head">
            <h2>${title}</h2>
            <button type="button" class="x js-close" aria-label="Close">×</button>
          </div>
          <div class="modal-body">
            <p class="alert-copy">${message}</p>
            <div class="account-actions">
              <button type="button" class="modal-btn primary js-ok">OK</button>
            </div>
          </div>
        `;

        document.body.appendChild(dialog);

        const close = () => {
          dialog.close();
          dialog.remove();
          resolve();
        };

        dialog.querySelector(".js-close").addEventListener("click", close);
        dialog.querySelector(".js-ok").addEventListener("click", close);
        dialog.addEventListener("cancel", (event) => {
          event.preventDefault();
          close();
        });

        dialog.showModal();
        setTimeout(() => dialog.querySelector(".js-ok").focus(), 0);
      });
    }

  } catch (error) {
    console.error("Google login error:", error);
  }
})();


(async function detectAndStoreLocation() {

if (localStorage.getItem("location_detected") === "1") return;

if (!navigator.geolocation) {
  console.warn("Geolocation not supported");
  return;
}
async function getCityLatLng(city, state, country) {
  const query = `${city}, ${state}, ${country}`;

  const res = await fetch(
    `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`
  );

  const data = await res.json();

  if (data.length > 0) {
    const latitude  = data[0].lat;
    const longitude = data[0].lon;

    console.log("City Latitude:", latitude);
    console.log("City Longitude:", longitude);

    return { latitude, longitude };
  }

  return null;
}
navigator.geolocation.getCurrentPosition(
  async (position) => {

    const latitude  = position.coords.latitude;
    const longitude = position.coords.longitude;

   const res = await fetch(
    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`
  );
  const datasss= await res.json();

  const address = datasss.address;

  const city =
    address.city ||
    address.town ||
    address.village;

  const state = address.state;
  const country = address.country;

   const cityCoords = await getCityLatLng(city, state, country);

    const centerLat = cityCoords.latitude;
  const centerLon = cityCoords.longitude;
  //alert(centerLat);
  //alert(centerLon);

  //console.log("City:", data.address.city || data.address.town);
  console.log("City Center:", centerLat, centerLon);



    try {
      const response = await fetch(
        "https://plentyoffeet.com/laravel/public/api/detect-location",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
          },
          body: JSON.stringify({ 
             latitude: centerLat,
           longitude: centerLon
          
          }) // GPS only for detection
        }
      );

      if (!response.ok) return;

      const result = await response.json();
      console.log(result);
      if (!result.status) return;
      //alert("Sdff");

      // ✅ One-time success
      localStorage.setItem("location_detected", "1");

      // ✅ Store ONLY city/state/country
      localStorage.setItem("country_name", result.data.country);
      localStorage.setItem("state_name", result.data.state);
      localStorage.setItem("city_name", result.data.city);

      // ❌ REMOVE exact GPS storage
      // localStorage.setItem("latitude", result.data.latitude);
      // localStorage.setItem("longitude", result.data.longitude);

      // ✅ Store city centroid instead (must come from backend)
      localStorage.setItem("latitude", result.data.latitude);
      localStorage.setItem("longitude", result.data.longitude);

      console.log("City centroid stored successfully");

    } catch (e) {
      console.error("Location API error", e);
    }
  },
  () => {
    console.warn("Location permission denied");
  },
  {
    enableHighAccuracy: true,
    timeout: 10000,
    maximumAge: 60000
  }
);

})();



</script>

</body>
</html>
