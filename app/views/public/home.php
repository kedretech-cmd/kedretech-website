<?php
// Short labels for the hero nodes ("Website Development" → "Website"); keeps "ERP Solutions" whole
$short = function (string $t): string {
    $t = trim(preg_replace('/\s+Development$/i', '', $t));
    return preg_match('/^Custom Software Solutions$/i', $t) ? 'Custom Software' : $t;
};
$nodes = array_slice($services, 0, 10);
// Nodes alternate left/right and are spread evenly down each side, so every published service fits
$left = (int)ceil(count($nodes) / 2); $right = count($nodes) - $left;
$slots = [];
foreach ($nodes as $i => $n) {
    $side = $i % 2; $row = intdiv($i, 2); $count = $side ? max(1, $right) : $left;
    $y = $count === 1 ? 50 : 10 + $row * (80 / ($count - 1));
    $edge = ($row === 0 || $row === $count - 1) ? 4 : 0;   // slight curve: outer rows sit a little closer to the centre
    $slots[] = [$side ? 86 - $edge : 14 + $edge, round($y, 1)];
}
$stats = pairs(setting('stats'));
$why = pairs(setting('why_items'));
$process = pairs(setting('process_items'));
$whyIcons = ['bi-chat-dots', 'bi-geo-alt', 'bi-shield-lock', 'bi-key'];
$stepIcons = ['bi-send', 'bi-search', 'bi-vector-pen', 'bi-rocket-takeoff'];
$skills = lines(setting('about_skills'));
?>
<?php if (!empty($featuredPost)): ?>
<section class="kt-featured-post" aria-labelledby="featured-post-h">
  <div class="container">
    <article class="card kt-ui-card kt-featured-card overflow-hidden">
      <div class="row g-0">
        <div class="col-lg-7">
          <a class="kt-featured-media" href="<?= e(url('/blog/' . $featuredPost['slug'])) ?>" tabindex="-1" aria-hidden="true"><?= post_cover($featuredPost, true) ?></a>
        </div>
        <div class="col-lg-5 d-flex">
          <div class="card-body kt-featured-body d-flex flex-column justify-content-center">
            <p class="kt-featured-kicker mb-2"><i class="bi bi-star-fill" aria-hidden="true"></i> ተለይቶ የቀረበ ጽሑፍ <span lang="en">· Featured post</span></p>
            <h2 id="featured-post-h" class="kt-featured-title"><a href="<?= e(url('/blog/' . $featuredPost['slug'])) ?>"><?= e($featuredPost['title']) ?></a></h2>
            <p class="kt-meta mb-2"><?= e(($featuredPost['category'] ?? '') ?: 'Article') ?> · <?= e(fmt_date($featuredPost['published_at'])) ?> · <?= (int)$featuredPost['read_minutes'] ?> min read</p>
            <p class="card-text"><?= e(excerpt($featuredPost['excerpt'], 220)) ?></p>
            <p class="mb-0 mt-2"><a class="btn btn-primary" href="<?= e(url('/blog/' . $featuredPost['slug'])) ?>">ጽሑፉን ያንብቡ <span lang="en">· Read the article</span> <i class="bi bi-arrow-right" aria-hidden="true"></i></a></p>
          </div>
        </div>
      </div>
    </article>
  </div>
</section>
<?php endif; ?>

