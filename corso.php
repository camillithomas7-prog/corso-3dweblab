<?php
require_once __DIR__ . '/inc/layout.php';
$code = require_code();

$cats = db()->query("SELECT * FROM categories WHERE published=1 ORDER BY pos, id")->fetchAll();
$les  = db()->query("SELECT * FROM lessons WHERE published=1 ORDER BY pos, id")->fetchAll();
$pr   = [];
$q = db()->prepare('SELECT lesson_id, seconds, completed FROM progress WHERE code_id=?');
$q->execute([$code['id']]);
foreach ($q->fetchAll() as $r) $pr[(int)$r['lesson_id']] = $r;

$byCat = [];
foreach ($les as $l) $byCat[(int)$l['category_id']][] = $l;
$permessi = moduli_permessi((int)$code['id']);
$puo = fn($cat) => $permessi === null || in_array((int)$cat, $permessi, true);

// l'avanzamento si calcola solo su ciò a cui ha diritto
$les = array_values(array_filter($les, fn($l) => $puo($l['category_id'])));
$byCat = []; foreach ($les as $l) $byCat[(int)$l['category_id']][] = $l;
$tot  = count($les);
$matCat = [];   // i PDF vanno mostrati dentro il modulo a cui appartengono
foreach (materiali_visibili((int)$code['id']) as $m) $matCat[(int)($m['cat'] ?? 0)][] = $m;
$done = count(array_filter($pr, fn($p) => $p['completed']));
$pct  = $tot ? round($done / $tot * 100) : 0;
$next = null;
foreach ($cats as $c) foreach ($byCat[(int)$c['id']] ?? [] as $l)
    if (!$next && empty($pr[(int)$l['id']]['completed'])) $next = $l;

