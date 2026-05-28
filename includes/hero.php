<section class="hero">

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar__brand">
            <svg class="navbar__logo-icon" width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18" r="17" stroke="white" stroke-width="1.5"/>
                <path d="M18 10c-1.5 2-4 4-4 7s2.5 5 4 7c1.5-2 4-4 4-7s-2.5-5-4-7z" fill="white" opacity="0.9"/>
                <path d="M11 15c2 1 3.5 3 5 5" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                <path d="M25 15c-2 1-3.5 3-5 5" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <span class="navbar__brand-name">Mindkare</span>
        </div>

        <ul class="navbar__menu" id="navMenu">
            <li><a href="#" class="navbar__link navbar__link--active">HOME</a></li>
            <li class="navbar__item--dropdown">
                <a href="#" class="navbar__link">PAGES <span class="navbar__arrow">&#9660;</span></a>
            </li>
            <li class="navbar__item--dropdown">
                <a href="#" class="navbar__link">SERVICE <span class="navbar__arrow">&#9660;</span></a>
            </li>
            <li class="navbar__item--dropdown">
                <a href="#" class="navbar__link">PROJECTS <span class="navbar__arrow">&#9660;</span></a>
            </li>
            <li><a href="#" class="navbar__link">NEWS</a></li>
        </ul>

        <div class="navbar__social">
            <a href="#" class="navbar__social-link" aria-label="Facebook">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
            </a>
            <a href="#" class="navbar__social-link" aria-label="YouTube">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 00-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46A2.78 2.78 0 001.46 6.42 29 29 0 001 12a29 29 0 00.46 5.58 2.78 2.78 0 001.95 1.96C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 001.95-1.96A29 29 0 0023 12a29 29 0 00-.46-5.58zM9.75 15.02V8.98L15.5 12l-5.75 3.02z"/></svg>
            </a>
            <a href="#" class="navbar__social-link" aria-label="LinkedIn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
            </a>
            <a href="#" class="navbar__social-link" aria-label="Instagram">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.5" fill="currentColor" stroke="none"/></svg>
            </a>
        </div>

        <button class="navbar__hamburger" id="hamburger" aria-label="Menú">
            <span></span><span></span><span></span>
        </button>
    </nav>

    <!-- HERO CONTENT -->
    <div class="hero__content">
        <div class="hero__rating">
            <div class="hero__stars">
                <?php for ($i = 0; $i < 5; $i++): ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="#F5A623"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <?php endfor; ?>
            </div>
            <span class="hero__rating-text">Trusted by 50,000+ patients</span>
        </div>

        <h1 class="hero__title">Nurturing Health,<br>Inspiring Balance Daily</h1>

        <p class="hero__description">
            It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
        </p>
    </div>

    <!-- HERO INFO BAR -->
    <div class="hero__infobar">
        <div class="hero__infobar-item">
            <span class="hero__infobar-value">+ 0800 2336 7811</span>
            <span class="hero__infobar-label">Give Us a Call</span>
        </div>
        <div class="hero__infobar-divider"></div>
        <div class="hero__infobar-item">
            <span class="hero__infobar-value">Mon - Fri: 8:00AM - 7:00PM</span>
            <span class="hero__infobar-label">Sat - Sun: Closed</span>
        </div>
        <div class="hero__infobar-divider"></div>
        <div class="hero__infobar-item">
            <span class="hero__infobar-value">85 North Medical Drive</span>
            <span class="hero__infobar-label">Salt Lake City, Utah 84132</span>
        </div>
    </div>

</section>