<section class="kt-hero">
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <h1 class="kt-seq" style="--i:0"><?= e(setting('hero_title', 'Websites and software that move your business forward')) ?></h1>
        <p class="lead kt-seq" style="--i:1"><?= e(setting('hero_text')) ?></p>
        <div class="d-flex flex-wrap gap-2 kt-seq" style="--i:2">
          <a class="btn btn-primary btn-lg" href="<?= e(url('/order')) ?>">Get started</a>
          <a class="btn btn-outline-primary btn-lg" href="<?= e(url('/services')) ?>">Explore our services</a>
        </div>
        <div class="kt-hero-contact kt-seq" style="--i:3">
          <?php if ($ph = setting('contact_phone')): ?><a href="tel:+<?= e(intl_phone($ph)) ?>"><i class="bi bi-telephone" aria-hidden="true"></i><?= e($ph) ?></a><?php endif; ?>
          <?php if ($tgo = telegram_bot_link('order')): ?><a href="<?= e($tgo) ?>" rel="noopener" target="_blank"><i class="bi bi-telegram" aria-hidden="true"></i>Order on Telegram</a>
          <?php elseif ($tg = setting('contact_telegram')): ?><a href="https://t.me/<?= e($tg) ?>" rel="noopener" target="_blank"><i class="bi bi-telegram" aria-hidden="true"></i>@<?= e($tg) ?></a><?php endif; ?>
          <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e(setting('contact_address', 'Addis Ababa, Ethiopia')) ?></span>
        </div>
      </div>
      <div class="col-lg-6 position-relative">
        <nav class="kt-circuit" aria-label="Our services" data-hero-visual>
          <svg class="kt-traces" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <?php foreach ($nodes as $i => $s):
              [$x, $y] = $slots[$i];
              $dir = $x < 50 ? -1 : 1;
              $sx = 50 + $dir * 9; $sy = 50 + ($y - 50) * .22; $mx = 50 + $dir * 22;
              $d = "M{$sx} {$sy} L{$mx} {$sy} L{$mx} {$y} L{$x} {$y}"; ?>
              <path d="<?= $d ?>" vector-effect="non-scaling-stroke" pathLength="100"/>
              <?php if ($i % 3 === 0): ?><path class="kt-pulse" d="<?= $d ?>" vector-effect="non-scaling-stroke" pathLength="100" style="animation-delay:<?= $i * .7 ?>s"/><?php endif; ?>
            <?php endforeach; ?>
          </svg>
          <span class="kt-circuit-logo-glow" aria-hidden="true"></span>
          <img class="kt-circuit-logo" src="<?= e(media(setting('logo_path', 'assets/img/logo-mark.webp'))) ?>" alt="<?= e(site_name()) ?> logo" width="163" height="229">
          <?php foreach ($nodes as $i => $s): [$x, $y] = $slots[$i]; ?>
            <a class="kt-node" href="<?= e(url('/services/' . $s['slug'])) ?>" style="left:<?= $x ?>%;top:<?= $y ?>%;--n:<?= $i ?>"><span class="kt-node-float" style="--n:<?= $i ?>"><i class="bi <?= e($s['icon']) ?>" aria-hidden="true"></i><?= e($short($s['title'])) ?></span></a>
          <?php endforeach; ?>
        </nav>
        <button class="btn btn-light btn-sm kt-motion-toggle" type="button" data-motion-toggle aria-label="Pause the animation"><i class="bi bi-pause-fill" aria-hidden="true"></i> <span>Pause animation</span></button>
      </div>
    </div>
  </div>
</section>

<?php if ($clients): ?>
<section class="kt-trust py-4" aria-labelledby="clients-h">
  <div class="container">
    <h2 id="clients-h" class="h6 text-center text-secondary fw-semibold mb-3">Trusted by</h2>
    <ul class="kt-logos">
      <?php foreach ($clients as $c): ?><li><?php if ($c['website_url']): ?><a href="<?= e($c['website_url']) ?>" target="_blank" rel="noopener"><?php endif; ?><img src="<?= e(media($c['logo_path'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy" width="160" height="64"><?php if ($c['website_url']): ?></a><?php endif; ?></li>
      <?php endforeach; ?></ul>
  </div>
</section>
<?php elseif ($skills): ?>
<section class="kt-trust py-4" aria-labelledby="skills-h">
  <div class="container">
    <h2 id="skills-h" class="h6 text-center text-secondary fw-semibold mb-3">Skills and expertise</h2>
    <ul class="kt-trust-list">
      <?php foreach ($skills as $sk): ?><li><i class="bi bi-check2-circle" aria-hidden="true"></i><?= e($sk) ?></li>
      <?php endforeach; ?></ul>
  </div>
