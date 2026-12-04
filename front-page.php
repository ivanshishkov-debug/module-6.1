<?php get_header(); ?>
<main class="archive-app" id="archiveApp">
    <a class="skip-link" href="#archive-info">Naar de beschrijving</a>

    <section class="viewer" aria-label="Historische beelden van de Oudegracht">
        <header class="topbar">
            <a class="identity" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Het Utrechts Archief, startpagina">
                <img class="identity-logo" src="<?php echo esc_url(og_logo_url()); ?>" alt="Het Utrechts Archief">
                <span class="identity-name">Het Utrechts<br>Archief</span>
            </a>
            <div class="topbar-actions">
                <button class="about-button" id="quizButton" type="button">
                    <span>Quest</span><span class="about-button-icon" aria-hidden="true">?</span>
                </button>
                <button class="about-button" id="aboutButton" type="button">
                    <span>Over dit verhaal</span><span class="about-button-icon" aria-hidden="true">i</span>
                </button>
            </div>
        </header>

        <aside class="map-panel" aria-label="Kaart met plekken aan de Oudegracht">
            <div class="map-heading"><span>Route</span><strong>Oudegracht</strong></div>
            <div class="mini-map" id="miniMap">
                <div class="map-frame">
                    <div class="map-tiles" id="mapTiles" aria-hidden="true"></div>
                    <div id="mapMarkers"></div>
                </div>
            </div>
            <p class="map-credit">&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-bijdragers</a></p>
        </aside>

        <div class="stage">
            <video class="archive-video" id="archiveVideo"
                src="<?php echo esc_url(og_video_url()); ?>"
                muted playsinline loop autoplay preload="auto"
                aria-label="Historische filmbeelden van de Oudegracht"></video>
            <div class="film-grain" aria-hidden="true"></div>

            <button class="nav-arrow nav-arrow-left" id="previousPlace" type="button" aria-label="Vorige plek">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 8 12l7 7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" /></svg>
            </button>
            <button class="nav-arrow nav-arrow-right" id="nextPlace" type="button" aria-label="Volgende plek">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" /></svg>
            </button>

            <p class="visually-hidden" id="zoomStatus" role="status"></p>

            <div class="picture-caption" aria-hidden="true">
                <span>HISTORISCHE BEELDEN</span><span>COLLECTIE HET UTRECHTS ARCHIEF</span>
            </div>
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

    <div class="modal-backdrop" id="quizModal" hidden>
        <section class="modal quiz" role="dialog" aria-modal="true" aria-labelledby="quizTitle">
            <button class="modal-close" id="closeQuiz" type="button" aria-label="Quest sluiten">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
            </button>
            <p class="eyebrow" id="quizProgress">Vraag 1</p>
            <h2 id="quizTitle">Quest: herken de plek</h2>
            <div class="quiz-top">
                <div class="quiz-track" aria-hidden="true"><span id="quizBar"></span></div>
                <p class="quiz-points" id="quizPoints">Punten: 0</p>
            </div>
            <div class="quiz-body" id="quizBody">
                <div class="quiz-stimulus">
                    <figure class="quiz-figure" id="quizPhotoBox">
                        <img id="quizImage" class="quiz-image is-bw" alt="">
                        <figcaption id="quizCaption" hidden></figcaption>
                    </figure>
                    <blockquote class="quiz-clue" id="quizClueBox" hidden><p id="quizClue"></p></blockquote>
                    <div class="quiz-map" id="quizMapBox" role="img" aria-label="Kaart van de Oudegracht" hidden>
                        <div class="map-frame">
                            <div class="map-tiles" id="quizTiles"></div>
                            <span class="quiz-pin" id="quizPin"><span class="quiz-pin-label" id="quizPinLabel"></span></span>
                        </div>
                    </div>
                </div>
                <div class="quiz-side">
                    <p class="quiz-question" id="quizQuestion">Waar is deze foto genomen?</p>
                    <div class="quiz-options" id="quizOptions" role="group" aria-labelledby="quizQuestion"></div>
                    <p class="quiz-feedback" id="quizFeedback" role="status"></p>
                    <button class="play-button quiz-next" id="quizNext" type="button" hidden>Volgende</button>
                </div>
            </div>
            <div class="quiz-result" id="quizResult" hidden>
                <p class="quiz-stars" id="quizStars" aria-hidden="true"></p>
                <p class="quiz-rank" id="quizRank"></p>
                <p class="quiz-score" id="quizScore"></p>
                <p class="quiz-message" id="quizMessage"></p>
                <div class="quiz-actions">
                    <button class="play-button" id="quizAgain" type="button">Opnieuw</button>
                    <button class="notice-btn" id="quizCloseResult" type="button">Sluiten</button>
                </div>
            </div>
        </section>
    </div>
</main>
<?php get_footer(); ?>
