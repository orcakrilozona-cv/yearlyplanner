<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="A private, browser-resident yearly planning workspace.">
    <meta name="author" content="Yan Naing Myint">
    <link rel="author" href="https://www.facebook.com/yannaingcw">
    <meta name="repository" content="https://github.com/orcakrilozona-cv/yearlyplanner">
    <title>@yield('title', 'Yearly Planner')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @yield('content')
    <footer class="site-footer">
        <span>Yearly Planner by Yan Naing Myint</span>
        <span class="footer-sep" aria-hidden="true">·</span>
        <a href="https://github.com/orcakrilozona-cv/yearlyplanner" target="_blank" rel="noopener noreferrer">Repository</a>
        <span class="footer-sep" aria-hidden="true">·</span>
        <a href="https://www.facebook.com/yannaingcw" target="_blank" rel="noopener noreferrer">Author</a>
        <span class="footer-sep" aria-hidden="true">·</span>
        <button type="button" id="credits-trigger" class="footer-link-btn">Credits</button>
    </footer>

    <dialog id="credits-dialog" class="planner-dialog planner-dialog--wide" closedby="any" aria-labelledby="credits-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker">Open source &amp; acknowledgments</p>
                <h1 id="credits-modal-title">Credits &amp; License</h1>
            </div>
            <button type="button" id="credits-close-top" class="icon-button dialog-close" aria-label="Close credits dialog">×</button>
        </div>

        <div class="modal-sections">
            <div class="credits-hero-grid">
                <div class="modal-card-box">
                    <span class="control-label">Main License</span>
                    <p class="credits-lead">
                        <strong>MIT License</strong> — Copyright © 2026
                        <a href="https://www.facebook.com/yannaingcw" target="_blank" rel="noopener noreferrer">Yan Naing Myint</a>.
                    </p>
                    <p class="helper-copy" style="margin-top: .35rem;">
                        <a href="https://github.com/orcakrilozona-cv/yearlyplanner/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">Repository LICENSE</a>
                        ·
                        <a href="https://opensource.org/license/MIT" target="_blank" rel="noopener noreferrer">OSI MIT Text</a>
                    </p>
                </div>

                <div class="modal-card-box">
                    <span class="control-label">AI Credits</span>
                    <ul class="credits-list">
                        <li>
                            <strong>Claude Fable 5.2</strong>
                            <a href="https://www.anthropic.com" target="_blank" rel="noopener noreferrer">Anthropic</a>
                        </li>
                        <li>
                            <strong>Gemini Hydrogen</strong>
                            <a href="https://deepmind.google/technologies/gemini/" target="_blank" rel="noopener noreferrer">Google DeepMind</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="modal-card-box">
                <span class="control-label">Core Tech Stack &amp; Typography</span>
                <ul class="credits-grid-list">
                    <li><a href="https://www.php.net" target="_blank" rel="noopener noreferrer">PHP</a> <span>^8.3</span></li>
                    <li><a href="https://laravel.com" target="_blank" rel="noopener noreferrer">Laravel</a> <span>^13.17</span></li>
                    <li><a href="https://www.postgresql.org" target="_blank" rel="noopener noreferrer">PostgreSQL</a> <span>Production DB</span></li>
                    <li><a href="https://www.sqlite.org" target="_blank" rel="noopener noreferrer">SQLite</a> <span>Local / Test DB</span></li>
                    <li><a href="https://www.mcf.org.mm/pyidaungsu-font" target="_blank" rel="noopener noreferrer">Pyidaungsu Font</a> <span>2.5.3 (Myanmar)</span></li>
                    <li><a href="https://fonts.bunny.net" target="_blank" rel="noopener noreferrer">Bunny Fonts (Instrument Sans)</a> <span>UI Font</span></li>
                </ul>
            </div>

            <div class="entries-modal-grid">
                <div class="modal-card-box">
                    <span class="control-label">Composer Packages</span>
                    <ul class="credits-list">
                        <li><a href="https://laravel.com" target="_blank" rel="noopener noreferrer">laravel/framework</a> <span>^13.17</span></li>
                        <li><a href="https://mpdf.github.io" target="_blank" rel="noopener noreferrer">mpdf/mpdf</a> <span>^8.3</span></li>
                        <li><a href="https://github.com/laravel/tinker" target="_blank" rel="noopener noreferrer">laravel/tinker</a> <span>^3.0</span></li>
                        <li><a href="https://phpunit.de" target="_blank" rel="noopener noreferrer">phpunit/phpunit</a> <span>^12.5.12 (dev)</span></li>
                        <li><a href="https://laravel.com/docs/pint" target="_blank" rel="noopener noreferrer">laravel/pint</a> <span>^1.27 (dev)</span></li>
                        <li><a href="https://github.com/laravel/boost" target="_blank" rel="noopener noreferrer">laravel/boost</a> <span>^2.11 (dev)</span></li>
                        <li><a href="https://github.com/laravel/pail" target="_blank" rel="noopener noreferrer">laravel/pail</a> <span>^1.2.5 (dev)</span></li>
                        <li><a href="https://github.com/laravel/pao" target="_blank" rel="noopener noreferrer">laravel/pao</a> <span>^1.0.6 (dev)</span></li>
                        <li><a href="https://fakerphp.github.io" target="_blank" rel="noopener noreferrer">fakerphp/faker</a> <span>^1.23 (dev)</span></li>
                        <li><a href="https://github.com/mockery/mockery" target="_blank" rel="noopener noreferrer">mockery/mockery</a> <span>^1.6 (dev)</span></li>
                        <li><a href="https://github.com/nunomaduro/collision" target="_blank" rel="noopener noreferrer">nunomaduro/collision</a> <span>^8.6 (dev)</span></li>
                    </ul>
                </div>

                <div class="modal-card-box">
                    <span class="control-label">npm Packages</span>
                    <ul class="credits-list">
                        <li><a href="https://alpinejs.dev" target="_blank" rel="noopener noreferrer">alpinejs</a> <span>^3.17.6</span></li>
                        <li><a href="https://tailwindcss.com" target="_blank" rel="noopener noreferrer">tailwindcss</a> <span>^4.0.0 (dev)</span></li>
                        <li><a href="https://tailwindcss.com" target="_blank" rel="noopener noreferrer">@tailwindcss/vite</a> <span>^4.0.0 (dev)</span></li>
                        <li><a href="https://vite.dev" target="_blank" rel="noopener noreferrer">vite</a> <span>^8.0.0 (dev)</span></li>
                        <li><a href="https://laravel.com/docs/vite" target="_blank" rel="noopener noreferrer">laravel-vite-plugin</a> <span>^3.1 (dev)</span></li>
                        <li><a href="https://github.com/open-cli-tools/concurrently" target="_blank" rel="noopener noreferrer">concurrently</a> <span>^10.0.3 (dev)</span></li>
                        <li><a href="https://www.npmjs.com/package/@laravel/multiplex" target="_blank" rel="noopener noreferrer">@laravel/multiplex</a> <span>^0.4.1 (optional)</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;">
                Licensed under the <a href="https://opensource.org/license/MIT" target="_blank" rel="noopener noreferrer">MIT License</a>.
            </span>
            <button type="button" id="credits-close-btn" class="button button-primary">Done</button>
        </div>
    </dialog>
</body>
</html>