</section>
<?php endif; ?>

<section class="kt-section kt-mist" id="services" aria-labelledby="services-h">
  <div class="container">
    <div class="kt-section-head kt-reveal">
      <div class="kt-kicker-line" aria-hidden="true"></div>
      <h2 id="services-h">Everything your business needs online, from one team</h2>
      <p>Pick a service to see what’s included, or tell us about your project and we’ll recommend the right mix.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($services as $i => $s): ?>
        <div class="col-sm-6 col-lg-4"><?= partial('service_card', ['s' => $s, 'i' => $i]) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($why): ?>
<section class="kt-section" id="why-us" aria-labelledby="why-h">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
      <div class="col-lg-4 kt-reveal">
        <div class="kt-kicker-line" aria-hidden="true"></div>
        <h2 id="why-h"><?= e(setting('why_title', 'Why businesses choose KEDRE TECH')) ?></h2>
        <p class="lead mt-3">A small, senior team that answers your messages, explains its decisions and stays after launch.</p>
        <a class="btn btn-outline-primary mt-2" href="<?= e(url('/about')) ?>">More about us</a>
      </div>
      <div class="col-lg-8">
        <div class="row g-4">
          <?php foreach ($why as $wi => [$t, $d]): ?>
            <div class="col-sm-6"><div class="kt-feature kt-reveal" style="--i:<?= $wi % 2 ?>"><div class="kt-feature-icon" aria-hidden="true"><i class="bi <?= $whyIcons[$wi % 4] ?>"></i></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($process): ?>
<section class="kt-section kt-mist" id="process" aria-labelledby="process-h">
  <div class="container">
    <div class="kt-section-head kt-reveal">
      <div class="kt-kicker-line" aria-hidden="true"></div>
      <h2 id="process-h">How we work</h2>
      <p>Every project follows the same clear path, and you can see where yours is at any time in your order.</p>
    </div>
    <ol class="row g-4 list-unstyled kt-steps mb-0">
      <?php foreach ($process as $pi => [$t, $d]): ?>
        <li class="col-sm-6 col-lg-3"><div class="kt-feature kt-step kt-reveal" style="--i:<?= $pi ?>">
          <span class="kt-step-num" aria-hidden="true"><?= sprintf('%02d', $pi + 1) ?></span>
          <div class="kt-feature-icon" aria-hidden="true"><i class="bi <?= $stepIcons[$pi % 4] ?>"></i></div>
          <h3><span class="visually-hidden">Step <?= $pi + 1 ?>: </span><?= e($t) ?></h3><p><?= e($d) ?></p>
        </div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php if ($projects): ?>
<section class="kt-section" id="work" aria-labelledby="work-h">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 kt-section-head mw-100 kt-reveal">
      <div>
        <div class="kt-kicker-line" aria-hidden="true"></div>
        <h2 id="work-h">Selected work</h2>
        <p>Websites, web applications and mobile apps we have designed and built.</p>
      </div>
      <a class="btn btn-outline-primary" href="<?= e(url('/portfolio')) ?>">See the full portfolio</a>
    </div>
    <div class="row g-4">
      <?php foreach ($projects as $i => $p): ?>
        <div class="col-sm-6 col-lg-4"><?= partial('project_card', ['p' => $p, 'i' => $i]) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($stats): ?>
<section class="kt-section-sm kt-mist" aria-label="Key facts">
  <div class="container">
    <div class="kt-stats kt-reveal">
      <?php foreach (array_slice($stats, 0, 4) as [$v, $l]): ?>
        <div class="kt-stat kt-fact">
          <?php if (preg_match('/^(\d{1,6})(\D{0,6})$/u', $v, $m)): ?><strong class="kt-count" data-count="<?= (int)$m[1] ?>" data-suffix="<?= e($m[2]) ?>"><?= e($v) ?></strong>
          <?php else: ?><strong><?= e($v) ?></strong><?php endif; ?>
          <span><?= e($l) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($testimonials): ?>
