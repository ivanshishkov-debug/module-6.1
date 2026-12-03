<?php get_header(); ?>
<main class="archive-app" id="archiveApp">
    <a class="skip-link" href="#archive-info">Naar de beschrijving</a>

    <section class="viewer" aria-label="Historische beelden van de Oudegracht">
        <video class="archive-video" id="archiveVideo"
            src="<?php echo esc_url(og_video_url()); ?>"
            muted playsinline loop autoplay preload="auto"
            aria-label="Historische filmbeelden van de Oudegracht"></video>
        <div class="film-grain" aria-hidden="true"></div>

        <header class="topbar">
            <a class="identity" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Het Utrechts Archief, startpagina">
                <img class="identity-logo" src="<?php echo esc_url(og_logo_url()); ?>" alt="Het Utrechts Archief">
                <span class="identity-name">Het Utrechts<br>Archief</span>
            </a>
            <div class="topbar-actions">
                <button class="about-button" id="reportButton" type="button">
                    <span>Rapport</span><span class="about-button-icon" aria-hidden="true">&#8801;</span>
                </button>
                <button class="about-button" id="aboutButton" type="button">
                    <span>Over dit verhaal</span><span class="about-button-icon" aria-hidden="true">i</span>
                </button>
            </div>
        </header>

        <aside class="map-panel" aria-label="Kaart met plekken aan de Oudegracht">
            <div class="map-heading"><span>Route</span><strong>Oudegracht</strong></div>
            <div class="mini-map">
                <div class="map-canvas" id="mapCanvas">
                    <svg class="map-lines" viewBox="0 0 300 172" preserveAspectRatio="none" aria-hidden="true">
                        <path class="street" d="M-12 153C54 122 67 102 118 89s94-16 198-84" />
                        <path class="canal" d="M-12 143C54 112 70 96 121 81s91-18 195-88" />
                        <path class="cross-street" d="m54 7 42 160M196 3l38 146" />
                        <path class="cross-street faint" d="M-4 48 129 163M126-8l52 176M239-5l40 121" />
                    </svg>
                    <div id="mapMarkers"></div>
                </div>
                <div class="map-controls" aria-label="Kaartschaal">
                    <button id="zoomIn" type="button" aria-label="Kaart vergroten">+</button>
                    <button id="zoomOut" type="button" aria-label="Kaart verkleinen">−</button>
                </div>
                <span class="map-scale" id="mapScale" aria-hidden="true">100%</span>
            </div>
        </aside>

        <button class="nav-arrow nav-arrow-left" id="previousPlace" type="button" aria-label="Vorige plek">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 8 12l7 7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" /></svg>
        </button>
        <button class="nav-arrow nav-arrow-right" id="nextPlace" type="button" aria-label="Volgende plek">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" /></svg>
        </button>

        <div class="picture-caption" aria-hidden="true">
            <span>HISTORISCHE BEELDEN</span><span>COLLECTIE HET UTRECHTS ARCHIEF</span>
        </div>
    </section>

    <section class="story-panel" id="archive-info" aria-live="polite">
        <div class="story-number" id="storyNumber">01</div>
        <div class="story-copy">
            <p class="eyebrow">Langs de Oudegracht</p>
            <h1 id="storyTitle">Ontmoet de Oudegracht</h1>
            <p id="storyDescription">Ontdek historische plekken langs de Oudegracht.</p>
        </div>
        <button class="play-button" id="playButton" type="button">
            <span class="play-symbol" id="playSymbol" aria-hidden="true"><i></i></span>
            <span id="playLabel">Pauzeer</span>
        </button>
        <div class="timeline-wrap">
            <label class="visually-hidden" for="videoTimeline">Positie in de film</label>
            <input id="videoTimeline" class="timeline" type="range" min="0" max="100" step="0.1" value="0">
        </div>
    </section>

    <div class="modal-backdrop" id="aboutModal" hidden>
        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="aboutTitle">
            <button class="modal-close" id="closeAbout" type="button" aria-label="Sluiten">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
            </button>
            <p class="eyebrow">Een digitaal archiefverhaal</p>
            <h2 id="aboutTitle">Over dit verhaal</h2>
            <p id="aboutText">Deze applicatie is gemaakt voor de tentoonstelling Ontmoet de Oudegracht van Het Utrechts Archief.</p>
            <div class="modal-rule"></div>
            <small>Samengesteld uit de collectie van Het Utrechts Archief.</small>
        </section>
    </div>

    <div class="modal-backdrop" id="welcomeModal" hidden>
        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="welcomeTitle">
            <p class="eyebrow">Het Utrechts Archief</p>
            <h2 id="welcomeTitle">Ontmoet de Oudegracht</h2>
            <p id="welcomeText">Bekijk oude filmbeelden van de Oudegracht. Gebruik de pijlen of de kaart om langs de verschillende plekken te gaan.</p>
            <button class="play-button modal-start" id="startButton" type="button">Start</button>
        </section>
    </div>
    <div class="modal-backdrop notice-backdrop" id="noticeModal" hidden>
        <section class="modal notice" role="dialog" aria-modal="true" aria-labelledby="noticeTitle">
            <div class="notice-body" id="noticeBody">
                <div class="notice-copy">
                    <p class="eyebrow">Plek <span id="noticeLabel"></span></p>
                    <h2 id="noticeTitle"></h2>
                    <p class="notice-text" id="noticeText"></p>
                </div>
                <div class="notice-photos" id="noticePhotos"></div>
            </div>
            <div class="notice-footer">
                <div class="notice-timer">
                    <div class="notice-bar" aria-hidden="true"><span id="noticeBar"></span></div>
                    <span class="notice-count" id="noticeCount" aria-hidden="true"></span>
                </div>
                <div class="notice-actions">
                    <button class="notice-btn" id="noticePause" type="button">Pauze</button>
                    <button class="play-button notice-done" id="noticeDone" type="button">Gelezen</button>
                </div>
            </div>
            <p class="visually-hidden" id="noticeStatus" role="status"></p>
        </section>
    </div>

    <div class="modal-backdrop" id="reportModal" hidden>
        <section class="modal report" role="dialog" aria-modal="true" aria-labelledby="reportTitle">
            <button class="modal-close" id="closeReport" type="button" aria-label="Sluiten">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
            </button>
            <p class="eyebrow">Meldingen</p>
            <h2 id="reportTitle">Rapport</h2>
            <p class="report-summary" id="reportSummary"></p>
            <div class="report-scroll">
                <table class="report-table">
                    <caption class="visually-hidden">Getoonde teksten met de tijd dat ze in beeld waren</caption>
                    <thead>
                        <tr><th scope="col">#</th><th scope="col">Tijd</th><th scope="col">Plek en tekst</th><th scope="col">Getoond</th><th scope="col">Op pauze</th><th scope="col">Resultaat</th></tr>
                    </thead>
                    <tbody id="reportBody"></tbody>
                </table>
            </div>
            <div class="report-actions">
                <button class="notice-btn" id="reportCsv" type="button">Download CSV</button>
                <button class="notice-btn" id="reportClear" type="button">Rapport wissen</button>
            </div>
        </section>
    </div>
</main>
<?php get_footer(); ?>