head("Il tuo corso"); topbar($code, "", "corso.php"); ?>
<div class="wrap shell">
  <aside class="side">
    <div class="prog">
      <div class="t"><span>Avanzamento</span><b><?= $pct ?>%</b></div>
      <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
      <div class="t" style="margin:9px 0 0"><span><?= $done ?> di <?= $tot ?> lezioni completate</span></div>
    </div>
    <?php foreach ($cats as $i => $c): $ll = $byCat[(int)$c['id']] ?? [];
      if (!$puo($c['id'])): $n = (int)db()->query('SELECT COUNT(*) FROM lessons WHERE published=1 AND category_id='.(int)$c['id'])->fetchColumn(); ?>
      <div class="cat locked">
        <div class="lk">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.6"
               stroke-linecap="round" stroke-linejoin="round"><rect x="2.6" y="6" width="8.8" height="6.4" rx="1.4"/><path d="M4.6 6V4.3a2.4 2.4 0 0 1 4.8 0V6"/></svg>
          <span class="tt"><b><?= e($c['title']) ?></b><span><?= $n ?> lezioni · non incluso</span></span>
        </div>
      </div>
      <?php continue; endif; ?>
      <?php if (!$ll && !empty($matCat[(int)$c['id']])): $mm = $matCat[(int)$c['id']]; ?>
    <details class="cat">
      <summary>
        <span class="n"><?= str_pad((string)($i+1), 2, '0', STR_PAD_LEFT) ?></span>
        <span class="tt"><b><?= e($c['title']) ?></b><span><?= count($mm) === 1 ? 'Manuale PDF' : count($mm).' materiali PDF' ?></span></span>
        <svg class="ar" width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="#6c7790"
             stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3l4 4-4 4"/></svg>
      </summary>
      <ul>
        <?php foreach ($mm as $m): ?>
        <li><a href="media.php?t=m&id=<?= (int)$m['id'] ?>" target="_blank" rel="noopener">
          <span class="ic"><svg width="15" height="15" viewBox="0 0 17 17" fill="none" stroke="#f0a6d8"
            stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 1.5h6l4 4v10a1 1 0 0 1-1 1h-9a1 1 0 0 1-1-1v-13a1 1 0 0 1 1-1Z"/><path d="M10.5 1.5v4h4"/></svg></span>
          <span class="lt"><?= e($m['title']) ?></span>
          <span class="du">PDF</span>
        </a></li>
        <?php endforeach; ?>
      </ul>
    </details>
      <?php continue; endif; ?>
      <?php if (!$ll): ?>
      <div class="cat soon">
        <div class="lk">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.6"
               stroke-linecap="round" stroke-linejoin="round"><circle cx="7" cy="7" r="5.4"/><path d="M7 4.2V7l1.9 1.3"/></svg>
          <span class="tt"><b><?= e($c['title']) ?></b><span>in arrivo</span></span>
        </div>
      </div>
      <?php continue; endif; ?>
    <details class="cat" <?= $i === 0 ? 'open' : '' ?>>
      <summary>
        <span class="n"><?= str_pad((string)($i+1), 2, '0', STR_PAD_LEFT) ?></span>
        <span class="tt"><b><?= e($c['title']) ?></b><span><?= count($ll) ?> lezioni</span></span>
        <svg class="ar" width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="#6c7790"
             stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3l4 4-4 4"/></svg>
      </summary>
      <ul>
        <?php foreach ($ll as $l): $ok = !empty($pr[(int)$l['id']]['completed']); ?>
        <li><a href="lezione.php?id=<?= (int)$l['id'] ?>">
          <span class="ic">
            <?php if ($ok): ?>
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="#4ade80" stroke-width="1.8"
                   stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="7.5" r="6.2"/><path d="M4.8 7.7l2 2 3.4-4"/></svg>
            <?php else: ?>
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="#4a5368" stroke-width="1.6"><circle cx="7.5" cy="7.5" r="6.2"/></svg>
            <?php endif; ?>
          </span>
          <span class="lt"><?= e($l['title']) ?></span>
          <?php if ((int)$l['duration_sec']): ?><span class="du"><?= hms((int)$l['duration_sec']) ?></span><?php endif; ?>
        </a></li>
        <?php endforeach; ?>
      </ul>
    </details>
    <?php endforeach; ?>
  </aside>

  <main>
    <?php if ($next): ?>
      <div class="card" style="margin-bottom:20px;overflow:hidden">
        <div class="bd" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
          <div style="flex:1;min-width:200px">
            <div class="kicker" style="margin-bottom:7px"><?= $done ? 'Riprendi da qui' : 'Inizia da qui' ?></div>
            <h2 style="font-size:19px;line-height:1.3"><?= e($next['title']) ?></h2>
          </div>
          <a class="btn" href="lezione.php?id=<?= (int)$next['id'] ?>">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="currentColor"><path d="M4 2.6l8 4.9-8 4.9z"/></svg>
            <?= $done ? 'Riprendi' : 'Guarda la prima lezione' ?>
          </a>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$tot): ?>
      <div class="card"><div class="bd">
        <h3 style="margin-bottom:8px">Il corso sta per arrivare</h3>
        <p class="muted">Non ci sono ancora lezioni pubblicate. Il tuo accesso è già attivo: appena carichiamo le prime lezioni le trovi qui.</p>
      </div></div>
    <?php endif; ?>

    <?php foreach ($cats as $c): $ll = $byCat[(int)$c['id']] ?? [];
      if (!$puo($c['id'])) continue;
      if (!$ll && !empty($matCat[(int)$c['id']])): $mm = $matCat[(int)$c['id']]; ?>
      <section style="margin-bottom:30px" id="mod-<?= (int)$c['id'] ?>">
        <div style="margin-bottom:13px">
          <h2 style="font-size:19px"><?= e($c['title']) ?></h2>
          <?php if ($c['descr']): ?><p class="muted" style="font-size:14px;margin-top:5px"><?= e($c['descr']) ?></p><?php endif; ?>
        </div>
        <?php mat_list($mm); ?>
        <?php foreach ($mm as $m): if (mat_tipo($m) === 'zip') continue; ?>
          <div class="pdfv"><iframe src="media.php?t=m&id=<?= (int)$m['id'] ?>#view=FitH" title="<?= e($m['title']) ?>" loading="lazy"></iframe></div>
        <?php break; endforeach; ?>
      </section>
      <?php continue; endif;
      if (!$ll): ?>
      <section style="margin-bottom:30px">
        <div style="margin-bottom:13px"><h2 style="font-size:19px"><?= e($c['title']) ?></h2></div>
        <div class="card soonc"><div class="bd">
          <h3 style="margin-bottom:8px">Le lezioni stanno arrivando</h3>
          <p class="muted">Questo modulo è già tuo. Appena pubblichiamo le prime lezioni le trovi qui,
            non devi rifare nulla.</p>
        </div></div>
        <?php if (!empty($matCat[(int)$c['id']])): ?>
          <h3 style="font-size:15px;margin:18px 0 11px">Materiali del modulo</h3>
          <?php mat_list($matCat[(int)$c['id']]); ?>
        <?php endif; ?>
      </section>
      <?php continue; endif; ?>
      <section style="margin-bottom:30px">
        <div style="margin-bottom:13px">
          <h2 style="font-size:19px"><?= e($c['title']) ?></h2>
          <?php if ($c['descr']): ?><p class="muted" style="font-size:14px;margin-top:5px"><?= e($c['descr']) ?></p><?php endif; ?>
        </div>
        <div class="grid c2 c3">
          <?php foreach ($ll as $l): $ok = !empty($pr[(int)$l['id']]['completed']); ?>
          <a class="lcard" href="lezione.php?id=<?= (int)$l['id'] ?>">
            <div class="th<?= empty($l['poster']) ? ' std' : '' ?>">
              <img src="<?= e(poster_url($l)) ?>" alt="" loading="lazy">
              <?php if ($ok): ?><span class="pill ok dn">Completata</span><?php endif; ?>
              <span class="pl"><svg width="15" height="15" viewBox="0 0 15 15" fill="#fff"><path d="M4.5 2.9l7.5 4.6-7.5 4.6z"/></svg></span>
            </div>
            <div class="bd2">
              <div class="kicker"><?= e($c['title']) ?><?= (int)$l['duration_sec'] ? ' · '.hms((int)$l['duration_sec']) : '' ?></div>
              <b><?= e($l['title']) ?></b>
              <?php if ($l['descr']): ?><p><?= e($l['descr']) ?></p><?php endif; ?>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
        <?php if (!empty($matCat[(int)$c['id']])): ?>
          <h3 style="font-size:15px;margin:20px 0 11px">Materiali del modulo</h3>
          <?php mat_list($matCat[(int)$c['id']]); ?>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
    <?php if (!empty($matCat[0])): ?>
      <section style="margin-bottom:30px">
        <div style="margin-bottom:13px"><h2 style="font-size:19px">Materiali generali</h2></div>
        <?php mat_list($matCat[0]); ?>
      </section>
    <?php endif; ?>

    <?php $chiusi = array_values(array_filter($cats, fn($c) => !$puo($c['id'])));
      if ($chiusi): ?>
      <section class="upsell">
        <h2>Non ancora nel tuo percorso</h2>
        <p>Questi moduli esistono ma non fanno parte di quello che hai acquistato.</p>
        <div class="ugrid">
          <?php foreach ($chiusi as $c):
            $n = (int)db()->query('SELECT COUNT(*) FROM lessons WHERE published=1 AND category_id='.(int)$c['id'])->fetchColumn(); ?>
            <div class="ucard">
              <span class="ulock">
                <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="currentColor" stroke-width="1.6"
                     stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6.6" width="9" height="6.4" rx="1.4"/><path d="M5 6.6V4.8a2.5 2.5 0 0 1 5 0v1.8"/></svg>
              </span>
              <b><?= e($c['title']) ?></b>
              <?php if ($c['descr']): ?><p><?= e($c['descr']) ?></p><?php endif; ?>
              <span class="un"><?= $n ?> lezioni</span>
            </div>
          <?php endforeach; ?>
        </div>
        <a class="btn gh" href="supporto.php">Chiedici come sbloccarli</a>
      </section>
    <?php endif; ?>
  </main>
</div>
<?php mbar('corso.php'); foot();