<section class="kt-section" aria-labelledby="t-h">
  <div class="container">
    <div class="kt-section-head kt-reveal"><div class="kt-kicker-line" aria-hidden="true"></div><h2 id="t-h">What clients say</h2></div>
    <div class="row g-4">
      <?php foreach ($testimonials as $ti => $t): ?>
        <div class="col-md-6 col-lg-4">
          <figure class="kt-quote kt-reveal" style="--i:<?= $ti % 3 ?>">
            <div class="kt-stars mb-2" role="img" aria-label="<?= (int)$t['rating'] ?> out of 5 stars"><?= str_repeat('★', (int)$t['rating']) . str_repeat('☆', 5 - (int)$t['rating']) ?></div>
            <blockquote class="mb-3"><?= e($t['quote']) ?></blockquote>
            <figcaption><span class="kt-avatar"><?= e(initials($t['name'])) ?></span><span><strong class="d-block"><?= e($t['name']) ?></strong><span class="text-secondary"><?= e($t['role_company']) ?></span></span></figcaption>
          </figure>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ((!$testimonials || !$clients) && is_staff()): ?>
<section class="kt-section-sm" aria-label="Placeholders (staff only)">
  <div class="container">
    <div class="kt-empty text-start p-4">
      <p class="fw-semibold mb-1"><i class="bi bi-eye-slash me-1" aria-hidden="true"></i>Placeholder — visible to staff only</p>
      <ul class="mb-0 small">
        <?php if (!$testimonials): ?><li><strong>Testimonials:</strong> add real client quotes (with permission) in <a href="<?= e(url('/admin/testimonials')) ?>">Admin → Testimonials</a>. They appear here automatically.</li><?php endif; ?>
        <?php if (!$clients): ?><li><strong>Client logos:</strong> add logos of real clients in <a href="<?= e(url('/admin/clients')) ?>">Admin → Client logos</a> to show a “Trusted by” row.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($faqs): ?>
<section class="kt-section" id="faq" aria-labelledby="faq-h">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4 kt-reveal">
        <div class="kt-kicker-line" aria-hidden="true"></div>
        <h2 id="faq-h">Questions, answered</h2>
        <p class="lead mt-3">Something else on your mind? <a href="<?= e(url('/contact')) ?>">Send us a message</a> or call <?= e(setting('contact_phone')) ?>.</p>
      </div>
      <div class="col-lg-8">
        <div class="accordion kt-faq kt-faq-cards" id="faqAcc">
          <?php foreach ($faqs as $i => $f): ?>
            <div class="accordion-item kt-reveal">
              <h3 class="accordion-header m-0">
                <button class="accordion-button<?= $i ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= (int)$f['id'] ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>" aria-controls="faq<?= (int)$f['id'] ?>"><?= e($f['question']) ?></button>
              </h3>
              <div id="faq<?= (int)$f['id'] ?>" class="accordion-collapse collapse<?= $i ? '' : ' show' ?>" data-bs-parent="#faqAcc">
                <div class="accordion-body"><?= e($f['answer']) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($posts): ?>
<section class="kt-section kt-mist" id="blog" aria-labelledby="blog-h">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 kt-section-head mw-100 kt-reveal">
      <div><div class="kt-kicker-line" aria-hidden="true"></div><h2 id="blog-h">From the blog</h2><p>Practical notes on building websites, apps and systems for growing businesses.</p></div>
      <a class="btn btn-outline-primary" href="<?= e(url('/blog')) ?>">All articles</a>
    </div>
    <div class="row g-4">
      <?php foreach ($posts as $i => $p): ?>
        <div class="col-md-6 col-lg-4"><?= partial('post_card', ['p' => $p, 'i' => $i, 'long' => $i === 0 ? 180 : 110]) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?= partial('cta') ?>
