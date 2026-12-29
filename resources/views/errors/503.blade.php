<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>We'll be back soon — BossBill</title>
    <meta
      name="description"
      content="BossBill is currently undergoing scheduled maintenance. We'll be back online shortly."
    />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
      rel="stylesheet"
    />

    <style>
      :root {
        --bg-deep: #1b1356;
        --bg-darker: #150f46;
        --bg-card: #251b6b;
        --pink-light: #f4b5b5;
        --pink-soft: #e89b9b;
        --pink-deep: #c97a8a;
        --cream: #f5e6a8;
        --cream-soft: #ebd898;
        --text: #ffffff;
        --text-muted: rgba(255, 255, 255, 0.72);
        --text-dim: rgba(255, 255, 255, 0.55);
        --border: rgba(255, 255, 255, 0.1);
      }

      * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
      }

      html,
      body {
        min-height: 100%;
      }

      body {
        font-family:
          "Poppins",
          -apple-system,
          BlinkMacSystemFont,
          "Segoe UI",
          sans-serif;
        background: var(--bg-deep);
        color: var(--text);
        line-height: 1.6;
        overflow-x: hidden;
        position: relative;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
      }

      /* Decorative background blobs */
      .bg-decor {
        position: fixed;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
        z-index: 0;
      }
      .blob {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        opacity: 0.35;
      }
      .blob-1 {
        width: 480px;
        height: 480px;
        background: var(--pink-soft);
        top: -160px;
        left: -160px;
      }
      .blob-2 {
        width: 520px;
        height: 520px;
        background: var(--cream);
        bottom: -200px;
        right: -180px;
        opacity: 0.18;
      }
      .blob-3 {
        width: 360px;
        height: 360px;
        background: var(--pink-deep);
        top: 40%;
        right: 10%;
        opacity: 0.2;
      }

      /* Header */
      header {
        position: relative;
        z-index: 10;
        padding: 28px 48px;
        display: flex;
        align-items: center;
        justify-content: space-between;
      }

      .brand {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: var(--text);
      }

      .brand-logo {
        position: relative;
        width: 52px;
        height: 52px;
      }

      .brand-logo .b-back,
      .brand-logo .b-front {
        position: absolute;
        font-family: "Poppins", sans-serif;
        font-weight: 800;
        font-size: 56px;
        line-height: 1;
      }
      .brand-logo .b-back {
        color: var(--pink-light);
        left: 0;
        top: -4px;
      }
      .brand-logo .b-front {
        color: var(--pink-deep);
        left: 14px;
        top: -4px;
        opacity: 0.92;
      }

      .brand-name {
        font-weight: 700;
        font-size: 22px;
        letter-spacing: 0.5px;
        margin-left: 28px;
      }
      .brand-name span {
        color: var(--cream);
      }

      .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: rgba(244, 181, 181, 0.1);
        border: 1px solid rgba(244, 181, 181, 0.25);
        border-radius: 999px;
        font-size: 13px;
        font-weight: 500;
        color: var(--pink-light);
      }
      .status-pill .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--pink-light);
        box-shadow: 0 0 0 0 rgba(244, 181, 181, 0.7);
        animation: pulse 2s infinite;
      }
      @keyframes pulse {
        0% {
          box-shadow: 0 0 0 0 rgba(244, 181, 181, 0.6);
        }
        70% {
          box-shadow: 0 0 0 12px rgba(244, 181, 181, 0);
        }
        100% {
          box-shadow: 0 0 0 0 rgba(244, 181, 181, 0);
        }
      }

      /* Main content */
      main {
        position: relative;
        z-index: 1;
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 24px 80px;
      }

      .wrapper {
        width: 100%;
        max-width: 1100px;
        display: grid;
        grid-template-columns: 1.1fr 1fr;
        gap: 64px;
        align-items: center;
      }

      /* Left: copy */
      .eyebrow {
        display: inline-block;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: var(--cream);
        margin-bottom: 20px;
      }

      h1 {
        font-size: clamp(2.4rem, 4.6vw, 3.6rem);
        font-weight: 700;
        line-height: 1.15;
        margin-bottom: 22px;
        letter-spacing: -0.5px;
      }
      h1 .accent {
        color: var(--cream);
        font-style: italic;
        font-weight: 700;
      }

      .lead {
        font-size: 17px;
        color: var(--text-muted);
        margin-bottom: 36px;
        max-width: 520px;
      }

      /* Info cards */
      .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 36px;
        max-width: 520px;
      }
      .info-card {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 18px 20px;
        backdrop-filter: blur(6px);
      }
      .info-card .label {
        font-size: 12px;
        color: var(--text-dim);
        text-transform: uppercase;
        letter-spacing: 1.2px;
        margin-bottom: 6px;
      }
      .info-card .value {
        font-size: 16px;
        font-weight: 600;
        color: var(--text);
      }
      .info-card .value.ok {
        color: var(--cream);
      }

      /* Progress */
      .progress-block {
        max-width: 520px;
        margin-bottom: 36px;
      }
      .progress-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        color: var(--text-dim);
        margin-bottom: 10px;
      }
      .progress-head strong {
        color: var(--pink-light);
        font-weight: 600;
      }
      .progress-track {
        height: 8px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 999px;
        overflow: hidden;
        position: relative;
      }
      .progress-fill {
        position: absolute;
        inset: 0;
        width: 68%;
        background: linear-gradient(
          90deg,
          var(--pink-deep),
          var(--pink-light),
          var(--cream)
        );
        border-radius: 999px;
        animation: shimmer 2.5s ease-in-out infinite;
      }
      @keyframes shimmer {
        0%,
        100% {
          opacity: 0.85;
        }
        50% {
          opacity: 1;
        }
      }

      /* Actions */
      .actions {
        display: flex;
        gap: 14px;
        flex-wrap: wrap;
      }
      .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 14px 26px;
        border-radius: 999px;
        font-weight: 600;
        font-size: 15px;
        text-decoration: none;
        transition:
          transform 0.2s ease,
          box-shadow 0.2s ease,
          background 0.2s ease;
        cursor: pointer;
        border: none;
        font-family: inherit;
      }
      .btn-primary {
        background: var(--pink-light);
        color: var(--bg-deep);
        box-shadow: 0 10px 30px -10px rgba(244, 181, 181, 0.55);
      }
      .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 36px -10px rgba(244, 181, 181, 0.7);
      }
      .btn-ghost {
        background: transparent;
        color: var(--text);
        border: 1px solid rgba(255, 255, 255, 0.22);
      }
      .btn-ghost:hover {
        background: rgba(255, 255, 255, 0.06);
      }

      /* Right: illustration */
      .visual {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 460px;
      }

      .big-logo {
        position: relative;
        width: 320px;
        height: 320px;
      }

      .big-logo .b-shape {
        position: absolute;
        font-family: "Poppins", sans-serif;
        font-weight: 800;
        font-size: 360px;
        line-height: 1;
        user-select: none;
      }
      .big-logo .b-back-lg {
        color: var(--pink-light);
        top: -40px;
        left: -20px;
      }
      .big-logo .b-front-lg {
        color: var(--pink-deep);
        top: -40px;
        left: 70px;
        opacity: 0.95;
      }

      /* Orbiting gear */
      .gear {
        position: absolute;
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: var(--cream);
        color: var(--bg-deep);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 18px 40px -10px rgba(245, 230, 168, 0.55);
        animation: spin 8s linear infinite;
      }
      .gear svg {
        width: 44px;
        height: 44px;
      }
      .gear-1 {
        top: 8px;
        right: -10px;
      }
      .gear-2 {
        width: 64px;
        height: 64px;
        bottom: 20px;
        left: -20px;
        background: var(--pink-light);
        animation-duration: 6s;
        animation-direction: reverse;
      }
      .gear-2 svg {
        width: 32px;
        height: 32px;
      }
      @keyframes spin {
        from {
          transform: rotate(0);
        }
        to {
          transform: rotate(360deg);
        }
      }

      .float-card {
        position: absolute;
        bottom: -10px;
        right: -10px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid var(--border);
        backdrop-filter: blur(12px);
        border-radius: 16px;
        padding: 14px 18px;
        font-size: 13px;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 18px 50px -10px rgba(0, 0, 0, 0.4);
      }
      .float-card .tick {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--cream);
        color: var(--bg-deep);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 14px;
      }
      .float-card strong {
        color: var(--text);
        font-weight: 600;
        display: block;
      }

      /* Footer */
      footer {
        position: relative;
        z-index: 1;
        padding: 28px 48px;
        border-top: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        color: var(--text-dim);
        font-size: 13px;
      }
      footer a {
        color: var(--text-muted);
        text-decoration: none;
        margin-left: 20px;
        transition: color 0.2s ease;
      }
      footer a:hover {
        color: var(--pink-light);
      }

      /* Responsive */
      @media (max-width: 900px) {
        header {
          padding: 22px 24px;
        }
        footer {
          padding: 22px 24px;
        }
        .wrapper {
          grid-template-columns: 1fr;
          gap: 32px;
        }
        .visual {
          min-height: 280px;
          order: -1;
        }
        .big-logo {
          width: 240px;
          height: 240px;
        }
        .big-logo .b-shape {
          font-size: 260px;
          top: -28px;
        }
        .big-logo .b-front-lg {
          left: 56px;
        }
        .info-grid,
        .progress-block,
        .lead {
          max-width: 100%;
        }
      }
      @media (max-width: 520px) {
        .brand-name {
          display: none;
        }
        .info-grid {
          grid-template-columns: 1fr;
        }
        .actions {
          flex-direction: column;
          align-items: stretch;
        }
        .btn {
          justify-content: center;
        }
        .float-card {
          right: 50%;
          transform: translateX(50%);
          bottom: -30px;
        }
      }
    </style>
  </head>
  <body>
    <div class="bg-decor" aria-hidden="true">
      <span class="blob blob-1"></span>
      <span class="blob blob-2"></span>
      <span class="blob blob-3"></span>
    </div>

    <header>
        <a href="https://app.bossbill.com.au/" class="brand">
          <img src="{{ asset('marketing_website/assets/images/headerLogo.svg') }}" alt="BossBill logo" title="BossBill logo">
        </a>

      <span class="status-pill" role="status">
        <span class="dot"></span>
        Scheduled maintenance in progress
      </span>
    </header>

    <main>
      <div class="wrapper">
        <section>
            <span class="eyebrow">Under Construction</span>

            <h1>
                BossBill is currently <span class="accent">under development</span>.
            </h1>

            <p class="lead">
               BossBill is getting a quick compliance upgrade! We are currently fine-tuning our system to align perfectly with the latest MBS copyright guidelines.<br><br>
               BossBill will be temporarily offline while we apply these updates, but we will be back up and running shortly. Thank you for your patience!
            </p>

            <p class="lead">
                The application will be available for download by the <strong>end of July</strong>.
            </p>

            <div class="info-grid">
                <div class="info-card">
                <div class="label">Status</div>
                <div class="value ok">Under Construction</div>
                </div>

                <div class="info-card">
                <div class="label">Availability</div>
                <div class="value">End of July</div>
                </div>
            </div>

            <div class="actions">
                <button class="btn btn-ghost" onclick="window.location.reload()">
                <svg
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                    <path d="M3 3v5h5" />
                </svg>
                Refresh page
                </button>
            </div>
            </section>

        <aside class="visual" aria-hidden="true">
          <div class="big-logo">
            <span class="b-shape b-back-lg">B</span>
            <span class="b-shape b-front-lg">B</span>

            <span class="gear gear-1">
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <circle cx="12" cy="12" r="3" />
                <path
                  d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"
                />
              </svg>
            </span>

            <span class="gear gear-2">
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <path
                  d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"
                />
              </svg>
            </span>

            <span class="float-card">
              <span class="tick">&#10003;</span>
              <span>
                <strong>Your data is safe</strong>
              </span>
            </span>
          </div>
        </aside>
      </div>
    </main>

    <footer>
      <span>&copy; <span>2026</span> BossBill. All rights reserved.</span>
    </footer>
  </body>
</html>
