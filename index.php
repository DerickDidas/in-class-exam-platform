<?php
require __DIR__ . '/backend/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect(app_url('/dashboard.php'));
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#10243a">
  <title>In-Class Exam Platform</title>
  <link rel="icon" type="image/svg+xml" href="<?=h(app_url('/frontend/favicon.svg'))?>">
  <link rel="stylesheet" href="<?=h(app_url('/frontend/style.css'))?>"><link rel="stylesheet" href="<?=h(app_url('/frontend/theme.css?v=3'))?>"><link rel="stylesheet" href="<?=h(app_url('/frontend/landing.css'))?>"><script src="<?=h(app_url('/frontend/app.js'))?>" defer></script>
</head>
<body class="landing-page">
  <header class="landing-nav">
    <a class="landing-brand" href="<?=h(app_url('/index.php'))?>" aria-label="In-Class Exam Platform home">
      <span class="landing-brand-icon" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 8.5 16 4l11 4.5v14L16 27 5 22.5z"/><path d="M5 8.5 16 13l11-4.5M16 13v14M10 6.2l11 4.6"/></svg></span>
      <span><strong>EXAMFLOW</strong><small>IN-CLASS ASSESSMENTS</small></span>
    </a>
    <div class="landing-nav-actions"><button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark theme" aria-pressed="false"><span data-theme-icon aria-hidden="true">☾</span><span data-theme-label>Dark mode</span></button><a class="landing-nav-link" href="<?=h(app_url('/login.php'))?>">Sign in <span aria-hidden="true">↗</span></a></div>
  </header>

  <main>
    <section class="landing-hero">
      <div class="hero-copy">
        <p class="landing-eyebrow"><span></span> A CLEARER CLASSROOM EXAM EXPERIENCE</p>
        <h1>Good exams start with <em>less chaos.</em></h1>
        <p class="landing-lede">One simple place to prepare an exam, take it in class, and share results when they’re ready.</p>
        <div class="landing-actions"><a class="landing-cta" href="<?=h(app_url('/login.php'))?>">Sign in to your account <span aria-hidden="true">→</span></a><span class="landing-note">For students, examiners, and administrators</span></div>
        <div class="landing-proof"><span class="proof-dot"></span> Built around a focused in-class workflow</div>
      </div>

      <div class="hero-visual" aria-label="Illustration of an exam in progress">
        <div class="visual-glow"></div>
        <div class="exam-window">
          <div class="window-top"><div class="window-dots"><i></i><i></i><i></i></div><span>STUDENT VIEW</span><span class="window-mark">↗</span></div>
          <div class="window-content">
            <div class="window-kicker">SOFTWARE ENGINEERING · PRACTICE</div>
            <div class="window-title-row"><h2>Foundations check</h2><span class="window-clock">◷ &nbsp; 24:18</span></div>
            <div class="progress-meta"><span>QUESTION 04 <b>OF 12</b></span><span>33%</span></div>
            <div class="progress-track"><span></span></div>
            <p class="sample-question">Which practice helps a team track changes to its source code?</p>
            <div class="sample-choice selected"><span>A</span> Version control <i>✓</i></div>
            <div class="sample-choice"><span>B</span> Pair programming</div>
            <div class="sample-choice"><span>C</span> Code formatting</div>
            <div class="window-bottom"><span><i></i> Answers saved</span><b>Continue <span>→</span></b></div>
          </div>
        </div>
        <div class="float-card float-card-top"><span class="float-icon">✓</span><span><small>ANSWER STATUS</small><strong>Saved securely</strong></span></div>
        <div class="float-card float-card-bottom"><span class="float-score">A+</span><span><small>RESULTS</small><strong>Released when ready</strong></span></div>
        <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
      </div>
    </section>

    <section class="landing-features" aria-label="Platform features">
      <article class="feature-card"><span class="feature-number">01</span><span class="feature-icon icon-calendar" aria-hidden="true">▦</span><h2>Prepare with purpose</h2><p>Examiners create objective questions and schedule exams for their classes.</p></article>
      <article class="feature-card"><span class="feature-number">02</span><span class="feature-icon icon-timer" aria-hidden="true">◷</span><h2>Stay focused in class</h2><p>Students see their assigned exam, keep track of time, and answers save as they go.</p></article>
      <article class="feature-card"><span class="feature-number">03</span><span class="feature-icon icon-results" aria-hidden="true">↗</span><h2>Share results thoughtfully</h2><p>Examiners review scores first. Students see their own results after release.</p></article>
    </section>
  </main>

  <footer class="landing-footer"><span>EXAMFLOW</span><span>Designed for focused classroom assessment.</span><a href="<?=h(app_url('/login.php'))?>">Account sign in</a></footer>
</body>
</html>
